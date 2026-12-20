import { isAreaLevel, type SelectedPlace } from './selectedPlace';

const STORAGE_KEY = 'singoldstrom.recentPlaces';
const MAX_RECENT = 3;
const PLZ_PATTERN = /^\d{5}$/;
const AREA_PATTERN = /^[a-z0-9-]{2,64}$/;

function normalizePlace(value: unknown): SelectedPlace | null {
  if (typeof value !== 'object' || value === null) {
    return null;
  }
  const candidate = value as Record<string, unknown>;
  if (
    typeof candidate.plz !== 'string' ||
    typeof candidate.name !== 'string' ||
    candidate.name === '' ||
    typeof candidate.displayName !== 'string' ||
    candidate.displayName === ''
  ) {
    return null;
  }
  if (candidate.kind === 'area') {
    if (!AREA_PATTERN.test(candidate.plz)) {
      return null;
    }
    return isAreaLevel(candidate.level)
      ? {
          plz: candidate.plz,
          kind: 'area',
          level: candidate.level,
          name: candidate.name,
          displayName: candidate.displayName,
        }
      : {
          plz: candidate.plz,
          kind: 'area',
          name: candidate.name,
          displayName: candidate.displayName,
        };
  }
  if (!PLZ_PATTERN.test(candidate.plz)) {
    return null;
  }
  return { plz: candidate.plz, name: candidate.name, displayName: candidate.displayName };
}

function selectionKey(place: SelectedPlace): string {
  return `${place.kind ?? 'plz'}:${place.plz}`;
}

/** Zuletzt gewählte Orte (höchstens drei, neueste zuerst). */
export function readRecentPlaces(): SelectedPlace[] {
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (!raw) {
      return [];
    }
    const parsed: unknown = JSON.parse(raw);
    if (!Array.isArray(parsed)) {
      return [];
    }
    const places: SelectedPlace[] = [];
    for (const item of parsed) {
      const place = normalizePlace(item);
      if (place === null || places.some((entry) => selectionKey(entry) === selectionKey(place))) {
        continue;
      }
      places.push(place);
      if (places.length >= MAX_RECENT) {
        break;
      }
    }
    return places;
  } catch {
    return [];
  }
}

export function rememberRecentPlace(place: SelectedPlace): void {
  const normalized = normalizePlace(place);
  if (normalized === null) {
    return;
  }
  const next = [normalized, ...readRecentPlaces().filter((item) => selectionKey(item) !== selectionKey(normalized))].slice(
    0,
    MAX_RECENT,
  );
  try {
    window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
  } catch {
    // Storage may be unavailable (private mode); the selection still works for this page view.
  }
}
