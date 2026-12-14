<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoAsignacion;
use App\Enums\EstadoCuenta;
use App\Enums\RolUsuario;
use App\Enums\TipoEspecialista;
use App\Http\Controllers\Controller;
use App\Models\AsignacionTutoria;
use App\Models\Cita;
use App\Models\Estudiante;
use App\Models\HorarioTutor;
use App\Models\SesionTutoria;
use App\Models\Tutor;
use App\Models\User;
use App\Notifications\ActivarCuentaNotification;
use App\Services\AuditService;
use App\Services\SeguimientoService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class TutorController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AuditService $audit,
        private SeguimientoService $seguimiento,
    ) {}

    public function index(Request $request)
    {
        $data = $request->validate([
            'tipo_especialista' => ['nullable', Rule::in(['academico', 'psicologo'])],
            'disponible' => ['nullable', 'boolean'],
            'escuela_id' => ['nullable', 'integer', 'exists:escuelas_profesionales,id'],
        ]);

        $esBienestar = $request->user()->rol === RolUsuario::BIENESTAR;
        $query = Tutor::with(['user', 'escuela', 'horarios' => fn ($q) => $q->where('activo', true)->orderBy('dia_semana')->orderBy('hora_inicio')])
            ->withCount(['asignaciones as carga_actual' => fn ($q) => $q->where('estado', 'activa')])
            ->where('activo', true);

        if (! empty($data['tipo_especialista'])) {
            $query->where('tipo_especialista', $data['tipo_especialista']);
        }
        if (! empty($data['escuela_id'])) {
            $query->where('escuela_id', $data['escuela_id']);
        }

        $tutores = $query->get()->filter(function ($t) use ($data) {
            if (! array_key_exists('disponible', $data)) {
                return true;
            }
            $disp = $t->carga_actual < $t->capacidad_maxima;

            return $data['disponible'] ? $disp : ! $disp;
        })->map(fn ($t) => [
            'tutor_id' => $t->id,
            'user_id' => $t->user_id,
            'nombre_completo' => trim($t->user->nombres.' '.$t->user->apellidos),
            'email' => $t->user->email,
            'tipo_especialista' => $t->tipo_especialista?->value ?? $t->tipo_especialista,
            'escuela' => $t->escuela?->nombre,
            'capacidad_maxima' => $t->capacidad_maxima,
            'carga_actual' => $t->carga_actual,
            'disponible' => $t->carga_actual < $t->capacidad_maxima,
            'horarios' => $t->horarios->map(fn ($h) => [
                'dia_semana' => (int) $h->dia_semana,
                'hora_inicio' => substr($h->hora_inicio, 0, 5),
                'hora_fin' => substr($h->hora_fin, 0, 5),
            ])->values(),
            ...($esBienestar ? ['estado_cuenta' => $t->user->estado_cuenta?->value] : []),
        ])->values();

        return $this->ok(['tutores' => $tutores]);
    }

    public function store(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'escuela_id' => ['nullable', 'integer', 'exists:escuelas_profesionales,id'],
            'tipo_especialista' => ['required', Rule::in(['academico', 'psicologo'])],
            'capacidad_maxima' => ['nullable', 'integer', 'min:1', 'max:100'],
            'horarios' => ['nullable', 'array'],
            'horarios.*.dia_semana' => ['required_with:horarios', 'integer', 'between:1,6'],
            'horarios.*.hora_inicio' => ['required_with:horarios', 'date_format:H:i'],
            'horarios.*.hora_fin' => ['required_with:horarios', 'date_format:H:i'],
        ]);

        $domain = config('tutoria.email_domain', 'unap.edu.pe');
        if (! str_ends_with(strtolower($data['email']), '@'.$domain)) {
            throw ValidationException::withMessages(['email' => ["El correo debe ser @{$domain}."]]);
        }
        if ($data['tipo_especialista'] === 'academico' && empty($data['escuela_id'])) {
            throw ValidationException::withMessages(['escuela_id' => ['El tutor académico requiere escuela.']]);
        }

        $this->assertHorariosCoherentes($data['horarios'] ?? []);

        $plainToken = Str::random(64);
        $hours = (int) config('tutoria.activacion_expiracion_horas', 24);

        $tutor = DB::transaction(function () use ($data, $plainToken, $hours) {
            $user = User::create([
                'nombres' => $data['nombres'],
                'apellidos' => $data['apellidos'],
                'email' => $data['email'],
                'rol' => RolUsuario::TUTOR,
                'estado_cuenta' => EstadoCuenta::PENDIENTE_ACTIVACION,
                'password' => null,
                'mfa_habilitado' => true,
                'activo' => true,
                'activation_token_hash' => hash('sha256', $plainToken),
                'activation_token_expira_en' => now()->addHours($hours),
            ]);

            $tutor = Tutor::create([
                'user_id' => $user->id,
                'escuela_id' => $data['escuela_id'] ?? null,
                'tipo_especialista' => $data['tipo_especialista'],
                'capacidad_maxima' => $data['capacidad_maxima'] ?? 15,
                'activo' => true,
            ]);

            foreach (($data['horarios'] ?? []) as $h) {
                HorarioTutor::create([
                    'tutor_id' => $tutor->id,
                    'dia_semana' => $h['dia_semana'],
                    'hora_inicio' => $h['hora_inicio'],
                    'hora_fin' => $h['hora_fin'],
                    'activo' => true,
                ]);
            }

            DB::afterCommit(function () use ($user, $plainToken, $hours) {
                $url = rtrim(config('app.url'), '/').'/activar-cuenta?token='.$plainToken;
                $user->notify(new ActivarCuentaNotification($url, $hours));
            });

            return $tutor;
        });

        $this->audit->log($request->user()->id, 'tutor.creado', 'tutores', $tutor->id, ['email' => $data['email']], $request);

        return $this->ok(['tutor_id' => $tutor->id, 'estado_cuenta' => 'pendiente_activacion'], 'Tutor creado. Activación enviada.', 201);
    }

    private function assertHorariosCoherentes(array $horarios): void
    {
        $errores = [];
        $validos = [];
        foreach ($horarios as $i => $h) {
            if ($h['hora_fin'] <= $h['hora_inicio']) {
                $errores["horarios.{$i}.hora_fin"] = ['La hora de fin debe ser posterior a la de inicio.'];

                continue;
            }
            foreach ($validos as $otro) {
                if ((int) $otro['dia_semana'] === (int) $h['dia_semana'] && $h['hora_inicio'] < $otro['hora_fin'] && $h['hora_fin'] > $otro['hora_inicio']) {
                    $errores["horarios.{$i}.hora_inicio"] = ['El bloque se cruza con otro del mismo día.'];
                }
            }
            $validos[] = $h;
        }
        if ($errores) {
            throw ValidationException::withMessages($errores);
        }
    }

    public function asignaciones(Request $request)
    {
        $user = $request->user();
        $query = AsignacionTutoria::with([
            'estudiante.user',
            'estudiante.escuela',
            'estudiante.ultimaEvaluacion',
            'tutor' => fn ($q) => $q->withCount(['asignaciones as carga_actual' => fn ($count) => $count->where('estado', 'activa')]),
            'tutor.user',
        ])->where('estado', 'activa');
        if (($user->rol?->value ?? $user->rol) === RolUsuario::TUTOR->value) {
            $query->where('tutor_id', $user->tutor?->id);
        }
        if ($request->filled('semestre')) {
            $query->where('semestre', $request->string('semestre'));
        }
        if ($request->filled('escuela_id')) {
            $query->whereHas('estudiante', fn ($q) => $q->where('escuela_id', $request->integer('escuela_id')));
        }

        $asignaciones = $query->get()->map(function ($a) {
            $eval = $a->estudiante->ultimaEvaluacion;
            $carga = (int) ($a->tutor->carga_actual ?? 0);

            return [
                'asignacion_id' => $a->id,
                'estudiante' => [
                    'id' => $a->estudiante_id,
                    'codigo_estudiante' => $a->estudiante->codigo_estudiante,
                    'nombre_completo' => trim($a->estudiante->user->nombres.' '.$a->estudiante->user->apellidos),
                    'nivel_riesgo' => $eval?->nivel_riesgo?->value ?? $eval?->nivel_riesgo,
                ],
                'tutor' => [
                    'id' => $a->tutor_id,
                    'nombre_completo' => trim($a->tutor->user->nombres.' '.$a->tutor->user->apellidos),
                    'carga_actual' => $carga,
                    'capacidad_maxima' => $a->tutor->capacidad_maxima,
                ],
                'origen' => $a->origen?->value ?? $a->origen,
                'estado' => $a->estado?->value ?? $a->estado,
            ];
        });

        return $this->ok(['asignaciones' => $asignaciones]);
    }

    public function reasignar(Request $request, AsignacionTutoria $asignacion)
    {
        $data = $request->validate([
            'nuevo_tutor_id' => ['required', 'integer', 'exists:tutores,id'],
            'motivo_reasignacion' => ['required', 'string', 'max:255'],
        ]);

        $nuevo = Tutor::findOrFail($data['nuevo_tutor_id']);
        if (! $nuevo->activo) {
            return $this->fail('Tutor inactivo.', [], 422);
        }
        if ($nuevo->tipo_especialista !== TipoEspecialista::ACADEMICO) {
            throw ValidationException::withMessages(['nuevo_tutor_id' => ['El nuevo tutor debe ser académico.']]);
        }

        $nueva = DB::transaction(function () use ($asignacion, $nuevo, $data) {
            $asignacion = AsignacionTutoria::whereKey($asignacion->id)->lockForUpdate()->firstOrFail();
            if ($asignacion->estado !== EstadoAsignacion::ACTIVA) {
                throw ValidationException::withMessages(['asignacion' => ['Solo se puede reasignar una asignación activa.']]);
            }
            $nuevo = Tutor::whereKey($nuevo->id)->lockForUpdate()->firstOrFail();
            if ($nuevo->asignaciones()->where('estado', 'activa')->count() >= $nuevo->capacidad_maxima) {
                throw ValidationException::withMessages(['nuevo_tutor_id' => ['El tutor no tiene cupo disponible.']]);
            }
            $asignacion->update(['estado' => 'reasignada', 'motivo_reasignacion' => $data['motivo_reasignacion']]);

            return AsignacionTutoria::create([
                'estudiante_id' => $asignacion->estudiante_id,
                'tutor_id' => $nuevo->id,
                'semestre' => $asignacion->semestre,
                'origen' => 'manual',
                'estado' => 'activa',
                'asignado_en' => now(),
            ]);
        });

        $this->audit->log($request->user()->id, 'asignacion.reasignada', 'asignaciones_tutoria', $nueva->id, $data, $request);

        return $this->ok(['asignacion_id' => $nueva->id, 'estado' => 'activa'], 'Reasignación completada.');
    }

    public function estudiantes(Request $request)
    {
        $user = $request->user();
        $rol = $user->rol?->value ?? $user->rol;
        $tutor = $user->tutor;

        if ($rol === RolUsuario::TUTOR->value && ! $tutor) {
            return $this->fail('Usuario no es tutor.', [], 403);
        }

        $tipo = $tutor?->tipo_especialista?->value ?? $tutor?->tipo_especialista;

        if ($rol === RolUsuario::TUTOR->value && $tipo === TipoEspecialista::PSICOLOGO->value) {
            $ids = Cita::where('tutor_id', $tutor->id)
                ->where('tipo_cita', 'psicologica')
                ->pluck('estudiante_id')
                ->unique();
            $estudiantes = Estudiante::with('user', 'escuela', 'ultimaEvaluacion')->whereIn('id', $ids)->get();
        } else {
            $query = AsignacionTutoria::with(['estudiante.user', 'estudiante.escuela', 'estudiante.ultimaEvaluacion'])->where('estado', 'activa');
            if ($rol === RolUsuario::TUTOR->value) {
                $query->where('tutor_id', $tutor?->id);
            }
            $estudiantes = $query->get()->pluck('estudiante')->filter()->unique('id')->values();
        }

        $mapped = $estudiantes->map(function ($est) use ($tipo, $tutor) {
            $eval = $est->ultimaEvaluacion;
            $sesionQuery = SesionTutoria::where('estudiante_id', $est->id);
            if ($tutor) {
                $sesionQuery->where('tutor_id', $tutor->id);
            }
            if ($tipo === TipoEspecialista::PSICOLOGO->value) {
                $sesionQuery->where('tipo_atencion', 'psicologica');
            }
            if ($tipo === TipoEspecialista::ACADEMICO->value) {
                $sesionQuery->where('tipo_atencion', 'academica');
            }
            $ultima = (clone $sesionQuery)->latest('fecha_sesion')->first();

            return [
                'estudiante_id' => $est->id,
                'codigo_estudiante' => $est->codigo_estudiante,
                'nombre_completo' => trim($est->user->nombres.' '.$est->user->apellidos),
                'promedio_nota' => $eval ? (float) $eval->promedio_nota : null,
                'porcentaje_asistencia' => $eval ? (float) $eval->porcentaje_asistencia : null,
                'nivel_riesgo' => $eval?->nivel_riesgo?->value ?? $eval?->nivel_riesgo,
                'ultima_sesion' => $ultima?->fecha_sesion?->toDateString(),
            ];
        })->filter(fn ($e) => ! $request->filled('nivel_riesgo') || $e['nivel_riesgo'] === $request->input('nivel_riesgo'))->values();

        $sesionesMesQuery = SesionTutoria::whereIn('estudiante_id', $mapped->pluck('estudiante_id'))
            ->whereMonth('fecha_sesion', now()->month)
            ->whereYear('fecha_sesion', now()->year);
        if ($tutor) {
            $sesionesMesQuery->where('tutor_id', $tutor->id);
        }

        $kpis = [
            'total_asignados' => $mapped->count(),
            'riesgo_alto' => $mapped->where('nivel_riesgo', 'alto')->count(),
            'riesgo_medio' => $mapped->where('nivel_riesgo', 'medio')->count(),
            'sesiones_mes' => $sesionesMesQuery->count(),
        ];

        return $this->ok(['kpis' => $kpis, 'estudiantes' => $mapped]);
    }

    public function registrarSesion(Request $request)
    {
        $data = $request->validate([
            'estudiante_id' => ['required', 'integer', 'exists:estudiantes,id'],
            'cita_id' => ['nullable', 'integer', 'exists:citas,id'],
            'fecha_sesion' => ['required', 'date', 'before_or_equal:today'],
            'observaciones' => ['required', 'string', 'max:3000'],
            'compromisos' => ['nullable', 'string', 'max:1500'],
        ]);

        $user = $request->user();
        $tutor = $user->tutor;
        if (! $tutor) {
            return $this->fail('Usuario no es tutor.', [], 403);
        }

        $resultado = $this->seguimiento->registrarSesion($tutor, $data);
        if (! $resultado['ok']) {
            return $this->fail($resultado['mensaje'], [], 403);
        }

        $this->audit->log(
            $user->id,
            'sesion.registrada',
            'sesiones_tutoria',
            $resultado['sesion']->id,
            ['tipo' => $resultado['tipo_atencion'], 'confidencial' => $resultado['es_confidencial']],
            $request
        );

        return $this->ok([
            'sesion_id' => $resultado['sesion']->id,
            'tipo_atencion' => $resultado['tipo_atencion'],
            'es_confidencial' => $resultado['es_confidencial'],
        ], 'Sesión registrada.', 201);
    }

    public function historialSesiones(Request $request)
    {
        $data = $request->validate(['estudiante_id' => ['required', 'integer', 'exists:estudiantes,id']]);
        $user = $request->user();
        $tutor = $user->tutor;
        if (! $tutor) {
            return $this->fail('Usuario no es tutor.', [], 403);
        }

        $historial = $this->seguimiento->consultarHistorial($tutor, (int) $data['estudiante_id']);

        $this->audit->log(
            $user->id,
            'sesion.historial.consultado',
            'estudiantes',
            (int) $data['estudiante_id'],
            ['registros' => $historial->count()],
            $request
        );

        return $this->ok(['historial' => $historial]);
    }
}
