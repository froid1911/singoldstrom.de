import { useEffect, useId, useRef, useState } from 'react';
import type { ResolvedPlace } from '../../api/types';
import { fetchResolvedPlace, PlaceLookupError } from '../../place/placeLookup';
import { usePlace, type SelectedPlace } from '../../place/PlaceContext';
import { readRecentPlaces, rememberRecentPlace } from '../../place/recentPlaces';
import {
  isAreaPlace,
  placeLevelLabel,
  selectionFromDetails,
  selectionMatches,
} from '../../place/selectedPlace';
import { PlaceSearch } from '../place/PlaceSearch';
import { Spinner } from './Spinner';

interface QuickPick {
  key: string;
  name: string;
}

function readQuickPicks(): QuickPick[] {
  const element = document.getElementById('place-quick-picks');
  if (element === null) {
    return [];
  }
  try {
    const parsed: unknown = JSON.parse(element.textContent ?? '');
    if (!Array.isArray(parsed)) {
      return [];
    }
    const picks: QuickPick[] = [];
    for (const item of parsed) {
      if (
        typeof item === 'object'
        && item !== null
        && 'key' in item
        && typeof item.key === 'string'
        && item.key !== ''
        && 'name' in item
        && typeof item.name === 'string'
        && item.name !== ''
      ) {
        picks.push({ key: item.key, name: item.name });
      }
    }
    return picks;
  } catch {
    return [];
  }
}

