<?php

namespace App\Servicios;

use App\Enums\TipoGasto;
use App\Excepciones\ErrorDeNegocio;
use App\Models\CategoriaGasto;
use App\Models\Comedor;
use App\Models\Gasto;
use App\Models\Usuario;
use App\Soporte\Dinero;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Reglas de gastos y donaciones en dinero (CU-27 a CU-29, RN-17, S-20, S-21).
 *
 * Lo usan la API (app) y la web: las reglas viven en un solo lugar.
 *
 *  - Gasto: categoría activa del comedor, monto > 0, fecha no futura.
 *  - Donación en dinero: sin categoría, con donante opcional. La mercadería
 *    donada no se carga acá (va a Stock, sin valor).
 *  - Corregir o borrar: quien lo cargó o el Administrador, y solo registros
 *    con fecha de hasta UN MES atrás (S-20). Lo más viejo queda cerrado.
 *  - Foto del comprobante: disco privado, nombre aleatorio (SEG-13).
 */
class ServicioGastos
{
    /** Disco privado (storage/app/private): no se sirve por /storage. */
    public const DISCO = 'local';

    // ------------------------------------------------------------------
    // CU-27 Registrar, corregir y borrar
    // ------------------------------------------------------------------

    /**
     * @param  array{tipo: string, categoria_id?: ?int, fecha: string, monto: string, donante?: ?string, descripcion?: ?string}  $datos
     */
    public function registrar(Comedor $comedor, Usuario $usuario, array $datos, ?UploadedFile $foto = null): Gasto
    {
        $gasto = new Gasto;
        $gasto->comedor_id = $comedor->id;
        $gasto->registrado_por = $usuario->id;
        $this->completar($comedor, $gasto, $datos);

        if ($foto) {
            $gasto->foto_comprobante = $this->guardarFoto($comedor, $foto);
        }
        $gasto->save();

        return $gasto->load(['categoria', 'autor']);
    }

    /** CU-27 FA3: corregir. $esAdmin = puede corregir lo que cargaron otros. */
    public function actualizar(Gasto $gasto, Usuario $usuario, bool $esAdmin, array $datos, ?UploadedFile $foto = null): Gasto
    {
        $this->exigirEditable($gasto, $usuario, $esAdmin);
        // El tipo no cambia: un gasto mal cargado como donación se borra y se carga de nuevo.
        $datos['tipo'] = $gasto->tipo->value;
        $this->completar($gasto->comedor, $gasto, $datos + [
            'categoria_id' => $gasto->categoria_gasto_id,
            'fecha' => $gasto->fecha->toDateString(),
            'monto' => (string) $gasto->monto,
        ]);

        if ($foto) {
            $anterior = $gasto->foto_comprobante;
            $gasto->foto_comprobante = $this->guardarFoto($gasto->comedor, $foto);
            if ($anterior) {
                Storage::disk(self::DISCO)->delete($anterior);
            }
        }
        $gasto->save();

        return $gasto->load(['categoria', 'autor']);
    }

    /** CU-27 FA3: borrar (con su foto). */
    public function borrar(Gasto $gasto, Usuario $usuario, bool $esAdmin): void
    {
        $this->exigirEditable($gasto, $usuario, $esAdmin);
        $foto = $gasto->foto_comprobante;
        $gasto->delete();
        if ($foto) {
            Storage::disk(self::DISCO)->delete($foto);
        }
    }

    /** ¿Se puede corregir? Quien lo cargó o el Administrador, y dentro del mes (S-20). */
    public function esEditable(Gasto $gasto, Usuario $usuario, bool $esAdmin): bool
    {
        return ($esAdmin || $gasto->registrado_por === $usuario->id) && $this->fechaAbierta($gasto->fecha);
    }

    /** Primer día que todavía se puede tocar: hoy menos un mes (16/03 → 16/02). */
    public function primerDiaAbierto(): Carbon
    {
        return today()->subMonthNoOverflow();
    }

    private function fechaAbierta(Carbon $fecha): bool
    {
        return $fecha->greaterThanOrEqualTo($this->primerDiaAbierto());
    }

    private function exigirEditable(Gasto $gasto, Usuario $usuario, bool $esAdmin): void
    {
        if (! $esAdmin && $gasto->registrado_por !== $usuario->id) {
            throw new ErrorDeNegocio('sin_permiso', 'Solo quien lo cargó o el Administrador lo puede corregir.', 403);
        }
        if (! $this->fechaAbierta($gasto->fecha)) {
            throw new ErrorDeNegocio('mes_cerrado',
                'Solo se corrigen registros de hasta un mes atrás (desde el '.$this->primerDiaAbierto()->format('d/m/Y').').', 409);
        }
    }

