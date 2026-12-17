# Entscheidungen

Getroffene Entscheidungen aus „Offene Entscheidungen“ in `docs/PLAN.md` und weitere Weichenstellungen, jeweils mit Begründung.

## Import-Übertragung: HTTP-POST statt FTP-Ablage (Phase 1)

Die Import-Workflows schicken die gefilterte JSON per `POST /api/internal/import/{mastr,charging}` mit Bearer-Token.

- Die Antwort kommt synchron zurück: Schlägt der Plausibilitätscheck fehl, liefert der Endpoint `422`,
  `curl -f` bricht ab und der Workflow wird rot. Bei einer FTP-Ablage bräuchte es einen zweiten Schritt
  (Cron, der die Datei abholt), und Fehler würden erst später und an anderer Stelle sichtbar.
- Die Datei ist klein (wenige hundert KB), das passt in jedes PHP-Upload-Limit.
- Für bewusste Sprünge (z. B. großer Solarpark) gibt es `?force=1`, im Workflow als Eingabe `force`.

## Koordinaten nur für Anlagen ab 30 kWp (Phase 1)

`app:mastr:extract` übernimmt Breiten- und Längengrad nur für Anlagen ab 30 kWp
(`app.mastr.min_kwp_for_coordinates`). Kleine Anlagen gehören fast immer Privatpersonen; ihre Lage wird nie
einzeln gezeigt und deshalb auch nicht gespeichert. Namen, Straßen und Betreiber-Nummern liest der Extraktor
gar nicht erst in das Ergebnis.

## Katalogwerte über `Katalogwerte.xml` auflösen (Phase 1)

Der Export enthält Ausrichtung, Neigung, Lage und Status als Katalog-IDs. Der Extraktor löst sie über
`Katalogwerte.xml` in Klartext auf und bildet erst den Klartext auf unsere Enums ab. So hängt nichts an
IDs, die sich zwischen Export-Versionen ändern könnten. Nur für den Betriebsstatus gibt es zusätzlich einen
Fallback auf die bekannten IDs (31, 35, 37, 38).

## Charts: Recharts (Phase 3)

Recharts statt ECharts:

- SVG statt Canvas: Farben kommen direkt aus den CSS-Variablen (`var(--sg-sun)`), Hell/Dunkel wechselt ohne
  Neuzeichnen, und die Charts lassen sich in Vitest/jsdom testen.
- Deutlich kleineres Bundle als ECharts (wichtig für Lighthouse ≥ 95).
- Die benötigten Formen (Fläche, Linie, Balken plus Linie) deckt Recharts vollständig ab.

## Nutzungsbereiche statt Ortsteile (Phase 1, Meilenstein)

Im echten MaStR-Export (17.12.2026) steht bei allen 2.071 Solareinheiten im Feld `Ort` nur „Schwabmünchen“.
Ortsteile lassen sich daraus nicht ableiten, Koordinaten gibt es nur für 84 größere Anlagen. Deshalb zeigt
das Dashboard statt der Ortsteile die installierte Leistung nach **Nutzungsbereich** (Haushalt, Gewerbe,
Landwirtschaft, Industrie, öffentliche Gebäude, Sonstige) und den Anteil der Balkonkraftwerke.
Endpoint `GET /api/segments` statt `/api/districts`. Die Frage nach Einwohnerzahlen je Ortsteil entfällt damit.
Kommt später eine andere Quelle für Ortsteile (z. B. Daten der Stadt), lässt sich die Sektion ergänzen.

## Neigungsklassen aus dem echten Katalog (Phase 1, Meilenstein)

Der Katalog `HauptausrichtungNeigungswinkel` hat andere Klassen als im Plan angenommen:
unter 5° (horizontal), 5–20°, 21–40°, 41–60°, 61–89°, 90° (vertikal) und „Nachgeführt“. Fassadenanlagen
stecken in „90° (vertikal)“. Die Lage steht im Feld `ArtDerSolaranlage` (Gebäude, Freifläche, Balkonkraftwerk),
nicht in `Lage`.

