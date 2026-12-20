# Entscheidungen

Getroffene Entscheidungen aus „Offene Entscheidungen“ in `docs/PLAN.md` und weitere Weichenstellungen, jeweils mit Begründung.

## Import-Übertragung: HTTP-POST statt FTP-Ablage (Phase 1)

Die Import-Workflows schicken die gefilterte JSON per `POST /api/internal/source/{mastr,charging}/sync` mit Bearer-Token.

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

## Anlagenkarte: Datenlage im MaStR (Phase 11)

Geprüft am 19.12.2026 am Gesamtdatenexport vom 17.12.2026 (Gemeindeschlüssel `09772200`):

| Typ | Einheiten | mit `Breitengrad`/`Laengengrad` |
|---|---|---|
| Solar (`EinheitenSolar_*.xml`) | 2.071 | 86 (alle > 30 kW; 84 in Betrieb, 2 in Planung) |
| Stromspeicher (`EinheitenStromSpeicher_*.xml`) | 908 | 5 (alle > 30 kW, alle Organisationen) |
| Wasser (`EinheitenWasser.xml`) | 6 | 3 (alle > 30 kW, alle Organisationen) |

- **Koordinaten:** Die Felder `Breitengrad` und `Laengengrad` stehen direkt in den Einheiten-Dateien. Der Export
  enthält sie nur für Einheiten über 30 kW, kleinere sind nach MaStRV vertraulich. Bei Speichern ohne eigene
  Koordinaten wird nichts aus der verknüpften PV-Einheit übernommen.
- **Betreibertyp:** `AnlagenbetreiberMastrNummer` der Einheit führt zum Marktakteur (`Marktakteure_*.xml`), dessen
  Feld `Personenart` ein Katalogwert ist. Im Export: 517 „Organisation (Unternehmen, Personengesellschaft,
  juristische Person, Behörde, Verband)“, 518 „Natürliche Person oder Organisation mit Personenbezug (z. B.
  Eheleute, Erbengemeinschaft, GbR mit Personenbezug)“, 3251 „Natürliche Person“ und 2984 „Andere Organisation mit
  Personenbezug“. **Entscheidung des Betreibers:** Nur „Organisation (…)“ ohne Personenbezug gilt als
  nicht natürliche Person. Personenbezug, unbekannte Werte und nicht auffindbare Betreiber (12 Einheiten) zählen als
  natürliche Person. Erkannt wird am Klartext, nicht an der ID. Den Namen (`Firmenname`) übernimmt der Extraktor
  nur bei Organisationen.
- **PV-Freifläche:** Das Feld `ArtDerSolaranlage` hat den Wert „Freiflächensolaranlage“ (ältere Exporte: `Lage`). Im
  Export gibt es genau eine: 1.882 kWp, Organisation, Status „In Planung“.
- **Ortsteile:** `Ort` ist bei allen 2.985 Einheiten „Schwabmünchen“, die Postleitzahl immer 86830. Ein Aggregat je
  Ortsteil ist damit nicht möglich. **Entscheidung des Betreibers:** Was nicht einzeln gezeigt wird, erscheint als
  ein Aggregat für das ganze Stadtgebiet (Anzahl und Leistung je Typ).
- **Status:** **Entscheidung des Betreibers:** Auf die Karte kommen nur Einheiten „In Betrieb“. Die geplante
  Freifläche erscheint erst nach ihrer Inbetriebnahme.
- **Wasserkraft:** Im MaStR stehen 6 Einheiten. Der Energienutzungsplan nennt 8 (Stand 2022). 2 der 6 gehören
  natürlichen Personen und haben keine Koordinaten.
- **Link zur Einheit:** Der Export enthält keine interne Einheiten-ID für die Detailseite. Der Link geht deshalb
  auf die öffentliche Einheitenübersicht, gefiltert nach der MaStR-Nummer. Die URL-Vorlage steht in der Config
  und muss einmal im Browser geprüft werden, denn die Sandbox erreicht marktstammdatenregister.de nicht.

## Eigene Orte, Gebiete und Postleitzahlen (bundesweit)

Jede ortsbezogene Datentabelle ist über `place_id` einem Ort zugeordnet; der Standardort ist Schwabmünchen aus
`app.city.*`. Weitere Orte entstehen bei der ersten Abfrage ihrer PLZ (`/api/places/{plz}`) oder durch Auswahl
eines Suchvorschlags und werden in der Tabelle `place` gecacht.

