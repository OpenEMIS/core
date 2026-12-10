<?php
declare(strict_types=1);

/**
 * Bootstrap for the ReportCard unit tests (POCOR-9966).
 *
 * The application bootstrap (which connects to MySQL) is not loaded: the tests make their own tables in an
 * in-memory SQLite database. Needs the pdo_sqlite extension.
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
    define('TMP', sys_get_temp_dir() . DS . 'reportcard_tests' . DS);
}
if (!defined('CACHE')) {
    define('CACHE', TMP . 'cache' . DS);
}
if (!defined('CONFIG')) {
    define('CONFIG', $root . DS . 'config' . DS);
}

// The ORM caches table schemas; keep that in memory for the tests.
\Cake\Cache\Cache::setConfig('_cake_model_', ['className' => 'Array']);
