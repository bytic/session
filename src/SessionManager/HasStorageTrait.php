<?php

declare(strict_types=1);

namespace Bytic\Session\SessionManager;

use Bytic\Session\Utility\PackageConfig;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorage;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorageFactory;
use Symfony\Component\HttpFoundation\Session\Storage\PhpBridgeSessionStorage;
use Symfony\Component\HttpFoundation\Session\Storage\SessionStorageFactoryInterface;
use Symfony\Component\HttpFoundation\Session\Storage\SessionStorageInterface;

/**
 *
 */
trait HasStorageTrait
{
    /**
     * @var SessionStorageInterface|null
     */
    protected $storage = null;

    protected ?SessionStorageFactoryInterface $storageFactory = null;

    protected ?Request $request = null;

    public function getStorage(): SessionStorageInterface
    {
        if (null === $this->storage) {
            $this->storage = $this->createStorage();
        }

        return $this->storage;
    }

    public function setStorage(?SessionStorageInterface $storage): void
    {
        $this->storage = $storage;
    }

    /**
     * The request is only used while the storage is created, to resolve the "auto" value of cookie_secure.
     */
    public function setRequest(?Request $request): void
    {
        $this->request = $request;
    }

    public function getStorageFactory(): SessionStorageFactoryInterface
    {
        if (null === $this->storageFactory) {
            $this->storageFactory = $this->createStorageFactory();
        }

        return $this->storageFactory;
    }

    protected function createStorage(): SessionStorageInterface
    {
        // The application called session_start() itself: join that session instead of failing to start another one
        if (\PHP_SESSION_ACTIVE === session_status()) {
            return new PhpBridgeSessionStorage();
        }

        return $this->getStorageFactory()->createStorage($this->request);
    }

    protected function createStorageFactory(): SessionStorageFactoryInterface
    {
        $options = PackageConfig::storageOptions();

        $secureAuto = 'auto' === ($options['cookie_secure'] ?? null);
        if ($secureAuto) {
            unset($options['cookie_secure']);
        }

        return new NativeSessionStorageFactory($options, null, null, $secureAuto);
    }

    protected function setStorageOptions(array $options): void
    {
        $storage = $this->getStorage();
        if ($storage instanceof NativeSessionStorage) {
            $storage->setOptions($options);
        }
    }
}
