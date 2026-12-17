import type { Buildout, ChargingStations, Generation, Segments, Summary } from '../api/types';
import { ChargingSection } from '../components/charging/ChargingSection';
import { BuildoutChart } from '../components/dashboard/BuildoutChart';
import { DayChart } from '../components/dashboard/DayChart';
import { GreenHint } from '../components/dashboard/GreenHint';
import { KpiRow, summaryKpis } from '../components/dashboard/KpiRow';
import { LiveTile } from '../components/dashboard/LiveTile';
import { Placeholder } from '../components/dashboard/Placeholder';
import { SegmentTable } from '../components/dashboard/SegmentTable';
import { StaleBanner } from '../components/dashboard/StaleBanner';
import { useApi } from '../hooks/useApi';

/** Live-Daten alle 5 Minuten neu laden */
export const POLL_MS = 5 * 60 * 1000;

export function HomePage() {
  const summary = useApi<Summary>('/api/summary', POLL_MS);
  const generation = useApi<Generation>('/api/generation', POLL_MS);
  const buildout = useApi<Buildout>('/api/buildout');
  const segments = useApi<Segments>('/api/segments');
  const stations = useApi<ChargingStations>('/api/charging-stations');

  return (
    <>
      <div className="bg-hero pb-20 pt-6">
        {summary.status === 'ok' && summary.data.dataStatus.stale ? <StaleBanner problems={summary.data.dataStatus.problems} /> : null}
        <div className="container-page grid gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:items-center">
          {summary.status === 'ok' ? (
            <LiveTile live={summary.data.live} />
          ) : (
            <Placeholder state={summary.status} label="Live-Schätzung" dark />
          )}
          {generation.status === 'ok' ? (
            <DayChart generation={generation.data} />
          ) : (
            <Placeholder state={generation.status} label="Tagesverlauf" dark />
          )}
        </div>
      </div>

      {summary.status === 'ok' ? <KpiRow kpis={summaryKpis(summary.data)} /> : null}
      {summary.status === 'ok' && summary.data.live.greenCharging ? <GreenHint /> : null}

      <div className="container-page mt-8 grid gap-8 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        {buildout.status === 'ok' && summary.status === 'ok' ? (
          <BuildoutChart years={buildout.data.years} currentYear={summary.data.year} />
        ) : (
          <Placeholder state={buildout.status === 'error' ? 'error' : 'loading'} label="Ausbau" />
        )}
        {segments.status === 'ok' ? (
          <SegmentTable segments={segments.data} />
        ) : (
          <Placeholder state={segments.status} label="Nutzungsbereiche" />
        )}
      </div>

      <div className="container-page mt-8">
        {stations.status === 'ok' ? <ChargingSection stations={stations.data} /> : <Placeholder state={stations.status} label="Ladesäulen" />}
      </div>
    </>
  );
}
