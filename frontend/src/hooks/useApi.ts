import { useEffect, useState } from 'react';
import { usePlace } from '../place/PlaceContext';

export type ApiState<T> = { status: 'loading' } | { status: 'error'; error: string } | { status: 'ok'; data: T };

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
  const { plz, place } = usePlace();
  const areaKey = place?.kind === 'area' ? place.plz : null;
  const effectiveUrl = withPlaceParam(url, areaKey === null ? plz : null, areaKey);
  const [state, setState] = useState<ApiState<T>>({ status: 'loading' });

  useEffect(() => {
    let active = true;
    const controller = new AbortController();
    setState({ status: 'loading' });

    const load = async (): Promise<void> => {
      try {
        const response = await fetch(effectiveUrl, { headers: { Accept: 'application/json' }, signal: controller.signal });
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }
        const data = (await response.json()) as T;
        if (active) {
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
