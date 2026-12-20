import { describe, expect, it } from 'vitest';
import { CLUSTER_CELL_PX, clusterPoints, clusterRadius, SINGLE_MARKER_ZOOM, type GeoPoint } from './mapClusters';

interface TestPoint extends GeoPoint {
  tag: string;
}

const point = (id: string, latitude: number, longitude: number): TestPoint => ({
  id,
  latitude,
  longitude,
  tag: id,
});

describe('mapClusters', () => {
  it('returns no clusters for an empty list', () => {
    expect(clusterPoints([], 10)).toEqual([]);
  });

  it('keeps a single point as an individual marker', () => {
    const berlin = point('a', 52.52, 13.405);
    expect(clusterPoints([berlin], 10)).toEqual([
      { key: 'p:a', latitude: 52.52, longitude: 13.405, points: [berlin] },
    ]);
  });

  it('groups nearby points at low zoom and splits them when zooming in', () => {
    const points = [point('a', 48.1789, 10.7578), point('b', 48.19, 10.76), point('c', 52.52, 13.405)];

    const low = clusterPoints(points, 10);
    expect(low).toHaveLength(2);
    const cluster = low.find((entry) => entry.points.length === 2);
    expect(cluster).toBeDefined();
    expect(cluster?.key.startsWith('c:10:')).toBe(true);
    expect(cluster?.points.map((member) => member.id)).toEqual(['a', 'b']);
    expect(cluster?.latitude).toBeCloseTo(48.1845, 2);
    expect(cluster?.longitude).toBeCloseTo(10.759, 2);

    const high = clusterPoints(points, 15);
    expect(high).toHaveLength(3);
    expect(high.every((entry) => entry.points.length === 1 && entry.key.startsWith('p:'))).toBe(true);
  });

  it('keeps identical coordinates clustered until the maximum zoom', () => {
    const points = [point('a', 52.52, 13.405), point('b', 52.52, 13.405)];

    const clustered = clusterPoints(points, SINGLE_MARKER_ZOOM - 1);
    expect(clustered).toHaveLength(1);
    expect(clustered[0]?.points).toHaveLength(2);

    const individual = clusterPoints(points, SINGLE_MARKER_ZOOM);
    expect(individual).toHaveLength(2);
    expect(individual.map((entry) => entry.key)).toEqual(['p:a', 'p:b']);
    expect(new Set(individual.map((entry) => `${entry.latitude},${entry.longitude}`)).size).toBe(2);
    for (const entry of individual) {
      expect(entry.latitude).toBeCloseTo(52.52, 2);
      expect(entry.longitude).toBeCloseTo(13.405, 2);
    }
    expect(CLUSTER_CELL_PX).toBe(60);
  });

  it('fans out coincident points at maximum zoom without moving unique points', () => {
    const points = [point('a', 52.52, 13.405), point('b', 52.52, 13.405), point('c', 48.1789, 10.7578)];

    const result = clusterPoints(points, SINGLE_MARKER_ZOOM);
    expect(result).toHaveLength(3);
    const unique = result.find((entry) => entry.points[0]?.id === 'c');
    expect(unique?.latitude).toBe(48.1789);
    expect(unique?.longitude).toBe(10.7578);
    const fans = result.filter((entry) => entry.points[0]?.id !== 'c');
    expect(fans).toHaveLength(2);
    expect(fans[0]?.latitude).not.toBe(fans[1]?.latitude);
  });

  it('grows the cluster radius with the count and caps it', () => {
    expect(clusterRadius(2)).toBeGreaterThan(0);
    expect(clusterRadius(100)).toBeGreaterThan(clusterRadius(2));
    expect(clusterRadius(100_000)).toBe(28);
  });
});
