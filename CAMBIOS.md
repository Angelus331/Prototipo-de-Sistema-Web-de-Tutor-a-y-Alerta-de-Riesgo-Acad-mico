# Guía de cambios implementados

Este documento detalla los cambios para poder aplicarlos a una versión del sistema que todavía no los tiene.

## Cómo usar esta guía

1. Trabaja sobre una rama nueva y respalda la base de datos.
2. Aplica los cambios en el orden de las secciones.
3. Los archivos marcados como **nuevos** se copian completos.
4. En los archivos existentes, aplica los fragmentos indicados.
5. Al final ejecuta migraciones, seeders, pruebas y compilación del frontend.

> Si el proyecto destino usa otra versión de Laravel, revisa primero que existan los modelos, rutas y componentes base que se mencionan.

---

## 1. Catálogo de escuelas profesionales

### 1.1 Crear `config/escuelas.php`

Este archivo es la fuente única del catálogo. Si ya existe, reemplaza su contenido.

```php
<?php

return [
    [
        'codigo_escuela' => 'MIN',
        'nombre' => 'Ingeniería de Minas',
        'facultad' => 'Facultad de Ingeniería de Minas',
    ],
    [
        'codigo_escuela' => 'CIV',
        'nombre' => 'Ingeniería Civil',
        'facultad' => 'Facultad de Ingeniería Civil, Arquitectura y Urbanismo',
    ],
    [
        'codigo_escuela' => 'ARQ',
        'nombre' => 'Arquitectura y Urbanismo',
        'facultad' => 'Facultad de Ingeniería Civil, Arquitectura y Urbanismo',
    ],
    [
        'codigo_escuela' => 'CFM',
        'nombre' => 'Ciencias Físico Matemáticas',
        'facultad' => 'Facultad de Ingeniería Civil, Arquitectura y Urbanismo',
    ],
    [
        'codigo_escuela' => 'MED',
        'nombre' => 'Medicina Humana',
        'facultad' => 'Facultad de Medicina Humana',
    ],
    [
        'codigo_escuela' => 'MEC',
        'nombre' => 'Ingeniería Mecánica Eléctrica',
        'facultad' => 'Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas',
    ],
    [
        'codigo_escuela' => 'ELE',
        'nombre' => 'Ingeniería Electrónica',
        'facultad' => 'Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas',
    ],
    [
        'codigo_escuela' => 'SIS',
        'nombre' => 'Ingeniería de Sistemas',
        'facultad' => 'Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas',
    ],
    [
        'codigo_escuela' => 'TEL',
        'nombre' => 'Ingeniería de Telecomunicaciones',
        'facultad' => 'Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas',
    ],
    [
        'codigo_escuela' => 'IACD',
        'nombre' => 'Ingeniería de Inteligencia Artificial y Ciencia de Datos',
        'facultad' => 'Facultad de Ingeniería Mecánica Eléctrica, Electrónica y Sistemas',
    ],
    [
        'codigo_escuela' => 'ADM',
        'nombre' => 'Administración',
        'facultad' => 'Facultad de Ciencias Administrativas y Humanas',
    ],
    [
        'codigo_escuela' => 'DER',
        'nombre' => 'Derecho',
        'facultad' => 'Facultad de Ciencias Jurídicas y Políticas',
    ],
];
```

### 1.2 Crear `database/seeders/EscuelaProfesionalSeeder.php`

```php
<?php

namespace Database\Seeders;

use App\Models\EscuelaProfesional;
use Illuminate\Database\Seeder;

class EscuelaProfesionalSeeder extends Seeder
{
    /**
     * Sincroniza el catálogo de facultades y escuelas profesionales.
     * Es idempotente: se puede ejecutar varias veces sin duplicar filas.
     */
    public function run(): void
    {
        foreach (config('escuelas') as $datos) {
            $escuela = EscuelaProfesional::where('codigo_escuela', $datos['codigo_escuela'])
                ->orWhere('nombre', $datos['nombre'])
                ->first();

            if ($escuela) {
                $escuela->update([
                    'codigo_escuela' => $datos['codigo_escuela'],
                    'nombre' => $datos['nombre'],
                    'facultad' => $datos['facultad'],
                ]);
            } else {
                EscuelaProfesional::create($datos);
            }
        }
    }
}
```

