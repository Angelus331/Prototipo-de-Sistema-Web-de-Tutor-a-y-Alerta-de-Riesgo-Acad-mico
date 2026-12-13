<?php

return [
    'email_domain' => env('INSTITUTION_EMAIL_DOMAIN', 'unap.edu.pe'),
    'nota_umbral_aprobacion' => 11.0,
    'nota_umbral_riesgo' => 11.0,
    'nota_umbral_critico' => 8.0,
    'asistencia_umbral_riesgo' => 85.0,
    'asistencia_umbral_critico' => 70.0,
    'crear_cuenta_solo_riesgo_medio_alto' => true,
    'otp_expiracion_minutos' => 10,
    'otp_max_intentos' => 5,
    'activacion_expiracion_horas' => 24,

    /*
    | Horario que recibe un tutor nuevo cuando no se envía uno explícito.
    | Días: 1 = lunes … 6 = sábado. Se puede editar en este archivo o
    | sobrescribir desde el formulario de creación.
    */
    'horario_tutor_por_defecto' => [
        'dias' => [1, 2, 3, 4, 5],
        'bloques' => [
            ['hora_inicio' => '08:30', 'hora_fin' => '12:00'],
            ['hora_inicio' => '14:00', 'hora_fin' => '17:00'],
        ],
    ],
];
