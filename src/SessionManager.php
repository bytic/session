<?php

declare(strict_types=1);

namespace Bytic\Session;

use Symfony\Component\HttpFoundation\Request;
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
     * Id of the session this manager saved last.
     */
    protected ?string $savedId = null;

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
     * Whether this manager has an open session. Unlike getSession(), this never creates one.
     */
    public function isStarted(): bool
    {
        return null !== $this->session && $this->session->isStarted();
    }

    /**
     * Save and close the session, if it is started.
     */
    public function save(): void
    {
        $session = $this->getSession();
        if ($session->isStarted()) {
            $this->savedId = $session->getId();
            $session->save();
        }
    }

    /**
     * Point the manager at the visitor who sent the given request.
     *
     * PHP keeps the session id for as long as the process runs. In workers that handle several requests
     * (FrankenPHP, RoadRunner, Swoole), the next visitor would otherwise get the previous visitor's session.
     */
    public function useRequest(?Request $request): void
    {
        $this->setRequest($request);

        $previousId = $this->savedId;
        $session = $this->getSession();
        if (null === $previousId || $session->isStarted() || \PHP_SESSION_ACTIVE === session_status()) {
            return;
        }

        $this->savedId = null;
        // Keep an id that the application chose itself since the last save
        if (\in_array($session->getId(), [$previousId, ''], true)) {
            $id = $request?->cookies->all()[$session->getName()] ?? '';
            $session->setId(\is_string($id) && preg_match('/^[a-zA-Z0-9,-]{22,250}$/D', $id) ? $id : '');
        }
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
        return filter_var(ini_get('session.auto_start'), \FILTER_VALIDATE_BOOLEAN);
    }
}
