<?php

declare(strict_types=1);

namespace Bytic\Session;

use Symfony\Component\HttpFoundation\Session\Storage\SessionStorageFactoryInterface;

/**
 * Class SessionManager
 * @package Bytic\Session
 */
class SessionManager
{
    use SessionManager\HasSessionTrait;
    use SessionManager\HasStorageTrait;

    /**
     * @param SessionStorageFactoryInterface|null $storageFactory Creates the session storage. When null, a
     *                                                            factory is built from the session.options config.
     */
    public function __construct(?SessionStorageFactoryInterface $storageFactory = null)
    {
        $this->storageFactory = $storageFactory;
    }

    /**
     * Start the session, unless it is already started.
     */
    public function start(): bool
    {
        $session = $this->getSession();

        return $session->isStarted() || $session->start();
    }

    /**
     * @deprecated use start()
     */
    public function init()
    {
        $this->start();
    }

    /**
     * @deprecated
     */
    public function reinitialize($id = false)
    {
        //        $this->getSession()->save();
    }

    /**
     * Public method to return the session id.
     */
    public function getId(): string
    {
        return $this->getSession()->getId();
    }

    /**
     * @param int $lifetime
     *
     * @return $this
     */
    public function setLifetime($lifetime)
    {
        $this->setStorageOptions(['cookie_lifetime' => $lifetime]);

        return $this;
    }

    /**
     * @param $domain
     */
    public function setRootDomain($domain)
    {
        if ('localhost' !== $domain) {
            $this->setStorageOptions(['cookie_domain' => '.' . $domain]);
        }
    }

    /**
     * @deprecated
     */
    public function isAutoStart()
    {
        return ini_get('session.auto_start') && ('on' == strtolower(ini_get('session.auto_start')));
    }
}
