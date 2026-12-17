<?php
declare(strict_types=1);

use Core\Request;
use Core\Response;

/** @var \Core\Router $router */
/** @var \Core\Application $app */

$router->get('/', function (Request $request) use ($app) {
    $html = $app->view()->render('welcome.twig', [
        'php_version'     => PHP_VERSION,
        'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'PHP Built-in Server',
    ]);
    return Response::html($html);
}, 'home');