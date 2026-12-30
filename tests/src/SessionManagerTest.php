<?php

declare(strict_types=1);

namespace Bytic\Session\Tests;

use Bytic\Session\SessionManager;
use Nip\Config\Config;
use Nip\Container\Container;
use Nip\Container\Utility\Container as ContainerUtility;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\HttpFoundation\Session\Storage\MockFileSessionStorageFactory;
use Symfony\Component\HttpFoundation\Session\Storage\MockFileSessionStorage;
use Symfony\Component\HttpFoundation\Session\Storage\NativeSessionStorage;
use Symfony\Component\HttpFoundation\Session\Storage\PhpBridgeSessionStorage;

/**
 * Each test runs in its own process, because the PHP session settings are global.
 */
class SessionManagerTest extends AbstractTest
{
    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testOptionsAreReadFromConfig()
    {
        $this->setSessionConfig([
            'name' => 'BYTIC',
            'cookie_lifetime' => 600,
            'cookie_samesite' => 'lax',
            'cookie_secure' => 'auto',
        ]);

        $manager = new SessionManager();
        $manager->setRequest(Request::create('https://example.com/'));

        self::assertInstanceOf(NativeSessionStorage::class, $manager->getStorage());
        self::assertSame('BYTIC', $manager->getSession()->getName());
        $cookie = session_get_cookie_params();
        self::assertSame(600, $cookie['lifetime']);
        self::assertSame('lax', $cookie['samesite']);
        self::assertTrue($cookie['secure']);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testSecureAutoIsOffOverHttp()
    {
        $this->setSessionConfig(['cookie_secure' => 'auto']);

        $manager = new SessionManager();
        $manager->setRequest(Request::create('http://example.com/'));
        $manager->getStorage();

        self::assertFalse(session_get_cookie_params()['secure']);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testLifetimeAndRootDomain()
    {
        $manager = new SessionManager();
        $manager->setLifetime(300);
        $manager->setRootDomain('example.com');

        $cookie = session_get_cookie_params();
        self::assertSame(300, $cookie['lifetime']);
        self::assertSame('.example.com', $cookie['domain']);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testJoinsSessionStartedByPhp()
    {
        session_start(['use_cookies' => 0, 'cache_limiter' => '']);
        $_SESSION['legacy'] = 'kept';

        $manager = new SessionManager();

        self::assertInstanceOf(PhpBridgeSessionStorage::class, $manager->getStorage());
        self::assertTrue($manager->start());
        self::assertSame('kept', $_SESSION['legacy']);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function testVisitorsInOneProcessGetSeparateSessions()
    {
        ini_set('session.use_cookies', '0');
        ini_set('session.cache_limiter', '');
        ini_set('session.save_path', sys_get_temp_dir());
        $manager = new SessionManager();

        $manager->useRequest(Request::create('/'));
        $manager->start();
        $manager->getSession()->set('user', 'first');
        $firstId = $manager->getId();
        $manager->save();

        $manager->useRequest(Request::create('/'));
        $manager->start();
        self::assertNotSame($firstId, $manager->getId());
        self::assertNull($manager->getSession()->get('user'));
        $manager->save();

        // The first visitor comes back with their cookie
        $cookies = [$manager->getSession()->getName() => $firstId];
        $manager->useRequest(Request::create('/', 'GET', [], $cookies));
        $manager->start();
        self::assertSame($firstId, $manager->getId());
        self::assertSame('first', $manager->getSession()->get('user'));
        $manager->getSession()->invalidate();
        $manager->save();
    }

    public function testInvalidSessionCookieIsIgnored()
    {
        $manager = new SessionManager();
        $manager->setStorage(new MockArraySessionStorage('SID'));
        $manager->start();
        $manager->save();

        foreach (['../../etc/passwd', ['array']] as $value) {
            $manager->useRequest(Request::create('/', 'GET', [], ['SID' => $value]));
            self::assertSame('', $manager->getId());
            $manager->start();
            $manager->save();
        }
    }

    public function testIdChosenByApplicationIsKept()
    {
        $manager = new SessionManager();
        $manager->setStorage(new MockArraySessionStorage());
        $manager->start();
        $manager->save();

        $manager->getSession()->setId('chosen');
        $manager->useRequest(Request::create('/'));

        self::assertSame('chosen', $manager->getId());
    }

    public function testIsAutoStartReadsPhpSetting()
    {
        self::assertSame((bool) ini_get('session.auto_start'), (new SessionManager())->isAutoStart());
    }

    public function testUsesInjectedStorageFactory()
    {
        $manager = new SessionManager(new MockFileSessionStorageFactory());

        self::assertInstanceOf(MockFileSessionStorage::class, $manager->getStorage());
    }

    public function testStartIsIdempotent()
    {
        $manager = new SessionManager();
        $manager->setStorage(new MockArraySessionStorage());

        self::assertTrue($manager->start());
        self::assertTrue($manager->start());
    }

    public function testIsStarted()
    {
        $manager = new SessionManager();
        self::assertFalse($manager->isStarted());

        $manager->setStorage(new MockArraySessionStorage());
        self::assertFalse($manager->isStarted());

        $manager->start();
        self::assertTrue($manager->isStarted());

        $manager->save();
        self::assertFalse($manager->isStarted());
    }

    private function setSessionConfig(array $options): void
    {
        $container = new Container();
        $container->set('config', new Config(['session' => ['options' => $options]], true));
        Container::setInstance($container);
        ContainerUtility::container(true);
    }
}
