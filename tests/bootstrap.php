<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

// Set error reporting
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Define test constants
define('APP_ROOT', dirname(__DIR__));
define('APP_ENV', 'testing');
