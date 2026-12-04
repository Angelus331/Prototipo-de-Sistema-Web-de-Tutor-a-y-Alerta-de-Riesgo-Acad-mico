<?php
/**
 * Pruebas de integración: Gestión de Citas <-> Tutores / Estudiantes / Persistencia / Notificaciones.
 * Reloj fijo: miércoles 2026-11-18 08:00 (hora de Lima), para que los resultados no dependan de la fecha real.
 * Ejecutar:  php PruebasIntegracion.php
 */
require_once __DIR__ . '/CitaController.php';
require_once __DIR__ . '/RiesgoService.php';

function servicio(string $ahora = '2026-11-18 08:00'): CitaService
{
    $_SESSION = []; // sesión limpia: cita semilla #1 (David Mamani, Dr. Carlos Pérez, Académico, 2026-11-19, 09:00-10:00)
    return new CitaService(
        new TutorService(), new EstudianteService(), new SesionCitaRepository(), new NotificacionService(),
        fn() => new DateTimeImmutable($ahora, new DateTimeZone('America/Lima'))
    );
}
function ctrl(CitaService $s, int $estudianteId): CitaController { return new CitaController($s, $estudianteId); }
function datos(array $extra = []): array
{
    return array_merge(['accion' => 'agendar', 'tipo' => 'Académico', 'tutor_id' => 1, 'fecha' => '2026-11-20', 'hora_inicio' => '09:00', 'hora_fin' => '10:00'], $extra);
}
function msg(array $r): string { return $r['ok'] ? $r['mensaje'] : implode(' | ', $r['errores']); }

$total = 0; $pasaron = 0;
function verificar(string $nombre, bool $cumple, string $detalle): void
{
    global $total, $pasaron;
    $total++; $pasaron += $cumple ? 1 : 0;
    printf("[%s] %s\n      -> %s\n", $cumple ? 'CORRECTO' : 'INCORRECTO', $nombre, $detalle);
}
function rechazada(array $r, string $fragmento): bool { return !$r['ok'] && str_contains(msg($r), $fragmento); }

echo "=== PRUEBAS DE INTEGRACION: GESTION DE CITAS ===\n\n";

// P1
$s = servicio(); $c = ctrl($s, 1);
$r = $c->manejar(datos());
$correos = $_SESSION['notificaciones'] ?? [];
verificar('P1 Datos correctos (David Mamani, Académico, Dr. Carlos Pérez, vie 2026-11-20 09:00-10:00)',
    $r['ok'] && count($s->consultarCitas()) === 2 && count($correos) === 2 && $s->consultarCita(1, 2)['tipo'] === 'Académico',
    msg($r) . ' | correos a: ' . implode(', ', array_column($correos, 'para')));

// P2
$s = servicio(); $r = ctrl($s, 1)->manejar(datos(['hora_inicio' => '14:00', 'hora_fin' => '15:00']));
verificar('P2 Fuera del horario del tutor (atiende 08:00-13:00; pide 14:00-15:00)',
    rechazada($r, 'fuera del horario') && count($s->consultarCitas()) === 1, msg($r));

// P3
$s = servicio(); ctrl($s, 1)->manejar(datos());
$r = ctrl($s, 2)->manejar(datos(['hora_inicio' => '09:30', 'hora_fin' => '10:30']));
verificar('P3 Cruce con cita del tutor (Rosa Condori pide 09:30-10:30)',
    rechazada($r, 'El tutor ya tiene') && count($s->consultarCitas()) === 2, msg($r));

// P4
$s = servicio(); $r = ctrl($s, 3)->manejar(datos(['tutor_id' => 3, 'fecha' => '2026-11-24']));
verificar('P4 Estudiante sin matrícula vigente (Pedro Huanca)',
    rechazada($r, 'no tiene matrícula') && count($s->consultarCitas()) === 1, msg($r));

// P5
$s = servicio(); $c = ctrl($s, 1);
$r = $c->manejar(['accion' => 'reprogramar', 'id' => 1, 'fecha' => '2026-11-23', 'hora_inicio' => '11:00', 'hora_fin' => '12:00']);
verificar('P5 Reprogramar cita #1 a lun 2026-11-23 11:00-12:00',
    $r['ok'] && $s->consultarCita(1, 1)['estado'] === 'Reprogramada', msg($r) . ' | estado: ' . $s->consultarCita(1, 1)['estado']);

// P6
$s = servicio(); $c = ctrl($s, 1);
$r = $c->manejar(['accion' => 'cancelar', 'id' => 1]);
$r2 = $c->manejar(['accion' => 'reprogramar', 'id' => 1, 'fecha' => '2026-11-23', 'hora_inicio' => '11:00', 'hora_fin' => '12:00']);
verificar('P6 Cancelar cita #1 conserva el registro y bloquea reprogramarla',
    $r['ok'] && $s->consultarCita(1, 1)['estado'] === 'Cancelada' && rechazada($r2, 'cancelada'),
    'estado: ' . $s->consultarCita(1, 1)['estado'] . ' | ' . msg($r2));

