<?php
date_default_timezone_set('America/Lima');
session_start();
require_once __DIR__ . '/TutorService.php';
require_once __DIR__ . '/EstudianteService.php';
require_once __DIR__ . '/CitaRepository.php';
require_once __DIR__ . '/NotificacionService.php';
require_once __DIR__ . '/CitaService.php';
require_once __DIR__ . '/CitaController.php';
require_once __DIR__ . '/RiesgoService.php';
require_once __DIR__ . '/menu.php';

$tutorService = new TutorService();
$estudianteService = new EstudianteService();
$notificaciones = new NotificacionService();

$errores = [];
$success = '';
$accionPost = $_POST['accion'] ?? 'agendar';
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';

// --- Identificación del estudiante (perfil) ---
if ($esPost && $accionPost === 'login') {
    $idLogin = $estudianteService->autenticar((string) ($_POST['correo'] ?? ''), (string) ($_POST['codigo'] ?? ''));
    if ($idLogin !== null) {
        session_regenerate_id(true);
        $_SESSION['estudiante_id'] = $idLogin;
        header('Location: index.php');
        exit;
    }
    $errores[] = 'Correo o código de estudiante incorrectos.';
}
if ($esPost && $accionPost === 'logout') {
    unset($_SESSION['estudiante_id']);
    session_regenerate_id(true);
    header('Location: index.php');
    exit;
}

$estudianteId = $_SESSION['estudiante_id'] ?? null;
$logueado = $estudianteId !== null;
$tutores = $tutorService->listarTutores();
$citas = [];
$horarios = null;
$consTutor = (int) ($_GET['ver_tutor'] ?? 0);
$consFecha = (string) ($_GET['ver_fecha'] ?? '');

if ($logueado) {
    $controller = new CitaController(
        new CitaService($tutorService, $estudianteService, new SesionCitaRepository(), $notificaciones),
        $estudianteId
    );
    if ($esPost && $accionPost !== 'login' && $accionPost !== 'logout') {
        $res = $controller->manejar($_POST);
        if ($res['ok']) {
            $success = $res['mensaje'];
        } else {
            $errores = $res['errores'];
        }
    }
    if ($consTutor && $consFecha !== '') {
        $horarios = $controller->horariosDisponibles($consTutor, $consFecha);
    }
    $citas = $controller->listar();
}

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}
// Solo conserva los valores en el formulario de agendar si hubo error
$conservar = $esPost && $accionPost === 'agendar' && !empty($errores);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Gestión y Agendamiento de Citas - UNAP</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>

