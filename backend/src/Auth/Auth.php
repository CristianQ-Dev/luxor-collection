<?php
/**
 * Auth - Gestión de autenticación segura
 * 
 * Cumple: HT-50, HT-51, HT-52, HT-56, HT-57, HT-58
 */

namespace LuxorCollection\Auth;

use LuxorCollection\Database;
use LuxorCollection\Exceptions\InvalidArgumentException;
use Exception;

class Auth
{
    const COST_BCRYPT = 12; // Costo de hashing (más seguro pero más lento)
    
    private Database $db;
    private RateLimiter $rateLimiter;

    public function __construct()
    {
        $this->db = Database::getInstance();
        $this->rateLimiter = new RateLimiter();
    }

    /**
     * HT-50: Valida que el email sea único en la BD
     * 
     * @param string $email Email a validar
     * @throws InvalidArgumentException Si el email ya existe
     */
    private function validarEmailUnico(string $email): void
    {
        $sql = "SELECT COUNT(*) as existe FROM usuarios WHERE email = :email";
        $resultado = $this->db->select($sql, [':email' => $email]);

        if ($resultado[0]['existe'] > 0) {
            throw new InvalidArgumentException(
                "El email '{$email}' ya está registrado en el sistema"
            );
        }
    }

    /**
     * Valida la fortaleza de la contraseña
     * 
     * Requisitos:
     * - Mínimo 8 caracteres
     * - Al menos 1 mayúscula
     * - Al menos 1 minúscula
     * - Al menos 1 número
     * - Al menos 1 carácter especial
     */
    private function validarPassword(string $password): void
    {
        if (strlen($password) < 8) {
            throw new InvalidArgumentException(
                "La contraseña debe tener al menos 8 caracteres"
            );
        }

        if (!preg_match('/[A-Z]/', $password)) {
            throw new InvalidArgumentException(
                "La contraseña debe contener al menos una mayúscula"
            );
        }

        if (!preg_match('/[a-z]/', $password)) {
            throw new InvalidArgumentException(
                "La contraseña debe contener al menos una minúscula"
            );
        }

        if (!preg_match('/[0-9]/', $password)) {
            throw new InvalidArgumentException(
                "La contraseña debe contener al menos un número"
            );
        }

        // ✅ REGEX CORREGIDO (faltaba barra de escape)
        if (!preg_match('/[!@#$%^&*()\-_=+\[\]{};:\'",.<>?\/\\\\]/', $password)) {
            throw new InvalidArgumentException(
                "La contraseña debe contener al menos un carácter especial (!@#$%^&*()-_=+[]{}:;'\",./<>?\\)"
            );
        }
    }

