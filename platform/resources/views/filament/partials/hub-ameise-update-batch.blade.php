<section class="hw24-panel" id="hw24-ameise-batch" aria-labelledby="hw24-ameise-batch-heading" style="scroll-margin-top:70px">
    <div class="hw24-panel-head">
        <h3 id="hw24-ameise-batch-heading">Sammelliste für Ameise</h3>
        @if($batchData)<span class="hw24-chip">{{ count($batchData['rows']) }} Artikel</span>@endif
    </div>
    <div class="hw24-panel-body">
        @if($batchMessage)<p role="status">{{ $batchMessage }}</p>@endif
        @if($batchData === null)
            <p class="hw24-alert">Die Sammelliste ist momentan nicht verfügbar.</p>
        @elseif(!$batchData['rows'])
            <p class="hw24-description">Öffne einen Bestandsartikel, prüfe die Änderungen und klicke auf „In Sammelliste speichern“.</p>
        @else
            @php
                $readyCount = count(array_filter($batchData['rows'], fn($row) => $row['fields'] && !$row['missing'] && !$row['exportedAt'] && !$row['issue']));
                $exportedCount = count(array_filter($batchData['rows'], fn($row) => $row['exportedAt']));
            @endphp
            <div class="hw24-toolbar">
                <x-filament::button wire:click="downloadUpdateBatch({{ $batchData['revision'] }})" wire:loading.attr="disabled" :disabled="$readyCount === 0">Sammel-Export · {{ $readyCount }} bereit</x-filament::button>
                @if($exportedCount)
                    <x-filament::button color="gray" wire:click="clearExportedBatchArticles({{ $batchData['revision'] }})" wire:confirm="Exportierte Einträge aus dieser Sammelliste entfernen?" wire:loading.attr="disabled">Exportierte entfernen</x-filament::button>
                @endif
            </div>
            <p class="hw24-subtle" wire:loading wire:target="downloadUpdateBatch">JTL-Stand wird geprüft. Der Download startet gleich.</p>
            <p class="hw24-description" style="margin-top:8px">Nur bereite Artikel gehen in den Download. Exportiert bedeutet, dass eine Datei erstellt wurde. Der Import erfolgt anschließend in Ameise.</p>
            <div class="hw24-table-wrap">
                <table class="hw24-result-table">
                    <thead><tr><th>Artikel</th><th>Bearbeitungsstand</th><th>Gespeicherte Änderungen</th><th>Aktionen</th></tr></thead>
                    <tbody>
                    @foreach($batchData['rows'] as $id=>$row)
                        <tr wire:key="ameise-batch-{{ $id }}">
                            <td><strong>{{ $row['name'] ?: $row['identity']['artikelnummer'] }}</strong><div class="hw24-table-small">{{ $row['identity']['artikelnummer'] }}</div></td>
                            <td>
                                @if($row['exportedAt'])
                                    <span class="hw24-chip">Exportiert</span>
                                @elseif($row['issue'] || $row['missing'])
                                    <span class="hw24-chip hw24-warning">Nacharbeit</span>
                                    <div class="hw24-table-small">{{ $row['issue'] ?: 'Offen: '.implode(', ', $row['missing']) }}</div>
                                @elseif($row['fields'])
                                    <span class="hw24-chip hw24-good">Bereit</span>
                                @else
                                    <span class="hw24-chip">Geprüft · keine Änderung</span>
                                @endif
                            </td>
                            <td>
                                @if($row['fields'])
                                    <details>
                                        <summary>{{ count($row['fields']) }} Felder</summary>
                                        <dl>
                                            @foreach($row['fields'] as $field=>$value)
                                                <dt><strong>{{ $field }}</strong></dt><dd style="overflow-wrap:anywhere;white-space:pre-wrap">{{ mb_strimwidth($value, 0, 320, ' …') }}</dd>
                                            @endforeach
                                        </dl>
                                    </details>
                                @else
                                    <span>Keine</span>
                                @endif
                            </td>
                            <td>
                                <div style="display:flex;flex-wrap:wrap;gap:8px">
                                    <x-filament::button size="sm" color="gray" wire:click="editBatchArticle('{{ $id }}')" wire:loading.attr="disabled">Nachbearbeiten</x-filament::button>
                                    <x-filament::button size="sm" color="gray" wire:click="removeBatchArticle('{{ $id }}', {{ $row['revision'] }})" wire:confirm="Diesen Artikel aus der Sammelliste entfernen?" wire:loading.attr="disabled">Entfernen</x-filament::button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
