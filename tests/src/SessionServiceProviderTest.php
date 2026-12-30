<?php

declare(strict_types=1);

namespace Bytic\Session\Tests;

use Bytic\Session\Middleware\StartSession;
use Bytic\Session\SessionManager;
use Bytic\Session\SessionServiceProvider;
use Bytic\Session\Utility\Session;
use Nip\Container\Container;
use Nip\Container\Utility\Container as ContainerUtility;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpFoundation\Session\Storage\MockFileSessionStorage;
use Symfony\Component\HttpFoundation\Session\Storage\MockFileSessionStorageFactory;
use Symfony\Component\HttpFoundation\Session\Storage\SessionStorageFactoryInterface;

class SessionServiceProviderTest extends AbstractTest
{
    public function testServicesShareOneManager()
    {
        $container = $this->newContainer();
        $manager = $container->get('session');

        self::assertInstanceOf(SessionManager::class, $manager);
        self::assertSame($manager, $container->get(SessionManager::class));
        self::assertSame($manager, $container->get(StartSession::class)->getManager());
        self::assertSame($manager, $container->get(\Nip\Session\Middleware\StartSession::class)->getManager());

        $manager->setStorage(new MockArraySessionStorage());
        self::assertSame($manager->getSession(), $container->get(SessionInterface::class));
    }

    public function testStorageFactoryCanBeReplaced()
    {
        $container = $this->newContainer();
        $container->set(SessionStorageFactoryInterface::class, new MockFileSessionStorageFactory());

        self::assertInstanceOf(MockFileSessionStorage::class, $container->get('session')->getStorage());
    }

    public function testUtilityReadsAndWrites()
    {
        $container = $this->newContainer();
        Container::setInstance($container);
        ContainerUtility::container(true);
        $container->get('session')->setStorage(new MockArraySessionStorage());

        Session::set('name', 'value');

        self::assertSame('value', Session::get('name'));
        self::assertSame('default', Session::get('missing', 'default'));
    }

    private function newContainer(): Container
    {
        $container = new Container();
        $container->addServiceProvider(SessionServiceProvider::class);

        return $container;
    }
}
