# singoldstrom.de

Singoldstrom schätzt, wie viel Sonnenstrom in Schwabmünchen und in Orten in ganz Deutschland gerade erzeugt
wird. Die Seite zeigt außerdem den Ausbau von Photovoltaik und Speichern, öffentliche Ladesäulen, die günstigsten
und grünsten Stunden für Strom, ein Gedankenspiel zu mehr Sonne und Speichern sowie Rekorde, Wärmepumpen-Wetter
und den Jahresrückblick.

Die Daten stammen aus öffentlichen Quellen, vor allem dem Marktstammdatenregister und dem Ladesäulenregister der
Bundesnetzagentur, der Einstrahlung und Windprognose von Open-Meteo (DWD-ICON-Modelle), Börsenstrompreisen von
SMARD/Energy-Charts, dem E-Auto-Anteil des Kraftfahrt-Bundesamts, Abflusspegeln von HND Bayern und PEGELONLINE,
dem GloFAS-Modell über die Open-Meteo-Flood-API als Fallback sowie dem PLZ-Verzeichnis von GeoNames. Alle Zahlen
sind Schätzungen, keine Messungen.

- **Backend:** Symfony 8 / PHP 8.5, Doctrine/MariaDB, JSON-API unter `/api`
- **Frontend:** React 19, TypeScript (strict), Tailwind CSS 4, Vite in `frontend/`, Build nach `public/build`
- **Betrieb:** Docker Compose lokal, Deployment per FTP in GitHub Actions auf all-inkl (kein SSH)
- **Orte:** Schwabmünchen als Standardort sowie beliebige PLZ, Städte, Berliner Bezirke, Kreise, Bundesländer
  und ganz Deutschland über den Ortswechsler

## Screenshots

| Dashboard | Ladesäulen |
| --- | --- |
| ![Dashboard mit Live-Schätzung, Tagesverlauf und Kennzahlen](docs/screenshots/dashboard.png) | ![Ladesäulen in Schwabmünchen mit Karte und Liste](docs/screenshots/ladesaeulen.png) |
| **Anlagenkarte** | **Gedankenspiel** |
| ![Anlagenkarte mit Clustern, Ebenen und Anlagenliste](docs/screenshots/anlagenkarte.png) | ![Gedankenspiel mit Reglern für PV-Zubau, Speicher und Jahresverbrauch](docs/screenshots/gedankenspiel.png) |

## Lokal starten

```bash
make hooks          # Git-Hooks aktivieren: commitlint, make precommit vor dem Commit, make check vor dem Push
make up             # Docker-Umgebung: App http://localhost:8080, Vite :5173, Adminer :8081
make install        # Composer-Abhängigkeiten installieren (npm installiert der node-Service beim Start)
make fixtures       # Migrationen ausführen und Dev-Datenbank füllen
```

`make fixtures` lädt echte Exporte aus `var/`, falls vorhanden, sonst die Test-Fixtures. Für den Standardort werden
zusätzlich synthetische Klarhimmel-Einstrahlung, Wetterdaten, Strompreise/Netzsignale, Markt- und Tageswerte sowie
E-Auto-Anteile erzeugt, damit das Dashboard lokal ohne externe Abrufe vollständig ist. Vorhandene Dev-Datenbanken
können einzeln mit `make migrate` aktualisiert werden.

Echte Daten statt Fixtures:

```bash
make mastr-extract     # MaStR-Gesamtexport laden (ca. 3 GB) und auf Schwabmünchen filtern
make charging-extract  # Ladesäulenregister laden und auf 5 km Umkreis filtern
make fixtures          # beides in die Dev-DB laden, synthetische Einstrahlung und Hilfsdaten
```

Weitere Datenimporte und Cron-Läufe lassen sich über die Symfony-Kommandos `app:mastr:import`,
`app:charging:import`, `app:irradiance:fetch`, `app:ev-share:fetch` bzw. die internen Cron-Endpunkte anstoßen;
die konkrete Einrichtung auf all-inkl steht in [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Prüfen

Prüfen wie die CI: `make check` (Mago Lint/Format/Analyze, Migrationen gegen MariaDB mit
`doctrine:schema:validate`, PHPUnit mit Coverage ≥ 80 %, `tsc`, Vitest mit Coverage ≥ 80 %, Vite-Build).

Commit-Nachrichten: `make commitlint MSG=<Datei>` oder `make commitlint FROM=<sha> TO=<sha>`.
Die Hooks (`make hooks`) führen `make precommit` vor jedem Commit und `make check` vor jedem Push aus; sie brauchen
laufende Container (`make up`). Ohne Docker, z. B. in einer Sandbox: `LOCAL=1` an `make` bzw. an `git commit`/`git push`
hängen. Nach dem Update einmal `make build` (git im node-Image) und `make npm-install` (commitlint).

## Dokumentation

- [docs/PLAN.md](docs/PLAN.md) – Projektplan und Phasen
- [docs/DESIGN.md](docs/DESIGN.md) – Layout, Farben, Barrierefreiheit
- [docs/DECISIONS.md](docs/DECISIONS.md) – getroffene Entscheidungen
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) – Deployment auf all-inkl, Secrets, Cronjob
