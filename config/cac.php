<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Stockage des évidences
    |--------------------------------------------------------------------------
    */
    'evidences' => [
        'disk' => env('EVIDENCE_DISK', 'evidences'),

        // Taille max en Mo
        'max_size_mb' => (int) env('EVIDENCE_MAX_SIZE_MB', 50),

        // Extensions autorisées (sans le point)
        'allowed_extensions' => explode(',', env(
            'EVIDENCE_ALLOWED_EXTENSIONS',
            'pdf,docx,doc,xlsx,xls,png,jpg,jpeg,zip,csv,txt'
        )),

        // MIME types autorisés (validation côté serveur, plus stricte que l'extension)
        'allowed_mimes' => [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'image/png',
            'image/jpeg',
            'application/zip',
            'text/csv',
            'text/plain',
        ],
    ],
];