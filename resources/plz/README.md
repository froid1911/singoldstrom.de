# Ortsverzeichnis für Deutschland

`places.json` enthält alle deutschen Postleitzahlen mit dem zugehörigen Ort, dem Bundesland und den
Mittelpunkt-Koordinaten (10.815 PLZ, Stand 20.12.2026). Es dient der Ortssuche (`/api/places/search`,
`/api/places/nearby`) und legt neue Orte in der Tabelle `place` ohne externen Geocoding-Dienst an.
Nur Postleitzahlen, die hier fehlen, werden noch über Nominatim (OpenStreetMap) aufgelöst.

`regions.json` enthält die Gebiete aus mehreren Postleitzahlen: Deutschland (`de`), Bundesländer
(`land-*`), Kreise und kreisfreie Städte (`kreis-*`, `stadt-*`, aus den Kreis-Schlüsseln und -Namen der
GeoNames-Daten) sowie die zwölf Berliner Bezirke (`bezirk-berlin-*`). Jedes Gebiet enthält Mittelpunkt,
Elterngebiet und die Liste seiner Postleitzahlen; die Berliner Bezirke wurden aus den PLZ- und
Bezirksgrenzen von Berlin Open Data zugeordnet. Die App summiert die MaStR-Aggregate dieser PLZ lazily
in `region_aggregate` (Cache wird bei jedem neuen PLZ-Aggregat-Import geleert). Berliner Bezirke
(10317 → Lichtenberg) sind gegen die amtlichen Bezirksgrenzen geprüft.

## Quelle und Lizenz

- Quelle PLZ: GeoNames, Postal Codes Germany (`DE.zip`, `DE.txt`), <https://download.geonames.org/export/zip/>
- Lizenz PLZ: Creative Commons Attribution 4.0 (CC BY 4.0), <https://creativecommons.org/licenses/by/4.0/>
- Namensnennung PLZ: GeoNames, <https://www.geonames.org/>
- Quelle Berliner Bezirke: Berlin Open Data, Postleitzahlen (WFS) und Bezirke (WFS), <https://daten.berlin.de>
- Lizenz Berliner Bezirke: Creative Commons Attribution 3.0 Deutschland (CC BY 3.0 DE), <https://creativecommons.org/licenses/by/3.0/de/>

## Aufbau

```json
{
  "source": "GeoNames postal code data for Germany (DE), CC BY 4.0, https://www.geonames.org/",
  "generated": "2026-12-20",
  "places": {
    "10317": ["Berlin", "Berlin", 52.4979, 13.4908],
    "01067": ["Dresden", "Sachsen", 51.0547, 13.7269, ["Dresden Friedrichstadt", "Dresden Innere Altstadt"]]
  }
}
```

Je PLZ: Ort, deutsches Bundesland, Breitengrad, Längengrad und optional weitere Ortsnamen derselben PLZ
(nur für die Suche). Bei PLZ mit mehreren Orten wird der Ort mit der genauesten GeoNames-Angabe gewählt
(gleiche Genauigkeit: kürzester Name). Die Bundeslandnamen wurden von den englischen GeoNames-Namen auf
die deutschen Namen abgebildet.

## Aktualisieren

1. `https://download.geonames.org/export/zip/DE.zip` laden und entpacken (`DE.txt`, `readme.txt`).
2. Wie im Repository-Commits beschrieben neu erzeugen (die Datei ist statisch und wird nur bei Bedarf
   aktualisiert): je PLZ genaueste Zeile wählen, Namen und Aliasse sammeln, Bundesländer übersetzen.
3. `places.json` ersetzen und die Tests (`tests/Unit/Place/PlzDirectoryTest.php`) prüfen.
