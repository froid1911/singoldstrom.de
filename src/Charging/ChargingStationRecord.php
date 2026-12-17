<?php

declare(strict_types=1);

namespace App\Charging;

use App\Enum\ChargingType;
use App\Mastr\InvalidRecordException;
use App\Mastr\RecordReader;
use DateTimeImmutable;

/**
 * One public charging station as written by app:charging:extract.
 */
final readonly class ChargingStationRecord
{
    /**
     * @param list<string> $connectorTypes
     */
    public function __construct(
        public string $externalId,
        public string $operator,
        public string $street,
        public string $postalCode,
        public string $city,
        public float $latitude,
        public float $longitude,
        public float $totalPowerKw,
        public int $chargePointCount,
        public array $connectorTypes,
        public ChargingType $type,
        public ?DateTimeImmutable $commissionedAt,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws InvalidRecordException
     */
    public static function fromArray(array $data): self
    {
        $reader = new RecordReader($data);
        $latitude = $reader->float('latitude');
        $longitude = $reader->float('longitude');
        if (null === $latitude || null === $longitude) {
            throw new InvalidRecordException('Fields "latitude" and "longitude" are required.');
        }
        $connectors = $data['connectorTypes'] ?? [];

        return new self(
            externalId: $reader->requiredString('externalId'),
            operator: $reader->string('operator') ?? '',
            street: $reader->string('street') ?? '',
            postalCode: $reader->string('postalCode') ?? '',
            city: $reader->string('city') ?? '',
            latitude: $latitude,
            longitude: $longitude,
            totalPowerKw: $reader->float('totalPowerKw') ?? 0.0,
            chargePointCount: $reader->int('chargePointCount') ?? 1,
            connectorTypes: is_array($connectors) ? array_values(array_filter($connectors, is_string(...))) : [],
            type: $reader->enum('type', ChargingType::class, ChargingType::Normal),
            commissionedAt: $reader->date('commissionedAt'),
        );
    }

    /**
     * @return array<string, scalar|list<string>|null>
     */
    public function toArray(): array
    {
        return [
            'externalId' => $this->externalId,
            'operator' => $this->operator,
            'street' => $this->street,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'totalPowerKw' => $this->totalPowerKw,
            'chargePointCount' => $this->chargePointCount,
            'connectorTypes' => $this->connectorTypes,
            'type' => $this->type->value,
            'commissionedAt' => $this->commissionedAt?->format('Y-m-d'),
        ];
    }
}
