<?php

return [
    // Koneksi ke ML service (FastAPI). Token harus sama dengan ML_API_TOKEN di ml-service/.env
    'ml' => [
        'url' => env('ML_URL', 'http://127.0.0.1:8001'),
        'token' => env('ML_API_TOKEN', 'setia-demo-token'),
        'timeout' => (int) env('ML_TIMEOUT', 15),
    ],

    /*
    | Mode tanggal (CLAUDE.md §6):
    |   dataset  -> "hari ini" = 1 hari setelah invoice terakhir (dataset berakhir 9 Des 2011).
    |               Invoice baru dari web diberi tanggal = invoice terakhir, sehingga tanggal acuan tidak bergeser.
    |               Pasangkan dengan ML_REFERENCE_DATE_MODE=max_data
    |   realtime -> "hari ini" = jam server. Pasangkan dengan ML_REFERENCE_DATE_MODE=now
    */
    'date_mode' => env('SETIA_DATE_MODE', 'dataset'),

    'currency' => env('SETIA_CURRENCY', '£'),

    'schedule' => [
        'timezone' => env('SETIA_SCHEDULE_TZ', 'Asia/Makassar'),
        'score_all_at' => env('SETIA_SCORE_AT', '01:00'),
    ],

    'log_retention_days' => (int) env('SETIA_LOG_RETENTION_DAYS', 180),

    // Pelanggan contoh untuk demo (Kasus B: loyal tetapi KRITIS). Sesuaikan dengan hasil notebook.
    'demo_customer_id' => (int) env('SETIA_DEMO_CUSTOMER', 14590),
];
