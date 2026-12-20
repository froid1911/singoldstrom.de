import { usePlace } from '../../place/PlaceContext';
import { placeContextSuffix } from '../../place/selectedPlace';

/**
 * Hält den gewählten Ort auf jeder Seite sichtbar und erlaubt den schnellen Rückweg zum Standardort.
 */
export function PlaceBanner() {
  const { place, placeName, defaultPlaceName, setPlace } = usePlace();
  if (place === null) {
    return null;
  }
  const suffix = placeContextSuffix(place);

  return (
    <div aria-label="Gewählter Ort" className="border-b border-line bg-hint text-hint-text">
      <div className="container-page flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-1 text-sm">
        <p>
          Du siehst Daten für <strong className="font-semibold">{placeName}</strong>
          {suffix !== null ? ` (${suffix})` : ''}.
        </p>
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
