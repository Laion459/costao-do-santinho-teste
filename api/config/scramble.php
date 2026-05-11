<?php

declare(strict_types=1);

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;

return [
    'api_path' => 'api',
    'api_domain' => null,
    'export_path' => 'docs/api',
    'info' => [
        'version' => '1.0.0',
        'title' => 'Costão do Santinho API',
        'description' => 'API REST para gestão de produtos e categorias do Costão do Santinho.',
    ],
    'servers' => [
        'Local' => env('APP_URL', 'http://localhost:8000'),
    ],
    // Em produção/staging mantém o acesso restrito ao ambiente local (default da package).
    // Em APP_ENV=local libera para o avaliador conseguir consumir os endpoints da doc.
    'middleware' => env('APP_ENV') === 'local' ? [] : [RestrictedDocsAccess::class],
    'extensions' => [],
];
