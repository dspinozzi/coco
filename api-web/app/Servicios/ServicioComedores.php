<?php

namespace App\Servicios;

use App\Enums\CodigoRol;
use App\Enums\EstadoMembresia;
use App\Enums\Modalidad;
use App\Excepciones\ErrorDeNegocio;
use App\Models\Comedor;
use App\Models\Invitacion;
use App\Models\Membresia;
use App\Models\Rol;
use App\Models\Usuario;
use App\Notifications\InvitacionAComedor;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Reglas de negocio de comedores, invitaciones y colaboradores
 * (CU-12 a CU-17 de docs/entregables/06-especificacion-casos-de-uso.md).
 *
 * ¿Por qué un "servicio" y no todo en el controlador?
 *   Porque la misma regla se usa desde dos lugares: la API (app Android) y la
 *   web. Si estuviera en los controladores habría que escribirla dos veces y,
 *   tarde o temprano, las dos copias dirían cosas distintas. Los controladores
 *   solo traducen "pedido HTTP → llamada al servicio → respuesta".
 *
 * Cuando una regla no se cumple, el servicio lanza ErrorDeNegocio con un
 * código estable (por ejemplo "ya_es_miembro"); bootstrap/app.php lo convierte
 * en JSON para la API o en un mensaje rojo en el formulario para la web.
 */
class ServicioComedores
{
    /**
     * Turnos que se crean solos con cada comedor nuevo (CU-12 paso 5). El
     * admin después los edita, desactiva o agrega otros en Configuración.
     */
    public const TURNOS_INICIALES = [
        ['nombre' => 'Desayuno', 'hora' => '08:00', 'orden' => 1],
        ['nombre' => 'Almuerzo', 'hora' => '12:30', 'orden' => 2],
        ['nombre' => 'Merienda', 'hora' => '17:00', 'orden' => 3],
        ['nombre' => 'Cena', 'hora' => '20:30', 'orden' => 4],
    ];

    /** Categorías de gasto por defecto, confirmadas por David (editables). */
    public const CATEGORIAS_GASTO_INICIALES = [
        'Alimentos', 'Gas y servicios', 'Limpieza e higiene',
        'Utensilios y equipamiento', 'Transporte', 'Otros',
    ];

    /**
     * CU-12 Crear comedor. Quien lo crea queda como propietario y con rol ADMIN.
     *
     * Todo va en una transacción: si falla cualquier paso (por ejemplo, el
     * nombre ya existe) no queda un comedor "a medias" sin turnos o sin admin.
     */
    public function crear(Usuario $propietario, array $datos): Comedor
    {
        $this->exigirNombreLibre($propietario, $datos['nombre']);

        return DB::transaction(function () use ($propietario, $datos) {
            $comedor = new Comedor($datos);
            $comedor->propietario_id = $propietario->id;
            $comedor->save();

            $membresia = $comedor->membresias()->create([
                'usuario_id' => $propietario->id,
                'estado' => EstadoMembresia::Activo,
            ]);
            $membresia->roles()->attach(Rol::deCodigo(CodigoRol::Admin)->id, ['asignado_por' => $propietario->id]);

            foreach (self::TURNOS_INICIALES as $turno) {
                $comedor->turnos()->create($turno + ['modalidad' => Modalidad::EnLocal]);
            }
            foreach (self::CATEGORIAS_GASTO_INICIALES as $nombre) {
                $comedor->categoriasGasto()->create(['nombre' => $nombre]);
            }

            // refresh() relee la fila para traer los valores por defecto que
            // puso la base (avisos encendidos, 7 días, 07:00).
            return $comedor->refresh();
        });
    }

    /** CU-17 Configurar comedor (datos, aviso de vencimiento y centro de avisos). */
    public function actualizar(Comedor $comedor, array $datos): Comedor
    {
        if (isset($datos['nombre']) && $datos['nombre'] !== $comedor->nombre) {
            $this->exigirNombreLibre($comedor->propietario, $datos['nombre'], $comedor->id);
        }
        $comedor->fill($datos)->save();

        return $comedor;
    }

    /**
     * CU-14 Invitar colaborador. Genera un código de 8 caracteres que vence
     * en 24 horas (decisión de David). Si se indicó email, se manda por mail.
     */
    public function invitar(Comedor $comedor, Usuario $admin, CodigoRol $rol, ?string $email): Invitacion
    {
        $invitacion = $comedor->invitaciones()->create([
            'codigo' => $this->codigoNuevo(),
            'email' => $email ? mb_strtolower(trim($email)) : null,
            'rol_inicial_id' => Rol::deCodigo($rol)->id,
            'creada_por' => $admin->id,
            'vence_at' => now()->addHours(Invitacion::HORAS_DE_VIGENCIA),
        ]);

        if ($invitacion->email) {
            // Notificación "a demanda": no hace falta que el invitado tenga cuenta.
            Notification::route('mail', $invitacion->email)
                ->notify(new InvitacionAComedor($invitacion));
        }

        return $invitacion;
    }

    /** CU-14 FA1: anular una invitación que todavía no se usó. */
    public function anularInvitacion(Invitacion $invitacion): void
    {
        if ($invitacion->usada_at !== null) {
            throw new ErrorDeNegocio('invitacion_usada', 'Esa invitación ya se usó; no se puede anular.', 409);
        }
        $invitacion->forceFill(['anulada_at' => now()])->save();
    }

