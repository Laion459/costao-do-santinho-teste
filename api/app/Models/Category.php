<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $table = 'tb_categoria_produto';

    protected $primaryKey = 'id_categoria_planejamento';

    public $timestamps = false;

    protected $fillable = [
        'nome_categoria',
    ];

    public function products(): HasMany
    {
        return $this->hasMany(
            related: Product::class,
            foreignKey: 'id_categoria_produto',
            localKey: 'id_categoria_planejamento'
        );
    }
}
