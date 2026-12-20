# Stromverbrauchs-Schätzung: Bevölkerungsdaten

`population.json` enthält die Einwohnerzahlen aller politisch selbständigen Gemeinden Deutschlands
(Amtlicher Gemeindeschlüssel, AGS) sowie die Summen je Kreis, Bundesland und für Deutschland. Die Datei
wird für den bundesweiten Verbrauchs-Fallback verwendet, wenn für einen Ort keine lokale oder amtliche
Verbrauchsquelle (Schwabmünchen, Berlin WFS, UBA KomET) vorliegt.

## Quelle und Lizenz

- Quelle: Statistisches Bundesamt (Destatis), Gemeindeverzeichnis-Informationssystem GV-ISys,
  „Gemeinden in Deutschland nach Fläche, Bevölkerung und Postleitzahl am 30.09.2026 (3. Quartal)“
- Download: <https://www.destatis.de/DE/Themen/Laender-Regionen/Regionales/Gemeindeverzeichnis/Administrativ/Archiv/GVAuszugQ/AuszugGV3QAktuell.xlsx?__blob=publicationFile&v=22>
- Bevölkerungsstand: 31.12.2025 auf Grundlage des Zensus 2022
- Lizenzhinweis: © Daten (im Auftrag der Herausgebergemeinschaft Statistische Ämter des Bundes und der
  Länder), Statistisches Bundesamt (Destatis), 2026. Vervielfältigung und Verbreitung, auch auszugsweise,
  mit Quellenangabe gestattet.

## Aufbau

```json
{
  "source": { "name": "...", "publisher": "Statistisches Bundesamt (Destatis)", "populationAsOf": "2025-12-31" },
  "country": 83467117,
  "states": { "09": { "name": "Bayern", "population": 13245503 } },
  "kreise": { "09772": 263381 },
  "municipalities": {
    "09772200": { "name": "Schwabmünchen, St", "population": 15512, "kreis": "09772", "state": "09" }
  }
}
```

## Aktualisieren

1. Die oben verlinkte XLSX-Datei herunterladen.
2. Aus dem Blatt `Onlineprodukt_Gemeinden...` alle Zeilen mit `Satzart = 60` lesen: AGS aus Land, RB,
   Kreis und Gemeinde (Spalten C–G ohne Verbandsgemeindeteil), Einwohnerzahl aus Spalte J
   (`Bevölkerung insgesamt`), Name aus Spalte H.
3. Summen je Kreis (erste fünf Ziffern des AGS), je Bundesland (erste zwei Ziffern) und für Deutschland
   bilden und `population.json` neu schreiben.
4. `tests/Unit/Consumption/PopulationRepositoryTest.php` und `tests/Functional/Consumption/ConsumptionSourceTest.php`
   prüfen; das Datenjahr in `config/packages/singoldstrom.yaml` (`app.consumption.estimate.data_year`)
   bei Bedarf anpassen.
