<?php

declare(strict_types=1);

namespace App\Consumption;

use ZipArchive;

/**
 * Reads shared strings and worksheet XML entries from the Hamburg XLSX workbook.
 */
final class HamburgXlsxArchive
{
    /**
     * @return list<string>
     */
    public static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if (!is_string($xml)) {
            return [];
        }
        $root = HamburgXlsxXml::load($xml);
        $strings = [];
        foreach (HamburgXlsxXml::xpath($root, '//m:si') as $item) {
            $text = '';
            foreach (HamburgXlsxXml::xpath($item, './/m:t') as $node) {
                $text .= (string) $node;
            }
            $strings[] = $text;
        }

        return $strings;
    }

    /**
     * @return list<string>
     */
    public static function worksheetXmls(ZipArchive $zip): array
    {
        $sheets = [];
        for ($index = 0; $index < $zip->numFiles; ++$index) {
            $name = $zip->getNameIndex($index);
            if (!is_string($name) || 1 !== preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                continue;
            }
            $xml = $zip->getFromIndex($index);
            if (is_string($xml)) {
                $sheets[] = $xml;
            }
        }

        return $sheets;
    }
}
