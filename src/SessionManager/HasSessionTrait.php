<?php

declare(strict_types=1);

namespace Nip\Session\SessionManager;

use Nip\Session\Session;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 *
 */
trait HasSessionTrait
{
    /**
     * @var SessionInterface
     */
    protected $session = null;

    /**
     * @return Session|SessionInterface|null
     */
    public function getSession()
    {
        if (null === $this->session) {
            $this->session = $this->create();
        }

        return $this->session;
    }

    public function setSession(SessionInterface $session)
    {
        $this->session = $session;
    }

    protected function create(): Session
    {
        $this->init();
        $id = session_id();
        $session = new Session();
        $session->setId($id);
        return $session;
    }
}