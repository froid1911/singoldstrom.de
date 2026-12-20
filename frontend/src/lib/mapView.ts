import type { MapCenter } from '../api/types';

export interface MapView {
  center: [number, number];
  maxBounds: [[number, number], [number, number]];
}

/** Kartenmitte und Pan-Grenzen rund um den Mittelpunkt (±9 km, für Gebiete größer) */
export function mapView(point: MapCenter, latDelta = 0.09): MapView {
  const lonDelta = latDelta / Math.cos((point.latitude * Math.PI) / 180);
  return {
    center: [point.latitude, point.longitude],
    maxBounds: [
      [point.latitude - latDelta, point.longitude - lonDelta],
      [point.latitude + latDelta, point.longitude + lonDelta],
    ],
  };
}
