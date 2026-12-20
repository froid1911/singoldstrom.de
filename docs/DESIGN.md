# Singoldstrom – Design

Referenz-Entwurf: https://claude.ai/artifact/TqMYX26Dc2648xqXcpntz9 (Design-Canvas „Singoldstrom Layout“,
Artboards „Dashboard – hell“ und „Dashboard – dunkel“).
Diese Datei ist die verbindliche Grundlage für das Tailwind-Theme und die React-Komponenten.

## Charakter
Farbwelt der Stadt Schwabmünchen (schwabmuenchen.de): Königsblau als tragende Farbe, Petrol und Hellgrün
aus dem Stadtlogo als Akzente. Seriös wie ein Stadtwerk-Dashboard, mit einer dunkelblauen Kopfzone und der
großen Live-Zahl. Hellgrün `#ABC950` ist das einzige laute Element und steht immer für „Sonne / jetzt /
grün laden / schnell“. Keine Verläufe als Flächenfüller (außer der Fläche unter der Tageskurve), keine Emojis.

**Wichtig:** Kein Stadtwappen, kein Stadtlogo. Im Footer steht immer „Ein privates Projekt aus
Schwabmünchen – kein offizielles Angebot der Stadt Schwabmünchen.“ Die Farben anzulehnen ist in Ordnung,
der Eindruck einer offiziellen Seite nicht.

## Stadtfarben (Quelle: schwabmuenchen.de)
| Name           | Wert      |
|----------------|-----------|
| Königsblau     | `#273C82` (Primärfarbe der Stadtseite) |
| Blau dunkel    | `#004D8A` |
| Blau           | `#0A69CE` |
| Petrol         | `#007976` (auch im Logo) |
| Hellgrün       | `#ABC950` (Logo-Akzent) |

## Theme-Tokens (Tailwind v4 `@theme` + CSS-Variablen, Umschaltung per `data-theme` auf `<html>`)

| Token            | Hell      | Dunkel    | Verwendung |
|------------------|-----------|-----------|------------|
| `page`           | `#F4F6FA` | `#0B1330` | Seitenhintergrund |
| `surface`        | `#FFFFFF` | `#131E45` | Karten |
| `card-line`      | transparent | `#22305E` | Kartenrand (dunkel statt Schatten) |
| `line`           | `#DCE1EC` | `#2A3A70` | Rahmen, Trennlinien, Outline-Buttons |
| `track`          | `#E9EDF5` | `#1C2854` | Fortschritts-Hintergrund, Hinweis-Pill |
| `text`           | `#121A33` | `#E8ECF7` | Haupttext |
| `muted`          | `#4A5570` | `#A9B3CF` | Sekundärtext (AA-konform) |
| `hero`           | `#1B2A5E` | `#070E26` | Header, Hero, Footer |
| `hero-card`      | `#26387A` | `#131E45` | Kacheln im Hero |
| `hero-chart`     | `#22336F` | `#101A3D` | Chart-Karte im Hero |
| `hero-line`      | `#3A4D92` | `#24336A` | Gitterlinien, Rahmen im Hero |
| `hero-muted`     | `#C2CBE6` | `#A9B3CF` | Sekundärtext im Hero/Footer |
| `sun`            | `#ABC950` | `#ABC950` | Live-Punkt, Heute-Kurve, laufendes Jahr, Schnellladen. **Nie als Text auf hellem Grund** |
| `bar`            | `#273C82` | `#5B7BD8` | Balken Zubau |
| `teal`           | `#007976` | `#3FB3AE` | Fortschrittsbalken Ortsteile |
| `delta`          | `#007976` | `#5CC7C2` | Zubau-Texte unter KPIs |
| `normal`         | `#0A69CE` | `#4C9BEF` | Normalladen (Karte) |
| `normal-soft`    | `#DCEAFB` | `#1B3263` | Badge Normalladen |
| `fast-soft`      | `#E4EFBF` | `#2F3D1E` | Badge Schnellladen |
| `hint`           | `#EEF4D9` | `#1E2A1C` | Hinweisband „grün laden“ |
| `hint-icon`      | `#4F6B12` | `#ABC950` | Icon im Hinweisband |
| `hint-text`      | `#3C4A2A` | `#CBD6B4` | Text im Hinweisband |
| `score-1` … `score-5` | `#D7E6E5` `#B0CECC` `#86B4B1` `#569895` `#007976` | `#1A3758` `#22506A` `#2A6C7E` `#348D94` `#3FB3AE` | Stundenband „Beste Zeit für Strom“: `teal` in OKLab zur Fläche gemischt (18/36/55/76/100 %), Helligkeit gleichmäßig gestuft; nie als Textfarbe |
| `signal-green`, `signal-yellow`, `signal-red` | `#5E8A1A` `#B07D00` `#C93A32` | `#ABC950` `#F2C14E` `#F0716A` | Stromampel (Energy-Charts) in „Beste Zeit für Strom“; mindestens 3:1 gegen `surface` und `track`; Netzengpass in `signal-red`; nie ohne Text daneben |
| `btn`            | `#273C82` | `#ABC950` | Primärbutton, aktiver Filter |
| `btn-text`       | `#FFFFFF` | `#0B1330` | Text darauf |
| `map-bg` / `map-road` / `map-river` | `#E6EAF2` / `#FFFFFF` / `#9FD0CE` | `#141F48` / `#22326A` / `#1C5560` | Kartenstil (Vektorkacheln bzw. Leaflet-Theme) |