<body class="bg-slate-50 p-6">
    <div class="max-w-4xl mx-auto space-y-6">

        <?= menuSistema('citas', '../') ?>

        <?php if (!$logueado): ?>
            <!-- ===== Inicio de sesión del estudiante ===== -->
            <div class="max-w-md mx-auto bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl font-bold text-slate-800 mb-4">Ingreso del estudiante</h2>
                <?php if (!empty($errores)): ?>
                    <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm">
                        <?php foreach ($errores as $error): ?><div><?= e($error) ?></div><?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="accion" value="login">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Correo institucional:</label>
                        <input type="email" name="correo" class="w-full p-2 border border-slate-300 rounded-lg" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Código de estudiante:</label>
                        <input type="password" name="codigo" class="w-full p-2 border border-slate-300 rounded-lg" required>
                    </div>
                    <button type="submit" class="w-full bg-blue-600 text-white p-2 rounded-lg font-medium hover:bg-blue-700 transition">Ingresar</button>
                </form>
            </div>
        <?php else: ?>

            <div class="flex items-center justify-between bg-white px-6 py-3 rounded-xl shadow-md">
                <span class="text-sm text-slate-700">Estudiante: <strong><?= e($estudianteService->obtenerNombre($estudianteId)) ?></strong></span>
                <form method="POST">
                    <input type="hidden" name="accion" value="logout">
                    <button type="submit" class="text-sm text-red-600 hover:underline">Cerrar sesión</button>
                </form>
            </div>

            <?php $nivelRiesgo = (new RiesgoService())->obtenerNivelRiesgo($estudianteService->obtenerCodigo($estudianteId)); ?>
            <?php if ($nivelRiesgo === 'amarillo' || $nivelRiesgo === 'naranja'): ?>
                <div class="p-3 bg-amber-100 text-amber-800 rounded-lg text-sm">
                    Su riesgo académico es <strong><?= e(RiesgoService::ETIQUETAS[$nivelRiesgo]) ?></strong>.
                    Le recomendamos agendar una tutoría.
                </div>
            <?php endif; ?>

            <div class="bg-white p-6 rounded-xl shadow-md">
                <h2 class="text-xl font-bold text-slate-800 mb-4">Agendamiento de Citas y Tutoría</h2>

                <?php if (!empty($success)): ?>
                    <div class="mb-4 p-3 bg-green-100 text-green-700 rounded-lg text-sm"><?= e($success) ?></div>
                <?php endif; ?>

                <?php if (!empty($errores)): ?>
                    <div class="mb-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm">
                        <ul class="list-disc pl-4">
                            <?php foreach ($errores as $error): ?>
                                <li><?= e($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="accion" value="agendar">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Tipo de acompañamiento:</label>
                            <select name="tipo" id="tipo" class="w-full p-2 border border-slate-300 rounded-lg bg-white">
                                <option value="">-- Seleccione el tipo --</option>
                                <?php foreach (TutorService::TIPOS as $tipo): ?>
                                    <option value="<?= e($tipo) ?>" <?= ($conservar && ($_POST['tipo'] ?? '') === $tipo) ? 'selected' : '' ?>><?= e($tipo) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Seleccionar Tutor / Bienestar:</label>
                            <select name="tutor_id" id="tutor" class="w-full p-2 border border-slate-300 rounded-lg bg-white">
                                <option value="">-- Seleccione un profesional --</option>
                                <?php foreach ($tutores as $id => $t): ?>
                                    <option value="<?= $id ?>" data-tipo="<?= e($t['tipo']) ?>" <?= ($conservar && ($_POST['tutor_id'] ?? '') == $id) ? 'selected' : '' ?>>
                                        <?= e($t['nombre']) ?> (<?= e($t['tipo']) ?> · <?= e($t['inicio']) ?> - <?= e($t['fin']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Fecha:</label>
                            <input type="date" name="fecha" value="<?= $conservar ? e($_POST['fecha'] ?? '') : '' ?>"
                                class="w-full p-2 border border-slate-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Hora Inicio:</label>
                            <input type="time" name="hora_inicio"
                                value="<?= $conservar ? e($_POST['hora_inicio'] ?? '') : '' ?>"
                                class="w-full p-2 border border-slate-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Hora Fin:</label>
                            <input type="time" name="hora_fin" value="<?= $conservar ? e($_POST['hora_fin'] ?? '') : '' ?>"
                                class="w-full p-2 border border-slate-300 rounded-lg">
                        </div>
                    </div>
                    <p class="text-xs text-slate-500">Duración de cada cita: entre <?= CitaService::DURACION_MIN ?> y <?= CitaService::DURACION_MAX ?> minutos.</p>

                    <button type="submit"
                        class="w-full bg-blue-600 text-white p-2 rounded-lg font-medium hover:bg-blue-700 transition">
                        Agendar Cita con Tutor
                    </button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-xl shadow-md">
                <h3 class="text-lg font-bold text-slate-800 mb-3">Horarios disponibles</h3>
                <form method="GET" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-3">
                    <select name="ver_tutor" class="p-2 border border-slate-300 rounded-lg bg-white">
                        <?php foreach ($tutores as $id => $t): ?>
                            <option value="<?= $id ?>" <?= $consTutor === $id ? 'selected' : '' ?>><?= e($t['nombre']) ?> (<?= e($t['tipo']) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="date" name="ver_fecha" value="<?= e($consFecha) ?>" class="p-2 border border-slate-300 rounded-lg">
                    <button type="submit" class="bg-slate-700 text-white p-2 rounded-lg font-medium">Ver horarios</button>
                </form>
                <?php if ($horarios !== null): ?>
                    <?php if (empty($horarios)): ?>
                        <p class="text-sm text-slate-500">No hay horarios libres para ese tutor y fecha (revise también sus días de atención).</p>
                    <?php else: ?>
                        <div class="flex flex-wrap gap-2">
                            <?php foreach ($horarios as $h): ?>
                                <span class="px-3 py-1 bg-green-50 text-green-700 rounded-md text-sm"><?= e($h['inicio']) ?> - <?= e($h['fin']) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <div id="calendario-citas" class="bg-white p-6 rounded-xl shadow-md">
                <h3 class="text-lg font-bold text-slate-800 mb-3">Mis citas registradas</h3>

                <?php if (empty($citas)): ?>
                    <p class="text-slate-500 text-sm">No tiene citas registradas todavía.</p>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-slate-600">
                            <thead class="bg-slate-100 text-slate-700 uppercase text-xs">
                                <tr>
                                    <th class="p-3">ID</th>
                                    <th class="p-3">Estudiante</th>
                                    <th class="p-3">Tutor Asignado</th>
                                    <th class="p-3">Tipo</th>
                                    <th class="p-3">Fecha y Hora</th>
                                    <th class="p-3">Estado</th>
                                    <th class="p-3 text-center">Acciones</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200">
                                <?php foreach ($citas as $c): ?>
                                    <tr>
                                        <td class="p-3 font-semibold">#<?= e($c['id']) ?></td>
                                        <td class="p-3"><?= e($c['estudiante']) ?></td>
                                        <td class="p-3"><?= e($c['tutor']) ?></td>
                                        <td class="p-3"><?= e($c['tipo']) ?></td>
                                        <td class="p-3"><?= e($c['fecha']) ?> (<?= e($c['hora_inicio']) ?> -
                                            <?= e($c['hora_fin']) ?>)</td>
                                        <td class="p-3"><span class="<?= $c['estado'] === 'Cancelada' ? 'text-red-600' : ($c['estado'] === 'Atendida' ? 'text-blue-600' : 'text-green-600') ?> font-medium"><?= e($c['estado']) ?></span></td>
                                        <td class="p-3">
                                            <?php if (!in_array($c['estado'], ['Cancelada', 'Atendida'], true)): ?>
                                                <div class="flex flex-col items-center gap-2">
                                                    <form method="POST"
                                                        onsubmit="return confirm('¿Estás seguro de cancelar esta cita?');">
                                                        <input type="hidden" name="accion" value="cancelar">
                                                        <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                                                        <button type="submit"
                                                            class="bg-red-50 text-red-600 hover:bg-red-100 px-3 py-1 rounded-md text-xs font-medium transition">
                                                            Cancelar
                                                        </button>
                                                    </form>
                                                    <details class="text-xs">
                                                        <summary class="cursor-pointer text-blue-600 text-center">Reprogramar</summary>
                                                        <form method="POST" class="mt-2 space-y-1">
                                                            <input type="hidden" name="accion" value="reprogramar">
                                                            <input type="hidden" name="id" value="<?= e($c['id']) ?>">
                                                            <input type="date" name="fecha" value="<?= e($c['fecha']) ?>"
                                                                class="w-full p-1 border border-slate-300 rounded">
                                                            <input type="time" name="hora_inicio" value="<?= e($c['hora_inicio']) ?>"
                                                                class="w-full p-1 border border-slate-300 rounded">
                                                            <input type="time" name="hora_fin" value="<?= e($c['hora_fin']) ?>"
                                                                class="w-full p-1 border border-slate-300 rounded">
                                                            <button type="submit"
                                                                class="w-full bg-blue-50 text-blue-600 hover:bg-blue-100 px-2 py-1 rounded font-medium">Guardar</button>
                                                        </form>
                                                    </details>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-slate-400 text-xs">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php $correos = $notificaciones->ultimas(5, $estudianteService->obtenerCorreo($estudianteId)); ?>
            <?php if (!empty($correos)): ?>
                <div class="bg-white p-6 rounded-xl shadow-md">
                    <h3 class="text-lg font-bold text-slate-800 mb-3">Correos enviados (simulado)</h3>
                    <ul class="text-sm text-slate-600 space-y-1">
                        <?php foreach ($correos as $m): ?>
                            <li><?= e($m['fecha']) ?> — a <?= e($m['para']) ?>: <?= e($m['mensaje']) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <script>
                // Muestra solo los tutores del tipo de acompañamiento elegido
                const tipo = document.getElementById('tipo');
                const tutor = document.getElementById('tutor');
                function filtrarTutores() {
                    for (const o of tutor.options) {
                        if (!o.value) continue;
                        o.hidden = tipo.value !== '' && o.dataset.tipo !== tipo.value;
                    }
                    if (tutor.selectedOptions[0] && tutor.selectedOptions[0].hidden) tutor.value = '';
                }
                tipo.addEventListener('change', filtrarTutores);
                filtrarTutores();
            </script>
        <?php endif; ?>

    </div>
</body>

</html>
