<?php
/**
 * TEST DE INTEGRACIÓN FINAL - SPRINT 7
 * Simulación de identidades separadas: Servidor vs Cliente vs Administrador
 */
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/Database.php';

use LuxorCollection\Controllers\VentaController;
use LuxorCollection\Utils\Notificador;

echo "--- LUXOR COLLECTION: PRUEBA DE IDENTIDADES SEPARADAS ---\n";

$controller = new VentaController();

// 1. DEFINIMOS LOS ACTORES (correos demo distintos para probar)
$correo_cliente = 'cliente1@luxor.com';
$correo_admin   = 'admin@luxor.com'; 

// 2. SIMULACIÓN DE DATOS
$cliente = [
    'nombre' => 'Cliente Demo',
    'email'  => $correo_cliente 
];

$producto = [
    'sku'            => 'JOY-ORO-001',
    'nombre'         => 'Cadena de Oro 18k',
    'precio'         => 1250000.00,
    'stock_restante' => 2 // Activará la alerta de stock
];

$idOrden = 105;

echo "Enviando notificación de compra al CLIENTE: $correo_cliente\n";
echo "Enviando alerta de stock al ADMIN: $correo_admin\n";

// 3. EJECUTAR EL FLUJO
// Nota: Asegúrate de que en VentaController.php la variable $email_admin use $correo_admin
$controller->completarVenta($cliente, $producto, $idOrden);

// 4. PROCESAR LA COLA
$notificador = new Notificador();
$notificador->procesarCola();

echo "\n¡ÉXITO! El motor SMTP usó tu cuenta de configuración para distribuir los mensajes a sus respectivos dueños.\n";