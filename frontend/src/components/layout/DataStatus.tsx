import type { Meta } from '../../api/types';
import { useApi } from '../../hooks/useApi';
import { formatDate, formatDateTime } from '../../lib/format';

/** Datenstand im Footer */
export function DataStatus() {
  const meta = useApi<Meta>('/api/meta');
  if (meta.status !== 'ok') {
    return null;
  }

  const imports = meta.data.imports as Record<string, Meta['imports']['mastr']>;
  const parts = meta.data.sources.flatMap((source) => {
    if (source.dataStatusLabel == null || source.importKey == null) {
      return [];
    }
    const run = imports[source.importKey];
    if (!run?.lastSuccessAt) {
      return [];
    }
    const formatted =
      source.dataStatusFormat === 'datetime' ? formatDateTime(run.lastSuccessAt) : formatDate(run.lastSuccessAt);
    return [`${source.dataStatusLabel} ${formatted}`];
  });

  return parts.length > 0 ? <>Datenstand: {parts.join(' · ')}</> : null;
}
