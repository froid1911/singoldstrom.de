import { useEffect, useId, useRef, useState, type KeyboardEvent } from 'react';
import type { PlaceSuggestion, ResolvedPlace } from '../../api/types';
import {
  fetchNearbyPlace,
  fetchPlaceSuggestions,
  fetchResolvedPlace,
  PlaceLookupError,
  requestBrowserPosition,
} from '../../place/placeLookup';
import { rememberRecentPlace } from '../../place/recentPlaces';
import { placeLevelLabel, selectionFromDetails, suggestionKey, suggestionTarget } from '../../place/selectedPlace';
import { Spinner } from '../layout/Spinner';

interface PlaceSearchProps {
  label: string;
  hint?: string;
  placeholder?: string;
  autoFocus?: boolean;
  showLocate?: boolean;
  onSelect: (place: ResolvedPlace) => void;
  onEscape?: () => void;
}

interface LookupTarget {
  kind?: 'plz' | 'area';
  key?: string;
  plz?: string;
}

const SUGGESTION_DELAY_MS = 150;
const SEARCH_ERROR = 'Ortssuche gerade nicht verfügbar. Bitte nochmal versuchen.';

/**
 * Combobox für Ort, Bezirk oder PLZ: tippt gegen /api/places/search (PLZ- und Gebietsverzeichnis), wählt per
 * Klick oder Tastatur und bietet optional die Standortbestimmung über /api/places/nearby an.
 */
