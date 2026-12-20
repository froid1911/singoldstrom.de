import { describe, expect, it } from 'vitest';
import type { AreaDetails, PlaceDetails } from '../api/types';
import {
  isAreaLevel,
  isAreaPlace,
  placeContextSuffix,
  placeLevelLabel,
  selectionFromDetails,
  selectionMatches,
  suggestionKey,
  suggestionTarget,
} from './selectedPlace';

const plz: PlaceDetails = {
  plz: '10317',
  name: 'Berlin',
  displayName: 'Berlin-Lichtenberg',
  district: 'Lichtenberg',
  state: 'Berlin',
  latitude: 52.5,
  longitude: 13.5,
  isDefault: false,
  dataAvailable: true,
};

const area: AreaDetails = {
  kind: 'area',
  key: 'bezirk-berlin-lichtenberg',
  level: 'district',
  name: 'Berlin',
  displayName: 'Berlin-Lichtenberg',
  district: 'Lichtenberg',
  state: 'Berlin',
  latitude: 52.5,
  longitude: 13.5,
  isDefault: false,
  plzCount: 12,
  dataAvailable: true,
};

describe('selectedPlace', () => {
  it('builds selections from postal-code and area details', () => {
    expect(selectionFromDetails(plz)).toEqual({ plz: '10317', name: 'Berlin', displayName: 'Berlin-Lichtenberg' });
    expect(selectionFromDetails(area)).toEqual({
      plz: 'bezirk-berlin-lichtenberg',
      kind: 'area',
      level: 'district',
      name: 'Berlin',
      displayName: 'Berlin-Lichtenberg',
    });
  });

  it('matches selections by key and kind', () => {
    const selected = selectionFromDetails(area);
    expect(isAreaPlace(selected)).toBe(true);
    expect(isAreaPlace(selectionFromDetails(plz))).toBe(false);
    expect(selectionMatches(selected, { plz: 'bezirk-berlin-lichtenberg', kind: 'area' })).toBe(true);
    expect(selectionMatches(selected, { plz: 'bezirk-berlin-lichtenberg' })).toBe(false);
    expect(selectionMatches(null, selected)).toBe(false);
  });

  it('handles suggestion identities', () => {
    expect(suggestionKey({ kind: 'area', key: 'de' })).toBe('de');
    expect(suggestionKey({ plz: '10317' })).toBe('10317');
    expect(suggestionTarget({ kind: 'area', key: 'de' })).toEqual({ kind: 'area', key: 'de' });
    expect(suggestionTarget({ plz: '10317' })).toEqual({ kind: 'plz', plz: '10317' });
    expect(suggestionTarget({})).toEqual({ kind: 'plz', plz: '' });
  });

  it('labels levels and context suffixes', () => {
    expect(isAreaLevel('city')).toBe(true);
    expect(isAreaLevel('plz')).toBe(false);
    expect(placeLevelLabel('country')).toBe('Land');
    expect(placeLevelLabel('state')).toBe('Bundesland');
    expect(placeLevelLabel('city')).toBe('Stadt');
    expect(placeLevelLabel('district')).toBe('Bezirk');
    expect(placeLevelLabel('kreis')).toBe('Kreis/Stadt');
    expect(placeLevelLabel('plz')).toBe('PLZ');
    expect(placeLevelLabel(undefined)).toBe('PLZ');

    const base = { plz: 'x', name: 'X', displayName: 'X' };
    expect(placeContextSuffix(selectionFromDetails(plz))).toBe('PLZ 10317');
    expect(placeContextSuffix({ ...base, kind: 'area', level: 'country' })).toBeNull();
    expect(placeContextSuffix({ ...base, kind: 'area', level: 'state' })).toBe('Bundesland');
    expect(placeContextSuffix({ ...base, kind: 'area', level: 'city' })).toBe('ganze Stadt');
    expect(placeContextSuffix({ ...base, kind: 'area', level: 'district' })).toBe('Bezirk');
    expect(placeContextSuffix({ ...base, kind: 'area', level: 'kreis' })).toBe('Kreis/Stadt');
    expect(placeContextSuffix({ ...base, kind: 'area' })).toBe('Kreis/Stadt');
  });
});
