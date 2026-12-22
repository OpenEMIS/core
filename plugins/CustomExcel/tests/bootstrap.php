<?php
declare(strict_types=1);

/**
 * Bootstrap for the CustomExcel unit tests (POCOR-9966).
 *
 * These tests need no database, so the application bootstrap (which connects to it) is not loaded.
 * Run from plugins/CustomExcel: php ../../vendor/phpunit/phpunit/phpunit -c phpunit.xml.dist
 */
$root = dirname(__DIR__, 3);
require $root . '/vendor/autoload.php';

if (!defined('DS')) {
    define('DS', DIRECTORY_SEPARATOR);
}
if (!defined('ROOT')) {
    define('ROOT', $root);
}
if (!defined('TMP')) {
    define('TMP', sys_get_temp_dir() . DS . 'customexcel_tests' . DS);
}
if (!defined('CACHE')) {
    define('CACHE', TMP . 'cache' . DS);
}

spl_autoload_register(function (string $class): void {
    $prefix = 'CustomExcel\\Test\\';
    if (strncmp($class, $prefix, strlen($prefix)) === 0) {
        $file = __DIR__ . DS . str_replace('\\', DS, substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});
