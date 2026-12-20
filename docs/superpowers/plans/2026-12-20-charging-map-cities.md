# Ladesäulenkarte für ganze Städte – Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Große Städte wie Berlin (5.188 Stationen) zeigen auf `/ladesaeulen` wieder Karte und vollständige Liste, ohne DOM oder SVG zu überlasten.

**Architecture:** Backend erhöht das Gebiets-Limit von 1.200 auf 8.000 Features (alle Städte, weiterhin Schutz für Bundesländer/Deutschland). Die Karte rendert Leaflet-Marker per `preferCanvas`; die Liste paginiert clientseitig 50 Stationen pro Seite und springt bei Marker-Klick auf die passende Seite.

**Tech Stack:** PHP 8.5, Symfony 8, PHPUnit 13, Mago; React 19, TypeScript strict, Leaflet/React-Leaflet, Vitest, Testing Library.

**Spec:** `docs/superpowers/specs/2026-12-20-charging-map-cities-design.md`

## Global Constraints

- UI/Doku Deutsch, Code/Bezeichner Englisch; keine neuen npm-Pakete; kein `any`.
- Coverage ≥ 80 % Backend und Frontend; vor jedem Commit `mago lint`, `mago format`, `mago analyze`, `tsc --noEmit`.
- Antwortfelder von `/api/charging-stations` bleiben kompatibel (`scope`, `summary`, `totalStations`, `truncated`, `features`).
- Bundesländer/Deutschland über 8.000 Stationen bleiben ohne Feature-Liste (Hinweis), Kennzahlen bleiben korrekt.

---

### Task 1: Backend-Limit und Tests

**Files:**
- Modify: `src/Api/ChargingProvider.php`
- Modify: `tests/Functional/Germany/RegionApiTest.php`

**Steps:**

- [ ] `ChargingProvider::MAX_FEATURES` auf `8000` erhöhen (Kommentar: deckt alle Städte inkl. Berlin ab).
- [ ] `RegionApiTest`: Hilfsmethode `insertBulkStations(int $count)` (200er-Blöcke) extrahieren; Test mit
      1.200 Zusatzstationen prüft `truncated: false`, 1.204 Features und Summary; neuer Test mit 8.000
      Zusatzstationen prüft `truncated: true`, leere Features und Summary.
- [ ] `vendor/bin/phpunit --no-coverage tests/Functional/Germany/RegionApiTest.php` ausführen.

### Task 2: Canvas-Karte und Listen-Paginierung

**Files:**
- Modify: `frontend/src/components/charging/StationMap.tsx`
- Modify: `frontend/src/components/charging/ChargingSection.tsx`
- Test: `frontend/src/components/charging/ChargingSection.test.tsx`

**Steps:**

- [ ] `StationMap`: `preferCanvas` am `MapContainer` setzen.
- [ ] `ChargingSection`: `PAGE_SIZE = 50`, `page`-Zustand, `visible`/`pageItems`, `selectStation(id)` mit
      Seitensprung, Filter setzt Seite auf 0, Pagination-Navigation (`Zurück`, `Seite X von Y`, `Weiter`)
      in der rechten Spalte; Hinweistext bei `truncated` auf Bundesland/Stadt/Kreis/PLZ erweitern.
- [ ] Test in `ChargingSection.test.tsx`: 55 Stationen ⇒ 50 Listeneinträge, „Seite 1 von 2“, Karte bekommt
      55 Marker, „Weiter“ zeigt 5 Einträge und „Seite 2 von 2“, „Zurück“ zurück auf 50; Filter setzt Seite
      zurück; Marker-Klick springt auf die richtige Seite (mindestens ein Test).
- [ ] `npx vitest run src/components/charging/ChargingSection.test.tsx` und `npm run typecheck` ausführen.

### Task 3: Doku, Checks und Browser-Verifikation

**Files:**
- Modify: `docs/DESIGN.md` (1.200er-Hinweis durch 8.000er-Regel, Canvas + Listenpaginierung ersetzen)
- Modify: `docs/DECISIONS.md` (Gebiets-Ladesäulen: Limit 8.000, Canvas, Paginierung)
- Modify: `docs/PLAN.md` §5.4 (Limit 8.000 statt 1.200)

**Steps:**

- [ ] Doku anpassen.
- [ ] `make check` (exit 0, Coverage-Gates, Build).
- [ ] Browser: `/ladesaeulen` mit ganz Berlin öffnen; prüfen: keine Truncation-Meldung, KPI 5.188/7.976/1.458,
      Canvas-Karte mit Markern, Liste „Seite 1 von 104“, „Weiter“/„Zurück“ funktionieren.
- [ ] Bundesland/Deutschland weiterhin mit Hinweis und korrekten Kennzahlen prüfen.
