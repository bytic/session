<?php

declare(strict_types=1);

namespace Bytic\Session;

use Bytic\Session\Middleware\StartSession;
use Nip\Container\ServiceProviders\Providers\AbstractSignatureServiceProvider;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\SessionStorageFactoryInterface;

/**
 * Class SessionServiceProvider.
 */
class SessionServiceProvider extends AbstractSignatureServiceProvider
{
    public const SESSION_SERVICE = 'session';

    /**
     * {@inheritdoc}
     */
    public function register()
    {
        $this->registerSessionManager();
        $this->getContainer()->share(StartSession::class);
    }

    /**
     * Register the session manager instance.
     *
     * @return void
     */
    protected function registerSessionManager()
    {
        $container = $this->getContainer();

        $container->share(self::SESSION_SERVICE, function () use ($container) {
            // Bind this interface to use another storage, for example Redis or a mock in tests
            $factory = $container->has(SessionStorageFactoryInterface::class)
                ? $container->get(SessionStorageFactoryInterface::class)
                : null;

            return new SessionManager($factory);
        });

        // Type-hinted services, such as the middleware, must get the same manager as the "session" service
        $container->share(SessionManager::class, function () use ($container) {
            return $container->get(self::SESSION_SERVICE);
        });

        $container->share(SessionInterface::class, function () use ($container) {
            return $container->get(self::SESSION_SERVICE)->getSession();
        });
    }

    /**
     * {@inheritdoc}
     */
    public function provides(): array
    {
        return [self::SESSION_SERVICE, SessionManager::class, SessionInterface::class];
    }
}
