import { describe, expect, it } from 'vitest';
import { mapView } from './mapView';

describe('mapView', () => {
  it('centres the map on the place coordinates', () => {
    expect(mapView({ latitude: 52.4979, longitude: 13.4907 }).center).toEqual([52.4979, 13.4907]);
  });

  it('builds pan bounds around the place centre', () => {
    const { maxBounds } = mapView({ latitude: 48.1789, longitude: 10.7578 });
    expect(maxBounds[0][0]).toBeCloseTo(48.0889, 6);
    expect(maxBounds[1][0]).toBeCloseTo(48.2689, 6);
    expect(maxBounds[0][1]).toBeLessThan(10.7578);
    expect(maxBounds[1][1]).toBeGreaterThan(10.7578);
    expect(maxBounds[1][1] - 10.7578).toBeCloseTo(10.7578 - maxBounds[0][1], 6);
  });

  it('accepts a wider span for areas', () => {
    const view = mapView({ latitude: 52.52, longitude: 13.405 }, 0.6);
    expect(view.maxBounds[0][0]).toBeCloseTo(51.92, 6);
    expect(view.maxBounds[1][0]).toBeCloseTo(53.12, 6);
  });

  it('wider longitude bounds at higher latitudes', () => {
    const munich = mapView({ latitude: 48.1789, longitude: 10.7578 }).maxBounds;
    const berlin = mapView({ latitude: 52.4979, longitude: 13.4907 }).maxBounds;
    const munichLon = munich[1][1] - munich[0][1];
    const berlinLon = berlin[1][1] - berlin[0][1];
    expect(berlinLon).toBeGreaterThan(munichLon);
  });
});
