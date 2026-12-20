import type {
  AreaDetails,
  PlaceDetails,
  PlaceInfo,
  PlaceNearbyResponse,
  PlaceSearchResponse,
  PlaceSuggestion,
  ResolvedPlace,
} from '../api/types';

/** Fehler mit einer Meldung, die direkt im Ortswechsler angezeigt werden kann. */
export class PlaceLookupError extends Error {}

function isAbort(error: unknown, signal?: AbortSignal): boolean {
  return signal?.aborted === true || (error instanceof DOMException && error.name === 'AbortError');
}

async function requestPlace(url: string, notFoundMessage: string, signal?: AbortSignal): Promise<ResolvedPlace> {
  let response: Response;
  try {
    response = await fetch(url, { headers: { Accept: 'application/json' }, signal: signal ?? null });
  } catch (error) {
    if (isAbort(error, signal)) {
      throw error;
    }
    throw new PlaceLookupError('Ort konnte nicht geladen werden.');
  }
  if (response.status === 404) {
    throw new PlaceLookupError(notFoundMessage);
  }
  if (response.status === 503) {
    throw new PlaceLookupError('Ortsdienst gerade nicht erreichbar. Bitte nochmal versuchen.');
  }
  if (!response.ok) {
    throw new PlaceLookupError('Ort konnte nicht geladen werden.');
  }
  try {
    return (await response.json()) as ResolvedPlace;
  } catch {
    throw new PlaceLookupError('Ort konnte nicht geladen werden.');
  }
}

/** Liefert die Ortsdetails einer PLZ und legt den Ort bei Bedarf an (schnell über das PLZ-Verzeichnis). */
export function fetchPlaceDetails(plz: string, signal?: AbortSignal): Promise<PlaceDetails> {
  return requestPlace(`/api/places/${encodeURIComponent(plz)}`, 'Diese PLZ wurde nicht gefunden.', signal) as Promise<PlaceDetails>;
}

/** Liefert die Details eines Gebiets (Deutschland, Bundesland, Kreis/Stadt, Berliner Bezirk). */
export function fetchAreaDetails(key: string, signal?: AbortSignal): Promise<AreaDetails> {
  return requestPlace(`/api/areas/${encodeURIComponent(key)}`, 'Dieses Gebiet wurde nicht gefunden.', signal) as Promise<AreaDetails>;
}

/** Lädt die Details zu einem Suchtreffer (PLZ oder Gebiet). */
export function fetchResolvedPlace(
  target: { kind?: 'plz' | 'area'; key?: string; plz?: string },
  signal?: AbortSignal,
): Promise<ResolvedPlace> {
  if (target.kind === 'area') {
    return fetchAreaDetails(target.key ?? target.plz ?? '', signal);
  }
  return fetchPlaceDetails(target.plz ?? target.key ?? '', signal);
}

/** Liefert Vorschläge zu PLZ-Präfix oder Ortsname (inklusive ganzer Orte und Bezirke). */
export async function fetchPlaceSuggestions(query: string, signal: AbortSignal): Promise<PlaceSuggestion[]> {
  const response = await fetch(`/api/places/search?q=${encodeURIComponent(query)}`, {
    headers: { Accept: 'application/json' },
    signal,
  });
  if (!response.ok) {
    throw new PlaceLookupError('Ortssuche gerade nicht verfügbar.');
  }
  const data = (await response.json()) as PlaceSearchResponse;
  return Array.isArray(data.results) ? data.results : [];
}

/** Liefert die nächstgelegene deutsche PLZ zu Koordinaten (aus dem eigenen Verzeichnis, ohne Dritte). */
export async function fetchNearbyPlace(
  latitude: number,
  longitude: number,
  signal?: AbortSignal,
): Promise<PlaceInfo> {
  let response: Response;
  try {
    response = await fetch(`/api/places/nearby?latitude=${latitude}&longitude=${longitude}`, {
      headers: { Accept: 'application/json' },
      signal: signal ?? null,
    });
  } catch (error) {
    if (isAbort(error, signal)) {
      throw error;
    }
    throw new PlaceLookupError('Standort konnte nicht zugeordnet werden.');
  }
  if (response.status === 404) {
    throw new PlaceLookupError('Kein Ort in der Nähe gefunden.');
  }
  if (!response.ok) {
    throw new PlaceLookupError('Standort konnte nicht zugeordnet werden.');
  }
  const data = (await response.json()) as PlaceNearbyResponse;
  if (!data.place) {
    throw new PlaceLookupError('Standort konnte nicht zugeordnet werden.');
  }
  return data.place;
}

/** Fragt den Browser nach dem aktuellen Standort (nur nach ausdrücklichem Klick). */
export function requestBrowserPosition(): Promise<{ latitude: number; longitude: number }> {
  return new Promise((resolve, reject) => {
    if (!('geolocation' in navigator) || !navigator.geolocation) {
      reject(new PlaceLookupError('Standortbestimmung wird von diesem Browser nicht unterstützt.'));
      return;
    }
    navigator.geolocation.getCurrentPosition(
      (position) => resolve({ latitude: position.coords.latitude, longitude: position.coords.longitude }),
      () => reject(new PlaceLookupError('Standort nicht verfügbar. Bitte Zugriff erlauben oder PLZ eingeben.')),
      { enableHighAccuracy: false, timeout: 10000, maximumAge: 300000 },
    );
  });
}