### 1.3 Modificar `database/seeders/DatabaseSeeder.php`

Al inicio de `run()` agrega la llamada al seeder y reemplaza la búsqueda fija de la escuela `SIS`:

```php
$this->call(EscuelaProfesionalSeeder::class);

$escuela = EscuelaProfesional::where('codigo_escuela', 'SIS')->firstOrFail();
```

Asegúrate de tener el import:

```php
use App\Models\EscuelaProfesional;
```

Si el seeder anterior creaba la escuela con `firstOrCreate`, elimina esa parte para evitar datos duplicados o facultades incorrectas.

### 1.4 Crear la migración de actualización

Crea `database/migrations/2026_12_13_000000_actualizar_catalogo_escuelas_profesionales.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $catalogo = collect(config('escuelas'))->keyBy('codigo_escuela');

        foreach ($catalogo as $datos) {
            DB::table('escuelas_profesionales')
                ->where('codigo_escuela', $datos['codigo_escuela'])
                ->orWhere('nombre', $datos['nombre'])
                ->update([
                    'codigo_escuela' => $datos['codigo_escuela'],
                    'nombre' => $datos['nombre'],
                    'facultad' => $datos['facultad'],
                    'updated_at' => now(),
                ]);
        }

        DB::table('cargas_masivas')->orderBy('id')->chunkById(100, function ($cargas) use ($catalogo) {
            foreach ($cargas as $carga) {
                $resumen = json_decode($carga->resumen_escuelas_json ?? '[]', true);
                if (! is_array($resumen)) {
                    continue;
                }

                $cambio = false;

                foreach ($resumen as &$fila) {
                    $datos = $catalogo->get($fila['codigo_escuela'] ?? null)
                        ?? $catalogo->firstWhere('nombre', $fila['escuela'] ?? null);

                    if (! $datos) {
                        continue;
                    }

                    if (($fila['facultad'] ?? null) !== $datos['facultad'] || ($fila['escuela'] ?? null) !== $datos['nombre']) {
                        $fila['facultad'] = $datos['facultad'];
                        $fila['escuela'] = $datos['nombre'];
                        $cambio = true;
                    }
                }
                unset($fila);

                if ($cambio) {
                    DB::table('cargas_masivas')->where('id', $carga->id)->update([
                        'resumen_escuelas_json' => json_encode($resumen, JSON_UNESCAPED_UNICODE),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Es una corrección de datos; no se revierte.
    }
};
```

### 1.5 Modificar `ReporteController`

Agrega el import:

```php
use App\Models\EscuelaProfesional;
```

Dentro de `resumenesVigentes()`, antes del recorrido de cargas:

```php
$catalogo = EscuelaProfesional::get()->keyBy('codigo_escuela');
```

Y al construir cada fila del resumen, usa el catálogo vigente:

```php
'facultad' => $escuela?->facultad ?? $r['facultad'] ?? 'Sin facultad',
'escuela' => $escuela?->nombre ?? $r['escuela'] ?? 'Sin escuela',
```

La variable `$escuela` corresponde a:

```php
$escuela = $catalogo->get($codigo);
```

Con esto, las métricas históricas también muestran la facultad y escuela actualizadas.

### 1.6 Ejecutar

```bash
php artisan migrate --force
php artisan db:seed --class=EscuelaProfesionalSeeder --force
```

Si el proyecto tiene caché de configuración:

```bash
php artisan config:clear
```

---

## 2. Horario por defecto de tutores

### 2.1 Modificar `config/tutoria.php`

Agrega la clave:

```php
'horario_tutor_por_defecto' => [
    'dias' => [1, 2, 3, 4, 5],
    'bloques' => [
        ['hora_inicio' => '08:30', 'hora_fin' => '12:00'],
        ['hora_inicio' => '14:00', 'hora_fin' => '17:00'],
    ],
],
```

Los días usan el formato de Carbon: `1` lunes, `2` martes, …, `6` sábado.

