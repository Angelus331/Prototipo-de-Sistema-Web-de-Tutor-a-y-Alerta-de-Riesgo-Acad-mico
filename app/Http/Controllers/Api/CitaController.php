<?php

namespace App\Http\Controllers\Api;

use App\Enums\EstadoCita;
use App\Enums\RolUsuario;
use App\Enums\TipoCita;
use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Services\AuditService;
use App\Services\CitaService;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class CitaController extends Controller
{
    use ApiResponse;

    public function __construct(
        private AuditService $audit,
        private CitaService $citaService,
    ) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $rol = $user->rol?->value ?? $user->rol;
        $query = Cita::with(['estudiante.user', 'tutor.user'])->latest('fecha');

        if ($rol === RolUsuario::ESTUDIANTE->value) {
            $query->where('estudiante_id', $user->estudiante?->id);
        } elseif ($rol === RolUsuario::TUTOR->value) {
            $query->where('tutor_id', $user->tutor?->id);
        } elseif ($rol === RolUsuario::BIENESTAR->value) {
            if ($request->filled('estudiante_id')) {
                $query->where('estudiante_id', $request->integer('estudiante_id'));
            }
            if ($request->filled('tutor_id')) {
                $query->where('tutor_id', $request->integer('tutor_id'));
            }
        } else {
            return $this->fail('No autorizado.', [], 403);
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->string('estado'));
        }
        if ($request->filled('fecha')) {
            $query->whereDate('fecha', $request->date('fecha'));
        }

        $citas = $query->get()->map(fn ($c) => [
            'cita_id' => $c->id,
            'estudiante' => $c->estudiante ? [
                'id' => $c->estudiante_id,
                'codigo_estudiante' => $c->estudiante->codigo_estudiante,
                'nombre_completo' => trim($c->estudiante->user->nombres.' '.$c->estudiante->user->apellidos),
            ] : null,
            'tutor' => $c->tutor ? [
                'id' => $c->tutor_id,
                'nombre_completo' => trim($c->tutor->user->nombres.' '.$c->tutor->user->apellidos),
            ] : null,
            'tipo_cita' => $c->tipo_cita?->value ?? $c->tipo_cita,
            'fecha' => $c->fecha?->toDateString(),
            'hora_inicio' => substr($c->hora_inicio, 0, 5),
            'hora_fin' => substr($c->hora_fin, 0, 5),
            'estado' => $c->estado?->value ?? $c->estado,
            // Bienestar no ve contenido clínico.
            'motivo_consulta' => $rol === RolUsuario::BIENESTAR->value && $c->tipo_cita === TipoCita::PSICOLOGICA ? null : $c->motivo_consulta,
        ]);

        return $this->ok(['citas' => $citas]);
    }

    public function disponibilidad(Request $request)
    {
        $data = $request->validate([
            'tutor_id' => ['required', 'integer', 'exists:tutores,id'],
            'fecha' => ['required', 'date'],
        ]);

        return $this->ok($this->citaService->disponibilidad((int) $data['tutor_id'], $data['fecha']));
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
        if (! $estudianteId) {
            return $this->fail('No se pudo determinar el estudiante.', [], 422);
        }

        $this->assertHorarioFuturo($data['fecha'], $data['hora_inicio']);

        $cita = $this->citaService->crear($estudianteId, $data);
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
        $this->authorizeCita($request, $cita);
        if (in_array($cita->estado, [EstadoCita::CANCELADA, EstadoCita::COMPLETADA], true)) {
            return $this->fail('No se puede reprogramar una cita cancelada o completada.', [], 422);
        }

        $this->assertHorarioFuturo($data['fecha'], $data['hora_inicio']);

        $cita = $this->citaService->reprogramar($cita, $data);
        $this->audit->log($request->user()->id, 'cita.reprogramada', 'citas', $cita->id, [], $request);

        return $this->ok(['cita_id' => $cita->id, 'estado' => $cita->estado->value], 'Cita reprogramada.');
    }

    public function cancelar(Request $request, Cita $cita)
    {
        $data = $request->validate(['motivo_cancelacion' => ['required', 'string', 'max:300']]);
        $this->authorizeCita($request, $cita);

        $cancelada = $this->citaService->cancelar($cita, $data['motivo_cancelacion'], $request->user()->id);
        if (! $cancelada) {
            return $this->fail('No se puede cancelar una cita cancelada o completada.', [], 422);
        }

        $this->audit->log($request->user()->id, 'cita.cancelada', 'citas', $cancelada->id, [], $request);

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

    private function assertHorarioFuturo(string $fecha, string $hora): void
    {
        $inicio = Carbon::createFromFormat('Y-m-d H:i', $fecha.' '.$hora, config('app.timezone'));
        if ($inicio === false || $inicio->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages(['hora_inicio' => ['La hora de inicio debe ser futura.']]);
        }
    }

    private function authorizeCita(Request $request, Cita $cita): void
    {
        $user = $request->user();
        $rol = $user->rol?->value ?? $user->rol;
        if ($rol === RolUsuario::BIENESTAR->value) {
            return;
        }
        if ($rol === RolUsuario::ESTUDIANTE->value && $user->estudiante?->id === $cita->estudiante_id) {
            return;
        }
        abort(403, 'No autorizado.');
    }
}
