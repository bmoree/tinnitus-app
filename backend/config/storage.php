<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Storage Disk
    |--------------------------------------------------------------------------
    |
    | The default disk to use for file uploads. Defaults to 'do-spaces' which
    | maps to DigitalOcean Spaces (or MinIO in local dev).
    |
    */

    'disk' => env('STORAGE_DISK', 'do-spaces'),

    /*
    |--------------------------------------------------------------------------
    | Maximum Upload Size
    |--------------------------------------------------------------------------
    |
    | The maximum file upload size in megabytes. Configurable via env so each
    | product deployment can tune limits without code changes.
    |
    */

    'max_upload_size_mb' => (int) env('MAX_UPLOAD_SIZE_MB', 50),

    /*
    |--------------------------------------------------------------------------
    | Signed URL Expiry
    |--------------------------------------------------------------------------
    |
    | How long (in minutes) a signed download URL remains valid.
    |
    */

    'signed_url_expiry_minutes' => (int) env('SIGNED_URL_EXPIRY_MINUTES', 60),

    /*
    |--------------------------------------------------------------------------
    | Allowed MIME Types
    |--------------------------------------------------------------------------
    |
    | Whitelist of MIME types accepted by the upload API. Requests with a MIME
    | type not in this list are rejected with a 422 validation error.
    | SVG is excluded due to XSS risk (SVG files can contain executable JavaScript).
    |
    */

    'allowed_mimes' => [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
        'text/csv',
    ],

];
