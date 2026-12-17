import 'leaflet/dist/leaflet.css';
import { CircleMarker, MapContainer, Popup, TileLayer } from 'react-leaflet';
import type { ChargingStationFeature } from '../../api/types';
import { useThemeColors } from '../../hooks/useThemeColors';
import { StationDetails } from './StationDetails';

const CENTER: [number, number] = [48.1789, 10.7578];

/**
 * Leaflet-Karte. Kacheln kommen über den eigenen Server (/tiles, siehe TileProxy), der Browser
 * spricht nie direkt mit OpenStreetMap. Wird per React.lazy nachgeladen.
 */
export default function StationMap({ stations, selected, onSelect }: { stations: ChargingStationFeature[]; selected: string | null; onSelect: (id: string) => void }) {
  const colors = useThemeColors();

  return (
    <MapContainer
      center={CENTER}
      zoom={13}
      minZoom={11}
      maxZoom={18}
      maxBounds={[
        [48.1, 10.62],
        [48.26, 10.9],
      ]}
      scrollWheelZoom={false}
      className="sg-map h-full min-h-80 w-full rounded-tile"
      attributionControl
    >
      <TileLayer url="/tiles/{z}/{x}/{y}.png" attribution='© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>' />
      {stations.map((station) => {
        const fast = station.properties.type === 'fast';
        const [lon, lat] = station.geometry.coordinates;
        return (
          <CircleMarker
            key={station.id}
            center={[lat, lon]}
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
      })}
    </MapContainer>
  );
}
