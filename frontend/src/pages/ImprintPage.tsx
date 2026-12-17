import { ProsePage } from './ProsePage';

export function ImprintPage() {
  return (
    <ProsePage title="Impressum">
      <h2>Angaben gemäß § 5 DDG</h2>
      <p>
        [Vor- und Nachname]
        <br />
        [Straße und Hausnummer]
        <br />
        86830 Schwabmünchen
      </p>
      <h2>Kontakt</h2>
      <p>E-Mail: [Kontaktadresse]</p>
      <h2>Verantwortlich für den Inhalt nach § 18 Abs. 2 MStV</h2>
      <p>[Vor- und Nachname], Anschrift wie oben</p>
      <h2>Hinweis</h2>
      <p>
        Singoldstrom ist ein privates Projekt aus Schwabmünchen und kein offizielles Angebot der Stadt Schwabmünchen. Alle Werte
        zur Stromerzeugung sind Schätzungen auf Basis öffentlicher Daten.
      </p>
    </ProsePage>
  );
}
