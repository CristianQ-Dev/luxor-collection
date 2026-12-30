<?php
// router.php - Manejador de rutas para el servidor local
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

if (file_exists($file) && !is_dir($file)) {
    return false;
}

// API centralizada
if (strpos($path, '/api') === 0 || strpos($path, '/public/api') === 0) {
    include __DIR__ . '/public/api/index.php';
    return true;
}

// Raíz: información básica del servicio (el frontend corre aparte con Vite)
if ($path === '/' || $path === '/public' || $path === '/public/') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => true,
        'servicio' => 'Luxor Collection API',
        'health' => '/api/index.php?action=health',
        'frontend' => 'http://localhost:5173',
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    return true;
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['ok' => false, 'error' => 'Recurso no encontrado'], JSON_UNESCAPED_UNICODE);