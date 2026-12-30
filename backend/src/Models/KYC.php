<?php
/**
 * US-016 - KYC.php - Modelo de Gestión de Solicitudes KYC
 */

namespace LuxorCollection\Models;

use LuxorCollection\Database;
use LuxorCollection\Cache\Redis;
use LuxorCollection\Exceptions\InvalidArgumentException;

class KYC {

    private static $db;
    private static $cache;
    
    const UMBRAL_DEFECTO = 5000000; // $5M por defecto
    
    public function __construct() {
        self::$db = Database::getInstance();
        self::$cache = Redis::getInstance();
    }

    // ✅ HT-154, HT-155 - Evaluar si necesita KYC
    public static function evaluarNecesidad($usuario_id, $orden_id, $monto): array {
        
        self::$db = Database::getInstance();
        
        $sql = "SELECT valor FROM configuracion WHERE clave = 'kyc_umbral_pesos'";
        $config = self::$db->select($sql);
        $umbral = $config[0]['valor'] ?? self::UMBRAL_DEFECTO;
        
        error_log("[KYC] Evaluando necesidad - Monto: {$monto}, Umbral: {$umbral}");
        
        // Si no supera el umbral, no requiere KYC
        if ($monto < $umbral) {
            return [
                'requiere_kyc' => false,
                'umbral' => $umbral,
                'monto' => $monto
            ];
        }
        
        // Verificar si ya existe solicitud para esta orden
        $sql = "SELECT id FROM kyc_solicitudes WHERE orden_id = :orden_id";
        $existe = self::$db->select($sql, [':orden_id' => $orden_id]);
        
        if (!empty($existe)) {
            error_log("[KYC] Solicitud ya existe para orden {$orden_id}");
            return [
                'requiere_kyc' => true,
                'solicitud_id' => $existe[0]['id'],
                'estado' => $existe[0]['estado'] ?? 'pendiente_documento',
                'umbral' => $umbral,
                'monto' => $monto
            ];
        }
        
        // Crear nueva solicitud KYC
        $sql = "INSERT INTO kyc_solicitudes 
                (usuario_id, orden_id, monto_declarado, tipo_documento, numero_documento, estado)
                VALUES (:usuario_id, :orden_id, :monto, 'pendiente', 'pendiente', 'pendiente_documento')";
        
        self::$db->execute($sql, [
            ':usuario_id' => $usuario_id,
            ':orden_id' => $orden_id,
            ':monto' => $monto
        ]);
        
        $solicitud_id = self::$db->lastInsertId();
        
        error_log("[KYC] Solicitud creada: {$solicitud_id}");
        
        return [
            'requiere_kyc' => true,
            'solicitud_id' => $solicitud_id,
            'estado' => 'pendiente_documento',
            'umbral' => $umbral,
            'monto' => $monto
        ];
    }

    // ✅ HT-156, HT-157 - Cambiar estado
    public function cambiarEstado($solicitud_id, $nuevo_estado, $admin_id = null, $razon = null): void {
        
        self::$db = Database::getInstance();
        
        // Estados válidos
        $estados_validos = [
            'pendiente_documento',
            'documento_subido',
            'en_revision',
            'aprobado',
            'rechazado'
        ];
        
        if (!in_array($nuevo_estado, $estados_validos)) {
            throw new InvalidArgumentException("Estado inválido: {$nuevo_estado}");
        }
        
        // Obtener estado actual
        $sql = "SELECT estado FROM kyc_solicitudes WHERE id = :id";
        $resultado = self::$db->select($sql, [':id' => $solicitud_id]);
        
        if (empty($resultado)) {
            throw new InvalidArgumentException("Solicitud KYC no encontrada");
        }
        
        $estado_actual = $resultado[0]['estado'];
        
        // Transiciones válidas
        $transiciones_validas = [
            'pendiente_documento' => ['documento_subido'],
            'documento_subido' => ['en_revision', 'pendiente_documento'],
            'en_revision' => ['aprobado', 'rechazado'],
            'aprobado' => [],
            'rechazado' => []
        ];
        
        if (!in_array($nuevo_estado, $transiciones_validas[$estado_actual])) {
            throw new InvalidArgumentException(
                "Transición no permitida: {$estado_actual} → {$nuevo_estado}"
            );
        }
        
        // Actualizar
        $sql = "UPDATE kyc_solicitudes 
                SET estado = :estado,
                    validado_por_admin_id = :admin_id,
                    fecha_validacion = NOW(),
                    razon_rechazo = :razon
                WHERE id = :id";
        
        self::$db->execute($sql, [
            ':estado' => $nuevo_estado,
            ':admin_id' => $admin_id,
            ':razon' => $razon,
            ':id' => $solicitud_id
        ]);
        
        error_log("[KYC] Estado cambió: {$estado_actual} → {$nuevo_estado} (Solicitud: {$solicitud_id})");
    }

