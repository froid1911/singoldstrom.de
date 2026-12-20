<?php

declare(strict_types=1);

namespace App\Controller\Internal;

use App\Entity\ImportRun;
use App\Entity\Place;
use App\Enum\ImportStatus;
use App\Import\ChargingImporter;
use App\Import\GermanyAggregateImporter;
use App\Import\MastrImporter;
use App\Import\NationalChargingImporter;
use App\Place\GeocodingFailed;
use App\Place\PlaceResolver;
use JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Receives the filtered data from the GitHub Actions import workflows.
 */
final readonly class ImportController
{
    public function __construct(
        private MastrImporter $mastrImporter,
        private ChargingImporter $chargingImporter,
        private GermanyAggregateImporter $germanyMastr,
        private NationalChargingImporter $germanyCharging,
        private PlaceResolver $places,
    ) {}

    #[Route('/api/internal/import/mastr', name: 'internal_import_mastr', methods: ['POST'])]
    public function mastr(Request $request): JsonResponse
    {
        $payload = $this->decode($request);
        if (null === $payload) {
            return new JsonResponse(['status' => 'failed', 'message' => 'Body must be a JSON object.'], 400);
        }
        $place = $this->place($request);
        if (null === $place) {
            return new JsonResponse(['status' => 'failed', 'message' => 'Unknown or unresolvable "plz".'], 400);
        }

        $run = $this->mastrImporter->import($payload, $place, $request->query->getBoolean('force'));

        return $this->respond($run, MastrImporter::isSuccess($run));
    }

    #[Route('/api/internal/import/charging', name: 'internal_import_charging', methods: ['POST'])]
    public function charging(Request $request): JsonResponse
    {
        $payload = $this->decode($request);
        if (null === $payload) {
            return new JsonResponse(['status' => 'failed', 'message' => 'Body must be a JSON object.'], 400);
        }
        $place = $this->place($request);
        if (null === $place) {
            return new JsonResponse(['status' => 'failed', 'message' => 'Unknown or unresolvable "plz".'], 400);
        }

        $run = $this->chargingImporter->import($payload, $place);

        return $this->respond($run, ImportStatus::Success === $run->status);
    }

    #[Route('/api/internal/import/mastr-germany', name: 'internal_import_mastr_germany', methods: ['POST'])]
    public function mastrGermany(Request $request): JsonResponse
    {
        $body = $request->getContent();
        if ('' === $body) {
            return new JsonResponse(['status' => 'failed', 'message' => 'Body must be an NDJSON stream.'], 400);
        }
        $gzip =
            str_starts_with($body, "\x1f\x8b")
            || 'gzip' === strtolower((string) $request->headers->get('Content-Encoding'));
        $total = $request->query->getInt('total');
        $result = $this->germanyMastr->importRaw(
            $body,
            $gzip,
            max(0, $request->query->getInt('chunk')),
            max(1, $request->query->getInt('chunks', 1)),
            $total > 0 ? $total : null,
        );

        return new JsonResponse($result, 'success' === $result['status'] ? 200 : 422);
    }

    #[Route('/api/internal/import/charging-germany', name: 'internal_import_charging_germany', methods: ['POST'])]
    public function chargingGermany(Request $request): JsonResponse
    {
        $payload = $this->decode($request);
        if (null === $payload) {
            return new JsonResponse([
                'status' => 'failed',
                'rowCount' => 0,
                'message' => 'Body must be a JSON object.',
            ], 400);
        }
        $result = $this->germanyCharging->import($payload);

        return new JsonResponse($result, 'success' === $result['status'] ? 200 : 422);
    }

    private function place(Request $request): ?Place
    {
        $plz = trim($request->query->getString('plz'));
        try {
            if ('' === $plz) {
                return $this->places->defaultPlace();
            }
            if (1 !== preg_match('/^\d{5}$/', $plz)) {
                return null;
            }

            return $this->places->findOrCreate($plz);
        } catch (GeocodingFailed) {
            return null;
        }
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function decode(Request $request): ?array
    {
        $raw = $request->getContent();
        if (
            str_starts_with($raw, "\x1f\x8b")
            || 'gzip' === strtolower((string) $request->headers->get('Content-Encoding'))
        ) {
            $decoded = gzdecode($raw);
            if (false === $decoded) {
                return null;
            }
            $raw = $decoded;
        }
        try {
            $data = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($data) ? $data : null;
    }

    private function respond(ImportRun $run, bool $success): JsonResponse
    {
        return new JsonResponse(
            [
                'status' => $run->status->value,
                'rowCount' => $run->rowCount,
                'message' => $run->message,
            ],
            $success ? 200 : 422,
        );
    }
}
