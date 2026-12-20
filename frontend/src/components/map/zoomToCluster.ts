import { latLngBounds, type Map as LeafletMap } from 'leaflet';
import type { GeoPoint, MapCluster } from '../../lib/mapClusters';

/** Zooms to fit all members of a cluster; identical coordinates zoom two levels further. */
export function zoomToCluster<T extends GeoPoint>(map: LeafletMap, cluster: MapCluster<T>): void {
  const bounds = latLngBounds(cluster.points.map((point) => [point.latitude, point.longitude] as [number, number]));
  if (bounds.getNorthEast().equals(bounds.getSouthWest())) {
    map.setView([cluster.latitude, cluster.longitude], Math.min(map.getZoom() + 2, map.getMaxZoom()));
    return;
  }
  map.fitBounds(bounds, { padding: [48, 48], maxZoom: map.getMaxZoom() });
}