Kartenschatten hell: `0 1px 2px rgba(18,26,51,.06), 0 8px 24px rgba(18,26,51,.07)`; dunkel: kein Schatten, dafür `card-line`.

### Dark/Light-Mode
- Standard folgt `prefers-color-scheme`. Ein Umschalter im Header (Mond/Sonne, 44 × 44 px, `aria-label`
  „Dunklen Modus einschalten“ bzw. „Hellen Modus einschalten“) überschreibt das.
- Die Wahl wird in `localStorage` gespeichert. Das ist technisch notwendig, kein Tracking, braucht keinen Consent.
- Kein Aufblitzen beim Laden: Ein kleines Inline-Script im `<head>` der Twig-Shell setzt `data-theme`, bevor React startet.
- Charts und die Karte lesen ihre Farben aus den CSS-Variablen, damit sie beim Umschalten mitwechseln.

## Typografie
- Überschriften und Zahlen: **Prompt** 500/600/700 (wie die Stadtseite)
- Fließtext und UI: **Nunito Sans** 400/600/700, Basis 16 px, Zeilenhöhe 1.5
- Alle Zahlen `font-variant-numeric: tabular-nums`
- Fonts selbst hosten (`@fontsource/prompt`, `@fontsource/nunito-sans`). Keine Requests an Google Fonts (Datenschutz)
- Skala: Hero-Wert 108 px (mobil 72 px) · KPI 32 px · H2 22 px · Body 16 px · Labels 13–14 px · Achsen 12 px
- Zahlenformat deutsch: `3.412 kW`, `38,6 MWp` (`Intl.NumberFormat('de-DE')`)

## Form und Raum
- Container `max-width: 1280px`, Seitenrand 32 px (mobil 16 px), mindestens so breit wie die Safe Area (`env(safe-area-inset-*)`, installierte App)
- Radien: Karten 20–24 px, innere Kacheln 14 px, Pills und Buttons voll rund
- Abstände im 4er-Raster; zwischen Sektionen 32 px, in Karten 28 px Innenabstand (unter 640 px: 20 px)
- Mobil (ab 320 px) scrollt nichts quer: Einspaltige Grids mit `grid-cols-[minmax(0,1fr)]`, breite Tabellen in `overflow-x-auto`, Umschalter-Pills mobil über die volle Breite. `html, body` haben `overflow-x: clip` nur als Netz.
- Die KPI-Reihe überlappt die dunkle Kopfzone um 40 px (negativer Margin). Das ist das prägende Detail.
- Logo: Sonne (Hellgrün) über zwei Wellen (Petrol `#3FB3AE`) plus Wortmarke „Singoldstrom“ in Prompt 600

## Seitenaufbau (Startseite)
1. **Header** (`hero`): Logo, Pill-Navigation, Ortswechsler (Gebiet/Ort/PLZ), Theme-Umschalter; bei gewähltem
   Fremdort darunter das Kontextband „Du siehst Daten für …“ mit Rückweg
