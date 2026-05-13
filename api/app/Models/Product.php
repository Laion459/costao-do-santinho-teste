<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    protected $table = 'tb_produto';

    protected $primaryKey = 'id_produto';

    public $timestamps = false;

    protected $fillable = [
        'id_categoria_produto',
        'nome_produto',
        'valor_produto',
        'data_cadastro',
    ];

    protected $casts = [
        'id_categoria_produto' => 'integer',
        'valor_produto' => 'float',
        'data_cadastro' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Product $product): void {
            if (empty($product->data_cadastro)) {
                $product->data_cadastro = now();
            }
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(
            related: Category::class,
            foreignKey: 'id_categoria_produto',
            ownerKey: 'id_categoria_planejamento'
        );
    }
}
