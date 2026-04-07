<?php

return [
    'base_url' => env('JASPER_BASE_URL', 'http://localhost:8080'),
    'timeout' => (int) env('JASPER_TIMEOUT', 30),
    'retry_times' => (int) env('JASPER_RETRY_TIMES', 0),
    'retry_sleep_ms' => (int) env('JASPER_RETRY_SLEEP_MS', 0),

    'auth' => [
        'type' => env('JASPER_AUTH_TYPE', 'none'), // none|basic|bearer
        'username' => env('JASPER_USERNAME'),
        'password' => env('JASPER_PASSWORD'),
        'token' => env('JASPER_TOKEN'),
    ],

    'endpoints' => [
        'upload_template' => env('JASPER_ENDPOINT_UPLOAD_TEMPLATE', '/api/v1/templates'),
        'generate_async' => env('JASPER_ENDPOINT_GENERATE_ASYNC', '/api/v1/reports/jobs'),
        'generate_status' => env('JASPER_ENDPOINT_GENERATE_STATUS', '/api/v1/reports/jobs/{job_id}'),
        'download_report' => env('JASPER_ENDPOINT_DOWNLOAD_REPORT', '/api/v1/reports/jobs/{job_id}/download'),
        'datasources' => env('JASPER_ENDPOINT_DATASOURCES', '/api/v1/datasources'),
    ],
];

