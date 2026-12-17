# singoldstrom.de

Wie viel Sonnenstrom erzeugt Schwabmünchen gerade? Singoldstrom zeigt die geschätzte PV-Erzeugung
der Stadt, den Ausbau von Photovoltaik und Speichern über die Jahre und alle öffentlichen Ladesäulen.

- Backend: Symfony 8 / PHP 8.5, MariaDB, reine JSON-API unter `/api`
- Frontend: React 19, TypeScript, Tailwind CSS 4, Vite (`frontend/`)
- Daten: Marktstammdatenregister und Ladesäulenregister der Bundesnetzagentur, Einstrahlung von Open-Meteo

## Lokal starten

```
make hooks          # Conventional-Commits-Hook aktivieren
make up             # Docker-Umgebung: App http://localhost:8080, Vite :5173, Adminer :8081
make install        # Composer-Abhängigkeiten (npm installiert der node-Service beim Start)
make db-reset       # Dev-Datenbank anlegen und migrieren
make fixtures       # Daten laden: echte Exporte aus var/ (falls vorhanden) oder tests/Fixtures
```

Echte Daten statt Fixtures:

```
make mastr-extract     # MaStR-Gesamtexport laden (ca. 3 GB) und auf Schwabmünchen filtern
make charging-extract  # Ladesäulenregister laden und auf 5 km Umkreis filtern
make fixtures          # beides in die Dev-DB laden, Einstrahlung synthetisch (Klarhimmel)
```

Prüfen wie die CI: `make check` (Mago, PHPUnit mit Coverage ≥ 80 %, `tsc`, Vitest mit Coverage ≥ 80 %).
Ohne Docker, z. B. in einer Sandbox: `make check LOCAL=1`.

## Dokumentation

- [docs/PLAN.md](docs/PLAN.md) – Projektplan und Phasen
- [docs/DESIGN.md](docs/DESIGN.md) – Layout, Farben, Barrierefreiheit
- [docs/DECISIONS.md](docs/DECISIONS.md) – getroffene Entscheidungen
- [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) – Deployment auf all-inkl, Secrets, Cronjob