### 2.2 Modificar `TutorController::store()`

Después de validar los datos y antes de la transacción:

```php
$horarios = $data['horarios'] ?? [];

if ($horarios === []) {
    $horarios = $this->horariosPorDefecto();
}

$this->assertHorariosCoherentes($horarios);
```

La transacción debe recibir `$horarios` en el `use`:

```php
$tutor = DB::transaction(function () use ($data, $plainToken, $hours, $horarios) {
    // ...
});
```

Y crear los horarios desde ese arreglo:

```php
foreach ($horarios as $h) {
    HorarioTutor::create([
        'tutor_id' => $tutor->id,
        'dia_semana' => $h['dia_semana'],
        'hora_inicio' => $h['hora_inicio'],
        'hora_fin' => $h['hora_fin'],
        'activo' => true,
    ]);
}
```

Agrega el método privado:

```php
private function horariosPorDefecto(): array
{
    $horarios = [];

    foreach (config('tutoria.horario_tutor_por_defecto.dias', [1, 2, 3, 4, 5]) as $dia) {
        foreach (config('tutoria.horario_tutor_por_defecto.bloques', []) as $bloque) {
            $horarios[] = [
                'dia_semana' => (int) $dia,
                'hora_inicio' => $bloque['hora_inicio'],
                'hora_fin' => $bloque['hora_fin'],
            ];
        }
    }

    return $horarios;
}
```

### 2.3 Modificar el formulario de tutores

Archivo: `resources/js/pages/bienestar-tutores.js`

Agrega las constantes y el estado inicial:

```js
const DIAS_LABORALES = [1, 2, 3, 4, 5];

const bloquesComunesPorDefecto = () => [
    { hora_inicio: '08:30', hora_fin: '12:00' },
    { hora_inicio: '14:00', hora_fin: '17:00' },
];

const tutorNuevo = () => ({
    nombres: '',
    apellidos: '',
    email: '',
    tipo_especialista: 'academico',
    escuela_id: '',
    capacidad_maxima: 15,
    modo_horario: 'laboral',
    dias_seleccionados: [...DIAS_LABORALES],
    bloques_comunes: bloquesComunesPorDefecto(),
    horarios: [bloqueNuevo()],
});
```

Agrega los métodos que traducen los tres modos al arreglo del backend:

```js
agregarBloqueComun() {
    this.formulario.bloques_comunes.push({ hora_inicio: '', hora_fin: '' });
},

quitarBloqueComun(indice) {
    if (this.formulario.bloques_comunes.length <= 1) return;

    this.formulario.bloques_comunes.splice(indice, 1);
    this.errores = {};
},

horariosParaEnviar() {
    const formulario = this.formulario;

    if (formulario.modo_horario === 'personalizado') {
        return formulario.horarios.map((bloque) => ({
            dia_semana: Number(bloque.dia_semana),
            hora_inicio: bloque.hora_inicio,
            hora_fin: bloque.hora_fin,
        }));
    }

    const dias = formulario.modo_horario === 'laboral'
        ? DIAS_LABORALES
        : formulario.dias_seleccionados;

    return [...dias]
        .sort((a, b) => a - b)
        .flatMap((dia) => formulario.bloques_comunes.map((bloque) => ({
            dia_semana: Number(dia),
            hora_inicio: bloque.hora_inicio,
            hora_fin: bloque.hora_fin,
        })));
},
```

En `crear()`, valida los bloques comunes cuando no sea modo personalizado y envía el arreglo calculado:

```js
const horarios = this.horariosParaEnviar();
this.errores = validarTutor({
    ...this.formulario,
    horarios: this.formulario.modo_horario === 'personalizado' ? horarios : [],
});

if (this.formulario.modo_horario !== 'personalizado') {
    this.validarHorariosComunes(this.errores);
}
```

El body del `POST /admin/tutores` debe enviar solo los campos necesarios:

```js
body: {
    nombres: datos.nombres.trim(),
    apellidos: datos.apellidos.trim(),
    email: datos.email.trim().toLowerCase(),
    tipo_especialista: datos.tipo_especialista,
    escuela_id: datos.escuela_id === '' ? null : Number(datos.escuela_id),
    capacidad_maxima: Number(datos.capacidad_maxima),
    horarios,
},
```

