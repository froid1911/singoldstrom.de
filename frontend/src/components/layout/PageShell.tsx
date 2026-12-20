import type { ReactNode } from 'react';
import { Co2Source } from './Co2Source';
import { ConsumptionSource } from './ConsumptionSource';
import { Footer } from './Footer';
import { Header } from './Header';
import { PlaceBanner } from './PlaceBanner';

export function PageShell({ path, children, dataStatus }: { path: string; children: ReactNode; dataStatus?: ReactNode }) {
  return (
    <div className="flex min-h-screen flex-col">
      <a href="#inhalt" className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-white focus:px-4 focus:py-2 focus:text-koenigsblau">
        Zum Inhalt springen
      </a>
      <Header path={path} />
      <PlaceBanner />
      <main id="inhalt" className="flex-1">
        {children}
      </main>
      <Footer dataStatus={dataStatus} extraSources={<Co2Source />} consumptionSource={<ConsumptionSource />} />
    </div>
  );
}