/** Ortswechsler im Header: öffnet ein Panel (mobil als Bottom-Sheet) mit Suche, Schnellwahl und Standort. */
export function PlaceSwitcher() {
  const { place, setPlace, defaultPlaceName } = usePlace();
  const [quickPicks] = useState(readQuickPicks);
  const [open, setOpen] = useState(false);
  const [announcement, setAnnouncement] = useState('');
  const [recent, setRecent] = useState<SelectedPlace[]>([]);
  const [chipError, setChipError] = useState<string | null>(null);
  const [choosing, setChoosing] = useState(false);
  const panelId = useId();
  const containerRef = useRef<HTMLDivElement>(null);
  const buttonRef = useRef<HTMLButtonElement>(null);
  const currentName = place ? (isAreaPlace(place) ? place.displayName : place.name) : defaultPlaceName;
  const currentLabel = place ? place.displayName : defaultPlaceName;

  useEffect(() => {
    if (!open) {
      return undefined;
    }
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        setOpen(false);
        setChipError(null);
        buttonRef.current?.focus();
      }
    };
    const onPointerDown = (event: PointerEvent) => {
      if (containerRef.current && !containerRef.current.contains(event.target as Node)) {
        setOpen(false);
        setChipError(null);
      }
    };
    document.addEventListener('keydown', onKeyDown);
    document.addEventListener('pointerdown', onPointerDown);
    return () => {
      document.removeEventListener('keydown', onKeyDown);
      document.removeEventListener('pointerdown', onPointerDown);
    };
  }, [open]);

  const close = (): void => {
    setOpen(false);
    setChipError(null);
  };

  const applyDetails = (details: ResolvedPlace): void => {
    if (details.isDefault) {
      resetToDefault();
      return;
    }
    setPlace(selectionFromDetails(details));
    setAnnouncement(`Daten für ${details.displayName} werden angezeigt.`);
    setOpen(false);
    setChipError(null);
    buttonRef.current?.focus();
  };

  const resetToDefault = (): void => {
    setPlace(null);
    setAnnouncement(`Daten für ${defaultPlaceName} werden angezeigt.`);
    setOpen(false);
    setChipError(null);
    buttonRef.current?.focus();
  };

  const chooseTarget = async (target: { kind?: 'plz' | 'area'; key?: string; plz?: string }): Promise<void> => {
    if (choosing) {
      return;
    }
    setChoosing(true);
    setChipError(null);
    try {
      const details = await fetchResolvedPlace(target);
      if (!details.isDefault) {
        rememberRecentPlace(selectionFromDetails(details));
      }
      applyDetails(details);
    } catch (cause) {
      setChipError(cause instanceof PlaceLookupError ? cause.message : 'Ort konnte nicht geladen werden.');
    } finally {
      setChoosing(false);
    }
  };

  const chooseSelection = (item: SelectedPlace): Promise<void> =>
    chooseTarget(isAreaPlace(item) ? { kind: 'area', key: item.plz } : { kind: 'plz', plz: item.plz });

  const toggle = (): void => {
    if (open) {
      close();
      return;
    }
    setRecent(readRecentPlaces());
    setChipError(null);
    setOpen(true);
  };

  const recentItems = recent.filter((item) => !selectionMatches(item, place));
  const currentQuickPick = place?.kind === 'area' ? place.plz : null;

  return (
    <div ref={containerRef} className="relative shrink-0">
      <button
        ref={buttonRef}
        type="button"
        aria-expanded={open}
        aria-controls={panelId}
        aria-label={`Ort ändern: ${currentLabel}`}
        onClick={toggle}
        className="inline-flex min-h-11 items-center gap-1.5 rounded-full bg-hero-card px-3 text-sm font-semibold text-white ring-1 ring-transparent hover:ring-hero-line focus-visible:ring-white"
      >
        <PinIcon />
        <span className="max-w-24 truncate sm:max-w-40">{currentName}</span>
        <ChevronIcon />
      </button>
      <span role="status" aria-live="polite" className="sr-only">
        {announcement}
      </span>
      {open ? (
        <>
          <div className="fixed inset-0 z-40 bg-black/50 sm:hidden" onClick={close} aria-hidden="true" />
          <div
            id={panelId}
            role="dialog"
            aria-label="Ort wechseln"
            className="fixed inset-x-0 bottom-0 z-50 max-h-[85vh] overflow-y-auto rounded-t-2xl border border-hero-line bg-hero-card px-4 pt-4 pb-[max(1rem,env(safe-area-inset-bottom))] text-white shadow-card sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:bottom-auto sm:mt-2 sm:w-96 sm:max-h-none sm:overflow-visible sm:rounded-card"
          >
            <div className="flex items-center justify-between gap-2">
              <h2 className="text-sm font-semibold">Ort wechseln</h2>
              <button
                type="button"
                onClick={close}
                aria-label="Schließen"
                className="inline-flex h-11 w-11 items-center justify-center rounded-full text-hero-muted hover:bg-hero hover:text-white"
              >
                <svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round">
                  <path d="M6 6l12 12M18 6L6 18" />
                </svg>
              </button>
            </div>
            <div className="mt-1">
              <PlaceSearch
                label="Ort, Bezirk oder PLZ"
                hint="z. B. Berlin, Lichtenberg oder 10317"
                placeholder="Ort, Bezirk oder PLZ eingeben"
                autoFocus
                showLocate
                onSelect={applyDetails}
                onEscape={close}
              />
            </div>
            {recentItems.length > 0 ? (
              <div className="mt-4">
                <p className="text-xs font-semibold tracking-wide text-hero-muted uppercase">Zuletzt</p>
                <div className="mt-2 flex flex-wrap gap-2">
                  {recentItems.map((item) => (
                    <button
                      key={`${item.kind ?? 'plz'}:${item.plz}`}
                      type="button"
                      disabled={choosing}
                      onClick={() => {
                        void chooseSelection(item);
                      }}
                      className="inline-flex min-h-11 items-center gap-1.5 rounded-full border border-hero-line px-3 text-sm hover:border-white disabled:opacity-60"
                    >
                      {item.displayName}{' '}
                      <span className="text-xs text-hero-muted">
                        {isAreaPlace(item) ? placeLevelLabel(item.level) : item.plz}
                      </span>
                    </button>
                  ))}
                </div>
              </div>
            ) : null}
            {place !== null ? (
              <button
                type="button"
                onClick={resetToDefault}
                className="mt-3 inline-flex min-h-11 items-center text-sm text-hero-muted underline hover:text-white"
              >
                Standardort ({defaultPlaceName})
              </button>
            ) : null}
            <div className="mt-4">
              <p className="text-xs font-semibold tracking-wide text-hero-muted uppercase">Schnellwahl</p>
              <div className="mt-2 flex flex-wrap gap-2">
                {quickPicks.map((item) => (
                  <button
                    key={item.key}
                    type="button"
                    disabled={choosing || currentQuickPick === item.key}
                    onClick={() => {
                      void chooseTarget({ kind: 'area', key: item.key });
                    }}
                    className="inline-flex min-h-11 items-center rounded-full border border-hero-line px-3 text-sm hover:border-white disabled:opacity-60"
                  >
                    {item.name}
                  </button>
                ))}
              </div>
            </div>
            {chipError ? (
              <p role="alert" className="mt-2 text-sm text-sun">
                {chipError}
              </p>
            ) : null}
            {choosing ? (
              <p role="status" className="mt-2 inline-flex items-center gap-2 text-xs text-hero-muted">
                <Spinner className="h-3.5 w-3.5" />
                Ort wird geladen …
              </p>
            ) : null}
          </div>
        </>
      ) : null}
    </div>
  );
}

function PinIcon() {
  return (
    <svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
      <path d="M12 21s7-5.6 7-11a7 7 0 1 0-14 0c0 5.4 7 11 7 11Z" />
      <circle cx="12" cy="10" r="2.5" />
    </svg>
  );
}

function ChevronIcon() {
  return (
    <svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
      <path d="M6 9l6 6 6-6" />
    </svg>
  );
}
