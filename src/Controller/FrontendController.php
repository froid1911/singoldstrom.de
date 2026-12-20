<?php

declare(strict_types=1);

namespace App\Controller;

use App\Place\PlaceQuickPicks;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Renders the Twig shell for the React app. Routing inside the page is done by React.
 */
final class FrontendController extends AbstractController
{
    public function __construct(
        #[Autowire('%app.city.name%')]
        private readonly string $defaultPlaceName,
        private readonly PlaceQuickPicks $quickPicks,
    ) {}

    private const array PAGES = [
        'home' => [
            'title' => 'Singoldstrom – Sonnenstrom vor Ort',
            'description' => 'Wie viel Sonnenstrom wird vor Ort gerade erzeugt? Geschätzte PV-Leistung, Ausbau von Photovoltaik und Speichern sowie alle öffentlichen Ladesäulen.',
        ],
        'charging' => [
            'title' => 'Ladesäulen – Singoldstrom',
            'description' => 'Alle öffentlichen Ladesäulen im gewählten Ort oder Umkreis: Karte, Liste, Ladeleistung und Steckertypen laut Ladesäulenregister der Bundesnetzagentur.',
        ],
        'about' => [
            'title' => 'Über das Projekt – Singoldstrom',
            'description' => 'Wer hinter Singoldstrom steckt und warum es das Projekt gibt; dazu Quellcode und offene Daten.',
        ],
        'methodology' => [
            'title' => 'Methodik – Singoldstrom',
            'description' => 'Wie Singoldstrom die PV-Erzeugung im gewählten Ort schätzt: Datenquellen, Annahmen und Grenzen.',
        ],
        'imprint' => [
            'title' => 'Impressum – Singoldstrom',
            'description' => 'Impressum von Singoldstrom.',
        ],
        'scenario' => [
            'title' => 'Gedankenspiel: mehr Sonne, mehr Speicher – Singoldstrom',
            'description' => 'Wie viel ihres Strombedarfs könnte Ihr Ort mit mehr Solaranlagen und Speichern decken?',
        ],
        'my-unit' => [
            'title' => 'Meine Anlage fehlt? – Singoldstrom',
            'description' => 'So tragen Sie eine PV-Anlage oder ein Balkonkraftwerk ins Marktstammdatenregister ein.',
        ],
        'records' => [
            'title' => 'Rekorde – Singoldstrom',
            'description' => 'Sonnenstrom-Rekorde im gewählten Ort: ertragsreichster Tag, höchste Leistung, längste grüne Phase.',
        ],
        'plants' => [
            'title' => 'Anlagenkarte – Singoldstrom',
            'description' => 'Große Solaranlagen, Wasserkraft, Biogas, Blockheizkraftwerke, Batteriespeicher und Ladesäulen im gewählten Ort auf einer Karte.',
        ],
        'review' => [
            'title' => 'Jahresrückblick – Singoldstrom',
            'description' => 'Ein Jahr Sonnenstrom: Erzeugung je Monat, Zubau, CO₂ und E-Auto-Anteil.',
        ],
        'status' => [
            'title' => 'Status – Singoldstrom',
            'description' => 'Aktualität der Datenquellen von Singoldstrom.',
        ],
        'data' => [
            'title' => 'Daten – Singoldstrom',
            'description' => 'Zusammengefasste Daten von Singoldstrom als CSV, mit Quellen und Lizenzen.',
        ],
        'grid' => [
            'title' => 'Stromnetz – Singoldstrom',
            'description' => 'Netzfrequenz, Strommix in Deutschland und Börsenstrompreise der letzten 30 Tage.',
        ],
        'developer' => [
            'title' => 'API und Home Assistant – Singoldstrom',
            'description' => 'Offene API von Singoldstrom mit OpenAPI-Beschreibung und einer Vorlage für Home Assistant.',
        ],
        'embed' => [
            'title' => 'Einbetten und Kiosk – Singoldstrom',
            'description' => 'Das Singoldstrom-Widget in die eigene Website einbetten oder den Kiosk-Modus für einen Bildschirm nutzen.',
        ],
        'widget' => [
            'title' => 'Sonnenstrom in Schwabmünchen – Singoldstrom',
            'description' => 'Widget: Wie viel Sonnenstrom erzeugt Schwabmünchen gerade?',
        ],
        'kiosk' => [
            'title' => 'Kiosk – Singoldstrom',
            'description' => 'Vollbildansicht von Singoldstrom für einen Bildschirm.',
        ],
        'privacy' => [
            'title' => 'Datenschutz – Singoldstrom',
            'description' => 'Datenschutzerklärung von Singoldstrom: keine Cookies, kein Tracking.',
        ],
        'not-found' => [
            'title' => 'Seite nicht gefunden – Singoldstrom',
            'description' => 'Diese Seite gibt es nicht.',
        ],
    ];

    /** Views without header, footer, manifest and service worker; not indexed, theme from the address only */
    private const array BARE = ['widget', 'kiosk'];

    #[Route('/', name: 'home', methods: ['GET'])]
    #[Route('/ladesaeulen', name: 'charging', methods: ['GET'])]
    #[Route('/karte', name: 'plants', methods: ['GET'])]
    #[Route('/ueber', name: 'about', methods: ['GET'])]
    #[Route('/methodik', name: 'methodology', methods: ['GET'])]
    #[Route('/impressum', name: 'imprint', methods: ['GET'])]
    #[Route('/datenschutz', name: 'privacy', methods: ['GET'])]
    #[Route('/meine-anlage', name: 'my-unit', methods: ['GET'])]
    #[Route('/szenario', name: 'scenario', methods: ['GET'])]
    #[Route('/daten', name: 'data', methods: ['GET'])]
    #[Route('/status', name: 'status', methods: ['GET'])]
    #[Route('/rekorde', name: 'records', methods: ['GET'])]
    #[Route('/netz', name: 'grid', methods: ['GET'])]
    #[Route('/entwickler', name: 'developer', methods: ['GET'])]
    #[Route('/einbetten', name: 'embed', methods: ['GET'])]
    #[Route('/widget', name: 'widget', methods: ['GET'])]
    #[Route('/kiosk', name: 'kiosk', methods: ['GET'])]
    #[Route('/rueckblick', name: 'review', methods: ['GET'])]
    #[Route('/rueckblick/{year}', name: 'review-year', requirements: ['year' => '\d{4}'], methods: ['GET'])]
    #[Route(
        '/{path}',
        name: 'not-found',
        requirements: ['path' => '(?!(?:api|tiles)(?:/|$)).+'],
        priority: -100,
        methods: ['GET'],
    )]
    public function page(Request $request): Response
    {
        $name = (string) $request->attributes->get('_route');
        $notFound = 'not-found' === $name;
        $page = $notFound
            ? self::PAGES['not-found']
            : self::PAGES['review-year' === $name ? 'review' : $name] ?? self::PAGES['home'];

        $response = $this->render('app.html.twig', [
            'title' => $page['title'],
            'description' => $page['description'],
            'canonical' => $request->getSchemeAndHttpHost() . $request->getPathInfo(),
            'defaultPlaceName' => $this->defaultPlaceName,
            'quickPicks' => $this->quickPicks->all(),
            'bare' => in_array($name, self::BARE, true),
        ]);
        if ($notFound) {
            $response->setStatusCode(Response::HTTP_NOT_FOUND);

            return $response;
        }
        $response->setPublic();
        $response->setMaxAge(300);

        return $response;
    }
}
