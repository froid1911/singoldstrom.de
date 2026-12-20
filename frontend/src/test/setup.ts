import '@testing-library/jest-dom/vitest';
import { cleanup, configure } from '@testing-library/react';
import { afterEach, vi } from 'vitest';
import { clearApiCache } from '../hooks/useApi';

// Charts are loaded with React.lazy; on a busy or cold worker the dynamic import
// (Recharts) can take longer than the default 1000 ms of the findBy* queries.
configure({ asyncUtilTimeout: 5000 });

// Vom Server-Template gerenderte Schnellwahl; Tests setzen denselben Vertrag.
const quickPicks = document.createElement('script');
quickPicks.id = 'place-quick-picks';
quickPicks.type = 'application/json';
quickPicks.textContent = JSON.stringify([
  { key: 'de', name: 'Deutschland' },
  { key: 'stadt-berlin', name: 'Berlin' },
  { key: 'stadt-hamburg', name: 'Hamburg' },
  { key: 'stadt-muenchen', name: 'München' },
  { key: 'stadt-koeln', name: 'Köln' },
  { key: 'stadt-frankfurt-am-main', name: 'Frankfurt' },
  { key: 'stadt-stuttgart', name: 'Stuttgart' },
  { key: 'stadt-leipzig', name: 'Leipzig' },
  { key: 'stadt-dresden', name: 'Dresden' },
]);
document.head.appendChild(quickPicks);

afterEach(() => {
  cleanup();
  clearApiCache();
  vi.restoreAllMocks();
  vi.unstubAllGlobals();
  vi.useRealTimers();
  window.localStorage.clear();
  document.documentElement.removeAttribute('data-theme');
});

// jsdom has no matchMedia
if (!window.matchMedia) {
  Object.defineProperty(window, 'matchMedia', {
    writable: true,
    value: (query: string): MediaQueryList => ({
      matches: false,
      media: query,
      onchange: null,
      addListener: () => undefined,
      removeListener: () => undefined,
      addEventListener: () => undefined,
      removeEventListener: () => undefined,
      dispatchEvent: () => false,
    }),
  });
}

// Recharts' ResponsiveContainer braucht ResizeObserver, jsdom hat keinen
if (!('ResizeObserver' in window)) {
  class ResizeObserverStub {
    observe(): void {}
    unobserve(): void {}
    disconnect(): void {}
  }
  Object.defineProperty(window, 'ResizeObserver', { writable: true, value: ResizeObserverStub });
  Object.defineProperty(globalThis, 'ResizeObserver', { writable: true, value: ResizeObserverStub });
}
