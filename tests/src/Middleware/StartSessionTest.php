<?php

declare(strict_types=1);

namespace Bytic\Session\Tests\Middleware;

use Bytic\Session\Middleware\StartSession;
use Bytic\Session\SessionManager;
use Bytic\Session\Tests\AbstractTest;
use Nip\Http\Request;
use Nip\Http\Request\PsrRequest;
use Nip\Http\Response\Response;
use Nip\Http\ServerMiddleware\Dispatcher;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

/**
 * Class StartSessionTest
 * @package Bytic\Session\Tests\Middleware
 */
class StartSessionTest extends AbstractTest
{
    public function testSessionIsOpenInHandlerAndSavedAfter()
    {
        $manager = $this->newManager();
        $request = new Request();

        $response = $this->dispatch([new StartSession($manager)], $request, function () use ($request, $manager) {
            self::assertSame($manager->getSession(), $request->getSession());
            self::assertTrue($request->getSession()->isStarted());
            $request->getSession()->set('name', 'value');
        });

        self::assertInstanceOf(Response::class, $response);
        self::assertFalse($manager->getSession()->isStarted());
        self::assertSame('value', $manager->getSession()->get('name'));
    }

    public function testNestedMiddlewareLeavesSessionOpen()
    {
        $manager = $this->newManager();
        $inner = new StartSession($manager);
        $openAfterInner = null;

        $spy = function ($request, $handler) use ($manager, &$openAfterInner) {
            $response = $handler->handle($request);
            $openAfterInner = $manager->getSession()->isStarted();

            return $response;
        };

        $this->dispatch([new StartSession($manager), $spy, $inner], new Request(), function () {
        });

        self::assertTrue($openAfterInner);
        self::assertFalse($manager->getSession()->isStarted());
    }

    public function testSessionIsSavedWhenHandlerThrows()
    {
        $manager = $this->newManager();

        try {
            $this->dispatch([new StartSession($manager)], new Request(), function () {
                throw new \RuntimeException('failed');
            });
            self::fail('The exception should not be swallowed');
        } catch (\RuntimeException $exception) {
            self::assertSame('failed', $exception->getMessage());
        }

        self::assertFalse($manager->getSession()->isStarted());
    }

    public function testMiddlewareCanHandleSeveralRequests()
    {
        $manager = $this->newManager();
        $middleware = new StartSession($manager);

        foreach ([new Request(), new Request()] as $request) {
            $session = null;
            $this->dispatch([$middleware], $request, function () use ($request, &$session) {
                $session = $request->getSession();
                self::assertTrue($session->isStarted());
            });
            self::assertInstanceOf(SessionInterface::class, $session);
        }
    }

    private function newManager(): SessionManager
    {
        $manager = new SessionManager();
        $manager->setStorage(new MockArraySessionStorage());

        return $manager;
    }

    private function dispatch(array $middleware, Request $request, callable $controller)
    {
        $middleware[] = function () use ($controller) {
            $controller();
            $response = new Response();
            $response->setContent('Hello World');

            return $response;
        };

        return (new Dispatcher($middleware))->dispatch(new PsrRequest($request, false));
    }
}