Archivo: `resources/views/app/bienestar/tutores.blade.php`

En el fieldset **Horario de atención** agrega tres modos:

- **Lunes a viernes** (`modo_horario = 'laboral'`): mismo horario para lunes a viernes.
- **Días específicos** (`modo_horario = 'dias'`): checkboxes de lunes a sábado.
- **Personalizado** (`modo_horario = 'personalizado'`): editor anterior con día por bloque.

El modo inicial debe ser `laboral`, con los bloques `08:30–12:00` y `14:00–17:00`. Los bloques comunes deben permitir agregar y quitar horarios, y mostrar errores indexados como `bloques_comunes.0.hora_inicio`.

---

## 3. Generador CSV independiente

Copia el archivo `script.py` a la raíz del proyecto destino. No requiere conexión a Laravel, base de datos ni servicios externos.

### Columnas generadas

```text
codigo_estudiante,nombres,apellidos,email,escuela_codigo,promedio_nota,porcentaje_asistencia
```

### Uso

```bash
python script.py 100
python script.py 20 --salida ejemplos/prueba.csv
python script.py 50 --seed 123
python script.py 30 --escuela SIS --escuela MED
```

### Opciones

- `cantidad`: número de estudiantes, por defecto 20.
- `-o, --salida`: archivo de salida, por defecto `estudiantes_aleatorios.csv`.
- `-s, --seed`: semilla para reproducir la misma generación.
- `--dominio`: dominio de correo, por defecto `unap.edu.pe`.
- `--escuela`: limita la generación a una o más escuelas.
- `--codigo-inicio`: primer código de estudiante.

El script genera códigos y correos únicos, usa las 12 escuelas del catálogo, escribe UTF-8 con BOM y muestra un resumen por escuela, facultad y riesgo estimado.

---

## 4. Flujo de citas, sesiones y no asistencia

### 4.1 Crear `app/Enums/ResultadoSesion.php`

```php
<?php

namespace App\Enums;

enum ResultadoSesion: string
{
    case ASISTIO = 'asistio';
    case NO_ASISTIO = 'no_asistio';
}
```

### 4.2 Crear la migración de `resultado`

Crea `database/migrations/2026_12_13_000100_add_resultado_to_sesiones_tutoria.php`:

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sesiones_tutoria', function (Blueprint $table) {
            $table->string('resultado', 20)->default('asistio');
        });
    }

    public function down(): void
    {
        Schema::table('sesiones_tutoria', function (Blueprint $table) {
            $table->dropColumn('resultado');
        });
    }
};
```

### 4.3 Modificar `app/Models/SesionTutoria.php`

Agrega el import:

```php
use App\Enums\ResultadoSesion;
```

Agrega `resultado` a `$fillable` y al cast:

```php
protected $fillable = [
    'asignacion_id',
    'cita_id',
    'tutor_id',
    'estudiante_id',
    'tipo_atencion',
    'fecha_sesion',
    'resultado',
    'observaciones',
    'compromisos',
    'es_confidencial',
];

protected $casts = [
    'tipo_atencion' => TipoCita::class,
    'fecha_sesion' => 'date',
    'resultado' => ResultadoSesion::class,
    'es_confidencial' => 'boolean',
    'observaciones' => 'encrypted',
    'compromisos' => 'encrypted',
];
```

### 4.4 Modificar `app/Models/Cita.php`

Agrega los imports:

```php
use App\Enums\ResultadoSesion;
use Illuminate\Support\Carbon;
```

Agrega la relación y los métodos:

```php
public function sesion()
{
    return $this->hasOne(SesionTutoria::class);
}

public function inicio(): Carbon
{
    return $this->fecha->copy()->setTimeFromTimeString($this->hora_inicio);
}

public function fin(): Carbon
{
    return $this->fecha->copy()->setTimeFromTimeString($this->hora_fin);
}

public function estaAbierta(): bool
{
    return in_array($this->estado, [EstadoCita::CONFIRMADA, EstadoCita::REPROGRAMADA], true);
}

