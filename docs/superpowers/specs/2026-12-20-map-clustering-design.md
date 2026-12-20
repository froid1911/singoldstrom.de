# Karten-Clustering für Ladesäulen und Anlagen – Entwurf

Stand: 20.12.2026. Gehört zur Kartenverbesserung nach der Gebietsauswahl (`docs/PLAN.md` §5.4).

## Ziel

Die Ladesäulenkarte (bis 8.000 Stationen) und die Anlagenkarte (250 Einzelanlagen plus Ladesäulen)
sollen auf kleinen Zoomstufen nicht mehr als Punktwolke erscheinen. Marker werden zunummeriert,
und beim Hineinzoomen löst sich ein Cluster in kleinere Cluster bzw. einzelne Marker auf.

Erfolgskriterien:

- Auf niedrigen Zoomstufen werden räumlich nahe Marker als Kreis mit Anzahl dargestellt.
- Klick auf einen Cluster zoomt auf dessen Ausdehnung (bei identischen Koordinaten +2 Zoomstufen).
- Ab Zoomstufe 18 (Maximalzoom) werden alle Punkte einzeln dargestellt.
- Einzelmarker behalten Aussehen, Popup, Auswahl und Klickverhalten.
- Keine neue npm-Abhängigkeit, keine externen Skripte/Styles; Karte bleibt Canvas-basiert.

## Entscheidungen

| Frage | Entscheidung |
|-------|--------------|
| Algorithmus | Eigene deterministische Web-Mercator-Rasterclusterung (`frontend/src/lib/mapClusters.ts`), Zellgröße 60 px |
| Zoomabhängigkeit | Projektion der Koordinaten auf Welt-Pixel der aktuellen Zoomstufe; benachbarte Punkte in derselben Zelle bilden einen Cluster |
| Auflösen | Mit jeder Zoomstufe halbieren sich die Zellmaße in Metern; ab Zoom 18 werden alle Punkte einzeln gerendert (kein Cluster) |
| Cluster-Klick | `fitBounds` über die Mitglieder mit 48 px Rand; bei identischen Koordinaten `setView` mit +2 Zoomstufen (max. 18) |
| Darstellung | `CircleMarker` mit Radius nach Anzahl, dunkler Füllung (`--sg-hero-chart`), weißem Rand und permanentem `Tooltip` in der Mitte; Leaflet-Canvas-Renderer |
| Geltungsbereich | `StationMap` (Ladesäulen) und `PlantMap` (Anlagen + Ladesäulen); Einzelmarker unverändert |
| Mischkarte | Anlagen und Ladesäulen werden gemeinsam geclustert; Einzelmarker behalten ihre bisherigen Farben/Popups |
| Kein Paket | keine `leaflet.markercluster`-Abhängigkeit; die vorhandene Canvas-Karte bleibt leichtgewichtig und testbar |

## Umsetzung

- `mapClusters.ts`: `clusterPoints(points, zoom, cellPx = 60)`, `clusterRadius(count)`, Typen `GeoPoint`,
  `MapCluster<T>`. Ab `zoom >= 18` alle Punkte einzeln. Clusterzentrum = gemittelte Mercator-Projektion.
- `useMapZoom`: liefert aktuelle Zoomstufe und aktualisiert bei `zoomend`.
- `ClusterMarker`: gemeinsamer Kreis + Anzahl-Tooltip; Klick führt `zoomToCluster` aus.
- `StationMap`: Markerliste wird über `clusterPoints` gerendert; Einzelstationen wie bisher, Cluster davor.
- `PlantMap`: gemischte Punktliste (Anlagen + Stationen) wird geclustert; Einzelpunkte behalten
  `PlantDetails`/`StationDetails`-Popups; `preferCanvas` ergänzt.
- `app.css`: `.leaflet-tooltip.sg-cluster-label` ohne Leaflet-Hintergrund/Pfeil, weiße fette Schrift.

## Tests

- `mapClusters.test.ts`: leere Liste, Einzelpunkt, nahe Punkte auf niedriger Zoomstufe, Trennung beim
  Hineinzoomen, Maximalzoom 18 ohne Cluster, Radius wächst und kappt.
- `ChargingSection.test.tsx`: bestehende Marker-/Paginationstests bei Zoom 18; neuer Test bei Zoom 10:
  zwei identische Stationen bilden einen Cluster mit Tooltip „2“, Klick ruft `setView` mit +2 Zoom.
- `PlantMapPage.test.tsx`: bestehende Tests bei Zoom 18; neuer Test bei Zoom 8: alle Punkte ein Cluster,
  Klick ruft `fitBounds`; gemischte Einzelmarker bleiben bei Zoom 18 erhalten.
