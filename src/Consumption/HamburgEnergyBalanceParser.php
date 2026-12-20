<?php

declare(strict_types=1);

namespace App\Consumption;

use RuntimeException;
use ZipArchive;

/**
 * Reads the "Energiebilanz_Menge" sheet of the Statistikamt Nord energy balance workbook and extracts the
 * end-energy electricity total and the household share.
 */
final class HamburgEnergyBalanceParser
{
    /**
     * @return array{year: int, annualMwh: float, householdsMwh: float, commercialMwh: float}|null
     */
    public static function parse(string $path): ?array
    {
        $zip = new ZipArchive();
        if (true !== $zip->open($path)) {
            throw new RuntimeException('Hamburg energy balance: invalid XLSX file.');
        }
        try {
            $shared = HamburgXlsxArchive::sharedStrings($zip);
            foreach (HamburgXlsxArchive::worksheetXmls($zip) as $xml) {
                $rows = HamburgXlsxRows::fromXml($xml, $shared);
                if (HamburgEnergySheet::isElectricitySheet($rows)) {
                    return HamburgEnergyValues::extract($rows);
                }
            }

            return null;
        } finally {
            $zip->close();
        }
    }
}