## Ausbaukurve ohne Doppelachse (Phase 3)

Der Plan sah für `BuildoutChart` Balken (Zubau) plus Linie (kumuliert) vor. Zwei Größen mit sehr
verschiedenem Maßstab in einem Chart brauchen zwei y-Achsen, und Doppelachsen führen zu Fehlablesungen.
Deshalb zeigt das Chart Balken und schaltet per Umschalter zwischen „Zubau pro Jahr“ und „Gesamt“ um;
das laufende Jahr ist hellgrün. Die Tabellen-Alternative enthält beide Werte.

## Dev-Daten: synthetische Klarhimmel-Einstrahlung (Phase 3)

`make fixtures` lädt die MaStR-Daten aus `var/mastr/mastr-schwabmuenchen.json` (falls vorhanden, sonst die
Test-Fixture) und berechnet die Schätzung für gestern, heute und morgen aus einem einfachen Sonnenstands-
und Klarhimmelmodell (`src/DataFixtures/ClearSkyIrradiance.php`). So zeigt die lokale App eine realistische
Tageskurve, ohne Open-Meteo aufzurufen. In Produktion kommt die Einstrahlung immer von Open-Meteo.

## Kartenkacheln über einen eigenen Proxy (Phase 4)

Die Karte lädt ihre OpenStreetMap-Kacheln von `/tiles/{z}/{x}/{y}.png` auf unserem Server. Der holt sie mit
eigenem User-Agent von `tile.openstreetmap.org`, speichert sie 30 Tage in `var/tiles` und liefert sie mit
7 Tagen Browser-Cache aus. Die Browser der Besucher sprechen damit nie mit Dritten, die IP bleibt bei uns,
und die Datenschutzerklärung braucht keinen OSM-Hinweis. Damit der Proxy nicht offen für alle Welt ist,
bedient er nur Zoomstufen 11–18 im Umkreis von 8 km um die Stadtmitte. Das hält auch die Last im Rahmen der
OSM-Tile-Usage-Policy. Im Dunkelmodus werden die Rasterkacheln per CSS-Filter abgedunkelt; die exakten
`map-*`-Farben aus DESIGN.md wären nur mit Vektorkacheln möglich (Idee für später).

## Ladesäulen-Download (Phase 4)

`app:charging:extract --download` liest den Link auf die aktuelle CSV von der in `app.charging.download_page`
konfigurierten BNetzA-Seite. Die Seite war aus der Entwicklungsumgebung nicht erreichbar; der Link-Pfad
ist deshalb noch nicht gegen die echte Seite geprüft. Schlägt der Workflow fehl, reicht es, die URL in der
Config anzupassen. Unterstützt wird nur die CSV, nicht die XLSX.

## Lighthouse (Phase 5)

Gemessen lokal mit Lighthouse 12 (Mobil-Simulation) gegen `APP_ENV=prod`, mit gzip und Cache-Headern wie in
`public/.htaccess`:

| Seite        | Performance | Barrierefreiheit | Best Practices | SEO |
|--------------|-------------|------------------|----------------|-----|
| `/`          | 98          | 100              | 96*            | 100 |
| `/ueber`     | 99          | 100              | 100            | 100 |
| `/impressum` | 99          | 100              | 100            | 100 |
| `/datenschutz` | 99        | 100              | 100            | 100 |

\* Nur Konsolenfehler der Kartenkacheln, weil die Entwicklungsumgebung OpenStreetMap nicht erreicht; mit
erreichbarem Kachel-Server entfällt das.

Maßnahmen: Charts (Recharts) und Karte (Leaflet) werden per `React.lazy` nachgeladen, Überschrift und
Erklärsatz der Live-Kachel stehen sofort (LCP), die Navigation bricht mobil immer in eine eigene Zeile um
(kein schriftabhängiger Layout-Shift), `public/.htaccess` aktiviert gzip und ein Jahr Cache für `/build/`.
Auf all-inkl nach dem ersten Deploy noch einmal gegen die echte Domain messen.
