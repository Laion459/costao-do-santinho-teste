<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_categoria_produto', function (Blueprint $table): void {
            $table->integer('id_categoria_planejamento', autoIncrement: true);
            $table->string('nome_categoria', 150);
        });

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement(
                'CREATE UNIQUE INDEX tb_categoria_produto_nome_norm_unique ON tb_categoria_produto ((LOWER(TRIM(nome_categoria)))))'
            );
        } elseif ($driver === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX tb_categoria_produto_nome_norm_unique ON tb_categoria_produto (lower(trim(nome_categoria)))'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_categoria_produto');
    }
};
