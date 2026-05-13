<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->validateCsrfTokens(except: [
            'api/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (QueryException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $connectionName = (string) ($e->getConnectionName() ?? '');
            $driverName = $connectionName !== ''
                ? DB::connection($connectionName)->getDriverName()
                : DB::getDriverName();

            $code = $e->errorInfo[1] ?? null;
            $isMysqlDuplicate = $driverName === 'mysql' && $code === 1062;
            $isSqliteUnique = $driverName === 'sqlite' && $code === 19
                && str_contains($e->getMessage(), 'UNIQUE constraint failed');

            if (! $isMysqlDuplicate && ! $isSqliteUnique) {
                return null;
            }

            $msg = $e->getMessage();
            $errors = [];

            if (
                str_contains($msg, 'tb_categoria_produto_nome_norm_unique')
                || (str_contains($msg, 'tb_categoria_produto') && str_contains($msg, 'nome_categoria'))
            ) {
                $errors['nome_categoria'] = ['Já existe uma categoria com este nome.'];
            } elseif (
                str_contains($msg, 'tb_produto_cat_nome_norm_unique')
                || (str_contains($msg, 'tb_produto') && str_contains($msg, 'nome_produto'))
            ) {
                $errors['nome_produto'] = ['Já existe um produto com este nome nesta categoria.'];
            }

            if ($errors === []) {
                return null;
            }

            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $errors,
            ], 422);
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'The given data was invalid.',
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'message' => 'Resource not found.',
                ], 404);
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            if ($e->getPrevious() instanceof ModelNotFoundException) {
                return response()->json([
                    'message' => 'Resource not found.',
                ], 404);
            }

            return response()->json([
                'message' => 'Endpoint not found.',
            ], 404);
        });

        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $status = $e->getStatusCode();
            if ($status < 400 || $status === 404) {
                return null;
            }

            return response()->json([
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Erro na requisição.',
            ], $status);
        });
    })
    ->create();
