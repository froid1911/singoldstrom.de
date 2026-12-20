import type { Balcony, HeatPump, Meta } from '../api/types';
import { useApi } from '../hooks/useApi';
import { formatDateTime, formatNumber, formatPercent } from '../lib/format';
import { usePlace } from '../place/PlaceContext';
import { ProsePage } from './ProsePage';
import portrait from '../assets/thorsten-rinne.webp';

const EQUIVALENT_LABELS: Record<string, string> = {
  household_day: 'Tagesbedarf eines Haushalts',
  ev_100km: '100 km mit dem E-Auto',
  coffee: 'eine Tasse Kaffee',
  phone_charge: 'eine Handyladung',
};

function azimuthLabel(azimuth: number): string {
  return azimuth === 0 ? 'Süd' : `${formatNumber(azimuth)}° (0° = Süd)`;
}

export function AboutPage() {
  const { placeName } = usePlace();
  const meta = useApi<Meta>('/api/meta');
  const heatPump = useApi<HeatPump>('/api/heat-pump');
  const balcony = useApi<Balcony>('/api/balcony');
  const consumption = meta.status === 'ok' ? meta.data.assumptions.consumption : null;
  const showConsumption = meta.status !== 'ok' || consumption !== null;
  const placeInfo = meta.status === 'ok' ? meta.data.place : undefined;
  const stateName = placeInfo?.state ?? null;
  const placePlz = placeInfo?.plz ?? null;
  const hasSinglePlz = placePlz !== null && /^\d{5}$/.test(placePlz);
  const unreportedSectors = new Set(consumption?.unreportedSectors ?? []);
  const estimatedSectors = new Set(consumption?.estimatedSectors ?? []);
  const sectorLabel = (key: 'households' | 'commercial' | 'municipal', label: string): string =>
    unreportedSectors.has(key)
      ? `${label} nicht ausgewiesen`
      : `${label} ${formatNumber(consumption?.[`${key}Mwh`] ?? 0)} MWh`;

  return (
    <ProsePage title="Über das Projekt">
      <p>
        Singoldstrom zeigt, wie viel Sonnenstrom die Photovoltaikanlagen in {placeName} gerade erzeugen, wie schnell Solaranlagen
        und Speicher dazukommen und wo E-Autos laden können. Gemessen wird dabei nichts: Alle Werte sind Schätzungen aus
        öffentlichen Daten. Wie wir rechnen und welche Annahmen dahinterstecken, steht unter <a href="/methodik">Methodik</a>.
      </p>

      <h2>Was als erneuerbar zählt</h2>
      <p>
        Entscheidend ist der Energieträger aus dem Marktstammdatenregister, nicht der Anlagentyp. Erneuerbar sind Sonne, Wasser, Wind
        und Biomasse einschließlich Biogas, Klärgas und Deponiegas; fossil sind Erdgas, Heizöl und andere fossile Träger. Live-Werte,
        Eigenversorgungsquote, vermiedenes CO₂ und Rekorde zählen nur erneuerbare Erzeugung. Blockheizkraftwerke mit Erdgas
        (Kraft-Wärme-Kopplung) erscheinen deshalb nur im Strommix der Stadt und auf der Anlagenkarte, als eigene Kategorie mit ihrer
        installierten Leistung. Auch die Verbrauchs- und Quotenwerte aus dem Energienutzungsplan zählen nur regenerative Erzeugung.
        Mehr dazu: <a href="/methodik#erneuerbar">Was zählt als erneuerbar?</a>
      </p>

      <h2>So rechnen wir</h2>
      <ol className="list-decimal space-y-2 pl-6">
        <li>
          Aus dem Marktstammdatenregister kommen alle Solaranlagen vor Ort mit Leistung, Ausrichtung und Neigung. Anlagen in
          Planung und stillgelegte Anlagen zählen nicht mit.
        </li>
        <li>Die Anlagen werden nach Ausrichtung und Neigung zu Gruppen zusammengefasst.</li>
        <li>
          Für jede Gruppe holen wir alle 15 Minuten die Einstrahlung auf die geneigte Fläche (in W/m²) von Open-Meteo, für die
          Ortsmitte.
        </li>
        <li>
          Wettermodelle übersehen oft Nebel und Hochnebel und überschätzen dann die Einstrahlung. Deshalb ersetzen wir einmal pro
          Stunde die Werte der letzten zwei Tage durch die Einstrahlung, die Satelliten tatsächlich gemessen haben (EUMETSAT LSA
          SAF, über Open-Meteo). Die Satellitendaten kommen mit ein bis zwei Stunden Verzögerung: Die Zahl „erzeugt gerade“
          beruht auf dem Wettermodell, „Heute bisher“, „Gestern“ und der Tagesverlauf werden nachträglich korrigiert.
        </li>
        <li>
          Geschätzte Leistung = Σ installierte Leistung × Einstrahlung ÷ 1000 W/m² × Performance Ratio. Die Performance Ratio
          fasst Verluste durch Wechselrichter, Temperatur, Verschmutzung und Verschattung pauschal zusammen.
        </li>
      </ol>

      <h2>Annahmen</h2>
      {meta.status === 'ok' ? (
        <ul data-testid="assumptions">
          <li>Performance Ratio: {formatNumber(meta.data.assumptions.performanceRatio, 2)}</li>
          <li>
            Fehlt im Register die Ausrichtung oder Neigung, rechnen wir mit {azimuthLabel(meta.data.assumptions.fallbackAzimuth)} und{' '}
            {formatNumber(meta.data.assumptions.fallbackTilt)}° Neigung. Das betrifft{' '}
            {formatPercent(meta.data.assumptions.fallbackShare)} der installierten Leistung.
          </li>
          <li>Ost-West-Anlagen zählen je zur Hälfte nach Osten und nach Westen.</li>
          <li>
            Nachgeführte Anlagen rechnen wir als Süd mit {formatNumber(meta.data.assumptions.trackedTilt)}° Neigung und dem Faktor{' '}
            {formatNumber(meta.data.assumptions.trackedFactor, 1)}.
          </li>
          <li>
            Neigungsklassen aus dem Register gehen mit ihrem Mittelwert ein (z. B. „21–40 Grad“ als 30°, „90 Grad“ für Fassaden).
          </li>
          <li>
            „Jetzt grün laden“ erscheint, wenn die aktuelle Schätzung mindestens {formatPercent(meta.data.assumptions.greenThreshold)}{' '}
            des heutigen Maximums erreicht.
          </li>
          <li>
            „Beste Zeit für Strom“ bewertet jede Stunde nach Erneuerbaren-Anteil im Netz{' '}
            {formatPercent(meta.data.assumptions.bestTimes.weightRenewable)}, Börsenpreis{' '}
            {formatPercent(meta.data.assumptions.bestTimes.weightPrice)}, Solarprognose{' '}
            {formatPercent(meta.data.assumptions.bestTimes.weightPv)} und empfiehlt pro Tag die besten{' '}
            {meta.data.assumptions.bestTimes.windowHours} zusammenhängenden Stunden. Ohne Netzprognose (für morgen meist noch
            nicht verfügbar) zählen nur Börsenpreis und Solarprognose, im selben Verhältnis. Das ist eine Schätzung, keine
            Tarifberatung; der Börsenpreis enthält keine Steuern, Umlagen und Netzentgelte.
          </li>
          <li>
            Die Stromampel stammt von Energy-Charts (Fraunhofer ISE)
            {hasSinglePlz ? ` und wird für die Postleitzahl ${placePlz} abgefragt` : ' und wird nur für einzelne Postleitzahlen abgefragt'}:
            Grün heißt viel Ökostrom im Netz, Gelb durchschnittlich, Rot wenig. „Netzengpass“ bedeutet, dass das Stromnetz in der
            Region gerade an seine Grenzen kommt. Die Ampel gibt es nur für den laufenden Tag; in der Tabelle steht je
            Stunde der ungünstigste Wert ihrer vier Viertelstunden.
          </li>
          <li>
            Der Marktwert des Sonnenstroms ist die geschätzte Erzeugung jeder Viertelstunde mal dem Day-Ahead-Börsenpreis
            (Gebotszone Deutschland/Luxemburg). Negative Preise mindern den Wert. Hat weniger als{' '}
            {formatPercent(meta.data.assumptions.market.minPricedShare)} der Erzeugung eines Tages einen Preis, gilt der Tag
            als unvollständig. Das ist nicht die Vergütung der Anlagenbetreiber: Viele erhalten eine feste EEG-Vergütung,
            und ein Teil des Stroms wird selbst verbraucht.
          </li>
        </ul>
      ) : (
        <p role="status">{meta.status === 'loading' ? 'Annahmen werden geladen …' : 'Annahmen konnten nicht geladen werden.'}</p>
      )}

      {showConsumption ? (
        <>
          <h2>Eigenversorgung</h2>
          <p>
            Die Eigenversorgungsquote vergleicht die geschätzte Erzeugung aller Solaranlagen mit dem geschätzten Stromverbrauch
            vor Ort, Viertelstunde für Viertelstunde. Sie ist bilanziell gemeint: Ob der Strom physikalisch in {placeName}
            verbraucht wird, spielt keine Rolle, und mittags im Sommer sind Werte über 100 % möglich.
          </p>
          {consumption ? (
            <ul data-testid="consumption-assumptions">
              <li>
                Jahresverbrauch {formatNumber(consumption.annualMwh)} MWh
                {consumption.dataYear != null ? ` (Datenstand ${consumption.dataYear})` : ''}: {sectorLabel('households', 'Haushalte')},{' '}
                {sectorLabel('commercial', 'Gewerbe und Industrie')}, {sectorLabel('municipal', 'Kommune')}, laut{' '}
                {consumption.sourceUrl ? (
                  <a href={consumption.sourceUrl}>{consumption.sourceName}</a>
                ) : (
                  consumption.sourceName
                )}
                {consumption.publisher ? `, ${consumption.publisher}` : ''} – <strong>{consumption.qualityLabel}</strong>.
              </li>
              <li>
                Verteilt über die Standardlastprofile 2025 des BDEW: Haushalte nach H25, Kommune nach G25. Von Gewerbe und Industrie
                folgen {formatPercent(1 - consumption.commercialBandShare)} dem Profil G25, der Rest (
                {formatPercent(consumption.commercialBandShare)}) gilt als gleichmäßige Grundlast rund um die Uhr.
              </li>
              {estimatedSectors.size > 0 ? (
                <li>Die Aufteilung auf Haushalte, Gewerbe und Kommune ist geschätzt; die Gesamtsumme stammt aus der angegebenen Quelle.</li>
              ) : null}
              <li>
                Sonntage und Feiertage{stateName ? ` in ${stateName}` : ''} rechnen wir wie im Profil vorgesehen, Heiligabend und
                Silvester wie Samstage.
              </li>
              {consumption.reportRenewableShare != null ? (
                <li>
                  Wir zählen nur Solarstrom. Laut Energienutzungsplan decken alle erneuerbaren Quellen zusammen, also auch Wasserkraft
                  und Biogas, bilanziell {formatPercent(consumption.reportRenewableShare)} des Verbrauchs.
                </li>
              ) : null}
              {consumption.method ? <li>{consumption.method}</li> : null}
            </ul>
          ) : null}
        </>
      ) : null}

      <h2>Kommunale Anlagen</h2>
      <p>
        Der Abschnitt „Was macht die Kommune selbst?“ zeigt Solaranlagen, deren Betreiber im Marktstammdatenregister die
        Kommune {placeName} oder einer ihrer Eigenbetriebe ist. Welche Betreiber dazugehören, legen wir anhand ihrer
        Registernummer fest. Es sind immer Organisationen, nie natürliche Personen; nur bei diesen Anlagen zeigen wir den
        Namen aus dem Register.
      </p>
      <p>
        Der Jahresertrag ist geschätzt: installierte Leistung × durchschnittlicher Ertrag je kWp aller Anlagen in {placeName} im
        Referenzjahr (bzw. ein pauschaler Wert, solange das Referenzjahr fehlt). Ausrichtung und Verschattung der einzelnen Anlage
        bleiben unberücksichtigt.
      </p>

      <h2>Gedankenspiel</h2>
      <p>
        Auf der Seite <a href="/szenario">Gedankenspiel ausprobieren</a> lässt sich ausprobieren, wie viel ihres Strombedarfs der
        Ort mit mehr Solaranlagen und Speichern decken könnte. Grundlage ist ein ganzes Wetterjahr: die stündliche Einstrahlung aus
        dem Open-Meteo-Archiv und der geschätzte Verbrauch derselben Stunden. Zusätzliche Anlagen sind so ausgerichtet wie die
        heutigen. Alle Speicher zählen als ein gemeinsamer Speicher, der nur mit Überschuss lädt; die zeitgleiche Deckung ist deshalb
        eine Obergrenze. Das ist ein Gedankenspiel, keine Prognose.
      </p>
      {meta.status === 'ok' ? (
        <ul data-testid="scenario-assumptions">
          <li>
            Wirkungsgrad eines vollen Lade- und Entladezyklus: {formatPercent(meta.data.assumptions.scenario.roundTripEfficiency)}
          </li>
          <li>
            Ertrag der städtischen Anlagen, solange das Wetterjahr fehlt:{' '}
            {formatNumber(meta.data.assumptions.scenario.fallbackSpecificYield)} kWh je kWp und Jahr
          </li>
        </ul>
      ) : null}

      <h2>E-Auto-Anteil</h2>
      <p>
        Den Anteil der Pkw mit Elektroantrieb veröffentlicht das Kraftfahrt-Bundesamt vierteljährlich je Gemeinde; wir laden ihn
        einmal im Monat. Drei Einschränkungen: Auf Gemeindeebene gibt es nur den Anteil, keine absoluten Zahlen, deshalb rechnen wir
        nicht „E-Autos pro Ladepunkt“. „Elektro“ umfasst reine E-Autos, Plug-in-Hybride und Brennstoffzelle; einen reinen Anteil
        batterieelektrischer Autos gibt es nicht. Gezählt wird am Zulassungsort, Firmenflotten können kleine Gemeinden verzerren.
        Werte, die das KBA nicht veröffentlicht, zeigen wir nicht.
      </p>

      <h2>Umrechnungen</h2>
      <p>
        Unter der Live-Zahl rechnen wir den heutigen Ertrag in Alltagsgrößen um. Das ist eine Spielerei mit runden Werten, keine
        Messung.
      </p>
      {meta.status === 'ok' ? (
        <ul data-testid="equivalents">
          {meta.data.equivalents.map((item) => (
            <li key={item.key}>
              {EQUIVALENT_LABELS[item.key] ?? item.key}: {formatNumber(item.kwh, item.kwh < 1 ? 3 : 1)} kWh – {item.source}
            </li>
          ))}
        </ul>
      ) : null}

      <h2 id="co2">Vermiedenes CO₂</h2>
      {meta.status === 'ok' && meta.data.co2 ? (
        <p>
          Wir multiplizieren die geschätzte Solarstrommenge mit dem durchschnittlichen CO₂-Emissionsfaktor des deutschen
          Strommixes: {formatNumber(meta.data.co2.gramsPerKwh)} g CO₂ je kWh ({meta.data.co2.year}, {meta.data.co2.source}).
        </p>
      ) : (
        <p>Sobald ein Emissionsfaktor hinterlegt ist, zeigen wir hier, wie viel CO₂ der Sonnenstrom rechnerisch vermeidet.</p>
      )}
      <p>
        Das ist eine grobe Schätzung: Der Durchschnittsfaktor ist nicht der Kraftwerksmix, den Solarstrom tatsächlich verdrängt.
        Eigenverbrauch und Einspeisung behandeln wir gleich, die Herstellung der Anlagen ist nicht berücksichtigt.
      </p>

      <h2 id="rekorde">Rekorde</h2>
      <p>
        Die Rekorde stammen aus Tageswerten, die aus den geschätzten Viertelstundenwerten berechnet werden. Wird ein Tag mit
        Satellitendaten nachkorrigiert, rechnen wir ihn neu und bewerten die Rekorde neu. Bei Gleichstand zählt der frühere Tag.
        Der heutige Tag zählt vorläufig mit.
      </p>
      <p>
        Eine „grüne Phase“ ist die längste zusammenhängende Zeit eines Tages, in der die geschätzte Solarleistung mindestens so
        hoch ist wie der geschätzte Strombedarf vor Ort (siehe Eigenversorgung).
      </p>
      <h2 id="rueckblick">Jahresrückblick</h2>
      <p>
        Der Jahresrückblick rechnet nicht mit den Live-Schätzungen, sondern mit stündlichen Einstrahlungsdaten aus dem Wetterarchiv von
        Open-Meteo. Für jede Stunde nehmen wir den Ertrag pro kWp, berechnet mit der Ausrichtung der Anlagen zu dem Zeitpunkt, an dem die
        Datei erstellt wurde, und multiplizieren ihn mit der Leistung, die an diesem Tag laut Marktstammdatenregister in Betrieb war. Eine Satellitenkorrektur gibt es dabei nicht. Deshalb weichen die
        Summen etwas von den Tageswerten und Rekorden ab.
      </p>
      <h2 id="waermepumpen">Wärmepumpen-Wetter</h2>
      <p>
        Der COP sagt, wie viele Kilowattstunden Wärme eine Wärmepumpe aus einer Kilowattstunde Strom macht. Wir schätzen ihn für jede
        Stunde mit der Carnot-Formel: COP = Gütegrad × T_Vorlauf / (T_Vorlauf − T_Außen), Temperaturen in Kelvin
        {heatPump.status === 'ok' ? (
          <>
            , mit einem Gütegrad von {formatNumber(heatPump.data.assumptions.carnotEfficiency, 2)}, gedeckelt bei{' '}
            {formatNumber(heatPump.data.assumptions.maxCop)}. Für Fußbodenheizung nehmen wir {formatNumber(heatPump.data.assumptions.flowTempFloor)} °C
            Vorlauf an, für Heizkörper {formatNumber(heatPump.data.assumptions.flowTempRadiator)} °C
          </>
        ) : null}
        . Den Tageswert gewichten wir nach Heizbedarf: Kalte Stunden zählen mehr als milde.
      </p>
      <p>
        Das ist ein Richtwert für Luft-Wasser-Wärmepumpen. Echte Geräte liegen je nach Modell, Abtauung und Einstellung darüber oder
        darunter. Die Temperatur stammt von Open-Meteo.
      </p>
      <p>
        Gradtage zeigen, wie viel geheizt werden muss. Wir nutzen die Gradtagzahl G20/15 nach VDI 4710
        {heatPump.status === 'ok' ? (
          <>
            : An Tagen mit einem Tagesmittel unter {formatNumber(heatPump.data.assumptions.heatingLimit)} °C zählt die Differenz zu{' '}
            {formatNumber(heatPump.data.assumptions.indoorTemp)} °C Raumtemperatur
          </>
        ) : null}
        . Verglichen wird der Monat bis gestern mit denselben Tagen im Vorjahr, soweit sie in beiden Jahren vollständig vorliegen.
      </p>

      <h2>Balkonkraftwerke</h2>
      <p>
        Balkonkraftwerke (Steckersolargeräte) müssen im Marktstammdatenregister angemeldet werden. Viele sind es nicht, deshalb liegt
        die tatsächliche Zahl höher als die gezählte.
        {balcony.status === 'ok'
          ? ` Die Leistung eines Jahres zeigen wir erst ab ${formatNumber(balcony.data.minGroup)} Geräten, damit sich keine einzelnen Geräte herauslesen lassen.`
          : ''}
      </p>
      <h2 id="anlagenkarte">Anlagenkarte</h2>
      <p>
        Auf der <a href="/karte">Anlagenkarte</a> erscheinen einzeln nur Anlagen in Betrieb, für die das Marktstammdatenregister
        Koordinaten veröffentlicht (über 30 kW) und die einem Unternehmen, einer Kommune oder einer anderen Organisation ohne Personenbezug
        gehören. PV-Freiflächen, Wasserkraftanlagen und Batteriespeicher mit Koordinaten zeigen wir unabhängig vom Betreiber, den Namen
        aber nur bei Organisationen. Betreiber, deren Firmenname Namen von Personen enthält, nehmen wir ganz aus. Alle übrigen Anlagen
        zählen nur in der Zusammenfassung für das ganze Gebiet; Ortsteile kennt das Register nicht.
      </p>
      <h2>Grenzen</h2>
      <p>
        Schnee, Verschattung, Abregelung und Ausfälle einzelner Anlagen kennt die Schätzung nicht. Die Einstrahlung gilt für die
        Ortsmitte. Kleine Anlagen zeigen wir nie einzeln, sondern nur zusammengefasst.
      </p>
      <p>
        „Neu seit dem letzten Import“ vergleicht zwei wöchentliche Abzüge des Marktstammdatenregisters. Neu ist eine Anlage, sobald
        sie dort als in Betrieb geführt wird, auch wenn sie schon länger läuft: Viele Anlagen werden erst Wochen oder Monate nach
        der Inbetriebnahme eingetragen. Gruppen mit weniger als drei Anlagen nennen wir ohne Leistung, damit keine einzelne Anlage
        erkennbar ist.
      </p>

      <h2>Quellen und Datenstand</h2>
      {meta.status === 'ok' ? (
        <ul>
          {meta.data.sources.map((source) => {
            const run =
              source.importKey == null
                ? null
                : (meta.data.imports as Record<string, Meta['imports']['mastr']>)[source.importKey];
            return (
              <li key={source.key}>
                <a href={source.url}>{source.name}</a>, {source.publisher}, {source.license}
                {run?.lastSuccessAt ? ` – Stand ${formatDateTime(run.lastSuccessAt)}` : ''}
              </li>
            );
          })}
        </ul>
      ) : null}
      <h2>Daten</h2>
      <p>
        Die zusammengefassten Daten gibt es als CSV unter <a href="/daten">Daten</a>; eigene Schätzungen stehen unter CC BY 4.0.
        Wie aktuell die Quellen sind, zeigt der <a href="/status">Status</a>. Fehlt Ihre Anlage? Unter{' '}
        <a href="/meine-anlage">Meine Anlage fehlt?</a> steht, wie sie ins Marktstammdatenregister kommt.
      </p>

      <h2>Quellcode</h2>
      <p>
        Singoldstrom ist Open Source unter der MIT-Lizenz. Der komplette Quellcode, also Datenimport, Schätzung und Oberfläche, liegt auf
        GitHub: <a href="https://github.com/thorsten/singoldstrom.de">github.com/thorsten/singoldstrom.de</a>. Fehler und Ideen gern als
        Issue oder Pull Request.
      </p>
      <p>
        Den Code habe ich mit Claude Code gebaut, einem KI-Assistenten von Anthropic fürs Programmieren. Was gebaut wird, welche
        Daten und Annahmen einfließen und was veröffentlicht wird, entscheide ich selbst.
      </p>

      <h2>Über mich</h2>
      <div className="flex flex-col items-start gap-5 sm:flex-row">
        <img
          src={portrait}
          alt="Thorsten Rinne"
          width={160}
          height={160}
          loading="lazy"
          className="m-0 size-32 shrink-0 rounded-full object-cover sm:size-40"
        />
        <p className="m-0">
          Ich bin Thorsten Rinne, wohne in Schwabmünchen und entwickle beruflich Software. Auf meinem eigenen Dach erzeugt
          eine PV-Anlage Strom, ich heize per Wärmepumpe und fahre seit 2021 rein elektrisch, und irgendwann wollte ich
          wissen, was alle Anlagen vor Ort zusammen leisten.
          Singoldstrom betreibe ich privat und ohne Werbung; Hinweise, Fehler und Ideen nehme ich gern per{' '}
          <a href="mailto:thorsten@singoldstrom.de">E-Mail</a> an.
        </p>
      </div>
    </ProsePage>
  );
}
