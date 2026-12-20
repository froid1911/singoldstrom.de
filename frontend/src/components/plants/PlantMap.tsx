import 'leaflet/dist/leaflet.css';
import { useMemo } from 'react';
import { CircleMarker, MapContainer, Popup, TileLayer, useMap } from 'react-leaflet';
import type { ChargingStationFeature, MapCenter, PlantFeature } from '../../api/types';
import { useThemeColors } from '../../hooks/useThemeColors';
import { clusterPoints, type GeoPoint } from '../../lib/mapClusters';
import { mapView } from '../../lib/mapView';
import { usePlace } from '../../place/PlaceContext';
import { StationDetails } from '../charging/StationDetails';
import { ClusterMarker } from '../map/ClusterMarker';
import { useMapZoom } from '../map/useMapZoom';
import { zoomToCluster } from '../map/zoomToCluster';
import { PlantDetails } from './PlantDetails';
import { layerColor, plantBounds, plantRadius } from './plantLayers';

interface PlantPoint extends GeoPoint {
  kind: 'plant';
  plant: PlantFeature;
}

interface StationPoint extends GeoPoint {
  kind: 'station';
  station: ChargingStationFeature;
}

type MapPoint = PlantPoint | StationPoint;

/**
 * Leaflet-Karte der Anlagen. Kacheln über den eigenen Proxy (/tiles), wie bei den Ladesäulen.
 * Der Ausschnitt passt sich beim Laden an alle Punkte an (Wasserkraft und Speicher liegen am Stadtrand) und bleibt
 * im Ortskontext beweglich. Wird per React.lazy nachgeladen.
 */
export default function PlantMap({
  plants,
  stations,
  center,
}: {
  plants: PlantFeature[];
  stations: ChargingStationFeature[];
  center: MapCenter;
}) {
  const { place } = usePlace();
  const area = place?.kind === 'area';
  const district = area && place?.level === 'district';
  const view = mapView(center, !area ? 0.09 : district ? 0.18 : 0.6);
  const bounds = plantBounds(plants, stations);
  const fit = bounds
    ? { bounds, boundsOptions: { padding: [24, 24] as [number, number], maxZoom: 15 } }
    : {};

  return (
    <MapContainer
      key={`${view.center[0]},${view.center[1]}`}
      center={view.center}
      zoom={!area ? 13 : district ? 12 : 10}
      {...fit}
      minZoom={!area ? 11 : district ? 10 : 7}
      maxZoom={18}
      maxBounds={view.maxBounds}
      preferCanvas
      className="sg-map h-full min-h-80 w-full rounded-tile"
      attributionControl
    >
      <TileLayer url="/tiles/{z}/{x}/{y}.png" attribution='© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' />
      <PlantMarkers plants={plants} stations={stations} />
    </MapContainer>
  );
}

function PlantMarkers({ plants, stations }: { plants: PlantFeature[]; stations: ChargingStationFeature[] }) {
  const map = useMap();
  const zoom = useMapZoom();
  const colors = useThemeColors();
  const points = useMemo<MapPoint[]>(
    () => [
      ...plants.map((plant): PlantPoint => {
        const [lon, lat] = plant.geometry.coordinates;
        return { id: `plant:${plant.id}`, kind: 'plant', latitude: lat, longitude: lon, plant };
      }),
      ...stations.map((station): StationPoint => {
        const [lon, lat] = station.geometry.coordinates;
        return { id: `station:${station.id}`, kind: 'station', latitude: lat, longitude: lon, station };
      }),
    ],
    [plants, stations],
  );
  const clusters = useMemo(() => clusterPoints(points, zoom), [points, zoom]);

  return (
    <>
      {clusters.map((cluster) => {
        const [point] = cluster.points;
        if (cluster.points.length === 1 && point !== undefined) {
          if (point.kind === 'plant') {
            return (
              <CircleMarker
                key={cluster.key}
                center={[cluster.latitude, cluster.longitude]}
                radius={plantRadius(point.plant)}
                pathOptions={{
                  color: colors.surface,
                  weight: 2,
                  fillColor: layerColor(point.plant.properties.kind, colors),
                  fillOpacity: 0.85,
                }}
              >
                <Popup>
                  <PlantDetails plant={point.plant} />
                </Popup>
              </CircleMarker>
            );
          }
          return (
            <CircleMarker
              key={cluster.key}
              center={[cluster.latitude, cluster.longitude]}
              radius={5}
              pathOptions={{
                color: colors.surface,
                weight: 1,
                fillColor: layerColor('charging', colors),
                fillOpacity: 1,
              }}
            >
              <Popup>
                <StationDetails station={point.station} />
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
