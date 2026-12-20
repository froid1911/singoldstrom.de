import 'leaflet/dist/leaflet.css';
import { useMemo } from 'react';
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
}: {
  stations: ChargingStationFeature[];
  selected: string | null;
  onSelect: (id: string) => void;
  center: MapCenter;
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
    </MapContainer>
  );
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
        return { id: station.id, latitude: lat, longitude: lon, station };
      }),
    [stations],
  );
  const clusters = useMemo(() => clusterPoints(points, zoom), [points, zoom]);

  return (
    <>
      {clusters.map((cluster) => {
        const [point] = cluster.points;
        if (cluster.points.length === 1 && point !== undefined) {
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