- **PLZ-Verzeichnis statt externer Geocoder:** Das gebündelte Verzeichnis `resources/plz/places.json`
  (GeoNames Postal Codes Germany, 10.815 PLZ, CC BY 4.0) liefert Ort, Bundesland und Mittelpunkt-Koordinaten.
  `PlaceResolver` legt neue Orte damit sofort ohne Netzwerk an; Nominatim (OpenStreetMap) bleibt nur Fallback
  für Postleitzahlen, die im Verzeichnis fehlen. `GET /api/places/search?q=` durchsucht Verzeichnis und
  bekannte Orte (PLZ-Präfix, Ortsteil-/Ortsname, Umlaute tolerant, Ranking: exakte PLZ, PLZ-Präfix, exakter
  Name, Namenspräfix, Enthalten); `GET /api/places/nearby?latitude=&longitude=` bestimmt die nächstgelegene
  PLZ aus dem Verzeichnis (max. 10 km) für die Standortfreigabe im Browser. Koordinaten der Standortabfrage
  werden nicht gespeichert. Quellenangabe GeoNames steht im Footer, unter `/ueber` und in `/api/meta`.
- **Ortswechsler:** Combobox mit Vorschlägen, zuletzt gewählten Orten (`singoldstrom.recentPlaces`),
  Schnellwahl großer Städte und Standort-Button; Hero-Einstieg „Für deinen Ort“ nur beim Standardort,
  sonst Kontextbanner „Du siehst Daten für …“ mit Rückweg. Details in `docs/DESIGN.md`.
- **Bundesweite Aggregate statt Import je Ort:** Das MaStR gibt es nur als mehrere GB großen Gesamtexport.
  `app:mastr:aggregate` streamt ihn einmal wöchentlich in GitHub Actions durch und verdichtet alle
  Solar-, Speicher- und Wasserkraftanlagen je Postleitzahl (8.165 PLZ: Betriebsleistung, Zubau je Jahr,
  Nutzungsbereiche/Art, Balkonkraftwerke, Ausrichtungs-Buckets, dazu die kartenfähigen Einzelanlagen nach
  den Sichtbarkeitsregeln) in die Tabelle `place_aggregate`. Die NDJSON-Datei ist ~83 MB (gzip ~15 MB) und
  wird in Blöcken per `POST /api/internal/source/mastr/sync?mode=aggregate` hochgeladen; sie ersetzt jeweils alle Zeilen.
- **Anlagenkarte:** Die Aggregate enthalten die anzeigefähigen Einzelanlagen (Betreiber ist Organisation oder
  Freifläche/Wasserkraft/Speicher, keine ausgeschlossenen Namen) mit Leistung, Ort und ggf. Name. Die
  Anlagenzahl/-leistung im Karten-Aggregat ergibt sich aus Betriebssumme minus gezeigte Punkte.
- **Ladesäulen:** Der Ladesäulen-Workflow lädt das komplette Register (~120.000 Stationen) als NDJSON in
  Blöcken und gzip nach `national_charging_station`. Die App filtert je Ort den Umkreis (Radius aus
  `app.charging.radius_km`) um den Ortsmittelpunkt. Alte ortsbezogene Stationen bleiben als Fallback, falls
  die nationale Tabelle leer ist.
- **Standardort-Bundesland:** Der Standardort erhält sein Bundesland aus `app.city.state`; bestehende
  Standardort-Zeilen ohne Bundesland werden beim nächsten Zugriff ergänzt. So verwendet `/ueber` dasselbe
  Bundesland wie der Feiertagskalender der Lastprofile.
- **Standardort bleibt detailliert:** Für Schwabmünchen (AGS 09772200) lädt der Workflow zusätzlich weiter
  die gefilterte Anlagenliste (`app:mastr:extract` + `POST /api/internal/source/mastr/sync`) für kommunale
  Anlagen, Anlagenänderungen und die Detailseiten. Orte mit eigenen Einheiten-Zeilen nutzen immer die
  Einheiten-Tabellen, alle anderen die Aggregate.
