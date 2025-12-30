<?php

declare(strict_types=1);

namespace App\Handlers;

use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Exception\HttpException;
use Slim\Interfaces\ErrorHandlerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Slim\Psr7\Response as SlimResponse;

class HttpErrorHandler implements ErrorHandlerInterface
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
            $statusCode = 500;
            $message = 'Error interno del servidor';
            
            // Si es una excepción HTTP de Slim, obtener el código de estado
            if ($exception instanceof HttpException) {
                $statusCode = $exception->getCode();
                $message = $exception->getMessage() ?: $message;
            } elseif (method_exists($exception, 'getCode')) {
                $code = $exception->getCode();
                if ($code >= 400 && $code < 600) {
                    $statusCode = $code;
                }
            }
            
            // Mensajes específicos según el código (si el mensaje es genérico)
            if ($message === 'Error interno del servidor' || empty($message)) {
                if ($statusCode === 400) {
                    $message = 'Solicitud incorrecta';
                } elseif ($statusCode === 401) {
                    $message = 'No autorizado';
                } elseif ($statusCode === 403) {
                    $message = 'Prohibido';
                } elseif ($statusCode === 404) {
                    $message = 'Ruta no encontrada';
                } elseif ($statusCode === 405) {
                    $message = 'Método HTTP no permitido';
                } elseif ($statusCode === 500) {
                    $message = 'Error interno del servidor';
                }
            }
            
            $error = [
                'error' => true,
                'message' => $message,
                'status' => $statusCode
            ];
            
            // En desarrollo, mostrar detalles del error
            if ($displayErrorDetails) {
                $error['details'] = [
                    'exception' => get_class($exception),
                    'message' => $exception->getMessage(),
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine()
                ];
            }
            
            $response = new SlimResponse();
            $response->getBody()->write(json_encode($error, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
            return $response
                ->withHeader('Content-Type', 'application/json')
                ->withStatus($statusCode);
        }

        // Para rutas web, retornamos texto plano simple
        $response = new SlimResponse();
        $response->getBody()->write('Error del servidor');
        return $response->withStatus(500);
    }
}
