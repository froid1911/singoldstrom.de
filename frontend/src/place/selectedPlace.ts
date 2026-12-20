import type { AreaLevel, PlaceLevel, ResolvedPlace } from '../api/types';

/**
 * Gewählter Ort im Frontend: bei PLZ-Auswahl die fünfstellige PLZ, bei Gebieten (Deutschland, Stadt, Bezirk, Kreis)
 * der Gebietsschlüssel in `plz` mit `kind: 'area'`. So bleibt der bestehende Kontext (PLZ für API-Parameter)
 * kompatibel, während Gebiete denselben Code-Pfad nutzen.
 */
export interface SelectedPlace {
  /** fünfstellige PLZ oder Gebietsschlüssel (wenn `kind === 'area'`) */
  plz: string;
  kind?: 'plz' | 'area';
  level?: PlaceLevel;
  name: string;
  displayName: string;
  /** Weitere Ortsnamen derselben PLZ, z. B. Mainstockheim neben Buchbrunn */
  aliases?: string[];
}

/** Gemeinsame Kennung eines Suchtreffers (PLZ oder Gebiet). */
export interface SuggestionIdentity {
  kind?: 'plz' | 'area';
  key?: string;
  plz?: string;
}

const AREA_LEVELS: readonly AreaLevel[] = ['country', 'state', 'kreis', 'city', 'district'];

export function isAreaLevel(value: unknown): value is AreaLevel {
  return typeof value === 'string' && (AREA_LEVELS as readonly string[]).includes(value);
}

export function isAreaPlace(place: Pick<SelectedPlace, 'kind'> | null | undefined): boolean {
  return place?.kind === 'area';
}

export function selectionFromDetails(details: ResolvedPlace): SelectedPlace {
  if (details.kind === 'area') {
    return {
      plz: details.key,
      kind: 'area',
      level: details.level,
      name: details.name,
      displayName: details.displayName,
    };
  }
  const aliases = (details.aliases ?? []).filter((alias): alias is string => typeof alias === 'string' && alias !== '');

  return {
    plz: details.plz,
    name: details.name,
    displayName: details.displayName,
    ...(aliases.length > 0 ? { aliases } : {}),
  };
}

export function selectionMatches(
  a: Pick<SelectedPlace, 'plz' | 'kind'> | null | undefined,
  b: Pick<SelectedPlace, 'plz' | 'kind'> | null | undefined,
): boolean {
  if (!a || !b) {
    return false;
  }
  return a.plz === b.plz && isAreaPlace(a) === isAreaPlace(b);
}

export function suggestionKey(item: SuggestionIdentity): string {
  if (item.kind === 'area') {
    return item.key ?? '';
  }
  return item.plz ?? '';
}

export function suggestionTarget(item: SuggestionIdentity): SuggestionIdentity {
  if (item.kind === 'area') {
    return { kind: 'area', key: item.key ?? '' };
  }
  return { kind: 'plz', plz: item.plz ?? '' };
}

export function placeLevelLabel(level: PlaceLevel | undefined): string {
  switch (level) {
    case 'country':
      return 'Land';
    case 'state':
      return 'Bundesland';
    case 'city':
      return 'Stadt';
    case 'district':
      return 'Bezirk';
    case 'kreis':
      return 'Kreis/Stadt';
    default:
      return 'PLZ';
  }
}

/** Kurzer Zusatz im Kontextband, null wenn der Gebietsname für sich steht (Deutschland). */
export function placeContextSuffix(place: SelectedPlace): string | null {
  if (!isAreaPlace(place)) {
    return `PLZ ${place.plz}`;
  }
  switch (place.level) {
    case 'country':
      return null;
    case 'state':
      return 'Bundesland';
    case 'city':
      return 'ganze Stadt';
    case 'district':
      return 'Bezirk';
    case 'kreis':
    case 'plz':
    default:
      return 'Kreis/Stadt';
  }
}
