import type { ReactNode } from 'react';
import { Co2Source } from './Co2Source';
import { ConsumptionSource } from './ConsumptionSource';
import { Footer } from './Footer';
import { Header } from './Header';
import { PlaceBanner } from './PlaceBanner';
import { Spinner } from './Spinner';
import { usePlace } from '../../place/PlaceContext';
export function PageShell({ path, children, dataStatus }: { path: string; children: ReactNode; dataStatus?: ReactNode }) {
  const { resolving } = usePlace();
  return (
    <div className="flex min-h-screen flex-col">
      <a href="#inhalt" className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:text-koenigsblau">
        Zum Inhalt springen
      </a>
      <Header path={path} />
      <PlaceBanner />
      <main id="inhalt" className="flex-1">
        {resolving ? (
          <div className="container-page py-24" role="status" aria-live="polite">
            <div className="card mx-auto flex max-w-lg flex-col items-center gap-4 p-8 text-center">
              <Spinner className="h-9 w-9 text-normal" />
              <div>
                <p className="font-semibold">Ort wird geladen …</p>
                <p className="mt-1 text-sm text-muted">
                  Daten und Karte werden vorbereitet. Beim ersten Aufruf eines Orts kann das einen Moment dauern.
                </p>
              </div>
            </div>
          </div>
        ) : (
          children
        )}
      </main>
      <Footer dataStatus={dataStatus} extraSources={<Co2Source />} consumptionSource={<ConsumptionSource />} />
    </div>
  );
}
