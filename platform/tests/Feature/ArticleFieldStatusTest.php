<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\HubArticleFieldStatus;
use Tests\TestCase;

final class ArticleFieldStatusTest extends TestCase
{
    public function test_decision_table_marks_matches_conflicts_edits_and_missing_required_values(): void
    {
        $current = [
            'Steuerklasse' => ['state' => 'observed_reference', 'value' => 'Normaler Steuersatz (ID 1)'],
            'Artikelgewicht' => ['state' => 'value', 'value' => '0.09'],
            'Artikeltyp' => ['state' => 'missing_source', 'value' => ''],
            'Kategorie Ebene 1' => ['state' => 'empty_snapshot', 'value' => ''],
            'Hersteller' => ['state' => 'value', 'value' => 'Loreal'],
            'Brutto-VK' => ['state' => 'calculated', 'value' => '16,80'],
        ];
        $comparison = HubArticleFieldStatus::comparison($current, [
            ['row' => 1, 'fields' => ['Steuerklasse' => 'normaler steuersatz', 'Artikelgewicht' => '0,090']],
            ['row' => 2, 'fields' => ['Artikelgewicht' => '0.12']],
        ], []);

        $options = array_fill_keys(array_keys($current), []);
        $options['Artikeltyp']['regular'] = ['value' => 'Normaler Artikel', 'source' => 'Ameise-Auswahlliste'];
        $options['Kategorie Ebene 1']['category'] = ['value' => 'Friseurbedarf', 'source' => 'Ameise-Auswahlliste'];
        $options['Hersteller']['loreal'] = ['value' => 'Loreal', 'source' => 'JTL-Herstellerstamm'];

        $html = view('filament.partials.hub-field-decisions', [
            'decisionOptions' => $options,
            'decisionCurrent' => array_map(static fn (array $entry) => $entry['value'], $current),
            'decisionModel' => 'updateSelection',
            'decisionKey' => 'existing-update',
            'decisionRequired' => array_keys($current),
            'decisionReview' => $current,
            'decisionComparison' => $comparison,
            'decisionSelections' => ['Kategorie Ebene 1' => 'category'],
        ])->render();

        foreach ([
            'Steuerklasse' => ['green', 'Stimmt überein'],
            'Artikelgewicht' => ['yellow', 'Abweichung prüfen'],
            'Artikeltyp' => ['red', 'Pflichtwert unbelegt'],
            'Kategorie Ebene 1' => ['changed', 'Änderung vorgemerkt'],
            'Hersteller' => ['neutral', 'Abgleich offen'],
            'Brutto-VK' => ['neutral', 'Berechnet'],
        ] as $field => [$tone, $label]) {
            $key = sha1($field);
            self::assertSame(1, preg_match('/<tr wire:key="existing-update-'.$key.'".*?<\/tr>/s', $html, $row));
            self::assertStringContainsString('data-field-status="'.$tone.'"', $row[0]);
            self::assertStringContainsString($label, $row[0]);
            self::assertSame($tone === 'changed', str_contains($row[0], 'data-field-edit'));
        }
    }

    public function test_conflicting_catalog_asin_does_not_confirm_other_fields(): void
    {
        $current = [
            'ASIN' => ['state' => 'value', 'value' => 'B012345678'],
            'Hersteller' => ['state' => 'value', 'value' => 'Revlon'],
        ];
        $comparison = HubArticleFieldStatus::comparison($current, [], [
            'id' => 12,
            'facts' => [
                'ASIN' => ['value' => 'B087654321', 'suffix' => ''],
                'Hersteller' => ['value' => 'Revlon Professional', 'suffix' => ''],
            ],
        ]);
        self::assertSame(['ASIN'], array_keys($comparison));
        self::assertArrayHasKey('different', $comparison['ASIN']);
    }

    public function test_manual_edits_keep_the_same_priorities_as_selections(): void
    {
        $current = ['state' => 'value', 'value' => '0.09'];
        $match = ['matching' => ['value' => '0.09']];
        self::assertSame('green', HubArticleFieldStatus::forRow('Artikelgewicht', $current, true, $match, null, '0,09')['tone']);
        self::assertSame(
            ['tone' => 'changed', 'label' => 'Änderung vorgemerkt', 'control' => 'manual'],
            HubArticleFieldStatus::forRow('Artikelgewicht', $current, true, $match, null, '0,10')
        );
        self::assertSame('Eine Eingabe wählen', HubArticleFieldStatus::forRow('Artikelgewicht', $current, true, $match, 'suggestion', '0,10')['label']);
        self::assertSame('red', HubArticleFieldStatus::forRow('Artikelgewicht', ['state' => 'empty_snapshot'], true, [], null, 'kein Gewicht')['tone']);
    }
}
