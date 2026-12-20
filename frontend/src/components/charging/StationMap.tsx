import 'leaflet/dist/leaflet.css';
import { useEffect, useMemo } from 'react';
import { CircleMarker, MapContainer, Popup, TileLayer, useMap } from 'react-leaflet';
import type { ChargingStationFeature, MapCenter } from '../../api/types';
import { useThemeColors } from '../../hooks/useThemeColors';
import { clusterPoints, type GeoPoint } from '../../lib/mapClusters';
import { mapView } from '../../lib/mapView';
import { usePlace } from '../../place/PlaceContext';
import { ClusterMarker } from '../map/ClusterMarker';
import { useMapZoom } from '../map/useMapZoom';
import { zoomToCluster } from '../map/zoomToCluster';
import { StationDetails } from './StationDetails';

interface StationPoint extends GeoPoint {
  station: ChargingStationFeature;
}

/**
 * Leaflet-Karte. Kacheln kommen über den eigenen Server (/tiles, siehe TileProxy), der Browser
 * spricht nie direkt mit OpenStreetMap. Wird per React.lazy nachgeladen.
 */
export default function StationMap({
  stations,
  selected,
  onSelect,
  center,
  onViewportChange,
}: {
  stations: ChargingStationFeature[];
  selected: string | null;
  onSelect: (id: string) => void;
  center: MapCenter;
  onViewportChange?: (bbox: string, zoom: number) => void;
}) {
  const { place } = usePlace();
  const area = place?.kind === 'area';
  const district = area && place?.level === 'district';
  const view = mapView(center, !area ? 0.09 : district ? 0.18 : 0.6);

  return (
    <MapContainer
      key={`${view.center[0]},${view.center[1]}`}
      center={view.center}
      zoom={!area ? 13 : district ? 12 : 10}
      minZoom={!area ? 11 : district ? 10 : 7}
      maxZoom={18}
      maxBounds={view.maxBounds}
      preferCanvas
      scrollWheelZoom={false}
      className="sg-map h-full min-h-80 w-full rounded-tile"
      attributionControl
    >
      <TileLayer url="/tiles/{z}/{x}/{y}.png" attribution='© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' />
      <StationMarkers stations={stations} selected={selected} onSelect={onSelect} />
      {onViewportChange ? <ViewportReporter onChange={onViewportChange} /> : null}
    </MapContainer>
  );
}

function ViewportReporter({ onChange }: { onChange: (bbox: string, zoom: number) => void }) {
  const map = useMap();
  useEffect(() => {
    const report = (): void => {
      const bounds = map.getBounds();
      onChange(
        `${bounds.getWest().toFixed(5)},${bounds.getSouth().toFixed(5)},${bounds.getEast().toFixed(5)},${bounds.getNorth().toFixed(5)}`,
        map.getZoom(),
      );
    };
    map.on('moveend', report);
    map.on('zoomend', report);
    return () => {
      map.off('moveend', report);
      map.off('zoomend', report);
    };
  }, [map, onChange]);

  return null;
}

function StationMarkers({
  stations,
  selected,
  onSelect,
}: {
  stations: ChargingStationFeature[];
  selected: string | null;
  onSelect: (id: string) => void;
}) {
  const map = useMap();
  const zoom = useMapZoom();
  const colors = useThemeColors();
  const points = useMemo<StationPoint[]>(
    () =>
      stations.map((station) => {
        const [lon, lat] = station.geometry.coordinates;
        return {
          id: station.id,
          latitude: lat,
          longitude: lon,
          weight: station.properties.clusterCount ?? 1,
          station,
        };
      }),
    [stations],
  );
  const clusters = useMemo(() => clusterPoints(points, zoom), [points, zoom]);

  return (
    <>
      {clusters.map((cluster) => {
        const [point] = cluster.points;
        const clusterCount = cluster.count ?? cluster.points.length;
        if (
          cluster.points.length === 1 &&
          clusterCount === 1 &&
          point !== undefined &&
          point.station.properties.clusterCount === undefined
        ) {
          const station = point.station;
          const fast = station.properties.type === 'fast';
          return (
            <CircleMarker
              key={cluster.key}
              center={[cluster.latitude, cluster.longitude]}
              radius={fast ? 11 : 8}
              pathOptions={{
                color: colors.surface,
                weight: selected === station.id ? 4 : 2,
                fillColor: fast ? colors.sun : colors.normal,
                fillOpacity: 1,
              }}
              eventHandlers={{ click: () => onSelect(station.id) }}
            >
              <Popup>
                <StationDetails station={station} />
              </Popup>
            </CircleMarker>
          );
        }
        return (
          <ClusterMarker
            key={cluster.key}
            cluster={cluster}
            color={colors.heroChart}
            borderColor={colors.surface}
            onZoom={() => zoomToCluster(map, cluster)}
          />
        );
      })}
    </>
  );
}
