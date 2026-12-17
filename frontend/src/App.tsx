import type { ReactElement } from 'react';
import { PageShell } from './components/layout/PageShell';
import { HomePage } from './pages/HomePage';
import { ImprintPage } from './pages/ImprintPage';
import { NotFoundPage } from './pages/NotFoundPage';
import { PrivacyPage } from './pages/PrivacyPage';

const ROUTES: Record<string, { title: string; render: () => ReactElement }> = {
  '/': { title: 'Singoldstrom – Sonnenstrom in Schwabmünchen', render: () => <HomePage /> },
  '/impressum': { title: 'Impressum – Singoldstrom', render: () => <ImprintPage /> },
  '/datenschutz': { title: 'Datenschutz – Singoldstrom', render: () => <PrivacyPage /> },
};

export function normalizePath(path: string): string {
  const trimmed = path.replace(/\/+$/, '');
  return trimmed === '' ? '/' : trimmed;
}

export function App({ path }: { path: string }) {
  const normalized = normalizePath(path);
  const route = ROUTES[normalized];
  if (route) {
    document.title = route.title;
  }

  return <PageShell path={normalized}>{route ? route.render() : <NotFoundPage />}</PageShell>;
}
