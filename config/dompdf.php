<?php

$documentRoot = $_SERVER['DOCUMENT_ROOT'] ?? null;
$defaultPublicPath = $documentRoot && is_dir($documentRoot)
    ? $documentRoot
    : (is_dir(base_path('public')) ? base_path('public') : dirname(base_path()) . '/public_html');

return [
    // Set DOMPDF_PUBLIC_PATH explicitly when config is cached on the hosting server.
    'public_path' => env('DOMPDF_PUBLIC_PATH', $defaultPublicPath),
];
