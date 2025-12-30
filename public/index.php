<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Slim\Factory\AppFactory;
use DI\ContainerBuilder;
use Valitron\Validator;
use Slim\Middleware\ErrorMiddleware;
use App\Handlers\HttpNotFoundHandler;
use App\Handlers\HttpMethodNotAllowedHandler;
use App\Handlers\HttpErrorHandler;
use Slim\Exception\HttpNotFoundException;
use Slim\Exception\HttpMethodNotAllowedException;

$rootPath = realpath(__DIR__.'/..');
 
// Set Valitron (Spanish)
Validator::lang('es');

// Build DI container
$builder = new ContainerBuilder();
$container = $builder->addDefinitions(__DIR__ . '/../config/definitions.php')->build();
AppFactory::setContainer($container);

// Create Slim app
$app = AppFactory::create();

// Global middleware
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();

// Configurar error middleware con handlers personalizados
$errorMiddleware = $app->addErrorMiddleware(true, true, true);

// Configurar handlers personalizados para errores HTTP
$errorMiddleware->setErrorHandler(
    HttpNotFoundException::class,
    new HttpNotFoundHandler()
);
$errorMiddleware->setErrorHandler(
    HttpMethodNotAllowedException::class,
    new HttpMethodNotAllowedHandler()
);
$errorMiddleware->setDefaultErrorHandler(new HttpErrorHandler());

 
//  routes 
(require_once $rootPath.'/config/routes/web.php')($app);
(require_once $rootPath.'/config/routes/api.php')($app);

 

$app->run();
