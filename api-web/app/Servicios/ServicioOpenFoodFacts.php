<?php

namespace App\Servicios;

use App\Models\CategoriaProducto;
use App\Models\ConsultaOpenFoodFacts;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/**
 * Cliente de Open Food Facts (interfaz I-2, CU-19 pasos 4 y 5).
 *
 * Reglas de 07-interfaces.md §2:
 *  1. Primero se mira la caché (consultas_open_food_facts), que vale 30 días.
 *  2. Si hay que consultar, el servidor se limita a 10 pedidos por minuto
 *     (Open Food Facts permite 15 por IP): así nunca nos bloquean.
 *  3. Se espera como máximo 5 segundos.
 *  4. Si algo falla (no responde, error, límite), se devuelve null y la
 *     persona carga los datos a mano: Open Food Facts NUNCA bloquea un alta.
 *     Los fallos no se guardan en caché, para volver a intentar más tarde.
 */
class ServicioOpenFoodFacts
{
    /**
     * Equivalencias de categorías (07-interfaces.md §2.3). Se revisan en este
     * orden; la primera que aparezca en categories_tags gana.
     */
    public const EQUIVALENCIAS = [
        'en:dairies' => 'Lácteos',
        'en:meats' => 'Carnes',
        'en:fruits-and-vegetables-based-foods' => 'Verduras y frutas',
        'en:breads' => 'Panificados',
        'en:beverages' => 'Bebidas',
        'en:cereals-and-their-products' => 'Almacén',
        'en:pastas' => 'Almacén',
        'en:rices' => 'Almacén',
        'en:legumes' => 'Almacén',
    ];

    /**
     * Devuelve la sugerencia para el alta, o null si no se conoce el
     * producto o no se pudo consultar.
     *
     * @return array{nombre: ?string, marca: ?string, categoria_id_sugerida: ?int, unidad_medida_id_sugerida: null, cantidad_envase: ?string, fuente: string, origen: string}|null
     */
    public function sugerencia(string $codigo): ?array
    {
        // Regla 4: cualquier problema inesperado (un error de red raro, la
        // tabla de caché sin crear porque faltó "php artisan migrate"…) queda
        // registrado en storage/logs/laravel.log, pero el escaneo sigue y la
        // persona carga los datos a mano. Open Food Facts es solo una ayuda.
        try {
            $consulta = $this->consultaGuardada($codigo) ?? $this->consultar($codigo);
        } catch (Throwable $e) {
            Log::error('Falló la consulta a Open Food Facts', ['codigo' => $codigo, 'error' => $e->getMessage()]);

            return null;
        }

        if ($consulta === null || ! $consulta->encontrado) {
            return null;
        }

        return [
            'nombre' => $consulta->nombre,
            'marca' => $consulta->marca,
            'categoria_id_sugerida' => CategoriaProducto::where('nombre', $consulta->categoria_sugerida ?? 'Otros')->value('id'),
            'unidad_medida_id_sugerida' => null, // Open Food Facts no la informa
            'cantidad_envase' => $consulta->respuesta['quantity'] ?? null,
            'fuente' => 'Open Food Facts (ODbL)',
            'origen' => 'open_food_facts',
        ];
    }

    private function consultaGuardada(string $codigo): ?ConsultaOpenFoodFacts
    {
        $dias = config('services.open_food_facts.dias_de_cache');

        return ConsultaOpenFoodFacts::where('codigo_barras', $codigo)
            ->where('consultado_at', '>', now()->subDays($dias))
            ->first();
    }

    private function consultar(string $codigo): ?ConsultaOpenFoodFacts
    {
        $config = config('services.open_food_facts');

        // RateLimiter::attempt ejecuta la función solo si no se pasó el
        // límite de este minuto; si se pasó, devuelve false.
        $respuesta = RateLimiter::attempt(
            'open-food-facts',
            $config['consultas_por_minuto'],
            fn () => $this->pedir($codigo, $config),
        );

        if (! is_array($respuesta)) {
            return null; // límite superado o error: no se guarda nada
        }

        $producto = $respuesta['product'] ?? [];
        $encontrado = ($respuesta['status'] ?? 0) === 1 && $producto !== [];

        return ConsultaOpenFoodFacts::updateOrCreate(['codigo_barras' => $codigo], [
            'encontrado' => $encontrado,
            'nombre' => $encontrado ? $this->nombre($producto) : null,
            'marca' => $encontrado ? $this->primeraMarca($producto['brands'] ?? null) : null,
            'categoria_sugerida' => $encontrado ? $this->categoria($producto['categories_tags'] ?? []) : null,
            'respuesta' => $encontrado ? $producto : null,
            'consultado_at' => now(),
        ]);
    }

    /** Hace el pedido HTTP. Devuelve el JSON o null si falló. */
    private function pedir(string $codigo, array $config): ?array
    {
        try {
            return Http::baseUrl($config['url'])
                ->timeout($config['segundos_de_espera'])
                ->withUserAgent('CoCo/1.0 ('.$config['contacto'].')')
                ->acceptJson()
                ->get("/api/v2/product/{$codigo}", [
                    'fields' => 'code,product_name,product_name_es,brands,categories_tags,quantity',
                ])
                // Un 404 de Open Food Facts significa "no existe": se trata
                // como respuesta válida (status 0). Otros errores, como falla.
                ->throwUnlessStatus(fn (int $estado) => $estado < 400 || $estado === 404)
                ->json() ?? ['status' => 0];
        } catch (ConnectionException|RequestException $e) {
            Log::warning('Open Food Facts no respondió', ['codigo' => $codigo, 'error' => $e->getMessage()]);

            return null;
        }
    }

    private function nombre(array $producto): ?string
    {
        $nombre = trim($producto['product_name_es'] ?? '') ?: trim($producto['product_name'] ?? '');

        return $nombre === '' ? null : Str::limit($nombre, 120, '');
    }

    /** "Arcor, Grupo Arcor" → "Arcor". */
    private function primeraMarca(?string $marcas): ?string
    {
        $primera = trim(explode(',', (string) $marcas)[0]);

        return $primera === '' ? null : Str::limit($primera, 80, '');
    }

    private function categoria(array $etiquetas): string
    {
        foreach (self::EQUIVALENCIAS as $etiqueta => $categoria) {
            if (in_array($etiqueta, $etiquetas, true)) {
                return $categoria;
            }
        }

        return 'Otros';
    }
}
