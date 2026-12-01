<?php

declare(strict_types=1);

namespace App\Services;

/** Display status for the existing article editor; never used to approve an export. */
final class HubArticleFieldStatus
{
    /** Compare against the exact Ameise article and verified single-item catalog facts. */
    public static function comparison(array $current, array $originalRows, array $catalog): array
    {
        $result = [];
        $add = static function (string $field, string $value, string $source) use ($current, &$result): void {
            $entry = $current[$field] ?? [];
            $state = $entry['state'] ?? null;
            $old = trim((string) ($entry['value'] ?? ''));
            if ($old === '' || !in_array($state, ['value', 'observed_reference'], true)) {
                return;
            }
            if ($state === 'observed_reference') {
                $old = preg_replace('/ \(ID \d+\)$/D', '', $old) ?? $old;
            }
            $status = self::equivalent($field, $old, $value) ? 'matching' : 'different';
            $result[$field][$status] ??= [
                'value' => mb_strimwidth(trim($value), 0, 180, ' …'),
                'source' => $source,
            ];
        };

        foreach ($originalRows as $row) {
            foreach ($row['fields'] as $field => $value) {
                $add($field, $value, 'Ameise-Original desselben Artikels · Zeile '.$row['row']);
            }
        }

        $facts = $catalog['facts'] ?? [];
        $asin = $facts['ASIN']['value'] ?? '';
        $currentAsin = $current['ASIN']['value'] ?? '';
        // A catalog match on GTIN can expose a conflicting ASIN. Further
        // attributes need agreement on the existing ASIN or manufacturer.
        if ($asin !== '') {
            $source = 'Amazon-Katalogarchiv #'.$catalog['id'];
            $add('ASIN', $asin, $source);
            $brand = $facts['Hersteller']['value'] ?? '';
            $currentBrand = $current['Hersteller']['value'] ?? '';
            $sameBrand = $brand !== '' && $currentBrand !== '' &&
                HubManufacturerPolicy::equivalent($currentBrand, $brand);
            if (($currentAsin === '' && $sameBrand) || $currentAsin === $asin) {
                foreach (array_intersect_key($facts, array_flip(['Hersteller', 'HAN', 'Artikelgewicht'])) as $field => $fact) {
                    $add($field, $fact['value'], $source.$fact['suffix']);
                }
            }
        }

        return $result;
    }

    /** @return array{tone: string, label: string, control?: string} */
    public static function forRow(string $field, array $current, bool $required, array $comparison, mixed $selected, mixed $manual): array
    {
        $state = $current['state'] ?? null;
        $old = trim((string) ($current['value'] ?? ''));
        $hasManual = $manual !== null && $manual !== '';
        $manualValue = $hasManual ? HubArticleFieldEditor::manualValue($field, $manual) : null;
        $manualChange = $manualValue !== null && !self::matchesCurrent($field, $current, $manualValue);
        if (is_string($selected) && self::matchesCurrent($field, $current, $selected)) {
            $selected = null;
        }

        if ($required && $old === '' && $selected === null && !$manualChange) {
            return ['tone' => 'red', 'label' => $state === 'empty_snapshot' ? 'Pflichtfeld leer' : 'Pflichtwert unbelegt'];
        }
        if ($hasManual && $manualValue === null) {
            return ['tone' => 'yellow', 'label' => 'Eingabe prüfen'];
        }
        if ($selected !== null && $manualChange) {
            return ['tone' => 'yellow', 'label' => 'Eine Eingabe wählen'];
        }
        if ($selected !== null || $manualChange) {
            return ['tone' => 'changed', 'label' => 'Änderung vorgemerkt', 'control' => $manualChange ? 'manual' : 'selection'];
        }
        if (isset($comparison['different'])) {
            return ['tone' => 'yellow', 'label' => 'Abweichung prüfen'];
        }
        if (isset($comparison['matching'])) {
            return ['tone' => 'green', 'label' => 'Stimmt überein'];
        }

        return ['tone' => 'neutral', 'label' => match (true) {
            $state === 'calculated' => 'Berechnet',
            $old === '' => 'Leer',
            $state === 'reference' => 'Klartext offen',
            default => 'Abgleich offen',
        }];
    }

    public static function matchesCurrent(string $field, array $entry, string $value): bool
    {
        $old = trim((string) ($entry['value'] ?? ''));
        if ($old === '' || !in_array($entry['state'] ?? null, ['value', 'observed_reference'], true)) {
            return false;
        }
        if ($entry['state'] === 'observed_reference') {
            $old = preg_replace('/ \(ID \d+\)$/D', '', $old) ?? $old;
        }
        return self::equivalent($field, $old, $value);
    }

    private static function equivalent(string $field, string $left, string $right): bool
    {
        $left = trim($left);
        $right = trim($right);
        if ($left === $right) {
            return true;
        }
        if ($field === 'Hersteller') {
            return HubManufacturerPolicy::equivalent($left, $right);
        }
        if (in_array($field, [...HubArticleFieldEditor::REFERENCE, 'ASIN'], true)) {
            return mb_strtolower($left) === mb_strtolower($right);
        }
        if (in_array($field, [...HubArticleFieldEditor::NUMERIC, 'Brutto-VK'], true)) {
            return self::decimal($left) === self::decimal($right);
        }
        if (in_array($field, HubArticleFieldEditor::FLAGS, true)) {
            $flags = ['Y' => '1', '1' => '1', 'N' => '0', '0' => '0'];
            return isset($flags[$left], $flags[$right]) && $flags[$left] === $flags[$right];
        }

        return $left === $right;
    }

    private static function decimal(string $value): string
    {
        if (!preg_match('/^(-?)([0-9]+)(?:[.,]([0-9]+))?$/D', $value, $parts)) {
            return $value;
        }
        $whole = ltrim($parts[2], '0') ?: '0';
        $fraction = rtrim($parts[3] ?? '', '0');
        return $parts[1].$whole.($fraction === '' ? '' : '.'.$fraction);
    }
}
