<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Enum\ImportStatus;
use App\Import\ImportFinishedEvent;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

/**
 * Mails the admin about failed imports (immediately) and stale data (at most every six hours per problem).
 */
final readonly class AdminNotifier
{
    private const int THROTTLE_SECONDS = 6 * 3600;

    public function __construct(
        private MailerInterface $mailer,
        #[Autowire(service: 'cache.monitoring')]
        private CacheItemPoolInterface $cache,
        private ClockInterface $clock,
        private LoggerInterface $logger,
        #[Autowire(env: 'ADMIN_EMAIL')]
        private string $adminEmail,
        #[Autowire(env: 'MAILER_FROM')]
        private string $from,
    ) {}

    #[AsEventListener]
    public function onImportFinished(ImportFinishedEvent $event): void
    {
        $run = $event->run;
        if (ImportStatus::Failed !== $run->status) {
            return;
        }

        $place = $run->place;
        // One throttle each for nationwide imports and the default place, one shared by all other places: visitors
        // can trigger imports for any postal code, and must neither flood the mailbox nor hide a default-place outage
        $scope = match (true) {
            null === $place => 'nationwide',
            $place->isDefault => 'default',
            default => 'places',
        };
        $placeLabel = null === $place
            ? 'Deutschland (bundesweit)'
            : sprintf('%s (%s)', $place->displayName(), $place->plz);
        $placeSuffix = null === $place ? '' : sprintf(' für %s', $place->displayName());
        $this->send(
            'import-failed-' . $run->type . '-' . $scope,
            sprintf('Singoldstrom: Import %s fehlgeschlagen%s', $run->type, $placeSuffix),
            sprintf(
                "Der Import %s vom %s ist fehlgeschlagen:\n\nOrt: %s\n\n%s%s",
                $run->type,
                $run->startedAt->format('d.m.Y H:i') . ' UTC',
                $placeLabel,
                (string) $run->message,
                'places' === $scope
                    ? "\n\nWeitere Fehlschläge dieses Imports an anderen Orten werden 6 Stunden lang nicht gemeldet."
                    : '',
            ),
        );
    }

    /**
     * @param list<string> $problems
     */
    public function notifyStale(array $problems): void
    {
        if ([] === $problems) {
            return;
        }

        $this->send(
            'stale-' . md5(implode('|', $problems)),
            'Singoldstrom: Daten veraltet',
            "Auf dem Dashboard steht gerade „Daten veraltet“:\n\n- " . implode("\n- ", $problems),
        );
    }

    private function send(string $key, string $subject, string $text): void
    {
        $item = $this->cache->getItem('admin-notifier-' . $key);
        if ($item->isHit() || '' === $this->adminEmail) {
            return;
        }

        try {
            $this->mailer->send(
                new Email()
                    ->from($this->from)
                    ->to($this->adminEmail)
                    ->subject($subject)
                    ->text($text),
            );
        } catch (TransportExceptionInterface $exception) {
            $this->logger->error('Admin notification failed: ' . $exception->getMessage());

            return;
        }

        $item->set($this->clock->now()->getTimestamp());
        $item->expiresAfter(self::THROTTLE_SECONDS);
        $this->cache->save($item);
    }
}
