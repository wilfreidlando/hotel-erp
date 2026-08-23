<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | `s3` points at MinIO in dev (see AWS_ENDPOINT in .env). The S3 API is
    | used by:
    |   - Module 39 (Documents)        → hotel-erp-documents bucket
    |   - guest document uploads       → hotel-erp-images  bucket
    |
    */

    'default' => env('FILESYSTEM_DISK', 's3'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    */

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => env('APP_URL').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => false,
            'report' => false,
        ],

        's3_documents' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'bucket' => env('AWS_BUCKET_DOCUMENTS', 'hotel-erp-documents'),
            // Chantier 6 (23 août 2026) — `endpoint` (nom Docker
            // interne, ex. `hotel-erp-local-minio:9000`) sert Laravel
            // pour parler à MinIO ; `url` sert à construire l'URL
            // rendue au navigateur, qui doit rester joignable depuis
            // l'hôte. Sans ce `url` distinct (déjà posé sur le disque
            // générique `s3` ci-dessus, jamais recopié ici), toute URL
            // de document retournée par l'API pointait vers un nom
            // DNS que le navigateur ne peut jamais résoudre — jamais
            // détecté faute d'avoir jamais réellement ouvert un
            // document déposé.
            'url' => env('AWS_URL_DOCUMENTS', env('AWS_URL')),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => true,
            'report' => true,
        ],

        's3_images' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
            'bucket' => env('AWS_BUCKET_IMAGES', 'hotel-erp-images'),
            // Chantier 6 — même correctif que s3_documents ci-dessus.
            'url' => env('AWS_URL_IMAGES', env('AWS_URL')),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
            'throw' => true,
            'report' => true,
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
