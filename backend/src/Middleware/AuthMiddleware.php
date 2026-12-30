<?php

namespace LuxorCollection\Middleware;

use LuxorCollection\Auth\Auth;
use LuxorCollection\Database;

class AuthMiddleware
{
    private Auth $auth;
    private ?array $usuario = null;

    // Roles permitidos por acción
    private array $rolesRequeridos = [
        'precios' => ['admin'],
        'alertas' => ['admin'],
        'reportes' => ['admin'],
        'conciliacion' => ['admin'],
        'productos/actualizar' => ['admin'],
        'productos/eliminar' => ['admin'],
        'productos/subir-imagen' => ['admin'],
        'clientes/listar' => ['admin'],
        'clientes/obtener' => ['admin'],
        'clientes/actualizar' => ['admin'],
        'clientes/crear' => ['admin'],
        'clientes/saldo' => ['admin'],
        'dashboard/resumen' => ['admin'],
        'notificaciones/enviar-confirmacion' => ['admin'],
        'notificaciones/enviar-rastreo' => ['admin'],
        'kyc/listar' => ['admin', 'cliente'],
        'kyc/evaluar' => ['admin'],
        'kyc/actualizar-estado' => ['admin'],
        'kyc/documento' => ['admin', 'cliente'],
        'kyc/eliminar' => ['admin', 'cliente'],
        'kyc/reemplazar' => ['admin', 'cliente'],
    ];

    // Acciones públicas (sin requerir autenticación)
    private array $accionesPublicas = [
        'health' => ['GET'],
        'auth/login' => ['POST'],
        'auth/registro' => ['POST'],
        'auth/logout' => ['POST'],
        'productos' => ['GET'],
        'precios/estado' => ['GET'],
        'validaciones/cod' => ['POST'],
        'validaciones/ciudades' => ['GET'],
        'rastreo/orden' => ['GET'],
        'stock/estado' => ['GET'],
        'imagen' => ['GET'],
    ];

    public function __construct()
    {
        $this->auth = new Auth();
    }

    /**
     * Intenta autenticar usuario via Bearer token
     */
    private function autenticarPorToken(): ?array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if (empty($header)) {
            return null;
        }

        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $matches)) {
            return null;
        }

        $token = $matches[1];

        // Formato: token_{userId}_{timestamp}
        if (!preg_match('/^token_(\d+)_/', $token, $idMatches)) {
            return null;
        }

        $usuarioId = (int)$idMatches[1];
        if ($usuarioId <= 0) {
            return null;
        }

        try {
            $db = Database::getInstance();
            $row = $db->select(
                'SELECT id, email, nombre, rol, activo FROM usuarios WHERE id = :id LIMIT 1',
                [':id' => $usuarioId]
            );

            if (empty($row) || !$row[0]['activo']) {
                return null;
            }

            return [
                'usuario_id' => (int)$row[0]['id'],
                'email' => $row[0]['email'],
                'nombre' => $row[0]['nombre'],
                'rol' => $row[0]['rol'],
            ];
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function validar(string $accion, string $metodo = 'GET'): array
    {
        // Verificar si la acción es pública
        if ($this->esAccionPublica($accion, $metodo)) {
            return ['autenticado' => true, 'usuario' => null, 'error' => null];
        }

        // Intentar autenticar por token primero
        $usuario = $this->autenticarPorToken();

        // Fallback: sesión PHP
        if (!$usuario) {
            $usuario = Auth::obtenerUsuarioActual();
        }

        if (!$usuario) {
            return [
                'autenticado' => false,
                'usuario' => null,
                'error' => 'No autenticado. Inicie sesión primero.',
            ];
        }

        $this->usuario = $usuario;

        // Verificar rol requerido
        if (!$this->tieneRolRequerido($accion)) {
            return [
                'autenticado' => true,
                'usuario' => $this->usuario,
                'error' => 'Permisos insuficientes. Se requiere rol: ' . implode(', ', $this->rolesRequeridos[$accion] ?? ['admin']),
            ];
        }

        return ['autenticado' => true, 'usuario' => $this->usuario, 'error' => null];
    }

    private function esAccionPublica(string $accion, string $metodo): bool
    {
        if (!isset($this->accionesPublicas[$accion])) {
            return false;
        }
        return in_array($metodo, $this->accionesPublicas[$accion]);
    }

    private function tieneRolRequerido(string $accion): bool
    {
        // Extraer prefijo para agrupar (ej: 'kyc/listar' → 'kyc')
        $grupo = explode('/', $accion)[0];

        if (!isset($this->rolesRequeridos[$accion]) && !isset($this->rolesRequeridos[$grupo])) {
            return isset($this->usuario['rol']) && in_array($this->usuario['rol'], ['admin', 'cliente']);
        }

        $rolesPermitidos = $this->rolesRequeridos[$accion] ?? $this->rolesRequeridos[$grupo] ?? ['admin'];

        return isset($this->usuario['rol']) && in_array($this->usuario['rol'], $rolesPermitidos);
    }

    public function obtenerUsuario(): ?array
    {
        return $this->usuario;
    }

    public static function registrarAuditoria(string $accion, string $estado, ?string $detalles = null, ?int $usuarioId = null): void
    {
        try {
            $db = Database::getInstance();

            $db->execute(
                "INSERT INTO auditoria (usuario_id, accion, estado, detalles, ip, fecha) 
                 VALUES (:usuario_id, :accion, :estado, :detalles, :ip, NOW())",
                [
                    ':usuario_id' => $usuarioId ?? ($_SESSION['usuario_id'] ?? null),
                    ':accion' => $accion,
                    ':estado' => $estado,
                    ':detalles' => $detalles,
                    ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
                ]
            );
        } catch (\Exception $e) {
            error_log("Error registrando auditoría: " . $e->getMessage());
        }
    }
}