- **Gebietsaggregate lazily:** `RegionAggregateProvider` summiert die `place_aggregate`-Zeilen der
   Mitglieds-PLZ bei Bedarf (inkl. Ausrichtungs-Buckets, Zubau, Nutzungsbereiche, Balkonkraftwerke; bei
   Städten/Bezirken die 250 größten sichtbaren Einzelanlagen) und cached das Ergebnis in
   `region_aggregate`. Ein neuer MaStR-Aggregat-Import leert die Tabelle, sodass keine veralteten Werte
   bleiben. Ladesäulen werden für Gebiete über `postal_code` gefiltert (SQL-Aggregat für Kennzahlen;
   Karte/Liste bis 8.000 Stationen – deckt alle Städte inkl. Berlin ab; darüber Hinweis auf
   Bundesland/Stadt/Kreis/PLZ; Karte per Leaflet-`preferCanvas`, räumliche Clusterung im 60-px-Raster,
   die beim Hineinzoomen aufgeht und ab Zoomstufe 18 alle Punkte einzeln zeigt (Punkte mit identischen
   Koordinaten werden beim Maximalzoom um ihre Position aufgefächert, damit alle anklickbar bleiben);
   Klick auf einen Cluster zoomt auf dessen Ausdehnung; Liste mit 50 Stationen pro Seite und
   Seitensprung per Marker-Klick),
   Live-Schätzung/Wetter nutzen den
   Gebietsmittelpunkt (für Deutschland eine Näherung; Kennzahlen sind exakt aus den PLZ-Aggregaten).
   Die Berliner Bezirksdaten stehen mit CC BY 3.0 DE in `/api/meta`, Footer und Datenschutzerklärung.
   Ein neuer MaStR-Aggregat-Import löscht die daraus materialisierten Orientierungs-Buckets sowie
   Generations- und Tageswerte von Aggregat-Orten ohne eigene PV-Einheiten; beim nächsten Besuch werden sie
   aus dem neuen Snapshot neu aufgebaut. Standardort und Orte mit eigenen MaStR-Einheiten bleiben unberührt.
- **Lazy Refresh pro Ort:** Beim ersten Besuch eines Aggregat-Orts materialisiert `PlaceRefresher` die
  Ausrichtungs-Buckets aus dem Aggregat und holt zunächst nur Einstrahlungsprognose und Wetterprognose,
  damit der erste Seitenaufruf nicht an Satellitenkorrektur, Strompreisen/Ampel, Marktwert, Tageswerten
  und Wetterarchiv blockiert. Nach Ablauf der 10-Minuten-Frische holt der nächste Besuch die vollständigen
  Zusatzdaten nach (Fehler-Karenz 2 Minuten, Lock-Datei gegen parallele Requests). Solange Netz-/Preisdaten
  noch fehlen, zeigt die Karte „Beste Zeit für Strom“ einen Pending-Hinweis statt einer falschen
  „keine Empfehlung“-Meldung; direkte Gebiets-Deep-Links zeigen bis zur Auflösung einen Ladezustand statt
  kurz den Standardort. Der 15-Minuten-Cron
  aktualisiert weiterhin nur den Standardort und Orte mit eigenen Einheiten; Aggregat-Orte nimmt er nur
  dann mit, wenn ihr letzter Einstrahlungs- oder Wetterlauf Zusatzdaten als zurückgestellt markiert hat,
  damit die Cron-Laufzeit auf Shared Hosting begrenzt bleibt.