2. **Hero** (`hero`): Live-Indikator (pulsierender Punkt, respektiert `prefers-reduced-motion`), „Schwabmünchen erzeugt gerade“, große kW-Zahl, Erklärsatz, drei Kacheln (heute bisher / Prognose / gestern); rechts die Tageskurve (Fläche heute, Prognose gestrichelt, Linie gestern, Marker „jetzt“)
2a. **Ortseinstieg** (nur Standardort): Karte „Für deinen Ort“ mit Ort-/Bezirk-/PLZ-Suche und „Meinen Standort verwenden“
3. **KPI-Reihe**: installierte Leistung, Anlagen, Speicher, Ladepunkte, jeweils mit dem Zubau im laufenden Jahr
4. **Hinweisband „grün laden“** mit CTA zu den Ladesäulen (nur sichtbar, wenn die Schätzung über einem Schwellwert liegt)
4b. **Beste Zeit für Strom**: Karte mit „Heute“ und „Morgen“, je das empfohlene Fenster als Text und ein Stundenband (Stufen `score-1` bis `score-5`, darunter ein Balken in `text` unter den Fensterstunden, vergangene Stunden abgeschwächt, Stunden ohne Daten schraffiert in `track`), Stundenwerte als Tabelle zum Aufklappen; für heute zusätzlich die Stromampel: Status-Zeile „Stromampel jetzt: …“ in der Textzeile, darunter ein Band aus Viertelstunden in `signal`-Farben und eine Spalte „Ampel“ in der Tabelle
4c. **Sonnenstrom am Strommarkt**: Karte mit „Marktwert heute bisher“ und „Negative Preise heute“ als große Zahlen, darunter Balken pro Tag im laufenden Monat (`bar`, heute `sun`, unvollständige Tage schraffiert in `bar`), ab zwei Monaten Daten Umschalter „Monat | Jahr“; Erklärtext zu negativen Preisen zum Aufklappen, Hinweis „Schätzung, nicht die Vergütung der Betreiber“
5. **PV-Zubau pro Jahr** (Balken `bar`, laufendes Jahr `sun`) neben **Ortsteilen** (Fortschrittsbalken `teal`)
7. **Footer** (`hero`): Quellenangaben, Datenstand, Hinweis „privates Projekt“, Über / Impressum / Datenschutz

## Ortswechsler (Gebiet/Ort/PLZ)
- Der Header zeigt neben dem Theme-Umschalter eine Pille mit Pin, kurzem Ortsnamen und Chevron
  („Schwabmünchen“, „Berlin“ bzw. „Berlin-Lichtenberg“). Ein Klick öffnet das Panel „Ort wechseln“ (mobil
  als Bottom-Sheet aus der unteren Kante, ab `sm` als Dropdown rechts unter der Pille). Klick daneben und
  Escape schließen; der Fokus kehrt zum Trigger zurück, ein `aria-live`-Bereich meldet den Ortswechsel.
- Im Panel steht die Combobox „Ort, Bezirk oder PLZ“ (Platzhalter „Ort, Bezirk oder PLZ eingeben“): ab
  zwei Zeichen liefert `/api/places/search` Vorschläge (Umlaute tolerant, Ranking nach Trefferart):
  - Gebiete mit passendem Namen, links mit Art-Badge: „Land“ (Deutschland), „Bundesland“, „Stadt“
    (z. B. Berlin, München, Hamburg), „Bezirk“ (Berliner Bezirke wie Berlin-Lichtenberg) und
    „Kreis/Stadt“ (Landkreise und kreisfreie Städte). „Berlin“ liefert zuerst ganz Berlin, darunter alle
    zwölf Bezirke, danach PLZ-Einträge; „Deutschland“ liefert das ganze Land.
  - PLZ-Treffer mit PLZ, Ort und Bundesland (bekannte Orte mit eigenem Label wie Berlin-Lichtenberg).
  Auswahl per Klick oder Pfeiltasten/Enter; eine vollständige 5-stellige PLZ wird auch direkt mit Enter
  übernommen. Darunter: „Zuletzt“ (bis zu drei zuletzt gewählte Orte/Gebiete aus dem `localStorage`,
  Gebiete mit Art-Badge), „Standardort (Schwabmünchen)“ zum Zurücksetzen, „Schnellwahl“ mit Deutschland
  und acht großen Städten sowie „Meinen Standort verwenden“ (Browser-Standortabfrage nur nach Klick,
  serverseitig auf die nächste PLZ abgebildet).
- Die Auflösung nutzt die gebündelten Verzeichnisse (GeoNames, CC BY 4.0; Bezirke von Berlin Open Data,
  CC BY 3.0 DE): PLZ über `GET /api/places/{plz}` (Nominatim nur für fehlende PLZ), Gebiete über
  `GET /api/areas/{key}`. Die Auswahl steht danach in der URL (`?plz=10317` bzw. `?area=stadt-berlin`)
  und im `localStorage`, damit Links und der nächste Besuch denselben Ort zeigen.
- Auf der Startseite steht im Hero, solange der Standardort aktiv ist, eine Karte „Für deinen Ort“ mit
  derselben Suche. Bei jedem anderen Ort zeigt eine schmale Leiste unter dem Header „Du siehst Daten für
  … (PLZ … | ganze Stadt | Bezirk | Bundesland)“ mit „Zurück zu Schwabmünchen“; bei Deutschland steht der
  Name ohne Zusatz. Der Hero-Einstieg entfällt dann.
