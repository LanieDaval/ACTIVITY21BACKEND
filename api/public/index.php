<?php

use Slim\Factory\AppFactory;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;

require __DIR__ . '/../vendor/autoload.php';

// Load environment variables
$envFile = __DIR__ . '/../.env.php';
if (file_exists($envFile)) {
    require $envFile;
} else {
    // Default configuration
    define('DB_HOST', 'localhost');
    define('DB_USER', 'root');
    define('DB_PASSWORD', 'root');
    define('DB_NAME', 'software');
    define('EMAIL_USER', 'laniedaval2@gmail.com');
    define('EMAIL_PASS', 'xsje ljso xizs hpfy');
    define('EMAIL_FROM', 'laniedaval2@gmail.com');
    define('JWT_SECRET', 'your-secret-key-here-change-this');
    define('JWT_EXPIRE', 7 * 24 * 60 * 60); // 7 days in seconds
}

$app = AppFactory::create();

// Add CORS middleware
$app->add(function ($request, $handler) {
    $response = $handler->handle($request);
    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
        ->withHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
});

// Handle preflight requests
$app->options('/{routes:.*}', function ($request, $response) {
    return $response;
});

// Health check
$app->get('/health', function (Request $request, Response $response) {
    $response->getBody()->write(json_encode(['message' => 'API is running']));
    return $response->withHeader('Content-Type', 'application/json');
});

// Import routes
require __DIR__ . '/../src/routes/auth.php';

$app->run();
