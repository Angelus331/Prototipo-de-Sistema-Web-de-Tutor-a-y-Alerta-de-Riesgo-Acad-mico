<?php

namespace App\Http\Controllers\Api;

use App\Contracts\IAsignacionTutor;
use App\Enums\EstadoCuenta;
use App\Enums\NivelRiesgo;
use App\Enums\RolUsuario;
use App\Events\RiesgoCriticoDetectado;
use App\Http\Controllers\Controller;
use App\Models\CargaMasiva;
use App\Models\EscuelaProfesional;
use App\Models\Estudiante;
use App\Models\EvaluacionRiesgo;
use App\Models\User;
use App\Notifications\ActivarCuentaNotification;
use App\Services\AuditService;
use App\Services\CargaMasivaService;
use App\Services\RiskService;
use App\Traits\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class RiesgoController extends Controller
{
    use ApiResponse;

    public function __construct(
        private RiskService $risk,
        private AuditService $audit,
        private CargaMasivaService $cargaService,
        private IAsignacionTutor $asignacionService,
    ) {}

    public function index(Request $request)
    {
        $query = CargaMasiva::query()->latest();
        if ($request->filled('semestre')) {
            $query->where('semestre', $request->string('semestre'));
        }
        $cargas = $query->get()->map(fn ($c) => $this->cargaResumen($c));

        return $this->ok(['cargas' => $cargas]);
    }

    public function show(CargaMasiva $carga)
    {
        return $this->ok(['carga' => $this->cargaResumen($carga, true)]);
    }

    private function cargaResumen(CargaMasiva $c, bool $detalle = false): array
    {
        $data = [
            'carga_id' => $c->id,
            'semestre' => $c->semestre,
            'nombre_archivo' => $c->nombre_archivo,
            'estado' => $c->estado?->value ?? $c->estado,
            'resumen' => [
                'total_filas' => $c->total_filas,
                'total_validos' => $c->total_validos,
                'total_rechazados' => $c->total_rechazados,
                'total_aprobados_omitidos' => $c->total_aprobados_omitidos,
                'total_cuentas_creadas' => $c->total_cuentas_creadas,
            ],
            'resumen_escuelas' => $c->resumen_escuelas_json ?? [],
            'created_at' => $c->created_at,
        ];
        if ($detalle) {
            $data['registros_rechazados'] = $c->errores_json ?? [];
        }

        return $data;
    }

    public function cargar(Request $request)
    {
        $data = $request->validate([
            'semestre' => ['required', 'string', 'max:10'],
            'archivo_csv' => ['nullable', 'file', 'mimes:csv,txt', 'max:2048'],
            'csv_texto' => ['nullable', 'string', 'max:2000000'],
        ]);
        if (! $request->hasFile('archivo_csv') && empty($data['csv_texto'])) {
            return $this->fail('Debe enviar archivo_csv o csv_texto (formato CSV).', [], 422);
        }

        $contenido = $request->hasFile('archivo_csv')
            ? file_get_contents($request->file('archivo_csv')->getRealPath())
            : $data['csv_texto'];

        $rows = $this->cargaService->parseCsvString($contenido);

        $carga = CargaMasiva::create([
            'subido_por_user_id' => $request->user()->id,
            'semestre' => $data['semestre'],
            'nombre_archivo' => $request->file('archivo_csv')?->getClientOriginalName() ?? 'csv_texto.csv',
            'estado' => 'procesando',
        ]);

        $resumen = [
            'total_filas' => count($rows),
            'total_validos' => 0,
            'total_rechazados' => 0,
            'total_aprobados_omitidos' => 0,
            'total_cuentas_creadas' => 0,
            'alto' => 0,
            'medio' => 0,
            'bajo' => 0,
        ];
        $rechazados = [];
        $evaluacionesResp = [];
        $resumenEscuelas = [];
        $asignacionesCreadas = 0;
        $alertas = 0;

        try {
            foreach ($rows as $i => $row) {
                $fila = $i + 2;
                $err = $this->cargaService->validarFila($row);
                if ($err) {
                    $this->rechazar($resumen, $rechazados, $fila, $row, $err);

                    continue;
                }

                $escuela = EscuelaProfesional::where('codigo_escuela', $row['escuela_codigo'])->first();
                if (! $escuela) {
                    $this->rechazar($resumen, $rechazados, $fila, $row, 'Escuela no encontrada.');

                    continue;
                }

                $nota = $this->cargaService->normalizarDecimal($row['promedio_nota']);
                $asis = $this->cargaService->normalizarDecimal($row['porcentaje_asistencia']);
                $riesgo = $this->risk->calcular($nota, $asis);
                $nivel = $riesgo['nivel_riesgo']->value;

                if ($nivel === NivelRiesgo::BAJO->value) {
                    $this->contar($resumen, $resumenEscuelas, $escuela, $nivel);
                    $resumen['total_aprobados_omitidos']++;

                    continue;
                }

                try {
                    $resultado = DB::transaction(function () use ($row, $escuela, $data, $riesgo, $nota, $asis, $carga) {
                        $email = strtolower(trim((string) $row['email']));
                        $user = User::where('email', $email)->first();
                        $cuentaCreada = false;
                        $activacionEnviada = false;
                        $plainToken = Str::random(64);
                        $hours = (int) config('tutoria.activacion_expiracion_horas', 24);

                        if (! $user) {
                            $user = User::create([
                                'codigo_institucional' => $row['codigo_estudiante'],
                                'nombres' => $row['nombres'],
                                'apellidos' => $row['apellidos'],
                                'email' => $email,
                                'rol' => RolUsuario::ESTUDIANTE,
                                'estado_cuenta' => EstadoCuenta::PENDIENTE_ACTIVACION,
                                'password' => null,
                                'mfa_habilitado' => true,
                                'activo' => true,
                                'activation_token_hash' => hash('sha256', $plainToken),
                                'activation_token_expira_en' => now()->addHours($hours),
                            ]);
                            $cuentaCreada = true;
                            DB::afterCommit(function () use ($user, $plainToken, $hours) {
                                $url = rtrim(config('app.url'), '/').'/activar-cuenta?token='.$plainToken;
                                $user->notify(new ActivarCuentaNotification($url, $hours));
                            });
                            $activacionEnviada = true;
                        }

                        $estudiante = Estudiante::updateOrCreate(
                            ['codigo_estudiante' => $row['codigo_estudiante']],
                            ['user_id' => $user->id, 'escuela_id' => $escuela->id, 'semestre_actual' => $data['semestre']]
                        );

                        $evaluacion = EvaluacionRiesgo::create([
                            'carga_id' => $carga->id,
                            'estudiante_id' => $estudiante->id,
                            'semestre' => $data['semestre'],
                            'promedio_nota' => $nota,
                            'porcentaje_asistencia' => $asis,
                            'nivel_riesgo' => $riesgo['nivel_riesgo'],
                            'motivos_json' => $riesgo['motivos_json'],
                        ]);

                        $asig = $this->asignacionService->asignarAutomaticamente($estudiante, $data['semestre']);

                        return [
                            'estudiante' => $estudiante,
                            'evaluacion' => $evaluacion,
                            'asignacion' => $asig['asignacion'],
                            'cuentaCreada' => $cuentaCreada,
                            'activacionEnviada' => $activacionEnviada,
                            'asignacionCreada' => $asig['creada'],
                            'tutorNombre' => $asig['tutor_nombre'],
                        ];
                    });
                } catch (QueryException $e) {
                    $motivo = $this->motivoDeFila($e);
                    if ($motivo === null) {
                        throw $e;
                    }
                    $this->rechazar($resumen, $rechazados, $fila, $row, $motivo);

                    continue;
                }

                // Patrón Observer: notifica al estudiante y al tutor asignado mediante INotificacion.
                event(new RiesgoCriticoDetectado(
                    $resultado['estudiante'],
                    $resultado['evaluacion'],
                    $resultado['asignacion']?->tutor
                ));

                $this->contar($resumen, $resumenEscuelas, $escuela, $nivel);
                $alertas++;
                if ($resultado['asignacionCreada']) {
                    $asignacionesCreadas++;
                }
                if ($resultado['cuentaCreada']) {
                    $resumen['total_cuentas_creadas']++;
                }

                $evaluacionesResp[] = [
                    'estudiante_id' => $resultado['estudiante']->id,
                    'codigo_estudiante' => $row['codigo_estudiante'],
                    'nombre_completo' => $row['nombres'].' '.$row['apellidos'],
                    'escuela' => $escuela->nombre,
                    'promedio_nota' => $nota,
                    'porcentaje_asistencia' => $asis,
                    'nivel_riesgo' => $nivel,
                    'cuenta_creada' => $resultado['cuentaCreada'],
                    'activacion_enviada' => $resultado['activacionEnviada'],
                    'motivos_json' => $riesgo['motivos_json'],
                    'tutor_asignado' => $resultado['tutorNombre'],
                    'alerta_enviada' => true,
                ];
            }

            $resumenEscuelas = array_values($resumenEscuelas);
            $carga->update([
                'estado' => 'completada',
                'total_filas' => $resumen['total_filas'],
                'total_validos' => $resumen['total_validos'],
                'total_rechazados' => $resumen['total_rechazados'],
                'total_aprobados_omitidos' => $resumen['total_aprobados_omitidos'],
                'total_cuentas_creadas' => $resumen['total_cuentas_creadas'],
                'resumen_escuelas_json' => $resumenEscuelas,
                'errores_json' => $rechazados,
            ]);
        } catch (Throwable $e) {
            $this->marcarFallida($carga, $resumen);
            throw $e;
        }

        $this->audit->log($request->user()->id, 'riesgo.carga.procesada', 'cargas_masivas', $carga->id, $resumen, $request);

        return $this->ok([
            'carga_id' => $carga->id,
            'estado' => 'completada',
            'resumen' => $resumen,
            'resumen_escuelas' => $resumenEscuelas,
            'asignaciones_automaticas_creadas' => $asignacionesCreadas,
            'alertas_enviadas' => $alertas,
            'registros_rechazados' => $rechazados,
            'evaluaciones' => $evaluacionesResp,
        ], 'Carga procesada.');
    }

    private function contar(array &$resumen, array &$resumenEscuelas, EscuelaProfesional $escuela, string $nivel): void
    {
        $clave = $escuela->codigo_escuela;
        $resumenEscuelas[$clave] ??= [
            'facultad' => $escuela->facultad,
            'escuela' => $escuela->nombre,
            'codigo_escuela' => $clave,
            'bajo' => 0,
            'medio' => 0,
            'alto' => 0,
            'total' => 0,
        ];
        $resumenEscuelas[$clave][$nivel]++;
        $resumenEscuelas[$clave]['total']++;
        $resumen[$nivel]++;
        $resumen['total_validos']++;
    }

    private function rechazar(array &$resumen, array &$rechazados, int $fila, array $row, string $error): void
    {
        $resumen['total_rechazados']++;
        $rechazados[] = [
            'fila' => $fila,
            'codigo_estudiante' => $row['codigo_estudiante'] ?? null,
            'error' => $error,
        ];
    }

    private function motivoDeFila(QueryException $e): ?string
    {
        return match (substr((string) $e->getCode(), 0, 2)) {
            '23' => 'El código o el correo ya pertenece a otro registro.',
            '22' => 'La base de datos no admite alguno de los valores.',
            default => null,
        };
    }

    private function marcarFallida(CargaMasiva $carga, array $resumen): void
    {
        rescue(fn () => $carga->update([
            'estado' => 'fallida',
            'total_filas' => $resumen['total_filas'],
            'total_validos' => $resumen['total_validos'],
            'total_rechazados' => $resumen['total_rechazados'],
            'total_aprobados_omitidos' => $resumen['total_aprobados_omitidos'],
            'total_cuentas_creadas' => $resumen['total_cuentas_creadas'],
        ]));
    }
}
