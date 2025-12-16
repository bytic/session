<?php

declare(strict_types=1);

namespace Nip\Session;

use Symfony\Component\HttpFoundation\Session\SessionBagInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\MetadataBag;

/**
 *
 */
class Session implements SessionInterface
{
    protected $id;

    public function start(): bool
    {
        return true;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function setId(string $id)
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return '';
    }

    public function setName(string $name)
    {
    }

    public function invalidate(?int $lifetime = null): bool
    {
    }

    public function migrate(bool $destroy = false, ?int $lifetime = null): bool
    {
    }

    public function save()
    {
    }

    public function has(string $name): bool
    {
        return isset($_SESSION[$name]);
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $_SESSION[$name] ?? $default;
    }

    public function set(string $name, mixed $value)
    {
        $_SESSION[$name] = $value;
    }

    public function all(): array
    {
        return $_SESSION;
    }

    public function replace(array $attributes)
    {
        // TODO: Implement replace() method.
    }

    public function remove(string $name): mixed
    {
        unset($_SESSION[$name]);
        return true;
    }

    public function clear()
    {
    }

    public function isStarted(): bool
    {
        return session_status() === PHP_SESSION_ACTIVE;
    }

    public function registerBag(SessionBagInterface $bag)
    {
    }

    public function getBag(string $name): SessionBagInterface
    {
    }

    public function getMetadataBag(): MetadataBag
    {
    }
}