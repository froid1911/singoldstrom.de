<?php

declare(strict_types=1);

namespace App\Api\Contract;

use JsonException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use UnexpectedValueException;

/**
 * Validates API responses against the canonical contract in dev and test so schema drift fails fast. Production
 * keeps serving the response even if the contract is invalid and logs the violation instead.
 */
final readonly class ContractResponseSubscriber
{
    public function __construct(
        #[Autowire('%kernel.environment%')]
        private string $environment,
        private LoggerInterface $logger,
    ) {}

    /**
     * @throws JsonException
     */
    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -128)]
    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }
        $request = $event->getRequest();
        $path = $request->getPathInfo();
        if (!str_starts_with($path, '/api/')) {
            return;
        }
        $response = $event->getResponse();
        $contentType = (string) $response->headers->get('Content-Type', '');
        if (!str_contains($contentType, 'json')) {
            return;
        }
        $schema = ResponseSchemaLocator::for($request->getMethod(), $path, $response->getStatusCode());
        if (null === $schema) {
            return;
        }
        $content = $response->getContent();
        if (!is_string($content) || '' === $content) {
            return;
        }
        try {
            $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $this->report('API response is not valid JSON: ' . $exception->getMessage(), $path);

            return;
        }
        $errors = ContractValidator::fromContract()->validate($data, $schema, $path);
        if ([] !== $errors) {
            $this->report(implode('; ', $errors), $path);
        }
    }

    /**
     * @throws UnexpectedValueException
     */
    private function report(string $message, string $path): void
    {
        if (in_array($this->environment, ['dev', 'test'], true)) {
            throw new UnexpectedValueException('API contract violation for ' . $path . ': ' . $message);
        }
        $this->logger->error('API contract violation for {path}: {message}', [
            'path' => $path,
            'message' => $message,
        ]);
    }
}
