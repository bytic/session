<?php

declare(strict_types=1);

namespace Bytic\Session\Utility;

use Nip\Config\Config;

/**
 * Reads the "session" configuration.
 */
class PackageConfig extends \ByTIC\PackageBase\Utility\PackageConfig
{
    protected $name = 'session';

    /**
     * Options for Symfony's NativeSessionStorage: name, cookie_lifetime, cookie_secure, save_path...
     */
    public static function storageOptions(): array
    {
        // A new instance, because the shared one keeps values from a previous configuration
        $options = (new static())->get('options', []);

        return $options instanceof Config ? $options->toArray() : (array) $options;
    }
}
