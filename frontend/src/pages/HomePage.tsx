import { lazy, Suspense, useEffect } from 'react';
import type { Balcony, HeatPump, BestTimes, Buildout, Generation, Market, Meta, Municipal, Records, Segments, Summary } from '../api/types';
import { BestTimesCard } from '../components/dashboard/BestTimesCard';
import { GreenHint } from '../components/dashboard/GreenHint';
import { HeatPumpCard } from '../components/dashboard/HeatPumpCard';
import { KpiRow, summaryKpis } from '../components/dashboard/KpiRow';
import { LiveTile } from '../components/dashboard/LiveTile';
import { RecordHint } from '../components/dashboard/RecordHint';
import { ReviewTeaser } from '../components/dashboard/ReviewTeaser';
import { MunicipalSection } from '../components/dashboard/MunicipalSection';
import { Placeholder } from '../components/dashboard/Placeholder';
import { SegmentTable } from '../components/dashboard/SegmentTable';
import { StaleBanner } from '../components/dashboard/StaleBanner';
import { PlaceSearch } from '../components/place/PlaceSearch';
import { useApi } from '../hooks/useApi';
import { usePlace } from '../place/PlaceContext';
import { selectionFromDetails } from '../place/selectedPlace';

// Recharts ist groß: Charts erst nachladen, damit Live-Zahl und KPIs sofort stehen
const DayChart = lazy(() => import('../components/dashboard/DayChart').then((module) => ({ default: module.DayChart })));
const BuildoutChart = lazy(() => import('../components/dashboard/BuildoutChart').then((module) => ({ default: module.BuildoutChart })));
const BalconyCard = lazy(() => import('../components/dashboard/BalconyCard').then((module) => ({ default: module.BalconyCard })));
const MarketCard = lazy(() => import('../components/dashboard/MarketCard').then((module) => ({ default: module.MarketCard })));

/** Live-Daten alle 5 Minuten neu laden */
export const POLL_MS = 5 * 60 * 1000;