- **Daten ohne Ortsbezug:** Der Jahresrückblick bleibt Schwabmünchen-spezifisch. Der E-Auto-Anteil wird
  für PLZ, Städte und Berliner Bezirke dynamisch gelöst: `KbaEvShareClient::resolve()` fragt die
  KBA-Gemeindepolygone mit dem Ortsmittelpunkt ab, speichert die AGS am Ort und lädt die KBA-Reihen lazy
  (maximal alle `app.ev_share.max_age_days` Tage) in `ev_share`; die konfigurierten Gemeinden bleiben für
  den Standardort und den monatlichen Cron erhalten. Bundesländer und Deutschland werden nicht aggregiert
  dargestellt.
  Die bundesweite Verbrauchsauflösung ist gestaffelt (`ConsumptionResolver`): Quellen werden als
  `ConsumptionSource` mit `ConsumptionSourceDescriptor` registriert und über die `ConsumptionSourceRegistry`
  nach Priorität und deklarativer `PlaceScope`-Zuordnung gefiltert. Provider enthalten keine Städte-`if`s;
  Quelle, Cache-Präfix, TTL, Priorität und Metadaten stehen im Descriptor, die Ortszuordnung in
  `app.consumption.scopes.*` (`state_codes`, `states`, `names`, `keys`, `key_prefixes`, `kinds`, `ags`). Die
  Scope-Konfiguration wird beim Erzeugen strikt validiert; unbekannte Felder oder leere Kriterien brechen ab.
  Regionen werden über `PlaceKey` und Bundesland-Codes (`PlaceState`) statt primär über Anzeigenamen
  unterschieden; Namen bleiben nur als Fallback. Alle gecachten Quellen nutzen den gemeinsamen
  `ConsumptionCacheLoader` für TTL, Locking, Fetch und Stale-Fallback. Resolver, `/api/meta`,
  `/status`, `app:consumption:warm` und `/api/internal/cron/consumption` arbeiten mit der Registry.
  Der öffentliche Quellen-/Lizenzkatalog liegt in `SourceCatalog` und speist `/api/meta` und `/ueber`.
  Die Stale-Daten-Benachrichtigung läuft im Cron (`StaleDataMonitor`) statt als Seiteneffekt von
  `GET /api/summary`. Das Frontend cached nicht pollende API-Antworten für 30 Sekunden in `useApi`. Neue Quellen
  brauchen nur Parser/Adapter, Descriptor und Scope-Eintrag. Die Schnellwahl im Ortswechsler kommt aus
  `app.place.quick_picks` über `/api/places/quick-picks` und das Server-Template. Vorrang: Standardort
  (`app.consumption.*`), expliziter Wert in `app.scenario.consumption_mwh`, getaggte Quellen nach
  Descriptor-Priorität, zuletzt die Einwohner-Schätzung; Berliner WFS „Energieverbrauch –
  Strom“ (Bezirke/PLZ/Stadt, Datenlizenz Deutschland Zero 2.0); Frankfurt Open Data „Stromverbrauch“
  (Stadt, dl-de/by-2.0); Open Data Stuttgart „Energie- und Wasserverbrauch“ (Stadt, CC BY 4.0; nur
  Gesamtverbrauch, Sektoraufteilung für das Lastprofil transparent mit 30/65/5 % geschätzt);
  Statistikamt Nord Energiebilanz Hamburg (Stadtstaat, XLSX); Open Data Würzburg / Mainfranken Netze
  (22 Orte im Netzgebiet, aggregierte Netzdaten nach Sektor und kommunal/nicht kommunal, CC BY 4.0);
  Energieatlas Rheinland-Pfalz (Kreise, Städte und Gemeinden, CSV-Export je 10-stelligem Gebietsschlüssel;
  Status „real“ = amtlich, „berechnet“ = Modellwert); UBA KomET (freiwillige kommunale Energie- und
  THG-Bilanzen, Strom + Heizstrom, maximal 7 Tage gecacht); zuletzt eine Schätzung aus
  Destatis-Einwohnerzahlen (GV-ISys, gebündelt in `resources/consumption/population.json`) × 5.000 kWh je
  Einwohner und Jahr, aufgeteilt 30/65/5 % Haushalte/Gewerbe/Kommune. Die Schätzung ist überall als solche
  gekennzeichnet; echte Quellen haben Vorrang. Quelle, Qualität, Datenjahr, Lizenz und Methode stehen in
  `/api/meta` und `/ueber`, die aktuelle Quelle im Footer. Bayern und NRW haben keine landesweite
  maschinenlesbare Open-Data-Schnittstelle auf Gemeindebene (NRW berechnet den Nettostromverbrauch zudem
  nur aus Landesverbrauch × Einwohnerzahl); für den Mainfranken-Netze-Raum gibt es den Würzburger
  Netzbetreiber-Datensatz. Weitere Quellen können als `ConsumptionSource` mit Tag `app.consumption.source`
  ergänzt werden.
  Alle gecachten Quellen werden lazy in `var/consumption/*.json` gespeichert; `app:consumption:warm` bzw.
  `GET /api/internal/cron/consumption` wärmt alle `RefreshableConsumptionSource`-Quellen über die Registry vor.
  `/api/meta` liefert für diese Quellen den Cache-Zeitpunkt `fetchedAt` und `cacheStale` gemäß der
  jeweiligen `max_age_days`-Grenze; `/status` zeigt beides neben Qualität und Datenstand an. Die
  Einwohner-Schätzung markiert ihre 30/65/5-Aufteilung ebenfalls als geschätzt.
  Nicht separat ausgewiesene Verbrauchssektoren (z. B. Kommune in Hamburg, Frankfurt und Berlin) stehen als
  `unreportedSectors` in `/api/meta` und werden unter `/ueber` als „nicht ausgewiesen“ statt als `0 MWh`
  angezeigt; geschätzte Sektoraufteilungen (Stuttgart, Standardort, Einwohner-Schätzung) stehen als
   `estimatedSectors` mit Hinweis auf die Schätzung. Die Tageswerte und Green-Minuten je Ort nutzen das
   ortsbezogene Verbrauchsprofil (`kwFor`) und nicht das Profil des Standardorts. Die Lastprofile verwenden den
   Feiertagskalender des jeweiligen Bundeslands (`HolidayCalendar`); für Orte ohne Bundesland gelten nur
   bundesweite Feiertage.
  Mariä Himmelfahrt ist in Bayern nur in katholisch geprägten Gemeinden ein Feiertag und wird deshalb
  nur für die in `app.holidays.assumption_places` konfigurierten Gemeinde-AGS/PLZ (Standardort
  `09772200`) berücksichtigt; in Saarland gilt er landesweit. Der Berliner Weltfrauentag gilt erst ab
  2019, der in Mecklenburg-Vorpommern ab 2023 als Feiertag.
  Der Jahresrückblick bleibt ausschließlich für den Standardort verfügbar und erklärt das auf anderen
  Orten. Die Statusseite zeigt zusätzlich die aktuell aufgelöste Verbrauchsquelle; unbekannte Pfade liefern
  die React-404-Seite mit HTTP 404 statt einer Symfony-Fehlerseite.
  Das Gedankenspiel ist ortsbezogen verfügbar: Für weitere Orte baut `PlaceReferenceYear` das
  Referenzjahr (PV-Profil aus den Ausrichtungs-Buckets und Open-Meteo-Archiv, Verbrauchsform auf
  1.000 MWh normiert, mit dem ortsbezogenen Verbrauchsprofil) beim ersten Aufruf und cached es in
  `var/scenario/`. Der Cache trägt einen Fingerprint aus Koordinaten, Buckets und Verbrauchsquelle und wird
  bei Änderungen (z. B. neuem MaStR-Aggregat-Import) automatisch neu gebaut. Fehlt eine lokale
  Verbrauchsquelle, nutzt das Gedankenspiel die Verbrauchsform des Standardorts als Näherung und weist im
  Regler darauf hin. Echte Jahresverbräuche können in `app.scenario.consumption_mwh` (Schlüssel: PLZ oder
  Gebietsschlüssel) überschrieben werden; ohne Quelle gibt der Nutzer den Jahresverbrauch in GWh im
  Regler ein.
