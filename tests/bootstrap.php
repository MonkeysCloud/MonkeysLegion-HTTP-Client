<?php
declare(strict_types=1);

// Use this checkout's sources even when the test runner is installed elsewhere.
spl_autoload_register(static function (string $class): void {
    $prefix = 'MonkeysLegion\\HttpClient\\';
    if (str_starts_with($class, $prefix)) {
        $file = __DIR__ . '/../src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
}, prepend: true);
