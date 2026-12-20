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

/**
 * Lädt JSON von der eigenen API über den gemeinsamen Query-Client. Polling-URLs teilen sich einen Timer; der Cache
 * hält nicht pollende Antworten 30 Sekunden und dedupliziert parallele Anfragen.
 */
export function useApi<T>(url: string, pollMs?: number): ApiState<T> {
  const { plz, areaKey } = usePlace();
  const effectiveUrl = withPlaceParam(url, areaKey === null ? plz : null, areaKey);
  const [state, setState] = useState<ApiState<T>>(() => getQuerySnapshot<T>(effectiveUrl, pollMs));

  useEffect(() => {
    setState(getQuerySnapshot<T>(effectiveUrl, pollMs));
    return subscribeQuery<T>(effectiveUrl, pollMs, setState);
  }, [effectiveUrl, pollMs]);

  return state;
}
