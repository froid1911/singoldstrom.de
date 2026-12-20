import { beforeEach, describe, expect, it } from 'vitest';
import { readRecentPlaces, rememberRecentPlace } from './recentPlaces';

describe('recentPlaces', () => {
  beforeEach(() => {
    window.localStorage.clear();
  });

  it('returns an empty list for missing or invalid storage', () => {
    expect(readRecentPlaces()).toEqual([]);
    window.localStorage.setItem('singoldstrom.recentPlaces', 'not json');
    expect(readRecentPlaces()).toEqual([]);
    window.localStorage.setItem('singoldstrom.recentPlaces', JSON.stringify({ plz: '10317' }));
    expect(readRecentPlaces()).toEqual([]);
    window.localStorage.setItem(
      'singoldstrom.recentPlaces',
      JSON.stringify([
        { plz: '123', name: 'X', displayName: 'X' },
        { plz: '10317', name: '', displayName: 'X' },
        { plz: '10317', name: 'Berlin' },
        'nope',
      ]),
    );
    expect(readRecentPlaces()).toEqual([]);
  });

  it('keeps the newest three places without duplicates', () => {
    rememberRecentPlace({ plz: '10317', name: 'Berlin', displayName: 'Berlin' });
    rememberRecentPlace({ plz: '20095', name: 'Hamburg', displayName: 'Hamburg' });
    rememberRecentPlace({ plz: '10115', name: 'Berlin', displayName: 'Berlin-Mitte' });
    rememberRecentPlace({ plz: '80331', name: 'München', displayName: 'München' });

    expect(readRecentPlaces()).toEqual([
      { plz: '80331', name: 'München', displayName: 'München' },
      { plz: '10115', name: 'Berlin', displayName: 'Berlin-Mitte' },
      { plz: '20095', name: 'Hamburg', displayName: 'Hamburg' },
    ]);

    rememberRecentPlace({ plz: '20095', name: 'Hamburg', displayName: 'Hamburg' });
    expect(readRecentPlaces().map((place) => place.plz)).toEqual(['20095', '80331', '10115']);
  });

  it('stores areas separately from postal codes', () => {
    rememberRecentPlace({ plz: 'stadt-berlin', kind: 'area', level: 'city', name: 'Berlin', displayName: 'Berlin' });
    rememberRecentPlace({ plz: '10317', name: 'Berlin', displayName: 'Berlin' });
    rememberRecentPlace({ plz: 'bezirk-berlin-lichtenberg', kind: 'area', level: 'district', name: 'Berlin', displayName: 'Berlin-Lichtenberg' });

    expect(readRecentPlaces()).toEqual([
      {
        plz: 'bezirk-berlin-lichtenberg',
        kind: 'area',
        level: 'district',
        name: 'Berlin',
        displayName: 'Berlin-Lichtenberg',
      },
      { plz: '10317', name: 'Berlin', displayName: 'Berlin' },
      { plz: 'stadt-berlin', kind: 'area', level: 'city', name: 'Berlin', displayName: 'Berlin' },
    ]);

    window.localStorage.setItem(
      'singoldstrom.recentPlaces',
      JSON.stringify([
        { plz: 'Ungueltig!', kind: 'area', name: 'X', displayName: 'X' },
        { plz: 'stadt-berlin', kind: 'area', name: 'Berlin', displayName: 'Berlin' },
      ]),
    );
    expect(readRecentPlaces()).toEqual([
      { plz: 'stadt-berlin', kind: 'area', name: 'Berlin', displayName: 'Berlin' },
    ]);
  });

  it('ignores duplicate and invalid entries while reading and tolerates storage errors', () => {
    window.localStorage.setItem(
      'singoldstrom.recentPlaces',
      JSON.stringify([
        { plz: '10317', name: 'Berlin', displayName: 'Berlin' },
        { plz: '10317', name: 'Berlin', displayName: 'Berlin' },
        { plz: '20095', name: 'Hamburg', displayName: 'Hamburg' },
      ]),
    );
    expect(readRecentPlaces()).toEqual([
      { plz: '10317', name: 'Berlin', displayName: 'Berlin' },
      { plz: '20095', name: 'Hamburg', displayName: 'Hamburg' },
    ]);

    const original = Storage.prototype.setItem;
    Storage.prototype.setItem = () => {
      throw new Error('quota');
    };
    try {
      expect(() => rememberRecentPlace({ plz: '80331', name: 'München', displayName: 'München' })).not.toThrow();
    } finally {
      Storage.prototype.setItem = original;
    }
  });
});
