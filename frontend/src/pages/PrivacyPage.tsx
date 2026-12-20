import { EMBED_PRIVACY_NOTICE } from './EmbedPage';
import { ProsePage } from './ProsePage';

export function PrivacyPage() {
  return (
    <ProsePage title="Datenschutz">
      <p>
        Singoldstrom kommt ohne Cookies, ohne Tracking, ohne Analyse-Werkzeuge und ohne Skripte oder Schriften von Drittanbietern
        aus. Deshalb gibt es auch keinen Cookie-Banner.
      </p>
      <h2>Verantwortlicher</h2>
      <p>
        Verantwortlich im Sinne der DSGVO ist der im <a href="/impressum">Impressum</a> genannte Betreiber.
      </p>
      <h2>Server-Logfiles</h2>
      <p>
        Beim Aufruf der Seite verarbeitet unser Hoster (ALL-INKL.COM – Neue Medien Münnich, Friedersdorf) technisch notwendige
        Daten wie IP-Adresse, Zeitpunkt, aufgerufene Adresse und Browserkennung in Server-Logfiles. Rechtsgrundlage ist Art. 6
        Abs. 1 lit. f DSGVO (sicherer und stabiler Betrieb). Die Logfiles werden nach kurzer Zeit gelöscht. Mit dem Hoster
        besteht ein Vertrag zur Auftragsverarbeitung.
      </p>
      <h2>Lokaler Speicher im Browser</h2>
      <p>
        Wenn Sie zwischen hellem und dunklem Modus umschalten, speichert Ihr Browser diese Wahl im lokalen Speicher
        (localStorage) unter dem Schlüssel <code>singoldstrom-theme</code>. Wählen Sie einen Ort über seine Postleitzahl, wird
        dieser ebenfalls lokal gespeichert (<code>singoldstrom.place</code>), damit die Seite beim nächsten Besuch denselben Ort
        zeigt. Die zuletzt besuchten Orte speichern wir zusätzlich unter <code>singoldstrom.recentPlaces</code>, damit Sie
        schnell zurückwechseln können. Die Werte verlassen Ihr Gerät nicht und dienen nur der Darstellung. Sie können sie
        jederzeit über die Browsereinstellungen löschen.
      </p>
      <p>
        Damit sich die Seite als App installieren lässt und offline lesbar bleibt, legt ein Service Worker die Seiten, die
        Programmdateien und die zuletzt abgerufenen Energiedaten im Cache Ihres Browsers ab. Darin stehen keine Angaben über
        Sie, und nichts davon wird an uns oder Dritte übertragen. Sie können den Cache über die Browsereinstellungen löschen.
      </p>
      <h2>Ortssuche und Standort</h2>
      <p>
        Für die Zuordnung von Postleitzahlen, Orten, Bezirken und Bundesländern nutzen wir das öffentliche PLZ-Verzeichnis
        von GeoNames (CC BY 4.0) und gebündelte Grenzdaten von Berlin Open Data (CC BY 3.0 DE), die auf unserem Server
        liegen. Nur für Postleitzahlen, die dort fehlen, fragen wir einmalig den Geocoding-Dienst Nominatim der
        OpenStreetMap Foundation ab (nur die Postleitzahl, ohne Angaben zu Ihrer Person). Ort, Gebiet, Koordinaten und
        Postleitzahl speichern wir auf unserem Server, damit derselbe Ort nicht erneut abgefragt werden muss. Ihre
        IP-Adresse wird dabei nicht an Dritte übertragen.
      </p>
      <p>
        Wenn Sie „Meinen Standort verwenden“ anklicken, fragt Ihr Browser nach der Standortfreigabe und übermittelt die
        Koordinaten an unseren Server, der daraus die nächstgelegene Postleitzahl bestimmt. Die Koordinaten werden nicht
        gespeichert, und es werden dabei keine Drittanbieter-Dienste aufgerufen.
      </p>
      <h2>Karte</h2>
      <p>
        Die Kartenkacheln von OpenStreetMap werden über unseren eigenen Server ausgeliefert und zwischengespeichert. Ihr Browser
        baut dafür keine Verbindung zu OpenStreetMap auf, Ihre IP-Adresse wird also nicht an Dritte übertragen.
      </p>
      <h2>Stromnetz</h2>
      <p>
        Die Netzfrequenz, den Strommix und die Börsenstrompreise ruft unser Server bei Energy-Charts ab und liefert sie selbst
        aus. Ihr Browser baut dafür keine Verbindung zu Energy-Charts auf.
      </p>
      <h2>Eingebettetes Widget</h2>
      <p>
        Andere Websites können unser Widget einbetten. {EMBED_PRIVACY_NOTICE} Das Widget und der Kiosk-Modus nutzen keinen
        lokalen Speicher und keinen Service Worker.
      </p>
      <h2>Ihre Rechte</h2>
      <p>
        Sie haben das Recht auf Auskunft, Berichtigung, Löschung, Einschränkung der Verarbeitung, Widerspruch sowie das Recht auf
        Beschwerde bei einer Aufsichtsbehörde, in Bayern beim Bayerischen Landesamt für Datenschutzaufsicht (BayLDA).
      </p>
    </ProsePage>
  );
}
