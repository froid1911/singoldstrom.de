import { useEffect, useState } from 'react';
import { usePlace } from '../place/PlaceContext';

export type ApiState<T> = { status: 'loading' } | { status: 'error'; error: string } | { status: 'ok'; data: T };
const CACHE_TTL_MS = 30_000;
const cache = new Map<string, { data: unknown; expiresAt: number }>();

export function clearApiCache(): void {
  cache.clear();
}

function cachedData<T>(url: string): T | null {
  const entry = cache.get(url);
  if (entry === undefined || entry.expiresAt <= Date.now()) {
    return null;
  }

  return entry.data as T;
}

/** Hängt den gewählten Ort (?plz= oder ?area=) an öffentliche API-Aufrufe an, sofern nicht schon gesetzt. */
export function withPlaceParam(url: string, plz: string | null, area: string | null = null): string {
  if (!url.startsWith('/api/') || /[?&](plz|area)=/.test(url)) {
    return url;
  }
  const param = area !== null ? `area=${encodeURIComponent(area)}` : plz !== null ? `plz=${encodeURIComponent(plz)}` : null;
  if (param === null) {
    return url;
  }
  return `${url}${url.includes('?') ? '&' : '?'}${param}`;
}

/**
 * Lädt JSON von der eigenen API. Mit pollMs wird regelmäßig neu geladen (Live-Kachel: 5 Minuten);
 * dabei bleiben die alten Daten sichtbar, bis neue da sind.
 */
 export function useApi<T>(url: string, pollMs?: number): ApiState<T> {
   const { plz, areaKey } = usePlace();
   const effectiveUrl = withPlaceParam(url, areaKey === null ? plz : null, areaKey);
   const [state, setState] = useState<ApiState<T>>(() => {
     const cached = pollMs === undefined ? cachedData<T>(effectiveUrl) : null;
     return cached === null ? { status: 'loading' } : { status: 'ok', data: cached };
   });

   useEffect(() => {
     let active = true;
     const controller = new AbortController();
     const cached = pollMs === undefined ? cachedData<T>(effectiveUrl) : null;
     if (cached !== null) {
       setState({ status: 'ok', data: cached });
       return undefined;
     }
     setState({ status: 'loading' });

    const load = async (): Promise<void> => {
      try {
        const response = await fetch(effectiveUrl, { headers: { Accept: 'application/json' }, signal: controller.signal });
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }
         const data = (await response.json()) as T;
         if (active) {
           if (pollMs === undefined) {
             cache.set(effectiveUrl, { data, expiresAt: Date.now() + CACHE_TTL_MS });
           }
           setState({ status: 'ok', data });
        }
      } catch (error) {
        if (active && !(error instanceof DOMException && error.name === 'AbortError')) {
          setState((previous) =>
            previous.status === 'ok' ? previous : { status: 'error', error: error instanceof Error ? error.message : 'Fehler' },
          );
        }
      }
    };

    void load();
    const timer = pollMs ? window.setInterval(() => void load(), pollMs) : undefined;

    return () => {
      active = false;
      controller.abort();
      if (timer !== undefined) {
        window.clearInterval(timer);
      }
    };
  }, [effectiveUrl, pollMs]);

  return state;
}
