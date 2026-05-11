<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function (): void {
    /** @var \Illuminate\Foundation\Console\ClosureCommand $this */
    $this->comment('Costão do Santinho — API ready.');
})->purpose('Display an inspiring quote.');
