import { createContext, useCallback, useContext, useEffect, useRef, useState, type ReactNode } from 'react';
import type { ResolvedPlace } from '../api/types';
import {
  isAreaLevel,
  selectionFromDetails,
  selectionMatches,
  type SelectedPlace,
} from './selectedPlace';

export type { SelectedPlace } from './selectedPlace';

interface PlaceContextValue {
  place: SelectedPlace | null;
  /** fünfstellige PLZ oder Gebietsschlüssel des gewählten Orts */
  plz: string | null;
  /** Gebietsschlüssel für ?area=, auch während ein Deep-Link noch aufgelöst wird */
  areaKey: string | null;
  placeName: string;
  /** Name des Standardorts aus dem Server-Template */
  defaultPlaceName: string;
  /** true, solange ein Deep-Link bzw. gespeicherter Ort noch aufgelöst wird */
  resolving: boolean;
  setPlace(place: SelectedPlace | null): void;
}

const FALLBACK_PLACE_NAME = 'Schwabmünchen';
const STORAGE_KEY = 'singoldstrom.place';

function readDefaultPlaceName(): string {
  const meta = document.querySelector('meta[name="default-place-name"]');
  const content = meta?.getAttribute('content')?.trim() ?? '';
  return content === '' ? FALLBACK_PLACE_NAME : content;
}
const PLZ_PATTERN = /^\d{5}$/;
const AREA_PATTERN = /^[a-z0-9-]{2,64}$/;

const PlaceContext = createContext<PlaceContextValue>({
  place: null,
  plz: null,
  areaKey: null,
  placeName: FALLBACK_PLACE_NAME,
  defaultPlaceName: FALLBACK_PLACE_NAME,
  resolving: false,
  setPlace: () => undefined,
});

interface SelectionKey {
  key: string;
  kind: 'plz' | 'area';
}

function readUrlSelection(): SelectionKey | null {
  const params = new URLSearchParams(window.location.search);
  const area = params.get('area')?.trim() ?? '';
  if (AREA_PATTERN.test(area)) {
    return { key: area, kind: 'area' };
  }
  const plz = params.get('plz')?.trim() ?? '';
  return PLZ_PATTERN.test(plz) ? { key: plz, kind: 'plz' } : null;
}

interface StoredSelection {
  selection: SelectionKey | null;
  place: SelectedPlace | null;
}

function parseStoredPlace(candidate: Record<string, unknown>): SelectedPlace | null {
  if (typeof candidate.plz !== 'string' || typeof candidate.name !== 'string' || candidate.name === '') {
    return null;
  }
  if (typeof candidate.displayName !== 'string' || candidate.displayName === '') {
    return null;
  }
  if (candidate.kind === 'area') {
    if (!AREA_PATTERN.test(candidate.plz)) {
      return null;
    }
    const base = {
      plz: candidate.plz,
      kind: 'area' as const,
      name: candidate.name,
      displayName: candidate.displayName,
    };
    return isAreaLevel(candidate.level) ? { ...base, level: candidate.level } : base;
  }
  if (!PLZ_PATTERN.test(candidate.plz)) {
    return null;
  }
  const aliases = Array.isArray(candidate.aliases)
    ? candidate.aliases.filter((alias): alias is string => typeof alias === 'string' && alias !== '')
    : [];
  return {
    plz: candidate.plz,
    name: candidate.name,
    displayName: candidate.displayName,
    ...(aliases.length > 0 ? { aliases } : {}),
  };
}

function readStoredSelection(): StoredSelection {
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (!raw) {
      return { selection: null, place: null };
    }
    const parsed: unknown = JSON.parse(raw);
    if (typeof parsed !== 'object' || parsed === null) {
      return { selection: null, place: null };
    }
    const candidate = parsed as Record<string, unknown>;
    const isArea = candidate.kind === 'area';
    const key = typeof candidate.plz === 'string' ? candidate.plz : '';
    if (!(isArea ? AREA_PATTERN.test(key) : PLZ_PATTERN.test(key))) {
      return { selection: null, place: null };
    }
    const selection: SelectionKey = { key, kind: isArea ? 'area' : 'plz' };
    return { selection, place: parseStoredPlace(candidate) };
  } catch {
    return { selection: null, place: null };
  }
}

function writeStoredPlace(place: SelectedPlace | null): void {
  try {
    if (place === null) {
      window.localStorage.removeItem(STORAGE_KEY);
    } else if (place.kind === 'area') {
      window.localStorage.setItem(
        STORAGE_KEY,
        JSON.stringify({ plz: place.plz, kind: 'area', level: place.level, name: place.name, displayName: place.displayName }),
      );
    } else {
      window.localStorage.setItem(
        STORAGE_KEY,
        JSON.stringify({
          plz: place.plz,
          name: place.name,
          displayName: place.displayName,
          ...(place.aliases && place.aliases.length > 0 ? { aliases: place.aliases } : {}),
        }),
      );
    }
  } catch {
    // Storage may be unavailable (private mode); the selection still works for this page view.
  }
}

function refreshResource(place: SelectedPlace): string {
  return place.kind === 'area'
    ? `/api/areas/${encodeURIComponent(place.plz)}/refresh`
    : `/api/places/${encodeURIComponent(place.plz)}/refresh`;
}