// P7
$s = servicio(); $c = ctrl($s, 1);
$c->manejar(['accion' => 'cancelar', 'id' => 1]);
$r = $c->manejar(datos(['fecha' => '2026-11-19']));   // el mismo horario que ocupaba la cita cancelada
verificar('P7 Un horario cancelado queda libre (se vuelve a agendar jue 2026-11-19 09:00-10:00)', $r['ok'], msg($r));

// P8
$s = servicio(); $c = ctrl($s, 1);
$c->manejar(datos());
$libres = $c->horariosDisponibles(1, '2026-11-20');
$lista = implode(', ', array_map(fn($h) => "{$h['inicio']}-{$h['fin']}", $libres));
verificar('P8 Horarios disponibles del Dr. Carlos Pérez el vie 2026-11-20 (08:00-13:00, ocupado 09:00-10:00)',
    count($libres) === 4 && !str_contains($lista, '09:00-10:00'), $lista);

// P9
$s = servicio(); $c1 = ctrl($s, 1); $c2 = ctrl($s, 2);
$c2->manejar(datos(['tipo' => 'Psicológico', 'tutor_id' => 2, 'hora_inicio' => '14:00', 'hora_fin' => '15:00']));
verificar('P9 El perfil de cada estudiante lista solo sus citas',
    count($c1->listar()) === 1 && count($c2->listar()) === 1 && $c1->listar()[0]['estudiante_id'] === 1,
    'David: ' . count($c1->listar()) . ' cita(s) | Rosa: ' . count($c2->listar()) . ' cita(s)');

// P10 permisos (fallo 3)
$s = servicio(); $c2 = ctrl($s, 2);
$rc = $c2->manejar(['accion' => 'cancelar', 'id' => 1]);
$rr = $c2->manejar(['accion' => 'reprogramar', 'id' => 1, 'fecha' => '2026-11-23', 'hora_inicio' => '11:00', 'hora_fin' => '12:00']);
$cita1 = $s->consultarCita(1, 1);
verificar('P10 Rosa no puede cancelar ni reprogramar la cita #1 de David',
    rechazada($rc, 'No tiene permiso') && rechazada($rr, 'No tiene permiso') && $cita1['estado'] === 'Confirmada' && $cita1['fecha'] === '2026-11-19',
    msg($rc) . ' | estado de la cita #1: ' . $cita1['estado']);

// P11 tipo de acompañamiento (fallo 1)
$s = servicio(); $c = ctrl($s, 1);
$ra = $c->manejar(datos(['tipo' => 'Psicológico']));        // tutor 1 es Académico
$rb = $c->manejar(datos(['tipo' => '']));                    // sin tipo
$rc = $c->manejar(datos(['tipo' => 'Psicológico', 'tutor_id' => 2, 'hora_inicio' => '14:00', 'hora_fin' => '15:00']));
verificar('P11 El tipo de acompañamiento debe elegirse y coincidir con el tutor',
    rechazada($ra, 'no ofrece acompañamiento psicológico') && rechazada($rb, 'Seleccione el tipo') && $rc['ok'],
    msg($ra) . ' | ' . msg($rb) . ' | Psicológico con Dra. Gómez: ' . msg($rc));

// P12 formato (fallo 4)
$s = servicio(); $c = ctrl($s, 1);
$ra = $c->manejar(datos(['hora_inicio' => '9:00']));
$rb = $c->manejar(datos(['fecha' => '20/11/2026']));
$rc = $c->manejar(datos(['fecha' => '2026-02-30']));
verificar('P12 Formato inválido de hora y de fecha',
    rechazada($ra, 'formato HH:MM') && rechazada($rb, 'formato válido') && rechazada($rc, 'formato válido') && count($s->consultarCitas()) === 1,
    msg($ra) . ' | ' . msg($rb) . ' | ' . msg($rc));

// P13 hora pasada hoy (fallo 5): hoy es mié 2026-11-18, son las 10:00
$s = servicio('2026-11-18 10:00'); $c = ctrl($s, 1);
$ra = $c->manejar(datos(['fecha' => '2026-11-18', 'hora_inicio' => '09:00', 'hora_fin' => '10:00']));
$rb = $c->manejar(datos(['fecha' => '2026-11-18', 'hora_inicio' => '11:00', 'hora_fin' => '12:00']));
$libres = $c->horariosDisponibles(1, '2026-11-18');
verificar('P13 Hoy a las 10:00: se rechaza 09:00 y se acepta 11:00; los horarios ofrecidos no incluyen horas pasadas',
    rechazada($ra, 'ya pasó') && $rb['ok'] && count($libres) === 1 && $libres[0]['inicio'] === '12:00',
    msg($ra) . ' | 11:00: ' . msg($rb) . ' | libres: ' . implode(', ', array_map(fn($h) => $h['inicio'] . '-' . $h['fin'], $libres)));