- **API-Vertrag und Konfiguration:** Der öffentliche und interne `/api`-Vertrag liegt zentral in
  `src/Api/Contract/ApiContract.php` als Schema-Definitionskatalog. `bin/console app:api:contract`
  erzeugt daraus `docs/openapi.json` und `frontend/src/api/generated.ts` (die handgepflegte
  `frontend/src/api/types.ts` exportiert nur noch die generierten Typen); `--check` läuft in
  `make precommit`, `make check` und der CI. `ApiContractTest` validiert echte Provider-Antworten
  gegen dieselben Schemas; zusätzlich prüft `ContractResponseSubscriber` in dev/test jede JSON-Antwort
  gegen den passenden Response-Schema und schlägt bei Drift sofort fehl. Die frühere Sammelkonfiguration
  `config/packages/singoldstrom.yaml` ist nach Domänen aufgeteilt in `place.yaml`, `mastr.yaml`,
  `estimation.yaml`, `consumption.yaml`, `infrastructure.yaml` sowie Test-Overrides in
  `config/packages/test/singoldstrom.yaml`; `AppConfigPass` validiert Typen, Wertebereiche und
  strukturierte Listen/Scopes beim Container-Compile. `Place` speichert Region-Schlüssel und
  Bundesland-Code getrennt (`region_key`, `state_code`). Cron-Endpunkte delegieren an `App\Cron\*`-Jobs;
  die Verbrauchsauflösung liefert `ConsumptionResolution` mit `available|missing|failed`. Das Frontend
  nutzt einen gemeinsamen Query-Client mit In-Flight-Deduplizierung und einem Polling-Timer je URL;
  Footer-Quellen kommen aus dem zentralen `/api/meta`-Katalog; bei Ladefehlern gibt es keinen zweiten
  statischen Quellenkatalog im Frontend. Die Quelleneinträge tragen `importKey`, `inFooter`, `modified`,
  `dataStatusLabel` und `dataStatusFormat`; auch `/ueber`, `/daten` und der Datenstand im Footer beziehen
  Zuordnungen, Quellen und Lizenzen aus `/api/meta`. Quellen-Deskriptoren bündeln Attribution und
  Katalog-Metadaten in `SourceAttribution` und `SourceCatalogMeta`.
