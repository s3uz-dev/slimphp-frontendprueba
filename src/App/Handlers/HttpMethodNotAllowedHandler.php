<?php

declare(strict_types=1);

namespace App\Handlers;

use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpMethodNotAllowedException;
use Slim\Interfaces\ErrorHandlerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Slim\Psr7\Response as SlimResponse;

class HttpMethodNotAllowedHandler implements ErrorHandlerInterface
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
            $allowedMethods = [];
            if ($exception instanceof HttpMethodNotAllowedException) {
                $allowedMethods = $exception->getAllowedMethods();
            }
            
            $error = [
                'error' => true,
                'message' => 'Método HTTP no permitido',
                'status' => 405,
                'path' => $path,
                'allowed_methods' => $allowedMethods
            ];
            
            $response = new SlimResponse();
            $response->getBody()->write(json_encode($error, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            
            if (!empty($allowedMethods)) {
                $response = $response->withHeader('Allow', implode(', ', $allowedMethods));
            }
            
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus(405);
        }

        // Para rutas web, retornamos texto plano simple
        $response = new SlimResponse();
        $response->getBody()->write('405 - Método no permitido');
        return $response->withStatus(405);
    }
}

