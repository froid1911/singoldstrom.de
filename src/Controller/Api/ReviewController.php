<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\Dto\ReviewDto;
use App\Api\Dto\ReviewYearsDto;
use App\Place\PlaceRequest;
use App\Review\ReviewProvider;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Year review („Jahresrückblick“): available years and one year.
 */
final readonly class ReviewController
{
    public function __construct(
        private ReviewProvider $reviews,
        private PlaceRequest $placeRequest,
    ) {}

    private static function json(mixed $data, int $status = 200): JsonResponse
    {
        $response = new JsonResponse(null, $status);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | JSON_PRESERVE_ZERO_FRACTION);

        return $response->setData($data);
    }

    #[Route('/api/review', name: 'api_review_years', methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function years(Request $request): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        return self::json(ReviewYearsDto::fromArray(['years' => $this->reviews->years($place)]));
    }

    #[Route('/api/review/{year}', name: 'api_review', requirements: ['year' => '\d{4}'], methods: ['GET'])]
    #[Cache(maxage: 3600, public: true)]
    public function review(Request $request, int $year): JsonResponse
    {
        $place = $this->placeRequest->resolve($request);
        if ($place instanceof JsonResponse) {
            return $place;
        }

        $review = $this->reviews->review($place, $year);

        return (
            null === $review
                ? self::json(['error' => sprintf('Für %d liegt kein Rückblick vor.', $year)], 404)
                : self::json(ReviewDto::fromArray($review))
        );
    }
}