public function puedeReprogramar(): bool
{
    return $this->estaAbierta() && now()->lt($this->inicio());
}

public function admiteSesion(): bool
{
    return $this->estaAbierta() && now()->gte($this->inicio());
}

public function estadoVisual(): string
{
    $resultado = $this->sesion?->resultado?->value ?? $this->sesion?->resultado;

    if ($this->estado === EstadoCita::COMPLETADA && $resultado === ResultadoSesion::NO_ASISTIO->value) {
        return 'no_asistio';
    }

    $estado = $this->estado?->value ?? $this->estado;
    if (! $this->estaAbierta()) return $estado;

    if (now()->lt($this->inicio())) return $estado;
    if (now()->lt($this->fin())) return 'en_proceso';

    return 'finalizada_pendiente';
}
```

### 4.5 Modificar `CitaController`

Agrega el import de la notificación:

```php
use App\Notifications\CitaReprogramadaNotification;
use Illuminate\Support\Facades\Notification;
```

En `index()`, precarga la sesión y agrega los campos calculados:

```php
$query = Cita::with(['estudiante.user', 'tutor.user', 'sesion'])->latest('fecha');
```

En el mapeo de cada cita:

```php
'estado_visual' => $c->estadoVisual(),
'puede_reprogramar' => $c->puedeReprogramar(),
'admite_sesion' => $c->admiteSesion(),
'resultado_sesion' => $c->sesion?->resultado?->value ?? $c->sesion?->resultado,
```

El filtro especial de sesiones pendientes debe aplicarse después del mapeo:

```php
->when(
    $filtroEstado === 'pendiente_sesion',
    fn ($citas) => $citas->where('estado_visual', 'finalizada_pendiente')
)
->values();
```

Para los demás estados, mantén el filtro normal:

```php
if ($filtroEstado && $filtroEstado !== 'pendiente_sesion') {
    $query->where('estado', $filtroEstado);
}
```

En `reprogramar()`, agrega las reglas:

```php
$this->authorizeReprogramar($request, $cita);

if (in_array($cita->estado, [EstadoCita::CANCELADA, EstadoCita::COMPLETADA], true)) {
    return $this->fail('No se puede reprogramar una cita cancelada o completada.', [], 422);
}

if (now()->gte($cita->inicio())) {
    return $this->fail('No se puede reprogramar una cita que ya comenzó.', [], 422);
}

$this->assertHorarioFuturo($data['fecha'], $data['hora_inicio']);
```

Guarda la fecha anterior antes de actualizar y notifica después de la transacción:

```php
$anterior = [
    'fecha' => $cita->fecha->toDateString(),
    'hora_inicio' => substr($cita->hora_inicio, 0, 5),
    'hora_fin' => substr($cita->hora_fin, 0, 5),
];

// ... transacción ...

$this->notificarReprogramacion(
    $cita->refresh()->load(['estudiante.user', 'tutor.user']),
    $request,
    $anterior
);
```

Agrega las autorizaciones separadas:

```php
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
```

Agrega la validación de hora futura:

```php
private function assertHorarioFuturo(string $fecha, string $inicio): void
{
    if (Carbon::parse($fecha.' '.$inicio)->lte(now())) {
        throw ValidationException::withMessages([
            'hora_inicio' => ['La nueva hora debe ser futura.'],
        ]);
    }
}
```

Agrega el envío de correo:

```php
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
```

En `cancelar()`, usa `authorizeCancelar()` y bloquea la cancelación después del inicio:

```php
$this->authorizeCancelar($request, $cita);

