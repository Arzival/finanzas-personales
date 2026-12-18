<?php

return [
    'token' => env('FINANZAS_TOKEN'),
    'currency' => env('FINANZAS_CURRENCY', 'MXN'),
    'timezone' => 'America/Mexico_City',


    // Nombre que usa la app para saludarte y para el análisis con IA.
    'owner_name' => env('FINANZAS_OWNER_NAME', ''),

    // Bolsas: presupuestos que agrupan varias categorías con un tope mensual, sin perder el detalle por categoría.
    // Los montos son un EJEMPLO: ajústalos a tu caso. "categories" son los id de la tabla categories (los del seeder);
    // la bolsa con "catch_all" recibe cualquier gasto que no caiga en otra bolsa.
    'buckets' => [
        ['key' => 'casa', 'name' => 'Casa', 'amount' => (float) env('FINANZAS_BUCKET_CASA', 8000), 'catch_all' => true, 'nota' => 'Hogar y necesidades: renta, servicios, súper, comida en casa, suscripciones, etc.'],
        ['key' => 'salidas', 'name' => 'Salidas', 'amount' => (float) env('FINANZAS_BUCKET_SALIDAS', 3000), 'categories' => [9, 19], 'nota' => 'Gustos y salidas: restaurantes, entretenimiento, compras personales.'],
        ['key' => 'deudas', 'name' => 'Deudas y ahorro', 'amount' => (float) env('FINANZAS_BUCKET_DEUDAS', 4000), 'categories' => [18], 'nota' => 'Pagos de deuda; lo que sobre puedes pasarlo a tu ahorro.'],
    ],

    // Tu propio bot de Telegram (lo creas con @BotFather): capturar movimientos, deshacer, saldo y avisos de la app.
    'telegram' => [
        'enabled' => env('FINANZAS_TELEGRAM_ENABLED', true),
        'token' => env('FINANZAS_TELEGRAM_TOKEN'),
        // Solo este chat puede usar el bot (los demás se ignoran).
        'chat_id' => env('FINANZAS_TELEGRAM_CHAT_ID'),
    ],

    // Análisis financiero opcional con la CLI de Claude Code (usa tu sesión de Claude Code, sin API keys).
    'analysis' => [
        'claude_path' => env('FINANZAS_CLAUDE_PATH', 'claude'),
        'model' => env('FINANZAS_ANALYSIS_MODEL', 'opus'),
        'timeout' => (int) env('FINANZAS_ANALYSIS_TIMEOUT', 900),
        // Cuántos análisis anteriores se pasan como memoria.
        'history' => 6,
        // true: el POST lanza un proceso aparte; false: corre en la misma petición (pruebas).
        'background' => env('FINANZAS_ANALYSIS_BACKGROUND', true),
        // Dirección del front, para poner el link en los avisos de Telegram.
        'front_url' => env('FINANZAS_FRONT_URL', 'http://localhost:5174'),
    ],
];
