<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';

    protected $fillable = [
        'nombre',
        'sku',
        'categoria',
        'precio',
        'stock',
        'activo',
        'fecha_registro',
        'marca',
        'codigo_barras',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'fecha_registro' => 'datetime',
        'precio' => 'float',
    ];
}
