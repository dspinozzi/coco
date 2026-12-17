<?php

namespace App\Models;

use App\Soporte\Cantidad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Producto del stock de un comedor (tabla productos).
 *
 * Es GENÉRICO: "Arroz largo fino", sin marca. Las marcas y presentaciones
 * son sus códigos de barras (relación codigos, tabla producto_codigos), así
 * el mismo arroz de dos marcas suma un solo stock y la receta lo encuentra.
 *
 * El saldo (stock_actual) NO se puede escribir desde afuera: no está en
 * $fillable. Solo lo cambia ServicioStock, junto con un movimiento y en la
 * misma transacción (RN-18). Así el saldo siempre coincide con la suma de
 * su historial.
 */
class Producto extends Model
{
    protected $table = 'productos';

    protected $fillable = [
        'categoria_id', 'unidad_medida_id', 'nombre',
        'stock_minimo', 'fecha_vencimiento', 'origen',
    ];

    protected function casts(): array
    {
        return [
            // "decimal:3" devuelve texto ("7.200"), nunca float.
            'stock_actual' => 'decimal:3',
            'stock_minimo' => 'decimal:3',
            'fecha_vencimiento' => 'date',
            'activo' => 'boolean',
            'comedor_id' => 'integer',
        ];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProducto::class, 'categoria_id');
    }

    public function unidad(): BelongsTo
    {
        return $this->belongsTo(UnidadMedida::class, 'unidad_medida_id');
    }

    /** Códigos de barras (marcas y presentaciones) que se reconocen como este producto. */
    public function codigos(): HasMany
    {
        return $this->hasMany(ProductoCodigo::class)->orderBy('id');
    }

    /** "Gallo, Molinos": marcas conocidas, para mostrar debajo del nombre. */
    public function marcas(): string
    {
        return $this->codigos->pluck('marca')->filter()->unique()->implode(', ');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoStock::class);
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /** Productos con stock por debajo del mínimo (incluye los que no tienen). */
    public function scopeStockBajo(Builder $query): Builder
    {
        return $query->whereColumn('stock_actual', '<', 'stock_minimo');
    }

    /** Productos que vencen dentro de los días de aviso del comedor (CU-07). */
    public function scopePorVencer(Builder $query, int $dias): Builder
    {
        return $query->whereNotNull('fecha_vencimiento')
            ->whereDate('fecha_vencimiento', '<=', today()->addDays($dias));
    }

    /**
     * Semáforo de CU-21: rojo sin stock, amarillo bajo el mínimo, verde normal.
     */
    public function indicador(): string
    {
        $stock = Cantidad::aMilesimas($this->stock_actual);

        return match (true) {
            $stock === 0 => 'sin_stock',
            $stock < Cantidad::aMilesimas($this->stock_minimo) => 'bajo',
            default => 'normal',
        };
    }

    public function porVencer(): bool
    {
        return $this->fecha_vencimiento !== null
            && $this->fecha_vencimiento->lte(today()->addDays($this->comedor->dias_aviso_vencimiento));
    }

    /** "2,5 kg" para mostrar en pantalla. */
    public function stockParaMostrar(): string
    {
        return Cantidad::paraMostrar($this->stock_actual).' '.$this->unidad->codigo;
    }
}
