import type { Summary } from '../../../api/types';
import { formatEnergy, formatNumber, formatPeak } from '../../../lib/format';
import { Figure, Slide } from './Slide';

export function BuildoutSlide({ summary, title }: { summary: Summary; title: string }) {
  const { pv, storage, year } = summary;

  return (
    <Slide title={title}>
      <dl className="grid grid-cols-2 gap-[5vmin]">
        <Figure label="Solaranlagen" value={formatNumber(pv.unitCount)} />
        <Figure label="Installierte Leistung" value={formatPeak(pv.installedKwp)} />
        <Figure label="Batteriespeicher" value={formatNumber(storage.unitCount)} detail={`${formatEnergy(storage.capacityKwh)} nutzbar`} />
        <Figure label={`Zubau ${year}`} value={`+ ${formatPeak(pv.addedKwpThisYear)}`} detail={`${formatNumber(pv.addedUnitsThisYear)} neue Anlagen`} />
      </dl>
    </Slide>
  );
}
