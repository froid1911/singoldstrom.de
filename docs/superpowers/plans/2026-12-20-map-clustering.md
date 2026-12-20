# Karten-Clustering – Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Marker auf Ladesäulen- und Anlagenkarte clustern und beim Hineinzoomen auflösen.

**Architecture:** Eigene Web-Mercator-Rasterclusterung (60 px Zellen) in einer reinen Utility, Zoom-Tracking per React-Leaflet-Hook, gemeinsamer `ClusterMarker` mit Anzahl-Tooltip und Zoom auf die Clustermitglieder. Ab Zoom 18 werden alle Punkte einzeln gerendert.

**Tech Stack:** React 19, TypeScript strict, Leaflet 1.9 / React-Leaflet 5, Vitest, Testing Library; keine neuen Pakete.

**Spec:** `docs/superpowers/specs/2026-12-20-map-clustering-design.md`

## Global Constraints

- Keine neue npm-Abhängigkeit, keine externen Skripte/Styles, kein `any`.
- Bestehende Marker-Popups, Farben, Auswahl und Listenpagination bleiben unverändert.
- Coverage ≥ 80 % Backend und Frontend; `make check` muss grün sein.

---

### Task 1: Clustering-Kern und Bausteine

**Files:**
- Create: `frontend/src/lib/mapClusters.ts`
- Create: `frontend/src/components/map/useMapZoom.ts`
- Create: `frontend/src/components/map/zoomToCluster.ts`
- Create: `frontend/src/components/map/ClusterMarker.tsx`
- Test: `frontend/src/lib/mapClusters.test.ts`

**Steps:**

- [ ] `clusterPoints`, `clusterRadius`, Typen und Web-Mercator-Projektion implementieren; ab Zoom 18
      jeder Punkt einzeln, sonst 60-px-Raster, Zentrum als gemittelte Projektion.
- [ ] `useMapZoom` (Startwert `map.getZoom()`, `zoomend`-Listener mit Cleanup).
- [ ] `zoomToCluster` (`fitBounds` mit 48 px Rand; bei identischen Koordinaten `setView` +2 Zoomstufen).
- [ ] `ClusterMarker` (CircleMarker, weißer Rand, Farbe `colors.heroChart`, permanenter Tooltip mit `formatNumber`).
- [ ] `mapClusters.test.ts` für leere Liste, Einzelpunkt, Cluster niedrige Zoomstufe, Auflösen beim
      Reinzoomen, Zoom 18 ohne Cluster, Radiuswachstum/Kappung.
- [ ] `npx vitest run src/lib/mapClusters.test.ts`.

### Task 2: Karten integrieren

**Files:**
- Modify: `frontend/src/components/charging/StationMap.tsx`
- Modify: `frontend/src/components/plants/PlantMap.tsx`
- Modify: `frontend/src/styles/app.css`
- Modify: `frontend/src/components/charging/ChargingSection.test.tsx`
- Modify: `frontend/src/pages/PlantMapPage.test.tsx`

**Steps:**

- [ ] `StationMap`: Punktliste aus Stationen, `clusterPoints` mit `useMapZoom`, Cluster über
      `ClusterMarker`, Einzelstationen wie bisher.
- [ ] `PlantMap`: gemischte Punktliste (Anlagen + Stationen) clustern, Einzelanlagen/-stationen mit
      bisherigen Popups; `preferCanvas` ergänzen.
- [ ] `app.css`: `.leaflet-tooltip.sg-cluster-label` ohne Hintergrund/Rand/Pfeil, weiße fette Schrift.
- [ ] Tests: React-Leaflet-Mocks um `useMap` und `Tooltip` ergänzen, Standardzoom 18; neuer
      StationMap-Cluster-Test (Zoom 10, Tooltip „2“, Klick → `setView`); neuer PlantMap-Cluster-Test
      (Zoom 8, alle 7 Punkte → ein Cluster, Klick → `fitBounds`).
- [ ] `npm run typecheck` und `npx vitest run src/components/charging/ChargingSection.test.tsx src/pages/PlantMapPage.test.tsx`.

### Task 3: Doku, Checks und Browser-Verifikation

**Files:**
- Modify: `docs/DESIGN.md`, `docs/DECISIONS.md`, `docs/PLAN.md`

**Steps:**

- [ ] Doku: Clustering, Zoom-Auflösung ab Zoom 18, Cluster-Klick, Canvas auf beiden Karten.
- [ ] `make check` (exit 0).
- [ ] Browser: Ladesäulenseite Berlin (`?area=stadt-berlin`) bei Zoom 10 → Cluster mit Zahlen sichtbar;
      Hineinzoomen → Cluster werden weniger/kleiner; Maximalzoom → Einzelmarker; Anlagenkarte Berlin →
      Cluster aus Anlagen + Ladesäulen; Klick auf Cluster zoomt hinein.