    /** Valida y copia los datos al modelo (sin guardar). */
    private function completar(Comedor $comedor, Gasto $gasto, array $datos): void
    {
        $tipo = TipoGasto::from($datos['tipo']);
        $fecha = Carbon::parse($datos['fecha'])->startOfDay();

        if ($fecha->isAfter(today())) {
            throw new ErrorDeNegocio('fecha_futura', 'La fecha no puede ser posterior a hoy.', 422, 'fecha');
        }
        // Un registro nuevo (o corregido) con fecha más vieja que un mes quedaría
        // en un mes ya cerrado: se cargaría y no se podría corregir nunca.
        if (! $this->fechaAbierta($fecha)) {
            throw new ErrorDeNegocio('mes_cerrado',
                'La fecha es de un mes ya cerrado. Se cargan registros desde el '.$this->primerDiaAbierto()->format('d/m/Y').'.', 422, 'fecha');
        }

        try {
            $centavos = Dinero::aCentavos($datos['monto']);
        } catch (\InvalidArgumentException) {
            throw new ErrorDeNegocio('monto_invalido', 'Escribí el monto en pesos, por ejemplo 18500 o 18500,50.', 422, 'monto');
        }
        if ($centavos <= 0) {
            throw new ErrorDeNegocio('monto_invalido', 'El monto tiene que ser mayor que 0.', 422, 'monto');
        }

        $categoriaId = null;
        if ($tipo === TipoGasto::Gasto) {
            $categoria = CategoriaGasto::where('comedor_id', $comedor->id)->find($datos['categoria_id'] ?? 0);
            // Una categoría desactivada solo vale si el gasto ya la tenía.
            if (! $categoria || (! $categoria->activo && $categoria->id !== $gasto->categoria_gasto_id)) {
                throw new ErrorDeNegocio('categoria_invalida', 'Elegí una categoría.', 422, 'categoria_id');
            }
            $categoriaId = $categoria->id;
        } elseif (! empty($datos['categoria_id'])) {
            throw new ErrorDeNegocio('categoria_invalida',
                'Una donación lleva donante y no categoría (las categorías son de los gastos).', 422, 'categoria_id');
        }

        $gasto->tipo = $tipo;
        $gasto->categoria_gasto_id = $categoriaId;
        $gasto->fecha = $fecha;
        $gasto->monto = Dinero::aTexto($centavos);
        $gasto->donante = $tipo === TipoGasto::Donacion ? $this->texto($datos['donante'] ?? null) : null;
        $gasto->descripcion = $this->texto($datos['descripcion'] ?? null);
    }

    private function texto(?string $valor): ?string
    {
        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }

    /** SEG-13: carpeta por comedor y nombre aleatorio (hashName), en el disco privado. */
    private function guardarFoto(Comedor $comedor, UploadedFile $foto): string
    {
        return $foto->store("comprobantes/{$comedor->id}", self::DISCO);
    }

    // ------------------------------------------------------------------
    // CU-29 Ver gastos del mes
    // ------------------------------------------------------------------

    /** Registros de un mes, del más nuevo al más viejo. */
    public function delMes(Comedor $comedor, int $anio, int $mes): Collection
    {
        [$desde, $hasta] = $this->limites($anio, $mes);

        return $comedor->gastos()->whereBetween('fecha', [$desde, $hasta])
            ->with(['categoria', 'autor'])
            ->orderByDesc('fecha')->orderByDesc('id')->get();
    }

    /**
     * Totales del mes: gastado y donado por separado (nunca sumados, RN-17)
     * y lo gastado por categoría, de mayor a menor. Incluye categorías
     * desactivadas si ese mes tuvieron gastos (CU-28).
     *
     * @return array{anio: int, mes: int, total_gastado: int, total_donado: int, por_categoria: array<array{categoria: string, total: int, porcentaje: float}>}
     */
    public function resumen(Comedor $comedor, int $anio, int $mes): array
    {
        [$desde, $hasta] = $this->limites($anio, $mes);
        $base = fn () => DB::table('gastos')->where('gastos.comedor_id', $comedor->id)->whereBetween('gastos.fecha', [$desde, $hasta]);

        // Las sumas se pasan a centavos enteros para no arrastrar decimales de float.
        $totales = $base()->groupBy('tipo')->select('tipo', DB::raw('SUM(monto) as total'))->pluck('total', 'tipo');
        $gastado = Dinero::aCentavos($this->aTextoDeSuma($totales['gasto'] ?? 0));
        $donado = Dinero::aCentavos($this->aTextoDeSuma($totales['donacion'] ?? 0));

        $porCategoria = $base()->where('tipo', 'gasto')
            ->join('categorias_gasto', 'categorias_gasto.id', '=', 'gastos.categoria_gasto_id')
            ->groupBy('categorias_gasto.id', 'categorias_gasto.nombre')
            ->select('categorias_gasto.nombre', DB::raw('SUM(gastos.monto) as total'))
            ->get()
            ->map(fn ($fila) => [
                'categoria' => $fila->nombre,
                'total' => $total = Dinero::aCentavos($this->aTextoDeSuma($fila->total)),
                'porcentaje' => $gastado > 0 ? round($total * 100 / $gastado, 1) : 0.0,
            ])
            ->sortByDesc('total')->values()->all();

        return [
            'anio' => $anio, 'mes' => $mes,
            'total_gastado' => $gastado, 'total_donado' => $donado,
            'por_categoria' => $porCategoria,
        ];
    }

