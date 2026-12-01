<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\HubArticleUpdateBatch;
use App\Services\HubExistingArticleExport;
use App\Services\HubFieldPolicy;
use PHPUnit\Framework\TestCase;

final class HubArticleUpdateBatchTest extends TestCase
{
    public function test_private_list_is_persisted_versioned_and_keeps_unexported_rows(): void
    {
        $directory = sys_get_temp_dir().'/hw24-batch-test-'.bin2hex(random_bytes(8));
        mkdir($directory, 0700);
        $batch = new HubArticleUpdateBatch($directory);

        try {
            $first = $batch->save('7', ['identity' => ['jtl_article_id' => '101'], 'fields' => ['HAN' => '0004']], 0);
            $second = $batch->save('7', ['identity' => ['jtl_article_id' => '102'], 'fields' => ['Kosten' => '1.50']], 0);
            $reopened = new HubArticleUpdateBatch($directory);
            self::assertSame([], $reopened->read('8')['rows']);
            self::assertSame(['HAN' => '0004'], $reopened->read('7')['rows'][101]['fields']);
            self::assertSame(2, $reopened->read('7')['revision']);

            try {
                $reopened->save('7', ['identity' => ['jtl_article_id' => '101'], 'fields' => ['HAN' => 'stale']], 0);
                self::fail('A stale editor overwrote a saved article');
            } catch (\DomainException) {
                self::assertSame($first, $reopened->read('7')['rows'][101]);
            }

            $reopened->markExported('7', 2, [101]);
            self::assertNotNull($reopened->read('7')['rows'][101]['exportedAt']);
            self::assertNull($reopened->read('7')['rows'][102]['exportedAt']);
            $reopened->clearExported('7', 3);
            self::assertSame([102 => $second], $reopened->read('7')['rows']);
        } finally {
            foreach (glob($directory.'/*') ?: [] as $file) {
                unlink($file);
            }
            rmdir($directory);
        }
    }

    public function test_bulk_export_keeps_sparse_updates_and_round_trips_zip(): void
    {
        $rows = [];
        for ($i = 1; $i <= 100; $i++) {
            $rows[] = ['number' => sprintf('A%03d', $i), 'fields' => ['Kosten' => '1.50']];
        }
        $rows[] = ['number' => '0005', 'fields' => ['Kategorie Ebene 1' => 'Friseurbedarf']];
        $files = HubExistingArticleExport::csvFiles($rows);
        $names = array_keys($files);
        self::assertCount(2, $files);
        self::assertSame(101, substr_count($files[$names[0]], "\r\n"));
        self::assertStringNotContainsString('Kategorie', $files[$names[0]]);
        self::assertSame("\xEF\xBB\xBF\"Artikelnummer\";\"Kategorie Ebene 1\"\r\n\"0005\";\"Friseurbedarf\"\r\n", $files[$names[1]]);

        $file = tempnam(sys_get_temp_dir(), 'hw24-zip-test-');
        $path = $file.'.zip';
        unlink($file);
        try {
            file_put_contents($path, HubExistingArticleExport::zipFiles($files));
            $zip = new \PharData($path);
            self::assertSame($files[$names[0]], $zip[$names[0]]->getContent());
            self::assertSame($files[$names[1]], $zip[$names[1]]->getContent());
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_only_real_changes_are_sent_and_manual_days_are_conditional(): void
    {
        $current = [
            'Kosten' => ['state' => 'value', 'value' => '1.50'],
            'Beschaffungszeit automatisch ermitteln' => ['state' => 'value', 'value' => '1'],
            'Artikeltyp' => ['state' => 'value', 'value' => 'Normaler Artikel'],
        ];
        self::assertSame(['HAN' => '0005'], HubExistingArticleExport::changes($current, [
            'Kosten' => '1,5', 'Beschaffungszeit automatisch ermitteln' => 'Y', 'Artikeltyp' => 'normaler artikel', 'HAN' => '0005',
        ]));
        $days = ['Beschaffungszeit manuell setzen'];
        self::assertSame([], HubFieldPolicy::missingAfterUpdate($current, [], $days));
        self::assertSame($days, HubFieldPolicy::missingAfterUpdate($current, ['Beschaffungszeit automatisch ermitteln' => 'N'], $days));
        self::assertSame([], HubFieldPolicy::missingAfterUpdate($current, ['Beschaffungszeit automatisch ermitteln' => 'N', 'Beschaffungszeit manuell setzen' => '0'], $days));
    }

    public function test_batch_recheck_rejects_changed_identity_and_modified_data(): void
    {
        $row = ['identity' => ['jtl_article_id' => '3', 'artikelnummer' => '0009', 'ean' => '4021609275444'],
            'snapshot' => 'current', 'modified' => 'expected'];
        $record = ['jtl_article_id' => '3', 'artikelnummer' => '0009', 'ean' => '4021609275444', 'dMod' => 'expected'];
        self::assertTrue(HubArticleUpdateBatch::matchesMirror($row, $record, 'next'));
        self::assertFalse(HubArticleUpdateBatch::matchesMirror($row, array_replace($record, ['dMod' => 'different']), 'next'));
        self::assertFalse(HubArticleUpdateBatch::matchesMirror($row, array_replace($record, ['jtl_article_id' => '4']), 'current'));
        self::assertFalse(HubArticleUpdateBatch::matchesMirror(array_replace($row, ['modified' => '']), $record, 'next'));
    }
}
