<?php

return [
    'login' => [
        'max_intentos' => (int) env('SECURITY_LOGIN_MAX_INTENTOS', 5),
        'bloqueo_minutos' => (int) env('SECURITY_LOGIN_BLOQUEO_MINUTOS', 15),
        'rate_por_minuto' => (int) env('SECURITY_LOGIN_RATE_POR_MINUTO', 10),
        'rate_por_ip' => (int) env('SECURITY_LOGIN_RATE_POR_IP', 30),
    ],

    'otp' => [
        'max_intentos' => (int) env('SECURITY_OTP_MAX_INTENTOS', 5),
        'bloqueo_minutos' => (int) env('SECURITY_OTP_BLOQUEO_MINUTOS', 15),
        'rate_por_minuto' => (int) env('SECURITY_OTP_RATE_POR_MINUTO', 10),
        'rate_por_ip' => (int) env('SECURITY_OTP_RATE_POR_IP', 30),
    ],

    'activacion' => [
        'rate_por_minuto' => (int) env('SECURITY_ACTIVACION_RATE_POR_MINUTO', 5),
        'rate_por_ip' => (int) env('SECURITY_ACTIVACION_RATE_POR_IP', 20),
    ],

    'redaccion' => [
        'mascara' => '[REDACTADO]',
        'claves' => [
            'password',
            'password_confirmation',
            'current_password',
            'token',
            'token_temporal',
            'access_token',
            'refresh_token',
            'authorization',
            'cookie',
            'secret',
            'api_key',
            'activation_token',
            'remember_token',
            'codigo_otp',
            'otp',
            'otp_codigo',
        ],
        'claves_email' => ['email', 'correo', 'correo_electronico'],
    ],
];
