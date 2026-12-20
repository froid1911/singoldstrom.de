<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\ImportStatus;
use App\Import\UnitChanges;
use App\Repository\ImportRunRepository;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;

#[ORM\Entity(repositoryClass: ImportRunRepository::class)]
#[ORM\Table(name: 'import_run')]
#[ORM\Index(name: 'idx_import_run_type_started', columns: ['type', 'started_at'])]
class ImportRun
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public private(set) ?int $id = null;

    /** Place the import belongs to (null for place-independent runs like the KBA electric car share) */
    #[ORM\ManyToOne(targetEntity: Place::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    public private(set) ?Place $place = null;

    #[ORM\Column(length: 64)]
    public private(set) string $type;

    #[ORM\Column(length: 255, nullable: true)]
    public private(set) ?string $syncCursor = null;

    #[ORM\Column(length: 255, nullable: true)]
    public private(set) ?string $syncEtag = null;

    #[ORM\Column(length: 64, nullable: true)]
    public private(set) ?string $syncChecksum = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public private(set) ?DateTimeImmutable $dataUntil = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public private(set) DateTimeImmutable $startedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public private(set) ?DateTimeImmutable $finishedAt = null;

    #[ORM\Column(length: 16, enumType: ImportStatus::class)]
    public private(set) ImportStatus $status = ImportStatus::Running;

    #[ORM\Column]
    public private(set) int $rowCount = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public private(set) ?string $message = null;

    /** @var array<array-key, mixed>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $changes = null;

    public function __construct(string $type, DateTimeImmutable $startedAt, ?Place $place = null)
    {
        $this->type = $type;
        $this->startedAt = $startedAt;
        $this->place = $place;
    }

    public function succeed(
        int $rowCount,
        DateTimeImmutable $finishedAt,
        ?string $message = null,
        ?UnitChanges $changes = null,
    ): void {
        $this->status = ImportStatus::Success;
        $this->rowCount = $rowCount;
        $this->finishedAt = $finishedAt;
        $this->message = $message;
        $this->changes = $changes?->toArray();
    }

    /** Additions and removals compared with the previous successful import; null if unknown */
    public function changes(): ?UnitChanges
    {
        if (null === $this->changes) {
            return null;
        }

        try {
            return UnitChanges::fromArray($this->changes);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    /** Records incremental-sync metadata without coupling callers to a specific source implementation. */
    public function recordSyncState(
        ?string $cursor = null,
        ?string $etag = null,
        ?string $checksum = null,
        ?DateTimeImmutable $dataUntil = null,
    ): void {
        $this->syncCursor = $cursor;
        $this->syncEtag = $etag;
        $this->syncChecksum = $checksum;
        $this->dataUntil = $dataUntil;
    }

    public function fail(string $message, DateTimeImmutable $finishedAt): void
    {
        $this->status = ImportStatus::Failed;
        $this->finishedAt = $finishedAt;
        $this->message = mb_substr($message, 0, 2000);
    }
}
