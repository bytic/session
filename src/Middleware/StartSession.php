<?php

declare(strict_types=1);

namespace Bytic\Session\Middleware;

use Bytic\Session\SessionManager;
use Nip\Http\ServerMiddleware\Middlewares\ServerMiddlewareInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Sets the session on the request, starts it, and saves it before the response is sent.
 */
class StartSession implements ServerMiddlewareInterface
{
    /**
     * The session manager.
     *
     * @var SessionManager
     */
    protected $manager;

    /**
     * Create a new session middleware.
     */
    public function __construct(SessionManager $manager)
    {
        $this->manager = $manager;
    }

    /**
     * {@inheritdoc}
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Only the call that started the session saves it, so nested calls leave it open
        $started = $this->startSession($request);

        try {
            return $handler->handle($request);
        } finally {
            if ($started) {
                $this->saveSession();
            }
        }
    }

    /**
     * Start the session for the given request.
     *
     * @return bool Whether this call started the session
     */
    protected function startSession(ServerRequestInterface $request): bool
    {
        $symfonyRequest = $this->toSymfonyRequest($request);
        $this->manager->setRequest($symfonyRequest);

        $session = $this->manager->getSession();
        $symfonyRequest?->setSession($session);

        return !$session->isStarted() && $session->start();
    }

    protected function saveSession(): void
    {
        $session = $this->manager->getSession();
        if ($session->isStarted()) {
            $session->save();
        }
    }

    public function getManager(): SessionManager
    {
        return $this->manager;
    }

    private function toSymfonyRequest(ServerRequestInterface $request): ?Request
    {
        if ($request instanceof Request) {
            return $request;
        }

        return method_exists($request, 'getSymfonyRequest') ? $request->getSymfonyRequest() : null;
    }
}
