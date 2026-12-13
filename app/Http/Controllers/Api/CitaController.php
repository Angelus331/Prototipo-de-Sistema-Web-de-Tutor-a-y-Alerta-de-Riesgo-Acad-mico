<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCita;
use App\Enums\RolUsuario;
use App\Enums\TipoCita;
use App\Enums\TipoEspecialista;
use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Estudiante;
use App\Models\HorarioTutor;
use App\Models\Tutor;
use App\Notifications\CitaReprogramadaNotification;
use App\Services\AuditService;
use App\Traits\ApiResponse;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

class CitaController extends Controller
{
    use ApiResponse;

    private const ESTADOS_QUE_OCUPAN = [EstadoCita::CONFIRMADA, EstadoCita::REPROGRAMADA, EstadoCita::COMPLETADA];

    public function __construct(private AuditService $audit) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $rol = $user->rol?->value ?? $user->rol;
        $query = Cita::with(['estudiante.user', 'tutor.user', 'sesion'])->latest('fecha');

        if ($rol === RolUsuario::ESTUDIANTE->value) {
            $query->where('estudiante_id', $user->estudiante?->id);
        } elseif ($rol === RolUsuario::TUTOR->value) {
            $query->where('tutor_id', $user->tutor?->id);
        } elseif ($rol === RolUsuario::BIENESTAR->value) {
            if ($request->filled('estudiante_id')) $query->where('estudiante_id', $request->integer('estudiante_id'));
            if ($request->filled('tutor_id')) $query->where('tutor_id', $request->integer('tutor_id'));
        } else {
            return $this->fail('No autorizado.', [], 403);
        }

        $filtroEstado = $request->filled('estado') ? $request->string('estado')->toString() : null;
        if ($filtroEstado && $filtroEstado !== 'pendiente_sesion') {
            $query->where('estado', $filtroEstado);
        }
        if ($request->filled('fecha')) $query->whereDate('fecha', $request->date('fecha'));

        $citas = $query->get()->map(fn($c) => [
            'cita_id' => $c->id,
            'estudiante' => $c->estudiante ? ['id' => $c->estudiante_id, 'codigo_estudiante' => $c->estudiante->codigo_estudiante, 'nombre_completo' => trim($c->estudiante->user->nombres.' '.$c->estudiante->user->apellidos)] : null,
            'tutor' => $c->tutor ? ['id' => $c->tutor_id, 'nombre_completo' => trim($c->tutor->user->nombres.' '.$c->tutor->user->apellidos)] : null,
            'tipo_cita' => $c->tipo_cita?->value ?? $c->tipo_cita,
            'fecha' => $c->fecha?->toDateString(),
            'hora_inicio' => substr($c->hora_inicio, 0, 5),
            'hora_fin' => substr($c->hora_fin, 0, 5),
            'estado' => $c->estado?->value ?? $c->estado,
            'estado_visual' => $c->estadoVisual(),
            'puede_reprogramar' => $c->puedeReprogramar(),
            'admite_sesion' => $c->admiteSesion(),
            'resultado_sesion' => $c->sesion?->resultado?->value ?? $c->sesion?->resultado,
            // Bienestar no ve contenido clínico.
            'motivo_consulta' => $rol === RolUsuario::BIENESTAR->value && $c->tipo_cita === TipoCita::PSICOLOGICA ? null : $c->motivo_consulta,
        ])->when($filtroEstado === 'pendiente_sesion', fn($citas) => $citas->where('estado_visual', 'finalizada_pendiente'))->values();