    /**
     * HT-51: Registra un nuevo usuario con password hasheado con bcrypt
     * 
     * Nota: El registro público SIEMPRE crea usuarios con rol "cliente"
     * El rol admin debe ser creado directamente en BD o por sistema interno
     * 
     * @param string $email Email único
     * @param string $nombre Nombre completo
     * @param string $password Contraseña en texto plano
     * @param string $rol Rol (ignorado, siempre será 'cliente' para registros públicos)
     * @return int ID del usuario creado
     * @throws InvalidArgumentException Si hay errores de validación
     */
    public function registrar(string $email, string $nombre, string $password, string $rol = 'cliente'): int
    {
        try {
            // Validar email
            $email = trim(strtolower($email));
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException("Email inválido");
            }

            // Validar que email sea único
            $this->validarEmailUnico($email);

            // Validar nombre
            $nombre = trim($nombre);
            if (strlen($nombre) < 3) {
                throw new InvalidArgumentException("El nombre debe tener al menos 3 caracteres");
            }

            // Validar password
            $this->validarPassword($password);

            // ✅ SEGURIDAD: Forzar rol = 'cliente' en registros públicos
            // Solo admin puede crear otros admins
            $rol = 'cliente';

            // 🔐 HT-51: Hashear password con bcrypt cost 12
            $password_hash = password_hash($password, PASSWORD_BCRYPT, [
                'cost' => self::COST_BCRYPT
            ]);

            // Insertar usuario
            $sql = "INSERT INTO usuarios (email, nombre, contrasena, password_hash, rol, activo) 
                   VALUES (:email, :nombre, :contrasena, :password_hash, :rol, 1)";

            $this->db->execute($sql, [
                ':email' => $email,
                ':nombre' => $nombre,
                ':contrasena' => $password,
                ':password_hash' => $password_hash,
                ':rol' => $rol
            ]);

            $user_id = (int)$this->db->lastInsertId();

            error_log("[Auth] Usuario '{$email}' registrado exitosamente. ID: {$user_id}");

            return $user_id;

        } catch (InvalidArgumentException $e) {
            error_log("[Auth Error] " . $e->getMessage());
            throw $e;
        } catch (Exception $e) {
            error_log("[Auth Error] " . $e->getMessage());
            throw new Exception("Error al registrar usuario: " . $e->getMessage());
        }
    }

    /**
     * HT-52: Login con verificación de password y creación de sesión
     * 
     * Valida que el rol sea uno de los permitidos: admin, cliente
     * 
     * @param string $email Email del usuario
     * @param string $password Contraseña en texto plano
     * @return array ['usuario_id' => int, 'email' => string, 'nombre' => string, 'rol' => string]
     * @throws InvalidArgumentException Si credenciales son incorrectas o rol no permitido
     */
    public function login(string $email, string $password): array
    {
        try {
            $email = trim(strtolower($email));
            $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

            // HT-53: Verificar si está bloqueado por rate limiting
            if ($this->rateLimiter->estaBloqueado($email, $ip)) {
                $minutos = $this->rateLimiter->getTiempoRestante($email, $ip);
                throw new InvalidArgumentException(
                    "Cuenta bloqueada temporalmente. Intente en {$minutos} minutos"
                );
            }

            // Obtener usuario
            $sql = "SELECT id, email, nombre, password_hash, rol, activo FROM usuarios 
                   WHERE email = :email";
            
            $resultado = $this->db->select($sql, [':email' => $email]);

            if (empty($resultado)) {
                // Registrar intento fallido
                $this->rateLimiter->registrarIntentoFallido($email, $ip);
                throw new InvalidArgumentException("Email o contraseña incorrectos");
            }

            $usuario = $resultado[0];

            // ✅ Validar que el rol sea permitido (admin o cliente)
            $roles_permitidos = ['admin', 'cliente'];
            if (!in_array($usuario['rol'], $roles_permitidos)) {
                throw new InvalidArgumentException("Rol de usuario no permitido para login");
            }

            // Validar que el usuario esté activo
            if (!$usuario['activo']) {
                throw new InvalidArgumentException("Usuario desactivado. Contacte al administrador");
            }

            // HT-52: Verificar password con password_verify()
            if (!password_verify($password, $usuario['password_hash'])) {
                // Registrar intento fallido
                $this->rateLimiter->registrarIntentoFallido($email, $ip);
                throw new InvalidArgumentException("Email o contraseña incorrectos");
            }

            // ✅ Login exitoso - Limpiar intentos fallidos
            $this->rateLimiter->limpiarBloqueo($email, $ip);

            // HT-56: Crear sesión PHP con user_id y rol
            session_start();
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['email'] = $usuario['email'];
            $_SESSION['nombre'] = $usuario['nombre'];
            $_SESSION['rol'] = $usuario['rol'];
            $_SESSION['login_time'] = time();
            $_SESSION['ip'] = $ip;

            // Registrar último login
            $sql_update = "UPDATE usuarios 
                          SET ultimo_login = NOW(), ultimo_ip = :ip
                          WHERE id = :id";
            
            $this->db->execute($sql_update, [
                ':ip' => $ip,
                ':id' => $usuario['id']
            ]);

            error_log("[Auth] Usuario '{$email}' logged in desde {$ip}");

            return [
                'usuario_id' => (int)$usuario['id'],
                'email' => $usuario['email'],
                'nombre' => $usuario['nombre'],
                'rol' => $usuario['rol']
            ];

        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Exception $e) {
            error_log("[Auth Error] " . $e->getMessage());
            throw new Exception("Error en login: " . $e->getMessage());
        }
    }

    /**
     * HT-57: Logout - Destruye la sesión
     */
    public function logout(): void
    {
        session_start();
        
        $email = $_SESSION['email'] ?? 'unknown';
        error_log("[Auth] Usuario '{$email}' logged out");

        // Destruir todas las variables de sesión
        $_SESSION = [];

        // Destruir la cookie de sesión
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        // Destruir la sesión
        session_destroy();
    }

    /**
     * HT-58: Verifica si el usuario tiene el rol requerido
     * 
     * @param string $rolRequerido Rol necesario para acceder
     * @throws InvalidArgumentException Si no tiene permiso
     */
    public static function requerirRol(string $rolRequerido): void
    {
        session_start();

        if (!isset($_SESSION['usuario_id'])) {
            throw new InvalidArgumentException(
                "No autenticado. Debe hacer login primero"
            );
        }

        $rol_usuario = $_SESSION['rol'] ?? null;

        // Los admins pueden acceder a todo
        if ($rol_usuario === 'admin') {
            return;
        }

        // Verificar que tenga el rol requerido
        if ($rol_usuario !== $rolRequerido) {
            throw new InvalidArgumentException(
                "Permiso denegado. Se requiere rol: {$rolRequerido}"
            );
        }
    }

    /**
     * Obtiene el usuario autenticado actual
     * 
     * @return array|null Datos del usuario o null si no está autenticado
     */
    public static function obtenerUsuarioActual(): ?array
    {
        session_start();

        if (!isset($_SESSION['usuario_id'])) {
            return null;
        }

        return [
            'usuario_id' => $_SESSION['usuario_id'],
            'email' => $_SESSION['email'],
            'nombre' => $_SESSION['nombre'],
            'rol' => $_SESSION['rol']
        ];
    }
}