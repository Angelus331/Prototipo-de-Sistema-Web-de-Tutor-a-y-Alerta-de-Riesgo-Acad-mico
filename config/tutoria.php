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
];
