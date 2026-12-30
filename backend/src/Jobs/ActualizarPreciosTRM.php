<?php

namespace LuxorCollection\Jobs;

use LuxorCollection\Services\PrecioMercadoService;

class ActualizarPreciosTRM {

    private PrecioMercadoService $servicio;

    public function __construct() {
        $this->servicio = new PrecioMercadoService();
    }

    // 🚀 MÉTODO PRINCIPAL
    public function ejecutar() {

        try {
            $resultado = $this->servicio->actualizarPreciosOro();

            echo "✔ Precios actualizados correctamente\n";
            echo json_encode($resultado, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";

        } catch (\Exception $e) {
            throw $e;
        }
    }
}