// dentro de la transacción
if (now()->gte($cita->inicio())) return null;
```

### 4.6 Crear `CitaReprogramadaNotification`

Archivo: `app/Notifications/CitaReprogramadaNotification.php`

```php
<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class CitaReprogramadaNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $tipo,
        public string $fechaAnterior,
        public string $horaAnterior,
        public string $fechaNueva,
        public string $horaNueva,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $tipo = $this->tipo === 'psicologica' ? 'psicológica' : 'académica';
        $fechaAnterior = Carbon::parse($this->fechaAnterior)->format('d/m/Y');
        $fechaNueva = Carbon::parse($this->fechaNueva)->format('d/m/Y');

        return (new MailMessage)
            ->subject('Cita reprogramada - Tutoría UNAP')
            ->line("La cita {$tipo} fue reprogramada.")
            ->line("Fecha anterior: {$fechaAnterior}, {$this->horaAnterior}.")
            ->line("Nueva fecha: {$fechaNueva}, {$this->horaNueva}.")
            ->line('Si no reconoces este cambio, comunícate con Bienestar Universitario.');
    }
}
```

### 4.7 Modificar `TutorController` para no asistencia

Agrega el import:

```php
use App\Enums\ResultadoSesion;
```

En `registrarSesion()`, agrega la validación de `resultado`:

```php
'resultado' => [
    'nullable',
    Rule::in([ResultadoSesion::ASISTIO->value, ResultadoSesion::NO_ASISTIO->value]),
],
```

Calcula el resultado y exige observaciones solo cuando asistió:

```php
$resultado = $data['resultado'] ?? ResultadoSesion::ASISTIO->value;

if ($resultado === ResultadoSesion::ASISTIO->value && trim((string) ($data['observaciones'] ?? '')) === '') {
    throw ValidationException::withMessages([
        'observaciones' => ['Escribe las observaciones.'],
    ]);
}
```

Al crear la sesión:

```php
$noAsistio = $resultado === ResultadoSesion::NO_ASISTIO->value;

SesionTutoria::create([
    'asignacion_id' => $asignacion?->id,
    'cita_id' => $cita?->id,
    'tutor_id' => $tutor->id,
    'estudiante_id' => $data['estudiante_id'],
    'tipo_atencion' => $tipoAtencion,
    'fecha_sesion' => $data['fecha_sesion'],
    'resultado' => $resultado,
    'observaciones' => $noAsistio ? 'No asistió' : trim($data['observaciones']),
    'compromisos' => $noAsistio ? null : ($data['compromisos'] ?? null),
    'es_confidencial' => $confidencial,
]);

$cita?->update(['estado' => EstadoCita::COMPLETADA]);
```

Al validar la cita asociada, exige que ya haya comenzado:

```php
if (now()->lt($cita->inicio())) {
    throw ValidationException::withMessages([
        'cita_id' => ['La cita aún no ha comenzado.'],
    ]);
}
```

En `historialSesiones()`, devuelve `resultado` y oculta observaciones/compromisos en no asistencia:

```php
$resultado = $s->resultado?->value ?? $s->resultado;
$noAsistio = $resultado === ResultadoSesion::NO_ASISTIO->value;

return [
    'sesion_id' => $s->id,
    'fecha_sesion' => $s->fecha_sesion->toDateString(),
    'codigo_estudiante' => $s->estudiante->codigo_estudiante,
    'tipo_atencion' => $s->tipo_atencion?->value ?? $s->tipo_atencion,
    'resultado' => $resultado,
    'observaciones' => $noAsistio ? null : $s->observaciones,
    'compromisos' => $noAsistio ? null : $s->compromisos,
];
```

### 4.8 Modificar rutas

En `routes/api.php`, separa los permisos:

```php
Route::middleware('role:estudiante,bienestar,tutor')->group(function () {
    Route::get('/citas/disponibilidad', [CitaController::class, 'disponibilidad']);
    Route::patch('/citas/{cita}/reprogramar', [CitaController::class, 'reprogramar']);
});