        return $this->ok(['citas' => $citas]);
    }

    public function disponibilidad(Request $request)
    {
        $data = $request->validate([
            'tutor_id' => ['required', 'integer', 'exists:tutores,id'],
            'fecha' => ['required', 'date'],
        ]);
        $horarios = $this->horariosDelDia((int) $data['tutor_id'], $data['fecha'])
            ->map(fn($h) => ['hora_inicio' => substr($h->hora_inicio,0,5), 'hora_fin' => substr($h->hora_fin,0,5)])->values();
        $bloques = Cita::where('tutor_id', $data['tutor_id'])->whereDate('fecha', $data['fecha'])
            ->whereIn('estado', self::ESTADOS_QUE_OCUPAN)
            ->get(['hora_inicio','hora_fin']);

        return $this->ok([
            'horario_atencion' => $horarios->first(), // primer bloque; se conserva por compatibilidad
            'horarios_atencion' => $horarios,
            'bloques_ocupados' => $bloques->map(fn($b) => ['hora_inicio' => substr($b->hora_inicio,0,5), 'hora_fin' => substr($b->hora_fin,0,5)])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $rol = $user->rol?->value ?? $user->rol;
        $data = $request->validate([
            'estudiante_id' => [$rol === RolUsuario::BIENESTAR->value ? 'required' : 'nullable', 'integer', 'exists:estudiantes,id'],
            'tutor_id' => ['required', 'integer', 'exists:tutores,id'],
            'tipo_cita' => ['required', 'in:academica,psicologica'],
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
            'motivo_consulta' => ['nullable', 'string', 'max:300'],
        ]);

        $estudianteId = $this->resolveEstudianteId($request);
        if (! $estudianteId) return $this->fail('No se pudo determinar el estudiante.', [], 422);

        $this->assertTutorAtiende((int) $data['tutor_id'], $data['tipo_cita']);

        $cita = DB::transaction(function () use ($data, $estudianteId) {
            $this->assertDisponibilidad($data['tutor_id'], $data['fecha'], $data['hora_inicio'], $data['hora_fin']);
            $this->assertEstudianteLibre($estudianteId, $data['fecha'], $data['hora_inicio'], $data['hora_fin']);
            return Cita::create([
                'estudiante_id' => $estudianteId,
                'tutor_id' => $data['tutor_id'],
                'tipo_cita' => $data['tipo_cita'],
                'fecha' => $data['fecha'],
                'hora_inicio' => $data['hora_inicio'],
                'hora_fin' => $data['hora_fin'],
                'estado' => EstadoCita::CONFIRMADA,
                'motivo_consulta' => $data['motivo_consulta'] ?? null,
            ]);
        });

        $this->audit->log($user->id, 'cita.creada', 'citas', $cita->id, [], $request);
        return $this->ok(['cita_id' => $cita->id, 'estado' => $cita->estado->value], 'Cita creada.', 201);
    }

    public function reprogramar(Request $request, Cita $cita)
    {
        $data = $request->validate([
            'fecha' => ['required', 'date', 'after_or_equal:today'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ]);
        $this->authorizeReprogramar($request, $cita);

        if (in_array($cita->estado, [EstadoCita::CANCELADA, EstadoCita::COMPLETADA], true)) {
            return $this->fail('No se puede reprogramar una cita cancelada o completada.', [], 422);
        }
        if (now()->gte($cita->inicio())) {
            return $this->fail('No se puede reprogramar una cita que ya comenzó.', [], 422);
        }

        $this->assertHorarioFuturo($data['fecha'], $data['hora_inicio']);
        $anterior = [
            'fecha' => $cita->fecha->toDateString(),
            'hora_inicio' => substr($cita->hora_inicio, 0, 5),
            'hora_fin' => substr($cita->hora_fin, 0, 5),
        ];

        DB::transaction(function () use ($cita, $data) {
            $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();
            $this->assertDisponibilidad($cita->tutor_id, $data['fecha'], $data['hora_inicio'], $data['hora_fin'], $cita->id);
            $this->assertEstudianteLibre($cita->estudiante_id, $data['fecha'], $data['hora_inicio'], $data['hora_fin'], $cita->id);
            $cita->update([
                'fecha' => $data['fecha'],
                'hora_inicio' => $data['hora_inicio'],
                'hora_fin' => $data['hora_fin'],
                'estado' => EstadoCita::REPROGRAMADA,
            ]);
        });

        $this->notificarReprogramacion($cita->refresh()->load(['estudiante.user', 'tutor.user']), $request, $anterior);
        $this->audit->log($request->user()->id, 'cita.reprogramada', 'citas', $cita->id, [], $request);
        return $this->ok(['cita_id' => $cita->id, 'estado' => $cita->estado->value], 'Cita reprogramada.');
    }

    public function cancelar(Request $request, Cita $cita)
    {
        $data = $request->validate(['motivo_cancelacion' => ['required', 'string', 'max:300']]);
        $this->authorizeCancelar($request, $cita);

        $cancelada = DB::transaction(function () use ($request, $cita, $data) {
            // Se relee con bloqueo por si una sesión la está completando a la vez.
            $cita = Cita::whereKey($cita->id)->lockForUpdate()->firstOrFail();
            if (in_array($cita->estado, [EstadoCita::CANCELADA, EstadoCita::COMPLETADA], true)) return null;
            if (now()->gte($cita->inicio())) return null;
            $cita->update([
                'estado' => EstadoCita::CANCELADA,
                'motivo_cancelacion' => $data['motivo_cancelacion'],
                'cancelado_por_user_id' => $request->user()->id,
            ]);
            return $cita;
        });
        if (! $cancelada) return $this->fail('No se puede cancelar una cita cerrada o que ya comenzó.', [], 422);

        $this->audit->log($request->user()->id, 'cita.cancelada', 'citas', $cita->id, [], $request);
        return $this->ok(['cita_id' => $cancelada->id, 'estado' => $cancelada->estado->value], 'Cita cancelada.');
    }

    private function resolveEstudianteId(Request $request): ?int
    {
        $user = $request->user();
        if (($user->rol?->value ?? $user->rol) === RolUsuario::ESTUDIANTE->value) {
            return $user->estudiante?->id;
        }
        $id = $request->input('estudiante_id');
        return $id ? (int) $id : null;
    }

    private function authorizeReprogramar(Request $request, Cita $cita): void
    {
        $user = $request->user();
        $rol = $user->rol?->value ?? $user->rol;

        if ($rol === RolUsuario::BIENESTAR->value) return;
        if ($rol === RolUsuario::ESTUDIANTE->value && $user->estudiante?->id === $cita->estudiante_id) return;
        if ($rol === RolUsuario::TUTOR->value && $user->tutor?->id === $cita->tutor_id) return;

        abort(403, 'No autorizado.');
    }

    private function authorizeCancelar(Request $request, Cita $cita): void
    {
        $user = $request->user();
        $rol = $user->rol?->value ?? $user->rol;

        if ($rol === RolUsuario::BIENESTAR->value) return;
        if ($rol === RolUsuario::ESTUDIANTE->value && $user->estudiante?->id === $cita->estudiante_id) return;

        abort(403, 'No autorizado.');
    }

    private function assertHorarioFuturo(string $fecha, string $inicio): void
    {
        if (Carbon::parse($fecha.' '.$inicio)->lte(now())) {
            throw ValidationException::withMessages(['hora_inicio' => ['La nueva hora debe ser futura.']]);
        }
    }

    private function notificarReprogramacion(Cita $cita, Request $request, array $anterior): void
    {
        $user = $request->user();
        $rol = $user->rol?->value ?? $user->rol;
        $destinatarios = match ($rol) {
            RolUsuario::ESTUDIANTE->value => [$cita->tutor?->user],
            RolUsuario::TUTOR->value => [$cita->estudiante?->user],
            RolUsuario::BIENESTAR->value => [$cita->tutor?->user, $cita->estudiante?->user],
            default => [],
        };

        $destinatarios = array_values(array_filter($destinatarios));

        if ($destinatarios === []) return;

        try {
            Notification::send($destinatarios, new CitaReprogramadaNotification(
                $cita->tipo_cita?->value ?? $cita->tipo_cita,
                $anterior['fecha'],
                $anterior['hora_inicio'],
                $cita->fecha->toDateString(),
                substr($cita->hora_inicio, 0, 5),
            ));
        } catch (\Throwable $e) {
            // La reprogramación ya está guardada; un fallo de correo no debe revertirla.
            report($e);
        }
    }

    private function horariosDelDia(int $tutorId, string $fecha): Collection
    {
        $dow = (int) date('N', strtotime($fecha));
        return HorarioTutor::where('tutor_id', $tutorId)->where('dia_semana', $dow)->where('activo', true)->orderBy('hora_inicio')->get();
    }

    private function assertDisponibilidad(int $tutorId, string $fecha, string $inicio, string $fin, ?int $ignoreId = null): void
    {
        $horarios = $this->horariosDelDia($tutorId, $fecha);
        if ($horarios->isEmpty()) throw ValidationException::withMessages(['fecha' => ['El tutor no atiende ese día.']]);
        if (! $horarios->contains(fn($h) => $inicio >= substr($h->hora_inicio,0,5) && $fin <= substr($h->hora_fin,0,5))) {
            throw ValidationException::withMessages(['hora_inicio' => ['Fuera del horario de atención.']]);
        }

        if ($this->hayCruce('tutor_id', $tutorId, $fecha, $inicio, $fin, $ignoreId)) {
            throw ValidationException::withMessages(['hora_inicio' => ['Existe cruce con otra cita.']]);
        }
    }

    private function assertEstudianteLibre(int $estudianteId, string $fecha, string $inicio, string $fin, ?int $ignoreId = null): void
    {
        // El bloqueo evita que dos solicitudes simultáneas crucen al estudiante con tutores distintos.
        Estudiante::whereKey($estudianteId)->lockForUpdate()->first();
        if ($this->hayCruce('estudiante_id', $estudianteId, $fecha, $inicio, $fin, $ignoreId)) {
            throw ValidationException::withMessages(['hora_inicio' => ['El estudiante ya tiene otra cita en ese horario.']]);
        }
    }

    private function assertTutorAtiende(int $tutorId, string $tipoCita): void
    {
        $tutor = Tutor::findOrFail($tutorId);
        if (! $tutor->activo) throw ValidationException::withMessages(['tutor_id' => ['El tutor está inactivo.']]);

        $esperado = $tutor->tipo_especialista === TipoEspecialista::PSICOLOGO ? TipoCita::PSICOLOGICA : TipoCita::ACADEMICA;
        if ($tipoCita !== $esperado->value) {
            throw ValidationException::withMessages(['tipo_cita' => ['El tipo de cita no corresponde a este tutor.']]);
        }
    }

    private function hayCruce(string $columna, int $id, string $fecha, string $inicio, string $fin, ?int $ignoreId): bool
    {
        return Cita::where($columna, $id)->whereDate('fecha', $fecha)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->whereIn('estado', self::ESTADOS_QUE_OCUPAN)
            ->where('hora_inicio', '<', $fin)->where('hora_fin', '>', $inicio)
            ->exists();
    }
}