export function PlaceSearch({
  label,
  hint,
  placeholder = 'Ort, Bezirk oder PLZ, z. B. Berlin',
  autoFocus = false,
  showLocate = false,
  onSelect,
  onEscape,
}: PlaceSearchProps) {
  const listId = useId();
  const inputId = useId();
  const hintId = useId();
  const errorId = useId();
  const [query, setQuery] = useState('');
  const [results, setResults] = useState<PlaceSuggestion[]>([]);
  const [status, setStatus] = useState<'idle' | 'loading' | 'ready'>('idle');
  const [open, setOpen] = useState(false);
  const [activeIndex, setActiveIndex] = useState(-1);
  const [error, setError] = useState<string | null>(null);
  const [selecting, setSelecting] = useState(false);
  const [locating, setLocating] = useState(false);
  const listRef = useRef<HTMLUListElement>(null);

  useEffect(() => {
    const trimmed = query.trim();
    if (trimmed.length < 2) {
      setResults([]);
      setStatus('idle');
      setOpen(false);
      setActiveIndex(-1);
      return undefined;
    }
    const controller = new AbortController();
    setStatus('loading');
    setOpen(true);
    setActiveIndex(-1);
    const timer = window.setTimeout(() => {
      fetchPlaceSuggestions(trimmed, controller.signal)
        .then((items) => {
          if (controller.signal.aborted) {
            return;
          }
          setResults(items);
          setStatus('ready');
        })
        .catch((cause: unknown) => {
          if (controller.signal.aborted || (cause instanceof DOMException && cause.name === 'AbortError')) {
            return;
          }
          setResults([]);
          setStatus('ready');
          setOpen(false);
          setError(cause instanceof PlaceLookupError ? cause.message : SEARCH_ERROR);
        });
    }, SUGGESTION_DELAY_MS);
    return () => {
      window.clearTimeout(timer);
      controller.abort();
    };
  }, [query]);

  useEffect(() => {
    if (activeIndex < 0 || !listRef.current) {
      return;
    }
    const active = listRef.current.querySelector<HTMLElement>(`[data-index="${activeIndex}"]`);
    if (typeof active?.scrollIntoView === 'function') {
      active.scrollIntoView({ block: 'nearest' });
    }
  }, [activeIndex]);

  const choose = async (target: LookupTarget): Promise<void> => {
    if (selecting) {
      return;
    }
    setSelecting(true);
    setError(null);
    setOpen(false);
    try {
      const details = await fetchResolvedPlace(target);
      if (!details.isDefault) {
        rememberRecentPlace(selectionFromDetails(details));
      }
      setQuery('');
      setResults([]);
      setStatus('idle');
      onSelect(details);
    } catch (cause) {
      setError(cause instanceof PlaceLookupError ? cause.message : 'Ort konnte nicht geladen werden.');
      setOpen(true);
    } finally {
      setSelecting(false);
    }
  };

  const locate = async (): Promise<void> => {
    if (locating || selecting) {
      return;
    }
    setLocating(true);
    setError(null);
    try {
      const position = await requestBrowserPosition();
      const place = await fetchNearbyPlace(position.latitude, position.longitude);
      setLocating(false);
      await choose({ kind: 'plz', plz: place.plz });
    } catch (cause) {
      setLocating(false);
      setError(cause instanceof PlaceLookupError ? cause.message : 'Standort nicht verfügbar.');
    }
  };

  const onKeyDown = (event: KeyboardEvent<HTMLInputElement>): void => {
    if (event.key === 'Escape') {
      setOpen(false);
      onEscape?.();
      return;
    }
    if (event.key === 'ArrowDown' && results.length > 0) {
      event.preventDefault();
      setOpen(true);
      setActiveIndex((index) => (index + 1) % results.length);
      return;
    }
    if (event.key === 'ArrowUp' && results.length > 0) {
      event.preventDefault();
      setOpen(true);
      setActiveIndex((index) => (index <= 0 ? results.length - 1 : index - 1));
      return;
    }
    if (event.key === 'Enter') {
      event.preventDefault();
      const target = activeIndex >= 0 ? results[activeIndex] : results[0];
      if (target) {
        void choose(suggestionTarget(target));
        return;
      }
      const trimmed = query.trim();
      if (/^\d{5}$/.test(trimmed)) {
        void choose({ kind: 'plz', plz: trimmed });
      }
    }
  };

  const listOpen = open && query.trim().length >= 2;
  const describedBy = [hint ? hintId : null, error ? errorId : null].filter(Boolean).join(' ') || undefined;

  return (
    <div className="relative">
      <label htmlFor={inputId} className="block text-xs font-semibold text-hero-muted">
        {label}
      </label>
      <input
        id={inputId}
        type="text"
        role="combobox"
        aria-expanded={listOpen}
        aria-controls={listId}
        aria-autocomplete="list"
        aria-activedescendant={listOpen && activeIndex >= 0 ? `${listId}-${activeIndex}` : undefined}
        aria-describedby={describedBy}
        aria-invalid={error !== null}
        autoFocus={autoFocus}
        autoComplete="off"
        spellCheck={false}
        placeholder={placeholder}
        value={query}
        onChange={(event) => {
          setQuery(event.target.value);
          setError(null);
        }}
        onKeyDown={onKeyDown}
        onBlur={() => setOpen(false)}
        className="mt-1 min-h-11 w-full min-w-0 rounded-full border border-hero-line bg-hero px-4 text-sm text-white placeholder:text-hero-muted focus:border-white focus:outline-none"
      />
      {hint ? (
        <p id={hintId} className="mt-1 text-xs text-hero-muted">
          {hint}
        </p>
      ) : null}
      {listOpen ? (
        <ul
          ref={listRef}
          id={listId}
          role="listbox"
          aria-label="Ortsvorschläge"
          className="mt-2 max-h-72 overflow-y-auto rounded-tile border border-hero-line bg-hero p-1"
        >
          {status === 'loading' && results.length === 0 ? (
            <li className="px-3 py-2 text-sm text-hero-muted" role="presentation">
              Suche …
            </li>
          ) : null}
          {status === 'ready' && results.length === 0 ? (
            <li className="px-3 py-2 text-sm text-hero-muted" role="presentation">
              Kein Ort gefunden.
            </li>
          ) : null}
          {results.map((item, index) => (
            <li
              key={suggestionKey(item)}
              id={`${listId}-${index}`}
              data-index={index}
              role="option"
              aria-selected={index === activeIndex}
              aria-label={
                item.kind === 'area'
                  ? `${placeLevelLabel(item.level)} ${item.displayName}${item.state ? ` (${item.state})` : ''}`
                  : `${item.plz} ${item.displayName}${
                      item.name !== item.displayName && !item.displayName.startsWith(item.name)
                        ? ` (${item.name})`
                        : ''
                    }${item.state ? ` (${item.state})` : ''}`
              }
              onMouseDown={(event) => {
                event.preventDefault();
                void choose(suggestionTarget(item));
              }}
              className={`flex min-h-11 cursor-pointer items-center gap-2 rounded-tile px-3 text-sm ${
                index === activeIndex ? 'bg-hero-card text-white' : 'text-hero-muted hover:bg-hero-card hover:text-white'
              }`}
            >
              {item.kind === 'area' ? (
                <span className="shrink-0 rounded-full bg-hero-card px-2 py-0.5 text-[10px] font-semibold tracking-wide text-hero-muted uppercase">
                  {placeLevelLabel(item.level)}
                </span>
              ) : (
                <span className="font-semibold text-white">{item.plz}</span>
              )}
              <span className={`min-w-0 flex-1 truncate ${item.kind === 'area' ? 'font-semibold text-white' : ''}`}>
                {item.displayName}
                {item.kind !== 'area' && item.name !== item.displayName && !item.displayName.startsWith(item.name) ? (
                  <span className="text-hero-muted"> ({item.name})</span>
                ) : null}
              </span>
              {item.state ? <span className="shrink-0 text-xs text-hero-muted">{item.state}</span> : null}
            </li>
          ))}
        </ul>
      ) : null}
      {error ? (
        <p id={errorId} role="alert" className="mt-2 text-sm text-sun">
          {error}
        </p>
      ) : null}
      {showLocate ? (
        <div className="mt-1 flex items-center gap-3">
          <button
            type="button"
            onClick={() => {
              void locate();
            }}
            disabled={locating || selecting}
            aria-busy={locating}
            className="inline-flex min-h-11 items-center gap-1.5 text-xs text-hero-muted underline hover:text-white disabled:opacity-60"
          >
            <LocateIcon />
            {locating ? 'Standort wird ermittelt …' : 'Meinen Standort verwenden'}
          </button>
          {selecting ? (
            <span role="status" className="inline-flex items-center gap-1.5 text-xs text-hero-muted">
              <Spinner className="h-3.5 w-3.5" />
              Ort wird geladen …
            </span>
          ) : null}
        </div>
      ) : null}
    </div>
  );
}

function LocateIcon() {
  return (
    <svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
      <circle cx="12" cy="12" r="7" />
      <path d="M12 2v3M12 19v3M2 12h3M19 12h3" />
    </svg>
  );
}
