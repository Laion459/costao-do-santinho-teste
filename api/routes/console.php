<?php

declare(strict_types=1);

use Illuminate\Foundation\Console\ClosureCommand;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function (): void {
    /** @var ClosureCommand $this */
    $this->comment('Costão do Santinho — API ready.');
})->purpose('Display an inspiring quote.');
