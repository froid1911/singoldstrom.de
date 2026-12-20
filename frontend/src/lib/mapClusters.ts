export interface GeoPoint {
  id: string;
  latitude: number;
  longitude: number;
  weight?: number;
}

export interface MapCluster<T extends GeoPoint> {
  key: string;
  latitude: number;
  longitude: number;
  points: T[];
  count?: number;
}

/** Screen-space grid used for grouping markers at the current zoom level. */
export const CLUSTER_CELL_PX = 60;

/** At the maximum map zoom all markers are rendered individually, even at identical coordinates. */
export const SINGLE_MARKER_ZOOM = 18;

const WORLD_SIZE = 256;

function project(point: GeoPoint, zoom: number): { x: number; y: number } {
  const scale = WORLD_SIZE * 2 ** zoom;
  const sin = Math.sin((point.latitude * Math.PI) / 180);
  return {
    x: ((point.longitude + 180) / 360) * scale,
    y: (0.5 - Math.log((1 + sin) / (1 - sin)) / (4 * Math.PI)) * scale,
  };
}

function unproject(x: number, y: number, zoom: number): { latitude: number; longitude: number } {
  const scale = WORLD_SIZE * 2 ** zoom;
  const longitude = (x / scale) * 360 - 180;
  const n = Math.PI - (2 * Math.PI * y) / scale;
  const latitude = (180 / Math.PI) * Math.atan(Math.sinh(n));
  return { latitude, longitude };
}

function weight(points: readonly GeoPoint[]): number {
  return points.reduce((sum, point) => sum + (point.weight ?? 1), 0);
}

function single<T extends GeoPoint>(point: T): MapCluster<T> {
  const count = weight([point]);

  return {
    key: `p:${point.id}`,
    latitude: point.latitude,
    longitude: point.longitude,
    points: [point],
    ...(count === 1 ? {} : { count }),
  };
}

/** Spreads markers at identical coordinates around their true position so all remain clickable. */
function fanOut<T extends GeoPoint>(group: readonly T[], zoom: number): MapCluster<T>[] {
  const first = group[0];
  if (first === undefined) {
    return [];
  }
  if (group.length === 1) {
    return [single(first)];
  }
  const { x, y } = project(first, zoom);
  const radius = Math.min(36, 12 + Math.sqrt(group.length) * 5);
  return group.map((point, index) => {
    const angle = (2 * Math.PI * index) / group.length - Math.PI / 2;
    const center = unproject(x + Math.cos(angle) * radius, y + Math.sin(angle) * radius, zoom);
    const count = weight([point]);
    return {
      key: `p:${point.id}`,
      latitude: center.latitude,
      longitude: center.longitude,
      points: [point],
      ...(count === 1 ? {} : { count }),
    };
  });
}

/**
 * Groups nearby points into clusters using a Web-Mercator pixel grid at the given zoom.
 * At SINGLE_MARKER_ZOOM every point is returned individually so clusters dissolve on maximum zoom;
 * points sharing exact coordinates are fanned out around their location.
 */
export function clusterPoints<T extends GeoPoint>(
  points: readonly T[],
  zoom: number,
  cellPx = CLUSTER_CELL_PX,
): MapCluster<T>[] {
  if (points.length === 0) {
    return [];
  }
  if (zoom >= SINGLE_MARKER_ZOOM) {
    const groups = new Map<string, T[]>();
    for (const point of points) {
      const key = `${point.latitude.toFixed(6)}:${point.longitude.toFixed(6)}`;
      let group = groups.get(key);
      if (group === undefined) {
        group = [];
        groups.set(key, group);
      }
      group.push(point);
    }
    const result: MapCluster<T>[] = [];
    for (const group of groups.values()) {
      result.push(...fanOut(group, zoom));
    }
    return result;
  }

  const cells = new Map<string, { cellX: number; cellY: number; points: T[] }>();
  for (const point of points) {
    const { x, y } = project(point, zoom);
    const cellX = Math.floor(x / cellPx);
    const cellY = Math.floor(y / cellPx);
    const key = `${cellX}:${cellY}`;
    let cell = cells.get(key);
    if (cell === undefined) {
      cell = { cellX, cellY, points: [] };
      cells.set(key, cell);
    }
    cell.points.push(point);
  }

  const result: MapCluster<T>[] = [];
  for (const cell of cells.values()) {
    const first = cell.points[0];
    if (first === undefined) {
      continue;
    }
    if (cell.points.length === 1) {
      result.push(single(first));
      continue;
    }
    let sumX = 0;
    let sumY = 0;
    for (const point of cell.points) {
      const { x, y } = project(point, zoom);
      sumX += x;
      sumY += y;
    }
    const center = unproject(sumX / cell.points.length, sumY / cell.points.length, zoom);
    const count = weight(cell.points);
    result.push({
      key: `c:${zoom}:${cell.cellX}:${cell.cellY}`,
      latitude: center.latitude,
      longitude: center.longitude,
      points: cell.points,
      ...(count === cell.points.length ? {} : { count }),
    });
  }
  return result;
}

/** Circle radius grows with the number of markers and is capped for readability. */
export function clusterRadius(count: number): number {
  return Math.min(28, Math.round(13 + Math.sqrt(Math.max(0, count))));
}
