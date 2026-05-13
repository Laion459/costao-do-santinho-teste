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
        Schema::create('tb_produto', function (Blueprint $table): void {
            $table->integer('id_produto', autoIncrement: true);
            $table->integer('id_categoria_produto');
            $table->dateTime('data_cadastro')->useCurrent();
            $table->string('nome_produto', 150);
            // Spec demands FLOAT(10,2); Laravel 11 removed the (precision,scale)
            // signature on $table->float(). Use the still-supported decimal()
            // for the migration default; on MySQL we MODIFY to FLOAT(10,2)
            // immediately after creation to honour the schema verbatim.
            $table->decimal('valor_produto', 10, 2);

            $table->foreign('id_categoria_produto')
                ->references('id_categoria_planejamento')
                ->on('tb_categoria_produto')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE tb_produto MODIFY valor_produto FLOAT(10,2) NOT NULL');
        }

        $driver = Schema::getConnection()->getDriverName();
        if ($driver === 'mysql') {
            DB::statement(
                'CREATE UNIQUE INDEX tb_produto_cat_nome_norm_unique ON tb_produto (id_categoria_produto, (LOWER(TRIM(nome_produto)))))'
            );
        } elseif ($driver === 'sqlite') {
            DB::statement(
                'CREATE UNIQUE INDEX tb_produto_cat_nome_norm_unique ON tb_produto (id_categoria_produto, lower(trim(nome_produto)))'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_produto');
    }
};