    /**
     * CU-15 paso 3: buscar la invitación que corresponde a un código.
     *
     * Se avisa el motivo exacto (vencida, usada, anulada) porque a la persona
     * le sirve para saber qué pedirle al admin. No revela datos del comedor
     * salvo que el código sea válido. El límite de 5 intentos por minuto
     * (RateLimiter "codigos") evita que alguien pruebe códigos al azar.
     */
    public function buscarInvitacionVigente(string $codigo): Invitacion
    {
        $invitacion = Invitacion::with(['comedor', 'rolInicial'])
            ->where('codigo', Invitacion::normalizarCodigo($codigo))
            ->first();

        $motivo = match (true) {
            $invitacion === null, ! $invitacion->comedor->activo => 'Ese código no existe. Revisá que esté bien escrito.',
            $invitacion->anulada_at !== null => 'Esa invitación fue anulada. Pedile al admin del comedor una nueva.',
            $invitacion->usada_at !== null => 'Esa invitación ya se usó. Pedile al admin del comedor una nueva.',
            ! $invitacion->vence_at->isFuture() => 'Esa invitación venció (duran 24 horas). Pedile al admin del comedor una nueva.',
            default => null,
        };

        if ($motivo !== null) {
            throw new ErrorDeNegocio('invitacion_invalida', $motivo, 404, 'codigo');
        }

        return $invitacion;
    }

    /**
     * CU-15 Unirse a un comedor con un código.
     *
     * Se bloquea la fila de la invitación (lockForUpdate) para que, si dos
     * personas usan el mismo código al mismo tiempo, solo una lo consiga
     * (el código es de un solo uso, RN-15).
     */
    public function aceptar(string $codigo, Usuario $usuario): Membresia
    {
        $vigente = $this->buscarInvitacionVigente($codigo);

        return DB::transaction(function () use ($vigente, $usuario) {
            $invitacion = Invitacion::whereKey($vigente->id)->lockForUpdate()->first();
            if (! $invitacion->estaVigente()) {
                throw new ErrorDeNegocio('invitacion_invalida', 'Esa invitación ya se usó. Pedile al admin del comedor una nueva.', 404, 'codigo');
            }

            $membresia = Membresia::firstOrNew([
                'comedor_id' => $invitacion->comedor_id,
                'usuario_id' => $usuario->id,
            ]);

            if ($membresia->exists && $membresia->estaActiva()) {
                throw new ErrorDeNegocio('ya_es_miembro', 'Ya sos parte de este comedor.', 409, 'codigo');
            }

            // Si la persona había sido dada de baja, se reactiva la misma
            // membresía (la tabla no permite dos filas para el mismo par
            // comedor-usuario) y arranca solo con el rol de la invitación.
            $membresia->fill([
                'estado' => EstadoMembresia::Activo,
                'invitacion_id' => $invitacion->id,
                'baja_at' => null,
            ])->save();
            $membresia->roles()->sync([
                $invitacion->rol_inicial_id => ['asignado_por' => $invitacion->creada_por],
            ]);

            $invitacion->forceFill(['usada_por' => $usuario->id, 'usada_at' => now()])->save();

            return $membresia->load(['comedor', 'roles']);
        });
    }

    /**
     * CU-16 Cambiar los roles de un colaborador. Al menos un rol, y el
     * propietario nunca pierde ADMIN (RN-16): así el comedor nunca queda sin
     * nadie que pueda administrarlo.
     *
     * @param  CodigoRol[]  $roles
     */
    public function cambiarRoles(Membresia $membresia, array $roles, Usuario $admin): Membresia
    {
        if ($roles === []) {
            throw new ErrorDeNegocio('sin_roles', 'Elegí al menos un rol.', 422, 'roles');
        }
        if ($membresia->comedor->esPropietario($membresia->usuario) && ! in_array(CodigoRol::Admin, $roles, true)) {
            throw new ErrorDeNegocio('propietario_sin_admin', 'El dueño del comedor siempre conserva el rol Administrador.', 422, 'roles');
        }

        $ids = Rol::whereIn('codigo', array_map(fn (CodigoRol $r) => $r->value, $roles))->pluck('id');
        $membresia->roles()->sync($ids->mapWithKeys(fn ($id) => [$id => ['asignado_por' => $admin->id]])->all());

        return $membresia->load('roles');
    }

    /** CU-16 FA1: quitar a alguien del comedor (baja lógica, conserva su historial). */
    public function darDeBaja(Membresia $membresia): void
    {
        if ($membresia->comedor->esPropietario($membresia->usuario)) {
            throw new ErrorDeNegocio('propietario_no_se_quita', 'No se puede quitar al dueño del comedor.', 422);
        }

        $membresia->fill(['estado' => EstadoMembresia::Baja, 'baja_at' => now()])->save();
    }

    /** Un propietario no puede tener dos comedores con el mismo nombre. */
    private function exigirNombreLibre(Usuario $propietario, string $nombre, ?int $excepto = null): void
    {
        $existe = Comedor::where('propietario_id', $propietario->id)
            ->where('nombre', $nombre)
            ->when($excepto, fn ($q) => $q->whereKeyNot($excepto))
            ->exists();

        if ($existe) {
            throw new ErrorDeNegocio('nombre_repetido', 'Ya tenés un comedor con ese nombre.', 422, 'nombre');
        }
    }

    /** Genera códigos hasta encontrar uno que no exista (es casi imposible repetir). */
    private function codigoNuevo(): string
    {
        do {
            $codigo = Invitacion::generarCodigo();
        } while (Invitacion::where('codigo', $codigo)->exists());

        return $codigo;
    }
}
