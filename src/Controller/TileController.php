<?php

declare(strict_types=1);

namespace App\Controller;

use App\Map\TileProxy;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final readonly class TileController
{
    public function __construct(
        private TileProxy $proxy,
    ) {}

    #[Route(
        '/tiles/{z}/{x}/{y}.png',
        name: 'map_tile',
        requirements: ['z' => '\d+', 'x' => '\d+', 'y' => '\d+'],
        methods: ['GET'],
    )]
    public function tile(int $z, int $x, int $y): Response
    {
        if (!$this->proxy->allowed($z, $x, $y)) {
            return new Response('', 404);
        }

        $png = $this->proxy->get($z, $x, $y);
        if (null === $png) {
            return new Response('', 502);
        }

        $response = new Response($png, 200, ['Content-Type' => 'image/png']);
        $response->setPublic();
        $response->setMaxAge(7 * 86_400);

        return $response;
    }
}
