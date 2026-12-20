import { useEffect, useState } from 'react';
import { getQuerySnapshot, subscribeQuery, type QueryState } from '../api/queryClient';
import { usePlace } from '../place/PlaceContext';

export type ApiState<T> = QueryState<T>;
export { clearApiCache } from '../api/queryClient';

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

export interface UseApiOptions {
  /** Polling pausiert, solange der Tab nicht sichtbar ist */
  pauseWhenHidden?: boolean;
  /** false: gar nicht laden, der Zustand bleibt „loading“ (Kiosk: nur, was eine gewählte Ansicht braucht) */
  enabled?: boolean;
}

/**
 * Lädt JSON von der eigenen API über den gemeinsamen Query-Client. Polling-URLs teilen sich einen Timer; der Cache
 * hält nicht pollende Antworten 30 Sekunden und dedupliziert parallele Anfragen. Mit pauseWhenHidden ruht das
 * Nachladen, solange der Tab nicht sichtbar ist und holt beim Zurückkehren nach. Mit enabled: false wird gar nicht
 * geladen.
 */
export function useApi<T>(url: string, pollMs?: number, options?: UseApiOptions): ApiState<T> {
  const { plz, areaKey } = usePlace();
  const effectiveUrl = withPlaceParam(url, areaKey === null ? plz : null, areaKey);
  const pauseWhenHidden = options?.pauseWhenHidden === true;
  const enabled = options?.enabled !== false;
  const [state, setState] = useState<ApiState<T>>(() =>
    enabled && !pauseWhenHidden ? getQuerySnapshot<T>(effectiveUrl, pollMs) : { status: 'loading' },
  );

  useEffect(() => {
    if (!enabled) {
      setState({ status: 'loading' });
      return undefined;
    }
    if (!pauseWhenHidden) {
      setState(getQuerySnapshot<T>(effectiveUrl, pollMs));
      return subscribeQuery<T>(effectiveUrl, pollMs, setState);
    }

    let active = true;
    const controller = new AbortController();

    const load = async (): Promise<void> => {
      try {
        const response = await fetch(effectiveUrl, {
          headers: { Accept: 'application/json' },
          signal: controller.signal,
        });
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
    const hidden = (): boolean => document.visibilityState === 'hidden';
    const timer = pollMs
      ? window.setInterval(() => {
          if (!hidden()) {
            void load();
          }
        }, pollMs)
      : undefined;
    const onVisible = (): void => {
      if (!hidden()) {
        void load();
      }
    };
    if (pollMs) {
      document.addEventListener('visibilitychange', onVisible);
    }

    return () => {
      active = false;
      controller.abort();
      document.removeEventListener('visibilitychange', onVisible);
      if (timer !== undefined) {
        window.clearInterval(timer);
      }
    };
  }, [effectiveUrl, pollMs, pauseWhenHidden, enabled]);

  return state;
}