- **Response-DTOs und Ladesäulen-Cluster:** `bin/console app:api:contract` erzeugt zusätzlich pro
  Objekt-Schema eine PHP-DTO-Klasse unter `src/Api/Dto`. Die antwortbildenden Provider-Methoden geben
  diese DTOs direkt aus; Controller liefern sie ohne erneute Array-Konvertierung. `AbstractDto`
  implementiert `ArrayAccess`, damit interne Konsumenten wie `DataExport` und Kalender weiter
  funktionieren. Für sehr große Ladesäulen-Gebiete liefert `/api/charging-stations` serverseitige
  Cluster. Mit `bbox` und `zoom` fordert die Karte beim Verschieben/Zoomen den sichtbaren Ausschnitt
  neu an; kleine Ausschnitte liefern wieder einzelne Standorte, große bleiben geclustert.
- **Quellen-Registry und Sync-Lifecycle:** Globale Datenquellen implementieren `App\Source\DataSource`
  und werden über `#[AutoconfigureTag('app.data.source')]` von `App\Source\SourceRegistry` gesammelt.
  Der Descriptor enthält Metadaten, Katalog-/Status-Aliase, `ImportType`, Frischeregeln, räumliche/
  Liefer-/Kadenz-Capabilities (`SourceCapabilities`) und Health-Policies; `SourceCatalog`,
  `MetaProvider`, `SourceStatus`, `ImportStatusResolver` und `DataHealth` lesen daraus. Push- und
  Pull-Syncs laufen über `SourceSyncHandler` (`app.source.sync`), den generischen Command
  `app:source:sync` und `/api/internal/source/{key}/sync`; die GitHub-Workflows rufen den generischen
  Endpoint auf. `ImportRun` speichert offene String-Keys plus optionale Sync-Metadaten (`sync_cursor`,
  `sync_etag`, `sync_checksum`, `data_until`). Verbrauchsquellen behalten ihre feinere
  `ConsumptionSourceRegistry`, werden aber über denselben `ConsumptionSyncHandler` in den Sync-Lifecycle
  eingebunden.
- **Expliziter Refresh statt Read-Path-Nebenwirkung:** `PlaceRequest` löst nur noch Orts-/Gebietsauflösung
  aus. Die Vorbereitung eines Aggregatorts läuft über `POST /api/places/{plz}/refresh` bzw.
  `POST /api/areas/{key}/refresh`; das Frontend wartet auf diesen Aufruf, bevor es die Dashboard-Endpunkte
  lädt. Tests rufen `PlaceRefresher` in ihrem Fixture-Setup explizit auf.
- **Berechnungsgrenzen:** Die antwortbildenden Provider-Methoden und die intern genutzten Helfer
  `BuildoutProvider::years` sowie `ChargingProvider::summary` liefern generierte DTOs. Nur interne
  Map-Helfer wie `ChargingProvider::byYear` behalten typisierte Array-Shapes.
- **Gebiete statt nur PLZ:** `resources/plz/regions.json` wird aus GeoNames (Bundesländer, Kreis-
   Schlüssel/-Namen, kreisfreie Städte) und den Berliner Bezirks-/PLZ-Grenzen von Berlin Open Data
   erzeugt: Deutschland (`de`), Bundesländer, Kreise/kreisfreie Städte und die zwölf Berliner Bezirke.
   Gebiete werden wie Orte in `place` abgelegt (`kind` statt nur PLZ, `postalCodes` = PLZ-Menge) und über
   `?area=` bzw. `GET /api/areas/{key}` angesprochen; `/api/places/search` liefert Gebiete mit Art-Badge
   vor den PLZ-Treffern (`Berlin` → Stadt + zwölf Bezirke, `Deutschland` → Land). PLZ-Plätze bleiben in
   `/api/places` und im internen Workflow unverändert.
- **Bundesweite Aggregate statt Import je Ort:** Das MaStR gibt es nur als mehrere GB großen Gesamtexport.
