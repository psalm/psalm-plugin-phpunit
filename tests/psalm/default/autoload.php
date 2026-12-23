<?php

declare(strict_types=1);

require __DIR__ . '/../phpunit/11.5.0.php';

// The classes of autoloaded/ are not in <projectFiles>: Psalm finds them as it finds the classes of a file it was
// not asked to analyse.
spl_autoload_register(static function (string $class): void {
    $file = __DIR__ . '/autoloaded/' . strtr($class, '\\', '/') . '.php';

    if (is_file($file)) {
        require $file;
    }
});