    /** Total gastado en el mes de una fecha (para "Este mes llevan gastados $ …"). */
    public function gastadoEnElMesDe(Comedor $comedor, Carbon $fecha): int
    {
        return $this->resumen($comedor, $fecha->year, $fecha->month)['total_gastado'];
    }

    /** SQLite devuelve la suma como número y MariaDB como texto: se normaliza a "1234.50". */
    private function aTextoDeSuma(int|float|string $suma): string
    {
        return is_string($suma) ? $suma : number_format((float) $suma, 2, '.', '');
    }

    /** @return array{0: string, 1: string} primer y último día del mes, "AAAA-MM-DD". */
    private function limites(int $anio, int $mes): array
    {
        $inicio = Carbon::create($anio, $mes, 1);

        return [$inicio->toDateString(), $inicio->copy()->endOfMonth()->toDateString()];
    }

    // ------------------------------------------------------------------
    // CU-29 FA1 Exportar el mes (CSV para Excel en español, 07-interfaces 3.2)
    // ------------------------------------------------------------------

    /**
     * Devuelve el CSV: ";" como separador, coma decimal, UTF-8 con BOM y fin
     * de línea CRLF. Primero los gastos, después las donaciones, y al final
     * los totales (gastado y donado por separado) y el total por categoría.
     */
    public function csvDelMes(Comedor $comedor, int $anio, int $mes): string
    {
        $registros = $this->delMes($comedor, $anio, $mes)->sortBy([['tipo', 'asc'], ['fecha', 'asc']]);
        $resumen = $this->resumen($comedor, $anio, $mes);

        $filas = [['Fecha', 'Tipo', 'Categoría', 'Descripción', 'Donante', 'Monto', 'Cargado por', 'Comprobante']];
        foreach ([TipoGasto::Gasto, TipoGasto::Donacion] as $tipo) {
            foreach ($registros->where('tipo', $tipo) as $g) {
                $filas[] = [
                    $g->fecha->format('d/m/Y'), $tipo->nombre(), $g->categoria?->nombre ?? '',
                    $g->descripcion ?? '', $g->donante ?? '', Dinero::paraPlanilla((string) $g->monto),
                    $g->autor->nombreCompleto(), $g->foto_comprobante ? 'Sí' : 'No',
                ];
            }
        }
        $filas[] = [];
        $filas[] = ['Total gastado', '', '', '', '', Dinero::paraPlanilla($resumen['total_gastado'])];
        $filas[] = ['Total donado', '', '', '', '', Dinero::paraPlanilla($resumen['total_donado'])];
        foreach ($resumen['por_categoria'] as $categoria) {
            $filas[] = ['Gastado en '.$categoria['categoria'], '', '', '', '', Dinero::paraPlanilla($categoria['total'])];
        }

        // Comillas solo cuando hacen falta (un texto con ";", comillas o
        // saltos de línea). fputcsv también las pone ante un espacio, y así
        // la planilla queda más difícil de leer a mano.
        $celda = fn ($valor) => preg_match('/[;"\r\n]/', (string) $valor)
            ? '"'.str_replace('"', '""', (string) $valor).'"'
            : (string) $valor;
        $csv = '';
        foreach ($filas as $fila) {
            $csv .= implode(';', array_map($celda, $fila))."\r\n";
        }

        return "\u{FEFF}".$csv;
    }

    // ------------------------------------------------------------------
    // CU-28 Categorías de gasto
    // ------------------------------------------------------------------

    public function crearCategoria(Comedor $comedor, string $nombre): CategoriaGasto
    {
        $nombre = trim($nombre);
        $this->exigirNombreLibre($comedor, $nombre);

        return $comedor->categoriasGasto()->create(['nombre' => $nombre]);
    }

    /** @param array{nombre?: string, activo?: bool} $datos */
    public function actualizarCategoria(CategoriaGasto $categoria, array $datos): CategoriaGasto
    {
        if (array_key_exists('nombre', $datos)) {
            $datos['nombre'] = trim($datos['nombre']);
            $this->exigirNombreLibre($categoria->comedor, $datos['nombre'], $categoria->id);
        }
        // E2: no se puede dejar al comedor sin ninguna categoría activa.
        if (($datos['activo'] ?? true) === false && $categoria->activo
            && CategoriaGasto::where('comedor_id', $categoria->comedor_id)->where('activo', true)->count() === 1) {
            throw new ErrorDeNegocio('ultima_categoria', 'Tiene que quedar al menos una categoría activa.', 422, 'activo');
        }
        $categoria->update($datos);

        return $categoria;
    }

    private function exigirNombreLibre(Comedor $comedor, string $nombre, ?int $salvo = null): void
    {
        $existe = CategoriaGasto::where('comedor_id', $comedor->id)
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower($nombre)])
            ->when($salvo, fn ($q) => $q->where('id', '!=', $salvo))->exists();
        if ($existe) {
            throw new ErrorDeNegocio('categoria_repetida', 'Ya existe esa categoría.', 422, 'nombre');
        }
    }
}
