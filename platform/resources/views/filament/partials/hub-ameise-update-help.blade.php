<details class="hw24-panel" id="hw24-ameise-help">
    <summary class="hw24-panel-head" style="cursor:pointer;display:list-item"><strong>Ameise-Hilfe</strong> · Feldwerte und Import</summary>
    <div class="hw24-panel-body">
        <div class="hw24-table-wrap">
            <table class="hw24-result-table">
                <thead><tr><th>Feld</th><th>Bedeutung</th><th>Wann setzen?</th></tr></thead>
                <tbody>
                    <tr><td>Artikeltyp → Sondertyp</td><td>Normaler Artikel, Kartonage oder Mehrzweckgutschein.</td><td>Beim normalen Bestandsartikel den vorhandenen Typ beibehalten. In Ameise die Zuordnung zum Sondertyp freilassen, wenn Du ihn nicht bewusst änderst.</td></tr>
                    <tr><td>Beschaffungszeit automatisch ermitteln</td><td>Ja = Y, Nein = N. Bei Ja nutzt JTL die hinterlegte Lieferzeit des Standardlieferanten, wenn der Artikel ausverkauft ist.</td><td>Ja auswählen, wenn die Lieferzeit aus den Lieferantendaten kommen soll. Bei unveränderter Einstellung „Nein · unverändert“ in der Vorschlagsauswahl bzw. „Unverändert“ im Eingabefeld lassen.</td></tr>
                    <tr><td>Beschaffungszeit manuell setzen</td><td>Tage bei Ausverkauf. 0 bedeutet null Tage, 1 bedeutet einen Tag.</td><td>Nur eine bekannte feste Dauer eintragen, wenn die Automatik ausgeschaltet ist. „Unverändert“ erhält die bisherige Einstellung.</td></tr>
                    <tr><td>Netto-EK und Währung</td><td>Netto-Einkaufspreis in der Standardwährung. EUR ist der Währungscode für Euro.</td><td>Nur einen belegten EK oder eine bewusst geänderte Währung übernehmen. 1.50 im Export entspricht bei Dezimaltrennzeichen Punkt 1,50.</td></tr>
                    <tr><td>Kategorie Ebene 1 und 2</td><td>Ebene 1 ist die Oberkategorie, Ebene 2 die Unterkategorie.</td><td>Für zusätzliche Zuordnungen in Ameise „Neue Kategorien beim jeweiligen Artikel hinzu importieren“ wählen.</td></tr>
                </tbody>
            </table>
        </div>
        <p>Die Sammelliste speichert Deine geprüften Änderungen. Der Export enthält die Artikelnummer und nur die geänderten Werte. Wenn die Artikel unterschiedliche Spalten brauchen, enthält das ZIP mehrere CSVs. Entpacke das ZIP und teste die Dateien einzeln in Ameise.</p>
        <p>Für den Import „Nur vorhandene aktualisieren“ wählen, über die Artikelnummer zuordnen und den Trockenlauf prüfen. Textfelder mit leeren Inhalten überschreiben auf „Nein“ stellen.</p>
        <p><a href="https://guide.jtl-software.com/jtl-wawi/artikel/artikelstammdaten-allgemein/" target="_blank" rel="noopener noreferrer">JTL-Lageroptionen</a> · <a href="https://guide.jtl-software.com/jtl-wawi/jtl-ameise/artikeldaten-importieren/" target="_blank" rel="noopener noreferrer">JTL-Guide zum Artikeldatenimport</a></p>
    </div>
</details>