export function HomePage() {
  const { place, placeName, setPlace } = usePlace();
  useEffect(() => {
    document.title = `Singoldstrom – Sonnenstrom in ${placeName}`;
  }, [placeName]);
  const summary = useApi<Summary>('/api/summary', POLL_MS);
  const generation = useApi<Generation>('/api/generation', POLL_MS);
  const buildout = useApi<Buildout>('/api/buildout');
  const segments = useApi<Segments>('/api/segments');
  const bestTimes = useApi<BestTimes>('/api/best-times', POLL_MS);
  const market = useApi<Market>('/api/market', POLL_MS);
  const meta = useApi<Meta>('/api/meta');
  const municipal = useApi<Municipal>('/api/municipal');
  const records = useApi<Records>('/api/records');
  const balcony = useApi<Balcony>('/api/balcony');
  const heatPump = useApi<HeatPump>('/api/heat-pump', POLL_MS);

  return (
    <>
      <div className="bg-hero pb-20 pt-6">
        {place === null ? (
          <div className="container-page mb-6">
            <div className="flex flex-col gap-3 rounded-card border border-hero-line bg-hero-card p-4 sm:flex-row sm:items-center sm:justify-between">
              <div className="max-w-md">
                <p className="text-sm font-semibold text-white">Für deinen Ort</p>
                <p className="mt-1 text-xs text-hero-muted">
                  Ort, Bezirk oder PLZ eingeben – z. B. Berlin, Lichtenberg, Deutschland oder 10317.
                </p>
              </div>
              <div className="sm:w-80 sm:shrink-0">
                <PlaceSearch
                  label="Ort, Bezirk oder PLZ"
                  placeholder="z. B. Berlin, Lichtenberg oder 10317"
                  showLocate
                  onSelect={(details) => {
                    setPlace(details.isDefault ? null : selectionFromDetails(details));
                  }}
                />
              </div>
            </div>
          </div>
        ) : null}
        {summary.status === 'ok' && summary.data.pv.unitCount === 0 ? (
          <div className="container-page mb-6">
            <div role="status" className="flex gap-3 rounded-tile border border-hero-line bg-hero-card px-4 py-3 text-sm text-white">
              <svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" className="mt-0.5 shrink-0">
                <circle cx="12" cy="12" r="9" />
                <path d="M12 11v5M12 8v.5" strokeLinecap="round" />
              </svg>
              <p>Für {placeName} liegen noch keine Anlagendaten vor.</p>
            </div>
          </div>
        ) : null}
        {summary.status === 'ok' && summary.data.dataStatus.stale ? <StaleBanner problems={summary.data.dataStatus.problems} /> : null}
        <div className="container-page grid grid-cols-[minmax(0,1fr)] gap-8 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:items-center">
          <LiveTile
            live={summary.status === 'ok' ? summary.data.live : null}
            consumption={summary.status === 'ok' ? summary.data.consumption : null}
            equivalents={meta.status === 'ok' ? meta.data.equivalents : undefined}
            co2={meta.status === 'ok' ? meta.data.co2 : null}
            error={summary.status === 'error'}
          />
          {generation.status === 'ok' ? (
            <Suspense fallback={<Placeholder state="loading" label="Tagesverlauf" dark />}>
              <DayChart generation={generation.data} />
            </Suspense>
          ) : (
            <Placeholder state={generation.status} label="Tagesverlauf" dark />
          )}
        </div>
      </div>

      {summary.status === 'ok' ? <KpiRow kpis={summaryKpis(summary.data)} /> : null}
      {summary.status === 'ok' && summary.data.live.greenCharging ? <GreenHint /> : null}
      {records.status === 'ok' ? <RecordHint records={records.data} /> : null}
      <ReviewTeaser />

      <div id="beste-zeit" className="container-page mt-8 scroll-mt-6">
        {bestTimes.status === 'ok' ? (
          <BestTimesCard bestTimes={bestTimes.data} />
        ) : (
          <Placeholder state={bestTimes.status} label="Beste Zeit für Strom" />
        )}
      </div>

      <div className="container-page mt-8">
        {market.status === 'ok' ? (
          <Suspense fallback={<Placeholder state="loading" label="Sonnenstrom am Strommarkt" />}>
            <MarketCard market={market.data} />
          </Suspense>
        ) : (
          <Placeholder state={market.status} label="Sonnenstrom am Strommarkt" />
        )}
      </div>

      <div className="container-page mt-8 grid grid-cols-[minmax(0,1fr)] gap-8 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
        {buildout.status === 'ok' && summary.status === 'ok' ? (
          <Suspense fallback={<Placeholder state="loading" label="Ausbau" />}>
            <BuildoutChart years={buildout.data.years} currentYear={summary.data.year} latestChanges={buildout.data.latestChanges} />
          </Suspense>
        ) : (
          <Placeholder state={buildout.status === 'error' ? 'error' : 'loading'} label="Ausbau" />
        )}
        <div className="space-y-8">
          {segments.status === 'ok' ? (
            <SegmentTable segments={segments.data} />
          ) : (
            <Placeholder state={segments.status} label="Nutzungsbereiche" />
          )}
          {balcony.status === 'ok' ? (
            <Suspense fallback={<Placeholder state="loading" label="Balkonkraftwerke" />}>
              <BalconyCard data={balcony.data} />
            </Suspense>
          ) : null}
        </div>
      </div>

      {municipal.status === 'ok' && municipal.data.units.length > 0 ? (
        <div className="container-page mt-8">
          <MunicipalSection data={municipal.data} />
        </div>
      ) : null}
      {/* Wärmepumpen-Wetter steht das ganze Jahr am Ende (Entscheidung des Betreibers) */}
      {heatPump.status === 'ok' ? (
        <div className="container-page mt-8">
          <HeatPumpCard data={heatPump.data} />
        </div>
      ) : null}
    </>
  );
}
