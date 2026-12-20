import { useEffect, useState } from 'react';
import { useMap } from 'react-leaflet';

/** Current Leaflet zoom level, updated after every zoom animation. */
export function useMapZoom(): number {
  const map = useMap();
  const [zoom, setZoom] = useState<number>(() => map.getZoom());

  useEffect(() => {
    const update = (): void => setZoom(map.getZoom());
    update();
    map.on('zoomend', update);
    return () => {
      map.off('zoomend', update);
    };
  }, [map]);

  return zoom;
}