Route::middleware('role:estudiante,bienestar')->group(function () {
    Route::post('/citas', [CitaController::class, 'store']);
    Route::patch('/citas/{cita}/cancelar', [CitaController::class, 'cancelar']);
});
```

El tutor no debe tener acceso a `store` ni a `cancelar`.

### 4.9 Frontend: estados visuales

Archivo: `resources/js/utils/risk.js`

Agrega al objeto `ESTADOS`:

```js
en_proceso: { texto: 'En proceso', icono: '●', clase: CELESTE },
finalizada_pendiente: { texto: 'Finalizada · sesión pendiente', icono: '!', clase: AMBAR },
no_asistio: { texto: 'No asistió', icono: '✕', clase: ROSA },
```

### 4.10 Frontend: validaciones

Archivo: `resources/js/utils/validation.js`

`admiteSesion()` debe comparar también la hora de inicio:

```js
export function admiteSesion(cita, { hoy, ahora }) {
    return CITAS_ABIERTAS.includes(cita.estado)
        && (cita.fecha < hoy || (cita.fecha === hoy && cita.hora_inicio <= ahora));
}
```

`validarSesion()` no debe exigir observaciones en no asistencia:

```js
if (sesion.resultado !== 'no_asistio' && estaVacio(sesion.observaciones)) {
    errores.observaciones = ['Escribe las observaciones.'];
}
```

### 4.11 Frontend: acciones de la agenda

Archivo: `resources/js/pages/citas.js`

```js
reprogramable(cita) {
    if (typeof cita.puede_reprogramar === 'boolean') return cita.puede_reprogramar;

    return MODIFICABLES.includes(cita.estado)
        && (cita.fecha > this.hoy || (cita.fecha === this.hoy && cita.hora_inicio > horaActual()));
},

cancelable(cita) {
    return ['confirmada', 'reprogramada'].includes(cita.estado)
        && (cita.fecha > this.hoy || (cita.fecha === this.hoy && cita.hora_inicio > horaActual()));
},

registrable(cita) {
    return admiteSesion(cita, { hoy: this.hoy, ahora: horaActual() });
},
```

En la tabla de la agenda:

- Usa `cita.estado_visual` para el badge.
- Para estudiante y Bienestar muestra **Reprogramar** y **Cancelar** según corresponda.
- Para tutor muestra **Reprogramar** y **Registrar sesión**, sin **Cancelar**.
- Agrega la opción de filtro:

```blade
<option value="pendiente_sesion">Sesión pendiente</option>
```

### 4.12 Frontend: registrar sesión

Archivo: `resources/js/pages/tutor-sesiones.js`

Agrega `resultado: 'asistio'` al formulario inicial y envía el resultado:

```js
const sesionNueva = () => ({
    estudiante_id: '',
    cita_id: '',
    fecha_sesion: hoy(),
    resultado: 'asistio',
    observaciones: '',
    compromisos: '',
});
```

Al registrar no asistencia, no envíes observaciones ni compromisos:

```js
const noAsistio = datos.resultado === 'no_asistio';

body: {
    estudiante_id: Number(datos.estudiante_id),
    cita_id: datos.cita_id ? Number(datos.cita_id) : null,
    fecha_sesion: datos.fecha_sesion,
    resultado: datos.resultado,
    observaciones: noAsistio ? null : datos.observaciones.trim(),
    compromisos: noAsistio ? null : (datos.compromisos.trim() || null),
},
```

En la vista del formulario:

- Agrega radios **Asistió** / **No asistió**.
- Si se elige **No asistió**, oculta fecha, observaciones y compromisos, y muestra solo el aviso de confirmación.
- En la revisión final muestra el resultado elegido.

### 4.13 Frontend: historial

Archivo: `resources/views/app/partials/tutor/historial.blade.php`

Si `sesion.resultado === 'no_asistio'`:

- Muestra únicamente **No asistió**.
- No renderices observaciones ni compromisos.

### 4.14 Aplicar la migración

```bash
php artisan migrate --force
```

Si el proyecto usa caché de configuración:

```bash
php artisan config:clear
```

---

## 5. Enlace de regreso al inicio

Archivo: `resources/views/layouts/guest.blade.php`

En la barra de navegación agrega el enlace solo cuando no se esté en la pantalla principal:

```blade
@unless (request()->routeIs('landing'))
    <a href="{{ route('landing') }}" class="font-medium text-slate-700 hover:text-sky-900">
        ← Volver al inicio
    </a>
