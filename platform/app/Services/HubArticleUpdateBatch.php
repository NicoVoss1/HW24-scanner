<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** Private saved work for one operator. Revisions prevent competing tabs overwriting it. */
final class HubArticleUpdateBatch
{
    public const LIMIT = 250;
    private const MAX_BYTES = 16_000_000;

    public function __construct(private ?string $directory = null) {}

    private function path(string $actor): string
    {
        if (!preg_match('/^[1-9][0-9]{0,18}$/D', $actor)) {
            throw new RuntimeException('Anmeldung für die Sammelliste erforderlich.');
        }
        return ($this->directory ?? storage_path('app')).'/hw24-article-updates-'.hash('sha256', $actor).'.json';
    }

    public function read(string $actor): array
    {
        $path = $this->path($actor);
        if (is_link($path)) {
            throw new RuntimeException('Sammelliste nicht verfügbar.');
        }
        if (!is_file($path)) {
            return ['revision' => 0, 'rows' => []];
        }
        if ((fileperms($path) & 0077) !== 0 || filesize($path) > self::MAX_BYTES) {
            throw new RuntimeException('Sammelliste nicht verfügbar.');
        }
        $data = json_decode((string) file_get_contents($path), true, 32, JSON_THROW_ON_ERROR);
        if (!is_int($data['revision'] ?? null) || !is_array($data['rows'] ?? null) || count($data['rows']) > self::LIMIT) {
            throw new RuntimeException('Sammelliste nicht lesbar.');
        }
        return $data;
    }

    public function save(string $actor, array $row, int $expected): array
    {
        $id = $row['identity']['jtl_article_id'];
        return $this->write($actor, static function (array $data) use ($id, $row, $expected): array {
            if (($data['rows'][$id]['revision'] ?? 0) !== $expected) {
                throw new \DomainException('Der Artikel steht bereits in der Sammelliste oder wurde dort geändert. Öffne ihn über „Nachbearbeiten“.');
            }
            if (!isset($data['rows'][$id]) && count($data['rows']) >= self::LIMIT) {
                throw new \DomainException('Die Sammelliste ist voll. Entferne zuerst nicht mehr benötigte Einträge.');
            }
            $data['rows'][$id] = $row + ['revision' => $data['revision'] + 1, 'savedAt' => gmdate('c'), 'exportedAt' => null];
            return $data;
        })['rows'][$id];
    }

    public function remove(string $actor, string $id, int $expected): void
    {
        $this->write($actor, static function (array $data) use ($id, $expected): array {
            if (($data['rows'][$id]['revision'] ?? null) !== $expected) {
                throw new RuntimeException('Der Eintrag hat sich geändert. Lade die Sammelliste neu.');
            }
            unset($data['rows'][$id]);
            return $data;
        });
    }

    public function markExported(string $actor, int $expected, array $ids): void
    {
        $this->write($actor, static function (array $data) use ($expected, $ids): array {
            if ($data['revision'] !== $expected) {
                throw new RuntimeException('Die Sammelliste hat sich geändert. Starte den Export erneut.');
            }
            foreach ($ids as $id) {
                $data['rows'][$id]['exportedAt'] = gmdate('c');
                $data['rows'][$id]['revision'] = $data['revision'] + 1;
            }
            return $data;
        });
    }

    public function clearExported(string $actor, int $expected): void
    {
        $this->write($actor, static function (array $data) use ($expected): array {
            if ($data['revision'] !== $expected) {
                throw new RuntimeException('Die Sammelliste hat sich geändert.');
            }
            $data['rows'] = array_filter($data['rows'], static fn (array $row) => !$row['exportedAt']);
            return $data;
        });
    }

    private function write(string $actor, callable $change): array
    {
        $path = $this->path($actor);
        $dir = dirname($path);
        if (!is_dir($dir) || is_link($dir) || is_link($path.'.lock')) {
            throw new RuntimeException('Sammelliste nicht verfügbar.');
        }
        $mask = umask(0077);
        $lock = null;
        $temp = null;
        try {
            $lock = fopen($path.'.lock', 'c');
            if (!$lock || !flock($lock, LOCK_EX)) {
                throw new RuntimeException('Sammelliste momentan nicht verfügbar.');
            }
            $data = $change($this->read($actor));
            $data['revision']++;
            $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            if (strlen($json) > self::MAX_BYTES) {
                throw new \DomainException('Die Sammelliste enthält zu viele Daten. Entferne zuerst nicht mehr benötigte Einträge.');
            }
            $temp = tempnam($dir, '.hw24-updates-');
            if ($temp === false || !chmod($temp, 0600) || file_put_contents($temp, $json) !== strlen($json) || !rename($temp, $path)) {
                throw new RuntimeException('Sammelliste konnte nicht gespeichert werden.');
            }
            return $data;
        } finally {
            if (is_string($temp) && is_file($temp)) {
                unlink($temp);
            }
            if (is_resource($lock)) {
                fclose($lock);
            }
            umask($mask);
        }
    }

    public static function matchesMirror(array $row, array $record, string $snapshot): bool
    {
        $identity = $row['identity'];
        if ($identity['jtl_article_id'] !== (string) $record['jtl_article_id'] ||
            $identity['artikelnummer'] !== (string) $record['artikelnummer'] ||
            $identity['ean'] !== trim((string) $record['ean'])) {
            return false;
        }

        return $row['snapshot'] === $snapshot ||
            ($row['modified'] !== '' && $row['modified'] === (string) ($record['dMod'] ?? ''));
    }
}
