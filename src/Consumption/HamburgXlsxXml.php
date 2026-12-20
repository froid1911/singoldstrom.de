<?php

declare(strict_types=1);

namespace App\Consumption;

use RuntimeException;
use SimpleXMLElement;

/**
 * Minimal XML/XPath helper for the Hamburg XLSX workbook.
 */
final class HamburgXlsxXml
{
    private const string NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    public static function load(string $content): SimpleXMLElement
    {
        $xml = simplexml_load_string($content, SimpleXMLElement::class, LIBXML_NONET);
        if (false === $xml) {
            throw new RuntimeException('Hamburg energy balance: invalid XLSX XML.');
        }

        return $xml;
    }

    /**
     * @return list<SimpleXMLElement>
     */
    public static function xpath(SimpleXMLElement $node, string $query): array
    {
        $node->registerXPathNamespace('m', self::NS);
        $result = $node->xpath($query);
        if (!is_array($result)) {
            return [];
        }
        $nodes = [];
        foreach ($result as $entry) {
            if (!$entry instanceof SimpleXMLElement) {
                continue;
            }

            $nodes[] = $entry;
        }

        return $nodes;
    }
}