// P14 duración (fallo 6)
$s = servicio(); $c = ctrl($s, 1);
$ra = $c->manejar(datos(['hora_inicio' => '08:00', 'hora_fin' => '11:30']));   // 210 min
$rb = $c->manejar(datos(['hora_inicio' => '08:00', 'hora_fin' => '08:15']));   // 15 min
$rc = $c->manejar(datos(['hora_inicio' => '08:00', 'hora_fin' => '09:30']));   // 90 min
verificar('P14 Duración permitida: 30 a 90 minutos',
    rechazada($ra, 'entre 30 y 90') && rechazada($rb, 'entre 30 y 90') && $rc['ok'],
    '210 min: ' . msg($ra) . ' | 15 min: ' . msg($rb) . ' | 90 min: ' . msg($rc));

// P15 días de atención (fallo 7)
$s = servicio(); $c = ctrl($s, 1);
$ra = $c->manejar(datos(['fecha' => '2026-11-21']));                                  // sábado
$rb = $c->manejar(datos(['tutor_id' => 3, 'fecha' => '2026-11-20', 'hora_inicio' => '10:00', 'hora_fin' => '11:00'])); // Luis Quispe: mar y jue
verificar('P15 Días de atención del tutor',
    rechazada($ra, 'no atiende los sábado') && rechazada($rb, 'no atiende los viernes'),
    msg($ra) . ' | ' . msg($rb));

// P16 perfil / inicio de sesión (fallo 2)
$e = new EstudianteService();
verificar('P16 Identificación del estudiante por correo y código',
    $e->autenticar('david.mamani@est.unap.edu.pe', '210001') === 1 && $e->autenticar('david.mamani@est.unap.edu.pe', 'xxxx') === null && $e->autenticar('nadie@est.unap.edu.pe', '210001') === null,
    'correo y código correctos -> id 1 | código errado -> sin acceso | correo inexistente -> sin acceso');

// P17 privacidad de los correos
$s = servicio(); ctrl($s, 1)->manejar(datos());
$n = new NotificacionService();
$deDavid = $n->ultimas(5, 'david.mamani@est.unap.edu.pe'); $deRosa = $n->ultimas(5, 'rosa.condori@est.unap.edu.pe');
verificar('P17 Cada estudiante ve solo sus propios correos',
    count($deDavid) === 1 && count($deRosa) === 0, 'David: ' . count($deDavid) . ' correo(s) | Rosa: ' . count($deRosa) . ' correo(s)');

// P18 aviso al tutor
$s = servicio(); ctrl($s, 1)->manejar(datos());
$alTutor = (new NotificacionService())->ultimas(5, 'carlos.perez@unap.edu.pe');
verificar('P18 El tutor recibe el aviso de la cita nueva',
    count($alTutor) === 1 && str_contains($alTutor[0]['mensaje'], 'David Mamani') && str_contains($alTutor[0]['mensaje'], '2026-11-20 de 09:00 a 10:00'),
    $alTutor[0]['mensaje'] ?? 'sin correo');

// P19 Citas <-> Seguimiento: marcar como atendida (hoy es vie 2026-11-20; la cita #1 fue el 19)
$s = servicio('2026-11-20 08:00'); $c = ctrl($s, 1);
$c->manejar(datos(['fecha' => '2026-11-23']));            // cita #2, futura
$ajeno = $s->marcarAtendida(2, 1);
$futura = $s->marcarAtendida(1, 2);
$ok = $s->marcarAtendida(1, 1);
$cancelar = $c->manejar(['accion' => 'cancelar', 'id' => 1]);
verificar('P19 Solo el tutor de la cita, y ya realizada, la marca Atendida; luego no se cancela',
    rechazada($ajeno, 'otro tutor') && rechazada($futura, 'todavía no') && $ok['ok']
    && $s->consultarCita(1, 1)['estado'] === 'Atendida' && rechazada($cancelar, 'ya atendida'),
    msg($ajeno) . ' | ' . msg($futura) . ' | ' . msg($ok) . ' | ' . msg($cancelar));

// P20 Carga masiva -> Riesgo
$_SESSION = [];
$riesgo = new RiesgoService();
$riesgo->registrar([
    ['codigo' => '2021015', 'nota' => 14.5, 'asistencia' => 90],
    ['codigo' => '2021089', 'nota' => 12, 'asistencia' => 80],
    ['codigo' => '2021204', 'nota' => 10.5, 'asistencia' => 75],
]);
$niveles = array_map(fn($cod) => $riesgo->etiqueta($cod), ['2021015', '2021089', '2021204', '2021305']);
verificar('P20 Nivel de riesgo a partir de la carga académica',
    $niveles === ['Bajo', 'Medio', 'Alto', 'Sin dato'], implode(', ', $niveles));

echo "\nRESULTADO: $pasaron de $total pruebas correctas\n";
exit($pasaron === $total ? 0 : 1);
