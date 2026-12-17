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
