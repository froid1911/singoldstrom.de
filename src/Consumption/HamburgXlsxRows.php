<?php

declare(strict_types=1);

namespace App\Consumption;

use SimpleXMLElement;

/**
 * Converts one worksheet XML into cell values keyed by row number and column letters.
 */
final class HamburgXlsxRows
{
    /**
     * @param list<string> $shared
     *
     * @return array<int, array<string, string>>
     */
    public static function fromXml(string $xml, array $shared): array
    {
        $sheet = HamburgXlsxXml::load($xml);
        $rows = [];
        foreach (HamburgXlsxXml::xpath($sheet, '//m:sheetData/m:row') as $rowNode) {
            $number = (int) $rowNode['r'];
            if ($number <= 0) {
                continue;
            }
            $rows[$number] = self::cells($rowNode, $shared);
        }

        return $rows;
    }

    /**
     * @param list<string> $shared
     *
     * @return array<string, string>
     */
    private static function cells(SimpleXMLElement $rowNode, array $shared): array
    {
        $cells = [];
        foreach (HamburgXlsxXml::xpath($rowNode, 'm:c') as $cell) {
            $ref = (string) $cell['r'];
            if (1 !== preg_match('/^([A-Z]+)\d+$/', $ref, $matches)) {
                continue;
            }
            $cells[$matches[1]] = self::cellValue($cell, $shared);
        }

        return $cells;
    }

    /**
     * @param list<string> $shared
     */
    private static function cellValue(SimpleXMLElement $cell, array $shared): string
    {
        $type = (string) $cell['t'];
        $valueNodes = HamburgXlsxXml::xpath($cell, 'm:v');
        $value = array_key_exists(0, $valueNodes) ? (string) $valueNodes[0] : '';
        if ('s' === $type) {
            return $shared[(int) $value] ?? '';
        }
        if ('inlineStr' !== $type) {
            return trim($value);
        }
        $text = '';
        foreach (HamburgXlsxXml::xpath($cell, './/m:t') as $node) {
            $text .= (string) $node;
        }

        return trim($text);
    }
}
