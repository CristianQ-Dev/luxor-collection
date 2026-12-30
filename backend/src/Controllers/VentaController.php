<?php
namespace LuxorCollection\Controllers;

use LuxorCollection\Utils\Notificador;

class VentaController {
    private $notificador;
    // Correo del admin para alertas de stock (configurable en .env como ADMIN_EMAIL)
    private $email_admin;

    public function __construct() {
        $this->notificador = new Notificador();
        $this->email_admin = $_ENV['ADMIN_EMAIL'] ?? 'admin@luxor.com';
    }

    public function completarVenta($datosCliente, $datosProducto, $idOrden) {
        try {
            // 1. NOTIFICACIÓN DE PAGO AL CLIENTE
            $this->notificador->notificarRecaudo(
                $datosCliente['email'], 
                $datosCliente['nombre'], 
                $idOrden, 
                $datosProducto['precio']
            );

            // 2. NUEVO: NOTIFICACIÓN DE KYC AL CLIENTE (Esto es lo que faltaba)
            $this->notificador->notificarKYC(
                $datosCliente['email'], 
                $datosCliente['nombre'], 
                $idOrden, 
                'aprobado', 
                'Tu documento ha sido verificado correctamente para esta compra.'
            );

            // 3. ALERTA DE STOCK AL ADMINISTRADOR
            if ($datosProducto['stock_restante'] <= 5) {
                $this->notificador->notificarStock(
                    $this->email_admin, 
                    $datosProducto['sku'], 
                    $datosProducto['nombre'], 
                    $datosProducto['stock_restante']
                );
            }

            return "Flujo completo: Notificaciones encoladas para Cliente y Admin.";
        } catch (\Exception $e) {
            return "Error: " . $e->getMessage();
        }
    }
}