@endunless
```

Debe quedar dentro del contenedor de enlaces, junto a **Simulador** e **Iniciar sesión**. Así aparece en el simulador público, login y activación de cuenta.

---

## 6. Pruebas recomendadas

### Catálogo

- Ejecutar el seeder dos veces y verificar que no duplica escuelas.
- Verificar que `SIS` tenga la facultad nueva.
- Verificar que las métricas históricas usen el catálogo vigente.

### Horarios

- Crear un tutor sin `horarios` y comprobar que recibe 10 bloques: lunes a viernes, mañana y tarde.
- Crear un tutor con horarios explícitos y comprobar que se respetan.
- Verificar que se rechacen horas invertidas y cruces.

### Citas

- Estudiante reprograma su cita y el tutor recibe correo.
- Tutor reprograma su cita y el estudiante recibe correo.
- Tutor intenta cancelar y recibe 403.
- No se puede reprogramar una cita que ya comenzó.
- Una cita pasada sin sesión aparece como **Finalizada · sesión pendiente**.
- El filtro **Sesión pendiente** devuelve solo esas citas.

### Sesiones

- Registrar una sesión normal exige observaciones.
- Registrar **No asistió** no exige observaciones ni compromisos.
- La cita queda completada.
- El historial muestra solo **No asistió**.
- No se puede registrar sesión antes de la hora de inicio.

---

## 7. Comandos de verificación

```bash
php artisan test
npm run build
php artisan view:cache
php artisan route:list --path=citas
```

En el entorno local de referencia se usó:

- `QUEUE_CONNECTION=sync`
- `MAIL_MAILER=smtp`

Con `sync`, la notificación se intenta enviar inmediatamente. Un fallo de correo queda capturado y no revierte la reprogramación.

---

## 8. Archivos nuevos

Copiar completos:

- `config/escuelas.php`
- `database/seeders/EscuelaProfesionalSeeder.php`
- `database/migrations/2026_12_13_000000_actualizar_catalogo_escuelas_profesionales.php`
- `app/Enums/ResultadoSesion.php`
- `database/migrations/2026_12_13_000100_add_resultado_to_sesiones_tutoria.php`
- `app/Notifications/CitaReprogramadaNotification.php`
- `script.py`

## 9. Archivos existentes modificados

Revisar y aplicar los cambios indicados:

- `database/seeders/DatabaseSeeder.php`
- `app/Http/Controllers/Api/ReporteController.php`
- `config/tutoria.php`
- `app/Http/Controllers/Api/TutorController.php`
- `app/Models/SesionTutoria.php`
- `app/Models/Cita.php`
- `app/Http/Controllers/Api/CitaController.php`
- `routes/api.php`
- `resources/js/pages/bienestar-tutores.js`
- `resources/js/pages/citas.js`
- `resources/js/pages/tutor-sesiones.js`
- `resources/js/utils/risk.js`
- `resources/js/utils/sesiones.js`
- `resources/js/utils/validation.js`
- `resources/views/app/bienestar/tutores.blade.php`
- `resources/views/app/citas.blade.php`
- `resources/views/app/partials/citas/listado.blade.php`
- `resources/views/app/partials/tutor/historial.blade.php`
- `resources/views/app/tutor/sesiones.blade.php`
- `resources/views/layouts/guest.blade.php`
- `tests/Feature/SeederTest.php`
- `tests/Feature/TutorTest.php`
- `tests/Feature/CitaTest.php`

## 10. Orden recomendado de aplicación

1. Catálogo de escuelas.
2. Migración del catálogo y seeder.
3. Horario por defecto de tutores.
4. Migración de `resultado` en sesiones.
5. Enums y modelos de citas/sesiones.
6. Controladores de citas y tutores.
7. Rutas.
8. Componentes y vistas del frontend.
9. Generador CSV.
10. Enlace de regreso al inicio.
11. Pruebas y compilación.

---

## Notas importantes

- Los estados de cita se calculan dinámicamente; no se guardan en la base de datos.
- El tutor puede reprogramar, pero no cancelar.
- El estudiante y Bienestar mantienen la cancelación.
- La no asistencia se registra como una sesión con `resultado = no_asistio`.
- En citas psicológicas el correo de reprogramación no incluye el motivo.
- Los tutores existentes conservan sus horarios actuales.
- El horario institucional solo se aplica a tutores nuevos que no envíen horarios.
