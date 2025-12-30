<?php

declare(strict_types=1);

namespace App\Handlers;

use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpNotFoundException;
use Slim\Interfaces\ErrorHandlerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Slim\Psr7\Response as SlimResponse;

class HttpNotFoundHandler implements ErrorHandlerInterface
{
    public function __invoke(
        Request $request,
        \Throwable $exception,
        bool $displayErrorDetails,
        bool $logErrors,
        bool $logErrorDetails
    ): Response {
        $path = $request->getUri()->getPath();
        
        // Si es una ruta API, retornamos JSON
        if (str_starts_with($path, '/api')) {
            $error = [
                'error' => true,
                'message' => 'Ruta no encontrada',
                'status' => 404,
                'path' => $path
            ];
            
            $response = new SlimResponse();
            $response->getBody()->write(json_encode($error, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(404);
        }

        // Para rutas web, retornamos texto plano simple
        $response = new SlimResponse();
        $response->getBody()->write('404 - Ruta no encontrada');
        return $response->withStatus(404);
    }
}

