import { CircleMarker, Tooltip } from 'react-leaflet';
import { formatNumber } from '../../lib/format';
import { clusterRadius, type GeoPoint, type MapCluster } from '../../lib/mapClusters';

/** Circle with a centred count label for a group of nearby markers. */
export function ClusterMarker<T extends GeoPoint>({
  cluster,
  color,
  borderColor,
  onZoom,
}: {
  cluster: MapCluster<T>;
  color: string;
  borderColor: string;
  onZoom: () => void;
}) {
  return (
    <CircleMarker
      center={[cluster.latitude, cluster.longitude]}
      radius={clusterRadius(cluster.count ?? cluster.points.length)}
      pathOptions={{ color: borderColor, weight: 2, fillColor: color, fillOpacity: 1 }}
      eventHandlers={{ click: onZoom }}
    >
      <Tooltip permanent direction="center" className="sg-cluster-label" opacity={1}>
        {formatNumber(cluster.count ?? cluster.points.length)}
      </Tooltip>
    </CircleMarker>
  );
}
