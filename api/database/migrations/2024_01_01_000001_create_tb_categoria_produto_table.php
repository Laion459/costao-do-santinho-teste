<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_categoria_produto', function (Blueprint $table): void {
            $table->integer('id_categoria_planejamento', autoIncrement: true);
            $table->string('nome_categoria', 150);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_categoria_produto');
    }
};
