import { usePlace } from '../../place/PlaceContext';
import { isAreaPlace, placeContextSuffix } from '../../place/selectedPlace';

function aliasList(aliases: string[]): string {
  if (aliases.length === 1) {
    return aliases[0] ?? '';
  }
  return `${aliases.slice(0, -1).join(', ')} und ${aliases.at(-1) ?? ''}`;
}

/**
 * Hält den gewählten Ort auf jeder Seite sichtbar und erlaubt den schnellen Rückweg zum Standardort.
 */
export function PlaceBanner() {
  const { place, placeName, defaultPlaceName, setPlace } = usePlace();
  if (place === null) {
    return null;
  }
  const suffix = placeContextSuffix(place);
  const aliases = isAreaPlace(place) ? [] : (place.aliases ?? []);

  return (
    <div aria-label="Gewählter Ort" className="border-b border-line bg-hint text-hint-text">
      <div className="container-page flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-1 text-sm">
        <div>
          <p>
            Du siehst Daten für <strong className="font-semibold">{placeName}</strong>
            {suffix !== null ? ` (${suffix})` : ''}.
          </p>
          {aliases.length > 0 ? (
            <p className="text-xs">PLZ {place.plz} umfasst auch {aliasList(aliases)}.</p>
          ) : null}
        </div>
        <button
          type="button"
          onClick={() => setPlace(null)}
          className="inline-flex min-h-11 items-center font-semibold underline hover:no-underline"
        >
          Zurück zu {defaultPlaceName}
        </button>
      </div>
    </div>
  );
}
