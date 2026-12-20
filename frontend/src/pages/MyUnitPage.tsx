import { usePlace } from '../place/PlaceContext';
import { ProsePage } from './ProsePage';

export function MyUnitPage() {
  const { placeName } = usePlace();
  return (
    <ProsePage title="Meine Anlage fehlt?">
      <p>
        Die Kennzahlen auf Singoldstrom zählen alle Solaranlagen, die im Marktstammdatenregister (MaStR) der Bundesnetzagentur
        im gewählten Ort oder Gebiet ({placeName}) eingetragen sind. Fehlt Ihre Anlage in den Summen, ist sie vermutlich noch
        nicht registriert oder noch nicht in Betrieb.
      </p>
      <h2>Wer muss sich eintragen?</h2>
      <p>
        Jede Anlage, die Strom erzeugt und ans Netz angeschlossen ist, gehört ins Register: die PV-Anlage auf dem Dach genauso
        wie das Balkonkraftwerk und der Batteriespeicher. Die Frist beträgt einen Monat nach der Inbetriebnahme (§ 5
        Marktstammdatenregisterverordnung).
      </p>
      <p>
        Für Balkonkraftwerke gibt es eine vereinfachte Registrierung mit wenigen Angaben. Eine eigene Anmeldung beim
        Netzbetreiber ist dafür seit dem Solarpaket I (2024) nicht mehr nötig.
      </p>
      <h2>So geht es</h2>
      <ol className="list-decimal space-y-2 pl-6">
        <li>Im Marktstammdatenregister ein Benutzerkonto anlegen.</li>
        <li>Sich als Anlagenbetreiberin oder Anlagenbetreiber registrieren.</li>
        <li>Die Anlage mit Leistung, Inbetriebnahmedatum und Standort eintragen, bei PV auch Ausrichtung und Neigung.</li>
      </ol>
      <p>
        <a href="https://www.marktstammdatenregister.de/MaStR">Marktstammdatenregister öffnen</a> · Hilfe und Anleitungen gibt
        es auf den Seiten der{' '}
        <a href="https://www.marktstammdatenregister.de/MaStRHilfe/index.html">MaStR-Hilfe</a>.
      </p>
      <h2>Wann taucht meine Anlage hier auf?</h2>
      <p>
        Wir laden den öffentlichen Registerauszug regelmäßig. Eine neue Anlage erscheint also frühestens nach dem nächsten
        Import, und nur, wenn sie mit Postleitzahl und Ort im gewählten Gebiet eingetragen ist. Der Netzbetreiber prüft die
        Angaben zusätzlich, das kann einige Wochen dauern.
      </p>
      <p>
        Kleine Anlagen und private Dachanlagen natürlicher Personen zeigen wir aus Datenschutzgründen nie einzeln, sondern nur
        in den Summen. Einzeln auf der Anlagenkarte erscheinen Anlagen von Unternehmen oder Organisationen,
        PV-Freiflächenanlagen, Wasserkraft und Batteriespeicher; bei Städten und Bezirken höchstens die 250 größten sichtbaren
        Anlagen. Ihre Anlage zählt also mit, ohne dass man sie auf der Karte wiederfindet.
      </p>
    </ProsePage>
  );
}
