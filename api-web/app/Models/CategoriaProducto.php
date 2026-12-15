<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Categoría de producto del catálogo fijo (Almacén, Lácteos, Carnes…). */
class CategoriaProducto extends Model
{
    protected $table = 'categorias_producto';

    public $timestamps = false;

    protected $fillable = ['nombre'];
}
