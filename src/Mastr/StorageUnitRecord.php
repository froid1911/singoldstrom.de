<?php

declare(strict_types=1);

namespace App\Mastr;

use App\Enum\UnitStatus;
use DateTimeImmutable;

/**
 * One battery storage unit as written by app:mastr:extract.
 */
final readonly class StorageUnitRecord
{
    public function __construct(
        public string $mastrNumber,
        public float $usableKwh,
        public float $powerKw,
        public ?DateTimeImmutable $commissionedAt,
        public ?DateTimeImmutable $decommissionedAt,
        public UnitStatus $status,
        public string $postalCode,
        public string $city,
        public ?string $district,
        public ?string $linkedPvUnitNumber,
    ) {}

    /**
     * @param array<array-key, mixed> $data
     *
     * @throws InvalidRecordException
     */
    public static function fromArray(array $data): self
    {
        $reader = new RecordReader($data);

        return new self(
            mastrNumber: $reader->requiredString('mastrNumber'),
            usableKwh: $reader->float('usableKwh') ?? 0.0,
            powerKw: $reader->float('powerKw') ?? 0.0,
            commissionedAt: $reader->date('commissionedAt'),
            decommissionedAt: $reader->date('decommissionedAt'),
            status: $reader->enum('status', UnitStatus::class, UnitStatus::Operating),
            postalCode: $reader->string('postalCode') ?? '',
            city: $reader->string('city') ?? '',
            district: $reader->string('district'),
            linkedPvUnitNumber: $reader->string('linkedPvUnitNumber'),
        );
    }

    /**
     * @return array<string, scalar|null>
     */
    public function toArray(): array
    {
        return [
            'mastrNumber' => $this->mastrNumber,
            'usableKwh' => $this->usableKwh,
            'powerKw' => $this->powerKw,
            'commissionedAt' => $this->commissionedAt?->format('Y-m-d'),
            'decommissionedAt' => $this->decommissionedAt?->format('Y-m-d'),
            'status' => $this->status->value,
            'postalCode' => $this->postalCode,
            'city' => $this->city,
            'district' => $this->district,
            'linkedPvUnitNumber' => $this->linkedPvUnitNumber,
        ];
    }
}
