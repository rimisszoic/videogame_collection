<?php

// Define las constantes del sistema
if (!defined('BASE_URL')) {
    define('BASE_URL', '/videogame_collection/index.php');
}
if (!defined('ROUTER')) {
    define('ROUTER', '/videogame_collection/router.php');
}

if (!defined('ROOT')) {
    define('ROOT', rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . '/videogame_collection/');
}
if (!defined('MODELS')) {
    define('MODELS', 'model/');
}
if (!defined('VIEWS')) {
    define('VIEWS', 'resources/views/');
}
if (!defined('CONTROLLERS')) {
    define('CONTROLLERS', 'controller/');
}
if (!defined('CONFIG')) {
    define('CONFIG', 'config/');
}
if (!defined('LOGS')) {
    define('LOGS', ROOT . 'logs/');
}
if (!defined('RESOURCES')) {
    define('RESOURCES', ROOT . 'resources/');
}

if (!defined('CSS')) {
    define('CSS', 'resources/css/');
}
if (!defined('JS')) {
    define('JS', 'resources/js/');
}
if (!defined('BOOTSTRAP')) {
    define('BOOTSTRAP', 'resources/bootstrap/');
}

/* Constantes para la base de datos */
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
}
if (!defined('DB_USER')) {
    define('DB_USER', 'gam3Coll@bUs3r');
}
if (!defined('DB_PWD')) {
    define('DB_PWD', 'J4nR#9!pQz_23Ld');
}
if (!defined('DBNAME')) {
    define('DBNAME', 'videogame_collection');
}
if (!defined('ADMIN_EMAIL')) {
    define('ADMIN_EMAIL', 'rimiss@rimisszoic.live');
}

/* Constantes para los emails */
if (!defined('EMAIL_HOST')) {
    define('EMAIL_HOST', 'rimisszoic.live');
}
if (!defined('EMAIL_USER')) {
    define('EMAIL_USER', 'noreply@noelperez.rimisszoic.live');
}
if (!defined('EMAIL_PWD')) {
    define('EMAIL_PWD', '?2&h;@1o$ym??W!?+G5BxxeB');
}