- Alle Seiten folgen dem Ort: Überschriften und Einordnungstexte nennen seinen Namen, die API-Aufrufe
  hängen `?plz=` bzw. `?area=` an. Gibt es für einen Ort noch keine Anlagendaten, zeigt das Dashboard
  einen Hinweisbanner; der Jahresrückblick entfällt ohne eigene Datenbasis. Der E-Auto-Anteil wird für
  PLZ, Städte und Berliner Bezirke dynamisch über die KBA-Gemeindepolygone aufgelöst und beim ersten
  Aufruf lazy geladen (Bundesländer/Deutschland bleiben ohne). Der Stromverbrauch kommt, in dieser
  Reihenfolge, aus dem lokalen Energienutzungsplan (Schwabmünchen), einem expliziten Konfigurationswert,
  dem Berliner Umweltatlas-WFS, Open Data Frankfurt, Open Data Stuttgart, der Hamburger Energiebilanz,
  dem Würzburger Mainfranken-Netze-Datensatz, dem Energieatlas Rheinland-Pfalz, der UBA-KomET-Bilanz
  oder – bundesweit als Fallback – aus Einwohnerzahl (Destatis GV-ISys) × dokumentiertem Pro-Kopf-Benchmark.
  Jede Quelle trägt eine sichtbare Kennzeichnung
  (`Lokale Angabe`, `Amtliche Daten`, `Kommunale Bilanz`, `Schätzung`) in Karte, `/ueber`, Footer und
  `/api/meta`; der Stand wird lazy in `var/consumption/` gecacht.
  Das Gedankenspiel steht allen Orten offen, baut sein Referenzjahr beim ersten Aufruf und cached es in
  `var/scenario/`. Fehlt ein Jahresverbrauch, fragt der Regler danach (GWh) und berechnet Deckung und
  Bilanz erst dann. Die Ladesäulenseite zeigt bei Gebieten bis 8.000 Standorten (alle Städte inkl. Berlin)
  Karte und Liste: Die Marker zeichnet Leaflet auf einem Canvas (`preferCanvas`), räumlich nahe Marker
  werden auf niedrigen Zoomstufen als Kreise mit Anzahl gebündelt (Cluster, 60-px-Raster) und lösen
  sich beim Hineinzoomen auf; ab Zoomstufe 18 stehen alle Punkte einzeln, Punkte mit identischen
  Koordinaten werden dabei um ihre Position herum aufgefächert. Ein Klick auf einen Cluster
  zoomt auf seine Ausdehnung, die Liste paginiert 50 Stationen pro Seite („Zurück“/„Weiter“,
  „Seite X von Y“), und ein Klick auf einen Marker springt zur passenden Listenseite. Oberhalb von
  8.000 Standorten (große Bundesländer, Deutschland) ersetzt ein Hinweis auf
  Bundesland/Stadt/Kreis/PLZ Karte und Liste, die Kennzahlen bleiben. Die Anlagenkarte nutzt dieselbe
  Clusterung für Anlagen und Ladesäulen (Canvas) und zeigt Einzelanlagen nur für Städte/Bezirke
  (maximal 250 größte), sonst die Summe. Die Karte zoomt bei Gebieten weiter heraus als bei PLZ-Orten.

## Seitenaufbau (Ladesäulen, `/ladesaeulen`)
1. **Kopfzone** (`hero`): „Ladesäulen in Schwabmünchen“ und ein Satz zu Umkreis und Quelle
2. **KPI-Reihe** (überlappt die Kopfzone wie auf der Startseite): Standorte, Ladepunkte, Schnellladepunkte mit Anteil
3. **Karte und Liste**: Filter-Pills (Alle / Normal / Schnell), Karte links, Liste rechts (Desktop 36rem hoch), mobil untereinander
4. **Hinweis „Grün laden“** (`hint`) mit Link auf „Beste Zeit für Strom“ (`/#beste-zeit`)

Responsiv: Alle Zeilen sind `flex-wrap` bzw. `grid auto-fit`. Unter etwa 900 px stapelt sich alles einspaltig,
die Karte steht vor der Liste, die Navigation bricht um.

## Barrierefreiheit
- Kontraste WCAG AA in beiden Modi, Hellgrün nie als Textfarbe auf Weiß
- Jedes Chart bekommt `role="img"` und ein `aria-label` mit der Kernaussage, zusätzlich eine visuell versteckte Tabelle
- Farbe ist nie das einzige Merkmal: Schnell und Normal sind auch am kW-Badge unterscheidbar
- Fokus-Ring sichtbar (`outline: 2px solid` in `normal`, Offset 2 px), Touch-Ziele ≥ 44 px
