<?php

namespace LuxorCollection\Audit;

use LuxorCollection\Database;
use Exception;

class Auditor {

    private static $instance;
    private $db;

    private function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new Auditor();
        }
        return self::$instance;
    }

    public function registrar($tabla, $registroId, $accion, $datosAntes = null, $datosNuevos = null) {

        $jsonAntes = $datosAntes ? json_encode($datosAntes) : null;
        $jsonNuevos = $datosNuevos ? json_encode($datosNuevos) : null;

        // 🔐 HASH
        $hash = hash('sha256', $jsonAntes . $jsonNuevos);

        // 🌐 IP
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';

        // 👤 Usuario
        $usuarioId = $_SESSION['usuario_id'] ?? null;

        $sql = "INSERT INTO auditoria_cambios 
        (tabla_afectada, registro_id, tipo_cambio, datos_anteriores, datos_nuevos, usuario_id, ip_address, hash_integridad)
        VALUES (:tabla, :registro_id, :accion, :antes, :despues, :usuario, :ip, :hash)";

        $stmt = $this->db->prepare($sql);

        $stmt->execute([
            'tabla' => $tabla,
            'registro_id' => $registroId,
            'accion' => $accion,
            'antes' => $jsonAntes,
            'despues' => $jsonNuevos,
            'usuario' => $usuarioId,
            'ip' => $ip,
            'hash' => $hash
        ]);
    }
}