    // ✅ HT-159 - Obtener solicitud por ID
    public static function obtenerPorId($solicitud_id): ?array {
        
        self::$db = Database::getInstance();
        
        $sql = "SELECT * FROM kyc_solicitudes WHERE id = :id";
        $resultado = self::$db->select($sql, [':id' => $solicitud_id]);
        
        return $resultado[0] ?? null;
    }

    // ✅ HT-158 - Verificar si puede hacer checkout (CORREGIDO)
    public static function puedeCheckout($usuario_id, $solicitud_id = null): array {
        
        self::$db = Database::getInstance();
        
        // Si se pasa solicitud_id, validar esa específica
        if ($solicitud_id) {
            $sql = "SELECT estado FROM kyc_solicitudes WHERE id = :id AND usuario_id = :usuario_id";
            $resultado = self::$db->select($sql, [
                ':id' => $solicitud_id,
                ':usuario_id' => $usuario_id
            ]);
            
            if (empty($resultado)) {
                return [
                    'puede_checkout' => false,
                    'motivo' => 'Solicitud KYC no encontrada',
                    'estado_kyc' => null,
                    'solicitud_id' => $solicitud_id
                ];
            }
            
            $estado = $resultado[0]['estado'];
            
            if ($estado === 'aprobado') {
                return [
                    'puede_checkout' => true,
                    'motivo' => 'KYC aprobado',
                    'estado_kyc' => $estado,
                    'solicitud_id' => $solicitud_id
                ];
            }
            
            return [
                'puede_checkout' => false,
                'motivo' => 'Tienes una solicitud KYC pendiente',
                'estado_kyc' => $estado,
                'solicitud_id' => $solicitud_id
            ];
        }
        
        // Si NO se pasa solicitud_id, buscar la ÚLTIMA solicitud del usuario
        $sql = "SELECT id, estado FROM kyc_solicitudes 
                WHERE usuario_id = :usuario_id 
                ORDER BY creado_en DESC 
                LIMIT 1";
        
        $resultado = self::$db->select($sql, [':usuario_id' => $usuario_id]);
        
        // Si no hay ninguna solicitud KYC = usuario PUEDE comprar (no necesita KYC)
        if (empty($resultado)) {
            return [
                'puede_checkout' => true,
                'motivo' => 'Sin requisitos KYC',
                'estado_kyc' => null,
                'solicitud_id' => null
            ];
        }
        
        $solicitud = $resultado[0];
        $estado = $solicitud['estado'];
        
        // Solo si está APROBADO puede comprar
        if ($estado === 'aprobado') {
            return [
                'puede_checkout' => true,
                'motivo' => 'KYC aprobado',
                'estado_kyc' => $estado,
                'solicitud_id' => $solicitud['id']
            ];
        }
        
        // Si tiene solicitud pero NO está aprobada = BLOQUEADO
        return [
            'puede_checkout' => false,
            'motivo' => 'Tienes una solicitud KYC pendiente',
            'estado_kyc' => $estado,
            'solicitud_id' => $solicitud['id']
        ];
    }
}