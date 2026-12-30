# ByTIC Session

Sessions for the ByTIC framework, built on
[Symfony HttpFoundation sessions](https://symfony.com/doc/current/session.html).

## Usage

Register `Bytic\Session\SessionServiceProvider`. The HTTP kernel runs the `StartSession` middleware, which starts the
session, sets it on the request, and saves it before the response is sent.

```php
$session = $request->getSession();
$session->set('name', 'value');
$session->get('name');
$session->getFlashBag()->add('notice', 'Saved');
```

Services available in the container:

| Id | Service |
| --- | --- |
| `session`, `Bytic\Session\SessionManager` | the session manager |
| `Symfony\Component\HttpFoundation\Session\SessionInterface` | the Symfony session |

## Configuration

`config/session.php` takes the same options as Symfony's `framework.session` cookie and garbage collection settings.
They go under the `options` key. Without this key the values from `php.ini` are used.

```php
return [
    'options' => [
        'name' => 'APPSESSID',
        'cookie_lifetime' => 0,
        'cookie_secure' => 'auto', // secure cookie only when the request uses HTTPS
        'cookie_samesite' => 'lax',
        'gc_maxlifetime' => 1440,
    ],
];
```

To store sessions somewhere else, bind Symfony's `SessionStorageFactoryInterface`:

```php
$container->share(SessionStorageFactoryInterface::class, function () use ($redis) {
    return new NativeSessionStorageFactory([], new RedisSessionHandler($redis));
});
```

## Existing code that uses `session_start()`

If PHP already has an active session when the manager is first used, the manager joins it through Symfony's
`PhpBridgeSessionStorage`. Values in `$_SESSION` are kept.

The session is closed once the middleware finishes. Write to `$_SESSION` before that point, because later changes are
not saved.

## Flash messages

With bytic/flash 2.0 or later, flash data and messages are kept in the flash bag of this session, next to the
messages that Symfony code adds with `$session->getFlashBag()`. Nothing needs to be configured: it is used when the
`StartSession` middleware has started the session.
