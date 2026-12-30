<?php
namespace LuxorCollection\Models;

use LuxorCollection\Database;
use Exception;

class ChecklistCalidad {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * HT-189: Implementar crear()
     * HT-190: Validar 100% items ok para aprobar
     * HT-195: Guardar inspector_id automático
     */
    public function crear(int $orden_id, int $inspector_id, array $items, string $comentarios = ''): int {
        // HT-187: Definir estructura JSON 4 items
        $requeridos = ['broches', 'limpieza', 'engaste', 'sellado'];
        $aprobado = 1;

        foreach ($requeridos as $item) {
            if (!isset($items[$item]) || $items[$item] !== true) {
                $aprobado = 0; // HT-190: Si uno no es "ok", no aprueba
            }
        }

        $sql = "INSERT INTO checklist_calidad (orden_id, inspector_id, items_verificacion, comentarios, aprobado) 
                VALUES (:orden_id, :inspector_id, :items, :comentarios, :aprobado)";
        
        $this->db->execute($sql, [
            ':orden_id' => $orden_id,
            ':inspector_id' => $inspector_id, // HT-195
            ':items' => json_encode($items),
            ':comentarios' => $comentarios,
            ':aprobado' => $aprobado
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * HT-192: Integrar validación
     */
    public static function estaAprobado(int $orden_id): bool {
        $db = Database::getInstance();
        $sql = "SELECT aprobado FROM checklist_calidad WHERE orden_id = :id ORDER BY creado_en DESC LIMIT 1";
        $res = $db->select($sql, [':id' => $orden_id]);
        return (!empty($res) && $res[0]['aprobado'] == 1);
    }
}