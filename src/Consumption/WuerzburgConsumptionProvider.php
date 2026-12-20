<?php

declare(strict_types=1);

namespace App\Consumption;

use App\Entity\Place;
use App\Place\PlaceScope;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Real aggregated electricity consumption for the 22 municipalities in the Mainfranken Netze grid area,
 * published by the Open Data Portal Würzburg (Mainfranken Netze / Stadtwerke Würzburg, CC BY 4.0).
 */
#[AutoconfigureTag('app.consumption.source')]
final readonly class WuerzburgConsumptionProvider implements ConsumptionSource
{
    private const string SOURCE_KEY = 'wuerzburg-mfn';
    private const string SOURCE_NAME = 'Energiedaten Mainfranken Netze / Stadtwerke Würzburg';
    private const string PUBLISHER = 'Mainfranken Netze GmbH / Stadtwerke Würzburg AG / Würzburger Versorgungs- und Verkehrs-GmbH';
    private const string SOURCE_URL = 'https://opendata.wuerzburg.de/explore/dataset/wvv_mfn_energiedaten_verbrauch/';
    private const string LICENSE = 'CC BY 4.0';

    private PlaceScope $scope;

    /** @var list<string> */
    private array $names;

    public function __construct(
        private WuerzburgConsumptionClient $client,
        private ConsumptionRowCache $cache,
        #[Autowire('%app.consumption.wuerzburg.max_age_days%')]
        private int $maxAgeDays,
        #[Autowire('%app.consumption.scopes.wuerzburg%')]
        array $scope,
    ) {
        $this->scope = new PlaceScope($scope);
        $names = [];
        foreach ($scope as $criterion) {
            if (!is_array($criterion) || !is_array($criterion['names'] ?? null)) {
                continue;
            }
            foreach ($criterion['names'] as $name) {
                if (!is_string($name)) {
                    continue;
                }

                $names[] = $name;
            }
        }
        $this->names = array_values(array_unique($names));
    }

    #[Override]
    public function descriptor(): ConsumptionSourceDescriptor
    {
        return new ConsumptionSourceDescriptor(
            key: self::SOURCE_KEY,
            name: self::SOURCE_NAME,
            publisher: self::PUBLISHER,
            url: self::SOURCE_URL,
            license: self::LICENSE,
            priority: 50,
            cachePrefix: 'wuerzburg-',
            maxAgeDays: $this->maxAgeDays,
            scope: $this->scope,
        );
    }

    #[Override]
    public function data(Place $place): ?ConsumptionData
    {
        $ort = $this->datasetName($place->name);
        if (null === $ort) {
            return null;
        }
        $row = $this->cache->load(
            'wuerzburg-' . sha1($ort),
            $this->maxAgeDays,
            fn(): ?array => $this->client->fetch($ort),
            'Würzburg/Mainfranken Netze',
        );
        if (null === $row) {
            return null;
        }

        return new ConsumptionData(
            householdsMwh: (float) ($row['householdsMwh'] ?? 0.0),
            commercialMwh: (float) ($row['commercialMwh'] ?? 0.0),
            municipalMwh: (float) ($row['municipalMwh'] ?? 0.0),
            dataYear: is_numeric($row['year'] ?? null) ? (int) $row['year'] : null,
            sourceKey: self::SOURCE_KEY,
            sourceName: self::SOURCE_NAME,
            publisher: self::PUBLISHER,
            sourceUrl: self::SOURCE_URL,
            license: self::LICENSE,
            quality: ConsumptionData::QUALITY_OFFICIAL,
            method: 'Open Data Würzburg / Mainfranken Netze, aggregierte Stromverbrauchsdaten nach Sektor '
            . '(Haushalte inkl. Heizstrom, Gewerbe inkl. Industrie/Landwirtschaft, kommunale Kunden separat); '
            . 'Werte in kWh → MWh; mindestens 3 Kunden je Wert.',
        );
    }

    private function datasetName(string $name): ?string
    {
        $wanted = self::normalize($name);
        if ('theilheim' === $wanted) {
            return 'Teilheim';
        }
        if ('zellammain' === $wanted) {
            return 'Zell a. Main';
        }
        foreach ($this->names as $ort) {
            if (self::normalize($ort) === $wanted) {
                return $ort;
            }
        }

        return null;
    }

    private static function normalize(string $name): string
    {
        $name = strtr(mb_strtolower(trim($name)), [
            'ä' => 'ae',
            'ö' => 'oe',
            'ü' => 'ue',
            'ß' => 'ss',
        ]);

        return preg_replace('/[^a-z0-9]/', '', $name) ?? '';
    }
}