async function preparePlace(place: SelectedPlace, signal?: AbortSignal): Promise<void> {
  try {
    await fetch(refreshResource(place), {
      method: 'POST',
      headers: { Accept: 'application/json' },
      signal: signal ?? null,
    });
  } catch {
    // Preparation is best effort; the normal read endpoints still work if the refresh fails.
  }
}

function replaceUrlSelection(next: SelectedPlace | null): void {
  const url = new URL(window.location.href);
  url.searchParams.delete('plz');
  url.searchParams.delete('area');
  if (next !== null) {
    if (next.kind === 'area') {
      url.searchParams.set('area', next.plz);
    } else {
      url.searchParams.set('plz', next.plz);
    }
  }
  window.history.replaceState(null, '', `${url.pathname}${url.search}${url.hash}`);
}

interface InitialState {
  selection: SelectionKey | null;
  place: SelectedPlace | null;
  needsFetch: boolean;
}

function readInitialState(): InitialState {
  const urlSelection = readUrlSelection();
  const stored = readStoredSelection();
  if (urlSelection !== null) {
    return {
      selection: urlSelection,
      place: stored.place !== null && selectionMatches(stored.place, { plz: urlSelection.key, kind: urlSelection.kind }) ? stored.place : null,
      needsFetch: true,
    };
  }
  if (stored.selection !== null) {
    return { selection: stored.selection, place: stored.place, needsFetch: true };
  }
  return { selection: null, place: null, needsFetch: false };
}

export function PlaceProvider({ children }: { children: ReactNode }) {
  const [initial] = useState(readInitialState);
  const [defaultPlaceName] = useState(readDefaultPlaceName);
  const [place, setPlaceState] = useState<SelectedPlace | null>(initial.place);
  const [key, setKey] = useState<string | null>(initial.selection?.key ?? null);
  const [selectionKind, setSelectionKind] = useState<'area' | 'plz' | null>(initial.selection?.kind ?? null);
  const [resolving, setResolving] = useState(initial.needsFetch && initial.place === null);
  const pendingFetch = useRef<AbortController | null>(null);
  const pendingRefresh = useRef<AbortController | null>(null);

  const applyPlace = useCallback((next: SelectedPlace | null): void => {
    setPlaceState(next);
    setKey(next?.plz ?? null);
    setSelectionKind(next === null ? null : next.kind === 'area' ? 'area' : 'plz');
    setResolving(false);
    writeStoredPlace(next);
    replaceUrlSelection(next);
  }, []);

  const setPlace = useCallback(
    (next: SelectedPlace | null) => {
      pendingFetch.current?.abort();
      pendingFetch.current = null;
      pendingRefresh.current?.abort();
      pendingRefresh.current = null;
      if (next === null) {
        applyPlace(null);
        return;
      }
      const controller = new AbortController();
      pendingRefresh.current = controller;
      setResolving(true);
      void preparePlace(next, controller.signal).finally(() => {
        if (pendingRefresh.current !== controller) {
          return;
        }
        pendingRefresh.current = null;
        if (!controller.signal.aborted) {
          applyPlace(next);
        }
      });
    },
    [applyPlace],
  );

  useEffect(() => {
    if (!initial.needsFetch || initial.selection === null) {
      return undefined;
    }
    const controller = new AbortController();
    pendingFetch.current = controller;
    let active = true;
    const resource =
      initial.selection.kind === 'area'
        ? `/api/areas/${encodeURIComponent(initial.selection.key)}`
        : `/api/places/${encodeURIComponent(initial.selection.key)}`;

    const load = async (): Promise<void> => {
      try {
        const response = await fetch(resource, {
          headers: { Accept: 'application/json' },
          signal: controller.signal,
        });
        if (!response.ok) {
          throw new Error(`HTTP ${response.status}`);
        }
        const data = (await response.json()) as ResolvedPlace;
        if (!active) {
          return;
        }
        const next = data.isDefault ? null : selectionFromDetails(data);
        if (next !== null) {
          await preparePlace(next, controller.signal);
          if (!active || controller.signal.aborted) {
            return;
          }
        }
        applyPlace(next);
      } catch (error) {
        if (!active || controller.signal.aborted || (error instanceof DOMException && error.name === 'AbortError')) {
          return;
        }
        setPlaceState(null);
        setKey(null);
        setSelectionKind(null);
        setResolving(false);
        writeStoredPlace(null);
        replaceUrlSelection(null);
      } finally {
        if (pendingFetch.current === controller) {
          pendingFetch.current = null;
        }
      }
    };

    void load();
    return () => {
      active = false;
      controller.abort();
      pendingRefresh.current?.abort();
      if (pendingFetch.current === controller) {
        pendingFetch.current = null;
      }
    };
  }, [initial, applyPlace]);

  return (
    <PlaceContext.Provider
      value={{
        place,
        plz: key,
        areaKey: selectionKind === 'area' ? key : null,
        placeName: place ? place.displayName : defaultPlaceName,
        defaultPlaceName,
        resolving,
        setPlace,
      }}
    >
      {children}
    </PlaceContext.Provider>
  );
}

export function usePlace(): PlaceContextValue {
  return useContext(PlaceContext);
}
