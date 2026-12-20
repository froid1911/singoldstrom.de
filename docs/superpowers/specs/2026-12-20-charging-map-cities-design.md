# Ladesäulenkarte und -liste für ganze Städte (Berlin) – Entwurf

Stand: 20.12.2026. Gehört zur Gebietsauswahl (Deutschland, Städte, Bezirke, PLZ) aus `docs/PLAN.md` §5.4.

## Problem

Die Ladesäulenseite ersetzt Karte und Liste ab 1.200 Stationen im Gebiet durch einen Hinweis
(„zu viele für Karte und Liste“). Berlin hat 5.188 Stationen, Hamburg 3.622, Stuttgart 2.426,
München 1.738, Köln 1.499, Frankfurt 1.386. Damit fehlen Karte und Liste nicht nur bei
Deutschland, sondern bei jeder großen Stadt – genau dort, wo Nutzerinnen und Nutzer sie erwarten.

Erfolgskriterien:

- Berlin zeigt alle 5.188 Ladestandorte auf der Karte und in der Liste; die Kennzahlen bleiben korrekt.
- Die Karte bleibt bei mehreren Tausend Markern bedienbar (kein SVG-DOM mit 5.000 Kreisen).
- Die Liste rendert nie alle Stationen gleichzeitig ins DOM, bleibt aber vollständig erreichbar.
- Sehr große Gebiete (Bundesländer, Deutschland) zeigen weiterhin Kennzahlen und einen sinnvollen Hinweis,
  statt 23.000 bzw. 120.000 Features auszuliefern.

## Entscheidungen

| Frage | Entscheidung |
|-------|--------------|
| Feature-Limit Backend | von 1.200 auf **8.000** erhöhen (`ChargingProvider::MAX_FEATURES`). Deckt alle Städte inkl. Berlin (5.188) mit Puffer ab; NRW (23.186) und Deutschland (120.042) bleiben begrenzt |
| Payload Berlin | ~5.200 Features in einer Antwort (~2 MB JSON, gzip deutlich kleiner). Kein neuer Endpoint, keine Pagination-API – Karte braucht ohnehin alle Koordinaten |
| Kartenmarker | Leaflet `preferCanvas` in `StationMap`: alle Marker werden auf ein Canvas gezeichnet, kein SVG-Element je Station |
| Liste | Clientseitige Paginierung mit 50 Stationen pro Seite, „Zurück“/„Weiter“ und „Seite X von Y“; Filter springt auf Seite 1 zurück. Die Karte zeigt weiterhin alle gefilterten Stationen |
| Marker-Klick | Springt in der Liste auf die Seite der gewählten Station und markiert sie |
| Hinweis bei zu großen Gebieten | nur noch für Gebiete über 8.000 Stationen (Bundesländer/Deutschland); Text nennt Bundesland, Stadt, Kreis oder PLZ als Alternativen statt nur Bezirk/PLZ |
| Kein neues Frontend-Paket | keine Clustering-Bibliothek; Canvas + Listenpagination reichen für Städte bis 8.000 Stationen |

## Backend

- `ChargingProvider::MAX_FEATURES = 8000`.
- `featureCollection` für Gebiete: `truncated = stationCount > MAX_FEATURES`; bis 8.000 Features werden
  wie bisher (`findByPostalCodes`, größte Leistung zuerst) ausgeliefert, darüber `features: []` plus
  `summary`, `totalStations`, `truncated: true`.
- Keine Änderung an Antwortfeldern oder Summary-SQL.

## Frontend

- `StationMap`: `<MapContainer preferCanvas ...>`, Marker bleiben `CircleMarker` (Leaflet zeichnet sie
  über den Canvas-Renderer; Popups und Klick-Events funktionieren weiter).
- `ChargingSection`:
  - `PAGE_SIZE = 50`; Zustand `page` (0-basiert) neben `filter`/`selected`.
  - `visible` = alle gefilterten Stationen (für Karte und Zähler), `pageItems` = Ausschnitt für die Liste.
  - `selectStation(id)` setzt die Auswahl und springt auf die Seite der Station.
  - Filterwechsel setzt `page` auf 0.
  - Rechte Spalte wird ein Flex-Container mit scrollbarer Liste und darunter (nur bei `pageCount > 1`)
    einer `nav aria-label="Seitennavigation Ladestandorte"` mit „Zurück“, „Seite X von Y“ (live) und „Weiter“.
  - Hinweistext bei `truncated`: „Für {Ort} sind {N} Ladestandorte erfasst – zu viele für Karte und Liste.
    Wähle ein Bundesland, eine Stadt, einen Kreis oder eine PLZ …“.
- Bestehende Tests (3 Stationen ⇒ eine Seite) bleiben gültig; neue Tests decken 55 Stationen (zwei Seiten,
  Vor/Zurück, Karte bekommt alle 55 Marker) und den Truncation-Hinweis ab.

## Tests

- Backend `RegionApiTest`:
  - 1.200 Zusatzstationen (gesamt 1.204 > altem Limit, ≤ 8.000): `truncated: false`, alle 1.204 Features,
    `summary` unverändert korrekt.
  - 8.000 Zusatzstationen (gesamt 8.004 > 8.000): `truncated: true`, `features: []`, Summary korrekt.
- Frontend `ChargingSection.test.tsx`: Paginierung mit 55 Stationen, Karte erhält alle Marker,
  Zurück/Weiter-Grenzen; Truncation-Hinweis weiterhin getestet.
- Browser: Berlin 5.188 Stationen ⇒ Karte (Canvas) und Liste Seite 1 von 104, Weiter/Zurück; Kennzahlen
  5.188 / 7.976 / 1.458.
