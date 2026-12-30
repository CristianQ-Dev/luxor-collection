<?php

require_once __DIR__ . '/../../vendor/autoload.php';

// Cargar .env antes de configurar CORS (Database::getInstance lo reutiliza)
if (empty($_ENV['DB_HOST']) && file_exists(__DIR__ . '/../../.env')) {
    \Dotenv\Dotenv::createImmutable(__DIR__ . '/../..')->load();
}

// CORS restringido a los orígenes configurados en CORS_ORIGIN (separados por coma)
$corsOrigenes = array_filter(array_map('trim', explode(',', (string)($_ENV['CORS_ORIGIN'] ?? 'http://localhost:5173'))));
$origenPeticion = $_SERVER['HTTP_ORIGIN'] ?? '';
if (in_array('*', $corsOrigenes, true)) {
    header('Access-Control-Allow-Origin: *');
} elseif ($origenPeticion !== '' && in_array($origenPeticion, $corsOrigenes, true)) {
    header('Access-Control-Allow-Origin: ' . $origenPeticion);
}
header('Vary: Origin');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

use LuxorCollection\APIs\CoordinadoraAPI;
use LuxorCollection\Auth\Auth;
use LuxorCollection\Database;
use LuxorCollection\Middleware\AuthMiddleware;
use LuxorCollection\Models\Alerta;
use LuxorCollection\Models\Conciliacion;
use LuxorCollection\Models\KYC;
use LuxorCollection\Models\Producto;
use LuxorCollection\Models\Reporte;
use LuxorCollection\Services\PrecioMercadoService;
use LuxorCollection\Utils\Notificador;

$db = Database::getInstance();
$middleware = new AuthMiddleware();
$action = $_GET['action'] ?? 'health';
$metodo = $_SERVER['REQUEST_METHOD'];

function responder(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

function leerEntradaJson(): array
{
    $datos = json_decode(file_get_contents('php://input'), true);
    return is_array($datos) ? $datos : [];
}

function obtenerConfiguracion(Database $db, string $clave, $defecto)
{
    $row = $db->select('SELECT valor FROM configuracion WHERE clave = :clave LIMIT 1', [':clave' => $clave]);
    if (empty($row) || !isset($row[0]['valor'])) {
        return $defecto;
    }

    return $row[0]['valor'];
}

function columnaExiste(Database $db, string $tabla, string $columna): bool
{
    $columnas = array_column($db->select("SHOW COLUMNS FROM {$tabla}"), 'Field');
    return in_array($columna, $columnas, true);
}

function columnasTabla(Database $db, string $tabla): array
{
    return array_column($db->select("SHOW COLUMNS FROM {$tabla}"), 'Field');
}

try {
    // Validar autenticación y autorización
    $validacion = $middleware->validar($action, $metodo);
    
    if ($validacion['error']) {
        responder([
            'ok' => false,
            'error' => $validacion['error'],
        ], $validacion['autenticado'] ? 403 : 401);
    }

    // Registrar acción en auditoría
    if ($validacion['usuario']) {
        AuthMiddleware::registrarAuditoria($action, 'intento', null, $validacion['usuario']['usuario_id'] ?? $validacion['usuario']['id'] ?? null);
    }

    switch ($action) {

        case 'auth/login':
            if ($metodo !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            $input = leerEntradaJson();
            $email = trim((string)($input['email'] ?? ''));
            $password = (string)($input['password'] ?? '');
            
            if (empty($email) || empty($password)) {
                responder(['success' => false, 'error' => 'Email y contraseña son requeridos'], 400);
            }
            
            try {
                $auth = new Auth();
                $usuario = $auth->login($email, $password);
                responder([
                    'success' => true,
                    'message' => 'Login exitoso',
                    'usuario_id' => $usuario['usuario_id'],
                    'email' => $usuario['email'],
                    'nombre' => $usuario['nombre'],
                    'rol' => $usuario['rol'],
                ]);
            } catch (Exception $e) {
                responder(['success' => false, 'error' => $e->getMessage()], 401);
            }

        case 'auth/registro':
            if ($metodo !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            $input = leerEntradaJson();
            $nombre = trim((string)($input['nombre'] ?? ''));
            $email = trim((string)($input['email'] ?? ''));
            $password = (string)($input['password'] ?? '');
            $rol = trim((string)($input['rol'] ?? 'cliente'));
            
            if (empty($nombre) || empty($email) || empty($password)) {
                responder(['success' => false, 'error' => 'Nombre, email y contraseña son requeridos'], 400);
            }
            
            try {
                $auth = new Auth();
                $usuario_id = $auth->registrar($email, $nombre, $password, $rol);
                responder([
                    'success' => true,
                    'message' => 'Usuario registrado exitosamente',
                    'usuario_id' => $usuario_id,
                    'email' => $email,
                    'nombre' => $nombre,
                    'rol' => 'cliente', // Siempre se crea como cliente
                ]);
            } catch (Exception $e) {
                responder(['success' => false, 'error' => $e->getMessage()], 400);
            }

        case 'auth/logout':
            session_start();
            session_destroy();
            responder(['success' => true, 'message' => 'Logout exitoso']);

        case 'health':
            // Get cotization with timeout to prevent hanging
            $service = new PrecioMercadoService();
            $cotizacion = null;
            try {
                $cotizacion = $service->obtenerCotizacionActual();
            } catch (Exception $e) {
                $cotizacion = ['error' => 'No disponible'];
            }
            
            responder([
                'ok' => true,
                'app' => 'LuxorCollection Backend',
                'version' => '1.0',
                'resumen' => [
                    'productos' => (int)$db->select('SELECT COUNT(*) as total FROM productos')[0]['total'],
                    'ordenes' => (int)$db->select('SELECT COUNT(*) as total FROM ordenes')[0]['total'],
                    'alertas_pendientes' => (int)$db->select('SELECT COUNT(*) as total FROM alertas_admin WHERE leida = 0')[0]['total'],
                    'kyc_pendientes' => (int)$db->select("SELECT COUNT(*) as total FROM kyc_solicitudes WHERE estado IN ('pendiente_documento','documento_subido','en_revision')")[0]['total'],
                ],
                'cotizacion' => $cotizacion,
            ]);

        case 'precios/actualizar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $service = new PrecioMercadoService();
            responder($service->actualizarPreciosOro());

        case 'precios/estado':
            $service = new PrecioMercadoService();
            $auto = isset($_GET['auto']) && $_GET['auto'] === 'true';
            $actualizacion = null;
            if ($auto) {
                try {
                    $actualizacion = $service->actualizarPreciosOro();
                } catch (Throwable $e) {
                    $actualizacion = [
                        'ok' => false,
                        'error' => $e->getMessage(),
                    ];
                }
            }

            responder([
                'ok' => true,
                'cotizacion' => $service->obtenerCotizacionActual(),
                'productos_oro' => $db->select("SELECT id, sku, nombre, material, precio, stock FROM productos WHERE LOWER(material) LIKE '%oro%' ORDER BY id ASC"),
                'actualizacion' => $actualizacion,
            ]);

        case 'productos':
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $input = leerEntradaJson();
                $sku = trim((string)($input['sku'] ?? ''));
                $nombre = trim((string)($input['nombre'] ?? ''));
                $material = trim((string)($input['material'] ?? ''));
                $precio = (float)($input['precio'] ?? 0);
                $stock = (int)($input['stock'] ?? 0);
                $descripcion = trim((string)($input['descripcion'] ?? ''));
                $pesoNeto = (float)($input['peso_neto'] ?? 0);
                $categoria = trim((string)($input['categoria'] ?? 'General'));
                $pureza = trim((string)($input['pureza'] ?? ''));
                $numeroSerie = trim((string)($input['numero_serie'] ?? ''));

                if (empty($sku) || empty($nombre) || empty($material) || $precio <= 0) {
                    responder(['ok' => false, 'error' => 'Todos los campos son requeridos'], 400);
                }

                // Verificar si SKU ya existe
                $existente = $db->select('SELECT id FROM productos WHERE sku = :sku LIMIT 1', [':sku' => $sku]);
                if (!empty($existente)) {
                    responder(['ok' => false, 'error' => 'SKU ya existe'], 400);
                }

                $db->execute(
                    'INSERT INTO productos (sku, nombre, material, precio, stock, descripcion, peso_neto, pureza, numero_serie, categoria) VALUES (:sku, :nombre, :material, :precio, :stock, :descripcion, :peso_neto, :pureza, :numero_serie, :categoria)',
                    [
                        ':sku' => $sku,
                        ':nombre' => $nombre,
                        ':material' => $material,
                        ':precio' => $precio,
                        ':stock' => $stock,
                        ':descripcion' => $descripcion,
                        ':peso_neto' => $pesoNeto,
                        ':pureza' => $pureza !== '' ? $pureza : null,
                        ':numero_serie' => $numeroSerie !== '' ? $numeroSerie : 'AUTO-' . time(),
                        ':categoria' => $categoria !== '' ? $categoria : 'General',
                    ]
                );

                $db->invalidateProductosCache();

                responder([
                    'ok' => true,
                    'id' => (int)$db->lastInsertId(),
                ]);
            }

            $productoId = (int)($_GET['id'] ?? 0);
            if ($productoId > 0) {
                // Usar caché para producto específico
                $producto = $db->selectCached('SELECT * FROM productos WHERE id = :id LIMIT 1', [':id' => $productoId], 600);
                responder([
                    'ok' => true,
                    'data' => $producto[0] ?? null,
                ]);
            }

            // Filtrar y paginar del lado del servidor si hay parámetros
            $busqueda = trim((string)($_GET['busqueda'] ?? ''));
            $categoria = trim((string)($_GET['categoria'] ?? ''));
            $material = trim((string)($_GET['material'] ?? ''));
            $precioMin = (float)($_GET['precio_min'] ?? 0);
            $precioMax = (float)($_GET['precio_max'] ?? 0);
            $orden = trim((string)($_GET['orden'] ?? ''));
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = max(1, min(100, (int)($_GET['per_page'] ?? 8)));

            $hasFilters = $busqueda !== '' || $categoria !== '' || $material !== '' || $precioMin > 0 || $precioMax > 0 || $orden !== '';

            if ($hasFilters) {
                $where = [];
                $params = [];

                if ($busqueda !== '') {
                    $where[] = '(LOWER(nombre) LIKE :busqueda OR LOWER(categoria) LIKE :busqueda OR LOWER(material) LIKE :busqueda)';
                    $params[':busqueda'] = '%' . mb_strtolower($busqueda) . '%';
                }
                if ($categoria !== '') {
                    $where[] = 'categoria = :categoria';
                    $params[':categoria'] = $categoria;
                }
                if ($material !== '') {
                    $where[] = 'material = :material';
                    $params[':material'] = $material;
                }
                if ($precioMin > 0) {
                    $where[] = 'precio >= :precio_min';
                    $params[':precio_min'] = $precioMin;
                }
                if ($precioMax > 0) {
                    $where[] = 'precio <= :precio_max';
                    $params[':precio_max'] = $precioMax;
                }

                $whereClause = count($where) > 0 ? 'WHERE ' . implode(' AND ', $where) : '';

                $orderClause = '';
                if ($orden === 'precio-asc') $orderClause = 'ORDER BY precio ASC';
                elseif ($orden === 'precio-desc') $orderClause = 'ORDER BY precio DESC';
                elseif ($orden === 'nombre') $orderClause = 'ORDER BY nombre ASC';

                $countSql = "SELECT COUNT(*) AS total FROM productos {$whereClause}";
                $total = (int)($db->select($countSql, $params)[0]['total'] ?? 0);

                $offset = ($page - 1) * $perPage;
                $dataSql = "SELECT * FROM productos {$whereClause} {$orderClause} LIMIT {$perPage} OFFSET {$offset}";
                $items = $db->select($dataSql, $params);

                responder([
                    'ok' => true,
                    'data' => $items,
                    'total' => $total,
                    'page' => $page,
                    'per_page' => $perPage,
                ]);
            } else {
                // Sin filtros: usar caché con paginación
                $allItems = $db->getProductosCached();
                $total = count($allItems);
                $offset = ($page - 1) * $perPage;
                $items = array_slice($allItems, $offset, $perPage);
                responder([
                    'ok' => true,
                    'data' => $items,
                    'total' => $total,
                    'page' => $page,
                    'per_page' => $perPage,
                ]);
            }

        case 'stock/estado':
            $stock = $db->select('SELECT id, stock FROM productos ORDER BY id');
            responder([
                'ok' => true,
                'stock' => array_map(fn($p) => ['id' => (int)$p['id'], 'stock' => (int)$p['stock']], $stock),
                'ts' => time(),
            ]);

        case 'clientes/listar':
            $usuarioColumns = array_column($db->select('SHOW COLUMNS FROM usuarios'), 'Field');
            $hasUsuarioColumn = static fn(string $column): bool => in_array($column, $usuarioColumns, true);
            $ordenColumns = columnasTabla($db, 'ordenes');
            $hasUsuarioOrden = in_array('usuario_id', $ordenColumns, true);
            $telefonoExpr = $hasUsuarioColumn('telefono') ? "COALESCE(u.telefono, '')" : "''";
            $departamentoExpr = $hasUsuarioColumn('departamento') ? "COALESCE(u.departamento, '')" : "''";
            $ciudadExpr = $hasUsuarioColumn('ciudad') ? "COALESCE(u.ciudad, '')" : "''";
            $direccionExpr = $hasUsuarioColumn('direccion') ? "COALESCE(u.direccion, '')" : "''";
            $comprasExpr = $hasUsuarioOrden ? "(SELECT COUNT(*) FROM ordenes o WHERE o.usuario_id = u.id)" : "0";
            $gastoExpr = $hasUsuarioOrden ? "(SELECT COALESCE(SUM(o.total), 0) FROM ordenes o WHERE o.usuario_id = u.id)" : "0";
            responder([
                'ok' => true,
                'data' => $db->select(
                    "SELECT u.id, u.email, u.nombre, u.rol, COALESCE(cs.saldo, 0) AS saldo,
                            {$comprasExpr} AS compras,
                            {$gastoExpr} AS gasto,
                            COALESCE((
                                SELECT ks.estado
                                FROM kyc_solicitudes ks
                                WHERE ks.usuario_id = u.id
                                ORDER BY ks.creado_en DESC
                                LIMIT 1
                            ), 'sin_solicitud') AS kyc,
                            {$telefonoExpr} AS telefono,
                            {$departamentoExpr} AS departamento,
                            {$ciudadExpr} AS ciudad,
                            {$direccionExpr} AS direccion\n" .
                    "FROM usuarios u\n" .
                    "LEFT JOIN clientes_saldo cs ON cs.usuario_id = u.id\n" .
                    "WHERE u.rol = 'cliente'\n" .
                    "ORDER BY u.id ASC"
                ),
            ]);

        case 'clientes/saldo':
            $usuarioId = (int)($_GET['usuario_id'] ?? 0);
            if ($usuarioId <= 0) {
                responder(['ok' => false, 'error' => 'usuario_id es requerido'], 400);
            }

            $saldoRow = $db->select(
                'SELECT saldo FROM clientes_saldo WHERE usuario_id = :usuario_id LIMIT 1',
                [':usuario_id' => $usuarioId]
            );

            $saldo = isset($saldoRow[0]['saldo']) ? (float)$saldoRow[0]['saldo'] : 0.0;

            if (empty($saldoRow)) {
                $db->execute(
                    'INSERT IGNORE INTO clientes_saldo (usuario_id, saldo) VALUES (:usuario_id, :saldo)',
                    [':usuario_id' => $usuarioId, ':saldo' => $saldo]
                );
            }

            responder([
                'ok' => true,
                'usuario_id' => $usuarioId,
                'saldo' => $saldo,
            ]);

        case 'clientes/obtener':
            if ($metodo !== 'GET') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            
            $usuarioId = (int)($_GET['usuario_id'] ?? 0);
            if ($usuarioId <= 0) {
                responder(['ok' => false, 'error' => 'usuario_id requerido'], 400);
            }

            $usuarioColumns = array_column($db->select('SHOW COLUMNS FROM usuarios'), 'Field');
            $hasUsuarioColumn = static fn(string $column): bool => in_array($column, $usuarioColumns, true);
            $telefonoExpr = $hasUsuarioColumn('telefono') ? 'telefono' : "'' AS telefono";
            $departamentoExpr = $hasUsuarioColumn('departamento') ? 'departamento' : "'' AS departamento";
            $ciudadExpr = $hasUsuarioColumn('ciudad') ? 'ciudad' : "'' AS ciudad";
            $direccionExpr = $hasUsuarioColumn('direccion') ? 'direccion' : "'' AS direccion";
            
            $usuario = $db->select(
                "SELECT id, nombre, email, {$telefonoExpr}, {$departamentoExpr}, {$ciudadExpr}, {$direccionExpr} FROM usuarios WHERE id = :id LIMIT 1",
                [':id' => $usuarioId]
            );
            
            if (empty($usuario)) {
                responder(['ok' => false, 'error' => 'Usuario no encontrado'], 404);
            }
            
            $saldo = $db->select(
                'SELECT saldo FROM clientes_saldo WHERE usuario_id = :usuario_id LIMIT 1',
                [':usuario_id' => $usuarioId]
            );
            
            $usuarioData = $usuario[0];
            $usuarioData['saldo'] = isset($saldo[0]['saldo']) ? (float)$saldo[0]['saldo'] : 0.0;
            
            responder([
                'ok' => true,
                'data' => $usuarioData,
            ]);

        case 'clientes/actualizar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $input = leerEntradaJson();
            $usuarioId = (int)($input['usuario_id'] ?? 0);
            $nombre = trim((string)($input['nombre'] ?? ''));
            $email = trim((string)($input['email'] ?? ''));
            $telefono = trim((string)($input['telefono'] ?? ''));
            $departamento = trim((string)($input['departamento'] ?? ''));
            $ciudad = trim((string)($input['ciudad'] ?? ''));
            $direccion = trim((string)($input['direccion'] ?? ''));
            $usuarioColumns = array_column($db->select('SHOW COLUMNS FROM usuarios'), 'Field');
            $hasUsuarioColumn = static fn(string $column): bool => in_array($column, $usuarioColumns, true);

            if ($usuarioId <= 0) {
                responder(['ok' => false, 'error' => 'usuario_id es requerido'], 400);
            }

            // Verificar que el usuario existe
            $usuario = $db->select('SELECT id FROM usuarios WHERE id = :id LIMIT 1', [':id' => $usuarioId]);
            if (empty($usuario)) {
                responder(['ok' => false, 'error' => 'Usuario no encontrado'], 404);
            }

            // Actualizar datos del usuario
            $updateFields = [];
            $updateParams = [':id' => $usuarioId];

            if (!empty($nombre)) {
                $updateFields[] = 'nombre = :nombre';
                $updateParams[':nombre'] = $nombre;
            }

            if (!empty($email)) {
                $updateFields[] = 'email = :email';
                $updateParams[':email'] = $email;
            }

            if (!empty($telefono) && $hasUsuarioColumn('telefono')) {
                $updateFields[] = 'telefono = :telefono';
                $updateParams[':telefono'] = $telefono;
            }

            if (!empty($departamento) && $hasUsuarioColumn('departamento')) {
                $updateFields[] = 'departamento = :departamento';
                $updateParams[':departamento'] = $departamento;
            }

            if (!empty($ciudad) && $hasUsuarioColumn('ciudad')) {
                $updateFields[] = 'ciudad = :ciudad';
                $updateParams[':ciudad'] = $ciudad;
            }

            if (!empty($direccion) && $hasUsuarioColumn('direccion')) {
                $updateFields[] = 'direccion = :direccion';
                $updateParams[':direccion'] = $direccion;
            }

            if (!empty($updateFields)) {
                $sql = 'UPDATE usuarios SET ' . implode(', ', $updateFields) . ' WHERE id = :id';
                $db->execute($sql, $updateParams);
            }

            responder([
                'ok' => true,
                'mensaje' => 'Perfil actualizado correctamente',
            ]);

        case 'clientes/mi-perfil':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $usuarioId = (int)($validacion['usuario']['usuario_id'] ?? 0);
            if ($usuarioId <= 0) {
                responder(['ok' => false, 'error' => 'Usuario no autenticado'], 401);
            }

            $input = leerEntradaJson();
            $nombre = trim((string)($input['nombre'] ?? ''));
            $telefono = trim((string)($input['telefono'] ?? ''));
            $departamento = trim((string)($input['departamento'] ?? ''));
            $ciudad = trim((string)($input['ciudad'] ?? ''));
            $direccion = trim((string)($input['direccion'] ?? ''));
            $usuarioColumns = array_column($db->select('SHOW COLUMNS FROM usuarios'), 'Field');
            $hasUsuarioColumn = static fn(string $column): bool => in_array($column, $usuarioColumns, true);

            $updateFields = [];
            $updateParams = [':id' => $usuarioId];

            if (!empty($nombre)) {
                $updateFields[] = 'nombre = :nombre';
                $updateParams[':nombre'] = $nombre;
            }

            if (!empty($telefono) && $hasUsuarioColumn('telefono')) {
                $updateFields[] = 'telefono = :telefono';
                $updateParams[':telefono'] = $telefono;
            }

            if (!empty($departamento) && $hasUsuarioColumn('departamento')) {
                $updateFields[] = 'departamento = :departamento';
                $updateParams[':departamento'] = $departamento;
            }

            if (!empty($ciudad) && $hasUsuarioColumn('ciudad')) {
                $updateFields[] = 'ciudad = :ciudad';
                $updateParams[':ciudad'] = $ciudad;
            }

            if (!empty($direccion) && $hasUsuarioColumn('direccion')) {
                $updateFields[] = 'direccion = :direccion';
                $updateParams[':direccion'] = $direccion;
            }

            if (!empty($updateFields)) {
                $sql = 'UPDATE usuarios SET ' . implode(', ', $updateFields) . ' WHERE id = :id';
                $db->execute($sql, $updateParams);
            }

            responder([
                'ok' => true,
                'mensaje' => 'Perfil actualizado correctamente',
            ]);

        case 'clientes/crear':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'MÃ©todo no permitido'], 405);
            }

            $input = leerEntradaJson();
            $nombre = trim((string)($input['nombre'] ?? ''));
            $email = trim((string)($input['email'] ?? ''));
            $password = (string)($input['password'] ?? bin2hex(random_bytes(6)));

            if ($nombre === '' || $email === '') {
                responder(['ok' => false, 'error' => 'nombre y email son requeridos'], 400);
            }

            $existente = $db->select('SELECT id FROM usuarios WHERE email = :email LIMIT 1', [':email' => $email]);
            if (!empty($existente)) {
                responder(['ok' => false, 'error' => 'El email ya estÃ¡ registrado'], 400);
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->execute(
                'INSERT INTO usuarios (email, nombre, contrasena, password_hash, rol, activo) VALUES (:email, :nombre, :contrasena, :password_hash, :rol, 1)',
                [
                    ':email' => $email,
                    ':nombre' => $nombre,
                    ':contrasena' => $hash,
                    ':password_hash' => $hash,
                    ':rol' => 'cliente',
                ]
            );

            $usuarioId = (int)$db->lastInsertId();
            $db->execute(
                'INSERT IGNORE INTO clientes_saldo (usuario_id, saldo) VALUES (:usuario_id, 0)',
                [':usuario_id' => $usuarioId]
            );

            responder([
                'ok' => true,
                'id' => $usuarioId,
                'mensaje' => 'Cliente creado correctamente',
            ]);

        case 'dashboard/resumen':
            $hoy = date('Y-m-d');
            $ordenColumns = array_column($db->select('SHOW COLUMNS FROM ordenes'), 'Field');
            $hasUsuarioOrden = in_array('usuario_id', $ordenColumns, true);
            // Usar creado_en (columna que siempre existe con DEFAULT CURRENT_TIMESTAMP)
            $fechaExprO = 'o.creado_en';
            $estadosActivos = "'pendiente','pendiente_cod','confirmado','pagado','en_preparacion','en_transito'";

            $ventasHoy = $db->select(
                "SELECT COUNT(*) AS pedidos, COALESCE(SUM(total), 0) AS ventas FROM ordenes WHERE DATE(creado_en) = :hoy",
                [':hoy' => $hoy]
            )[0];
            $entregadosHoy = $db->select(
                "SELECT COUNT(*) AS total, COALESCE(SUM(o.total), 0) AS ventas FROM ordenes o JOIN rastreo_ordenes r ON r.orden_id = o.id WHERE r.estado = 'entregado' AND DATE(r.fecha) = :hoy",
                [':hoy' => $hoy]
            )[0];
            $pedidosPendientes = $db->select("SELECT COUNT(*) AS total FROM ordenes WHERE estado IN ({$estadosActivos})")[0]['total'] ?? 0;
            $stockCritico = $db->select('SELECT id, sku, nombre, stock FROM productos WHERE stock <= 5 ORDER BY stock ASC, nombre ASC');
            $alertas = $db->select('SELECT id, tipo, nivel, titulo, descripcion, datos_extra, creado_en FROM alertas_admin WHERE leida = 0 ORDER BY creado_en DESC LIMIT 10');
            $clientesTotal = $db->select("SELECT COUNT(*) AS total FROM usuarios WHERE rol = 'cliente'")[0]['total'] ?? 0;
            $kycPendientes = $db->select("SELECT COUNT(*) AS total FROM kyc_solicitudes WHERE estado IN ('pendiente','pendiente_documento','documento_subido','en_revision')")[0]['total'] ?? 0;
            $trm = (float)obtenerConfiguracion($db, 'trm', 4000);
            $precioOroGramo = (float)obtenerConfiguracion($db, 'precio_oro_gramo', 250000);
            $ultimasOrdenesSql = "SELECT o.id, o.estado, o.total, {$fechaExprO} AS fecha_creacion";
            $ultimasOrdenesSql .= $hasUsuarioOrden ? ", u.nombre AS cliente, u.email" : ", '' AS cliente, '' AS email";
            $ultimasOrdenesSql .= " FROM ordenes o";
            $ultimasOrdenesSql .= $hasUsuarioOrden ? " LEFT JOIN usuarios u ON u.id = o.usuario_id" : "";
            $ultimasOrdenesSql .= " ORDER BY {$fechaExprO} DESC LIMIT 8";

            $reporte = new Reporte();
            $rentabilidadRaw = $reporte->rentabilidadPorCategoria(true);
            $rentabilidad = [];
            foreach ($rentabilidadRaw as $row) {
                $rentab = (float)($row['ganancia_bruta'] ?? 0);
                $margenDecimal = isset($row['margen_porcentual']) ? ((float)$row['margen_porcentual'] / 100) : 0;
                $rentabilidad[] = [
                    'categoria' => $row['categoria'] ?? 'General',
                    'ventas' => (float)($row['ingresos_totales'] ?? 0),
                    'costo' => (float)($row['costo_ventas'] ?? 0),
                    'rentabilidad' => $rentab,
                    'monto' => '', // populated below for frontend display
                    'margen' => $margenDecimal,
                ];
                $idx = count($rentabilidad) - 1;
                $rentabilidad[$idx]['monto'] = '$ ' . number_format($rentab, 0, ',', '.');
                $rentabilidad[$idx]['ventas'] = '$ ' . number_format((float)($row['ingresos_totales'] ?? 0), 0, ',', '.');
                $rentabilidad[$idx]['margen'] = number_format($margenDecimal * 100, 1) . '%';
            }

            responder([
                'ok' => true,
                'data' => [
                'kpis' => [
                        'ventas_hoy' => (float)$ventasHoy['ventas'],
                        'pedidos_hoy' => (int)$ventasHoy['pedidos'],
                        'entregados_hoy' => (int)$entregadosHoy['total'],
                        'ventas_entregadas_hoy' => (float)$entregadosHoy['ventas'],
                        'pedidos_pendientes' => (int)$pedidosPendientes,
                        'stock_critico' => count($stockCritico),
                        'alertas_pendientes' => count($alertas),
                        'clientes' => (int)$clientesTotal,
                        'kyc_pendientes' => (int)$kycPendientes,
                        'trm' => $trm,
                        'precio_oro_gramo' => $precioOroGramo,
                    ],
                    'stock_critico' => $stockCritico,
                    'alertas' => $alertas,
                    'rentabilidad' => $rentabilidad,
                    'ultimas_ordenes' => $db->select($ultimasOrdenesSql),
                ],
            ]);
            // no break — responder() calls exit

        case 'alertas':
            $alerta = new Alerta();
            responder([
                'ok' => true,
                'data' => $alerta->obtenerAlertas(!isset($_GET['todas']) || $_GET['todas'] !== 'true'),
                'estadisticas' => $alerta->obtenerEstadisticas(),
            ]);

        case 'alertas/marcar-leida':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $input = leerEntradaJson();
            if (empty($input['alerta_id'])) {
                responder(['ok' => false, 'error' => 'alerta_id es requerido'], 400);
            }

            $alerta = new Alerta();
            responder([
                'ok' => $alerta->marcarLeida((int)$input['alerta_id']),
            ]);

        case 'kyc/listar':
            $kycColumns = columnasTabla($db, 'kyc_solicitudes');
            $hasTipoDoc = in_array('tipo_documento', $kycColumns, true);
            $hasNumDoc = in_array('numero_documento', $kycColumns, true);
            $sql = "SELECT k.id, k.usuario_id, k.orden_id, k.monto_declarado, k.estado,
                           k.documento_ruta" .
                           ($hasTipoDoc ? ", k.tipo_documento" : ", '' AS tipo_documento") .
                           ($hasNumDoc ? ", k.numero_documento" : ", '' AS numero_documento") . ",
                           k.razon_rechazo, k.creado_en,
                           COALESCE(u.nombre, CONCAT('Usuario #', k.usuario_id)) AS usuario_nombre,
                           u.email AS usuario_email
                    FROM kyc_solicitudes k
                    LEFT JOIN usuarios u ON u.id = k.usuario_id
                    ORDER BY k.creado_en DESC";
            $solicitudes = $db->select($sql);
            responder([
                'ok' => true,
                'data' => $solicitudes,
            ]);

        case 'kyc/estado':
            $usuarioId = (int)($_GET['usuario_id'] ?? 0);
            if ($usuarioId <= 0) {
                responder(['ok' => false, 'error' => 'usuario_id es requerido'], 400);
            }

            $estado = $db->select(
                'SELECT id, estado, documento_ruta, creado_en, actualizado_en FROM kyc_solicitudes WHERE usuario_id = :usuario_id ORDER BY creado_en DESC LIMIT 1',
                [':usuario_id' => $usuarioId]
            );

            responder([
                'ok' => true,
                'data' => $estado[0] ?? null,
            ]);

        case 'kyc/upload':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $usuarioId = (int)($_POST['usuario_id'] ?? 0);
            $tipoDocumento = trim((string)($_POST['tipo_documento'] ?? 'CC'));
            $numeroDocumento = trim((string)($_POST['numero_documento'] ?? ''));
            $monto = (float)($_POST['monto'] ?? 0);

            if ($usuarioId <= 0 || $monto <= 0 || $numeroDocumento === '') {
                responder(['ok' => false, 'error' => 'usuario_id, monto, tipo_documento y numero_documento son requeridos'], 400);
            }

            // Verificar si hay archivo
            if (!isset($_FILES['documento']) || $_FILES['documento']['error'] !== UPLOAD_ERR_OK) {
                responder(['ok' => false, 'error' => 'Archivo de documento requerido'], 400);
            }

            $archivo = $_FILES['documento'];
            $extensionesPermitidas = ['pdf', 'jpg', 'jpeg', 'png'];
            $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));

            if (!in_array($extension, $extensionesPermitidas)) {
                responder(['ok' => false, 'error' => 'Tipo de archivo no permitido. Solo PDF, JPG, PNG'], 400);
            }

            if ($archivo['size'] > 5 * 1024 * 1024) { // 5MB
                responder(['ok' => false, 'error' => 'Archivo demasiado grande. Máximo 5MB'], 400);
            }

            // Crear directorio si no existe
            $directorioUploads = __DIR__ . '/../../storage/app/kyc/';
            if (!is_dir($directorioUploads)) {
                mkdir($directorioUploads, 0755, true);
            }

            // Generar nombre único para el archivo
            $nombreArchivo = 'kyc_' . $usuarioId . '_' . time() . '.' . $extension;
            $rutaCompleta = $directorioUploads . $nombreArchivo;

            if (!move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
                responder(['ok' => false, 'error' => 'Error al guardar el archivo'], 500);
            }

            // Guardar en base de datos
            $db->execute(
                'INSERT INTO kyc_solicitudes (usuario_id, orden_id, monto_declarado, tipo_documento, numero_documento, documento_ruta, estado) VALUES (:usuario_id, NULL, :monto, :tipo, :numero, :ruta, :estado)',
                [
                    ':usuario_id' => $usuarioId,
                    ':monto' => $monto,
                    ':tipo' => $tipoDocumento,
                    ':numero' => $numeroDocumento,
                    ':ruta' => $nombreArchivo,
                    ':estado' => 'documento_subido',
                ]
            );

            $kycId = (int)$db->lastInsertId();

            // Crear alerta para admin
            $db->execute(
                'INSERT INTO alertas_admin (tipo, nivel, titulo, descripcion, datos_extra) VALUES (:tipo, :nivel, :titulo, :descripcion, :datos_extra)',
                [
                    ':tipo' => 'discrepancia_recaudo',
                    ':nivel' => 'info',
                    ':titulo' => 'Nueva solicitud KYC con documento',
                    ':descripcion' => "Usuario {$usuarioId} subió documento KYC para revisión.",
                    ':datos_extra' => json_encode([
                        'kyc_id' => $kycId,
                        'usuario_id' => $usuarioId,
                        'monto' => $monto,
                        'archivo' => $nombreArchivo,
                        'estado' => 'documento_subido',
                    ], JSON_UNESCAPED_UNICODE),
                ]
            );

            responder([
                'ok' => true,
                'kyc_id' => $kycId,
                'archivo' => $nombreArchivo,
                'estado' => 'documento_subido',
            ]);

        case 'kyc/solicitar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $input = leerEntradaJson();
            $usuarioId = (int)($input['usuario_id'] ?? 0);
            $monto = (float)($input['monto'] ?? 0);
            $tipoDocumento = trim((string)($input['tipo_documento'] ?? 'CC'));
            $numeroDocumento = trim((string)($input['numero_documento'] ?? ''));

            if ($usuarioId <= 0 || $monto <= 0 || $numeroDocumento === '') {
                responder(['ok' => false, 'error' => 'usuario_id, monto, tipo_documento y numero_documento son requeridos'], 400);
            }

            $db->execute(
                'INSERT INTO kyc_solicitudes (usuario_id, orden_id, monto_declarado, tipo_documento, numero_documento, documento_ruta, estado) VALUES (:usuario_id, NULL, :monto, :tipo, :numero, :ruta, :estado)',
                [
                    ':usuario_id' => $usuarioId,
                    ':monto' => $monto,
                    ':tipo' => $tipoDocumento,
                    ':numero' => $numeroDocumento,
                    ':ruta' => null,
                    ':estado' => 'pendiente_documento',
                ]
            );

            $kycId = (int)$db->lastInsertId();
            $db->execute(
                'INSERT INTO alertas_admin (tipo, nivel, titulo, descripcion, datos_extra) VALUES (:tipo, :nivel, :titulo, :descripcion, :datos_extra)',
                [
                    ':tipo' => 'discrepancia_recaudo',
                    ':nivel' => 'info',
                    ':titulo' => 'Nueva solicitud KYC recibida',
                    ':descripcion' => "Usuario {$usuarioId} inició una solicitud KYC y debe cargar documento.",
                    ':datos_extra' => json_encode([
                        'kyc_id' => $kycId,
                        'usuario_id' => $usuarioId,
                        'monto' => $monto,
                        'estado' => 'pendiente_documento',
                    ], JSON_UNESCAPED_UNICODE),
                ]
            );

            responder([
                'ok' => true,
                'kyc_id' => $kycId,
                'estado' => 'pendiente_documento',
            ]);

        case 'kyc/evaluar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $input = leerEntradaJson();
            if (empty($input['usuario_id']) || empty($input['orden_id']) || empty($input['monto'])) {
                responder(['ok' => false, 'error' => 'Campos requeridos: usuario_id, orden_id, monto'], 400);
            }

            responder(KYC::evaluarNecesidad((int)$input['usuario_id'], (int)$input['orden_id'], (float)$input['monto']));

        case 'kyc/actualizar-estado':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $input = leerEntradaJson();
            $solicitudId = (int)($input['solicitud_id'] ?? 0);
            $nuevoEstado = trim((string)($input['estado'] ?? ''));
            $razon = trim((string)($input['razon'] ?? ''));
            $adminId = (int)($input['admin_id'] ?? 1);

            if ($solicitudId <= 0 || $nuevoEstado === '') {
                responder(['ok' => false, 'error' => 'solicitud_id y estado son requeridos'], 400);
            }

            try {
                $kycModel = new KYC();

                if ($nuevoEstado === 'aprobado' || $nuevoEstado === 'rechazado') {
                    $kycModel->cambiarEstado($solicitudId, 'en_revision', $adminId, null);
                }
                $kycModel->cambiarEstado($solicitudId, $nuevoEstado, $adminId, $razon !== '' ? $razon : null);

                $solicitud = KYC::obtenerPorId($solicitudId);
                if ($solicitud) {
                    $usuario = $db->select('SELECT email, nombre FROM usuarios WHERE id = :id LIMIT 1', [':id' => (int)$solicitud['usuario_id']]);
                    if (!empty($usuario)) {
                        try {
                            $emailService = new \LuxorCollection\Services\EmailService();
                            $emailService->notificarEstadoKYC(
                                $usuario[0]['email'],
                                $usuario[0]['nombre'],
                                strtoupper($nuevoEstado),
                                $razon !== '' ? $razon : null
                            );
                        } catch (Throwable $emailError) {
                            // no-op: el cambio de estado ya fue aplicado
                        }
                    }
                }

                responder([
                    'ok' => true,
                    'solicitud_id' => $solicitudId,
                    'estado' => $nuevoEstado,
                ]);
            } catch (Throwable $e) {
                responder([
                    'ok' => false,
                    'error' => 'No se pudo actualizar estado KYC',
                    'detalle' => $e->getMessage(),
                ], 400);
            }

        case 'kyc/documento':
            $solicitudId = (int)($_GET['solicitud_id'] ?? 0);
            if ($solicitudId <= 0) {
                responder(['ok' => false, 'error' => 'solicitud_id es requerido'], 400);
            }
            $usuarioAuth = $validacion['usuario'] ?? null;
            $esAdmin = $usuarioAuth && ($usuarioAuth['rol'] ?? '') === 'admin';
            if (!$esAdmin) {
                $rowOwnership = $db->select(
                    'SELECT id FROM kyc_solicitudes WHERE id = :id AND usuario_id = :uid LIMIT 1',
                    [':id' => $solicitudId, ':uid' => $usuarioAuth['usuario_id'] ?? 0]
                );
                if (empty($rowOwnership)) {
                    responder(['ok' => false, 'error' => 'Documento no encontrado'], 404);
                }
            }
            $row = $db->select('SELECT documento_ruta FROM kyc_solicitudes WHERE id = :id LIMIT 1', [':id' => $solicitudId]);
            if (empty($row) || empty($row[0]['documento_ruta'])) {
                responder(['ok' => false, 'error' => 'Documento no encontrado'], 404);
            }
            $archivo = basename($row[0]['documento_ruta']);
            $directorioKyc = __DIR__ . '/../../storage/app/kyc/';
            $rutaArchivo = $directorioKyc . $archivo;
            if (!file_exists($rutaArchivo)) {
                responder(['ok' => false, 'error' => 'Archivo fisico no encontrado en el servidor'], 404);
            }
            $ext = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
            $mimeTypes = [
                'pdf' => 'application/pdf',
                'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
                'png' => 'image/png', 'gif' => 'image/gif',
                'webp' => 'image/webp',
            ];
            $mime = $mimeTypes[$ext] ?? mime_content_type($rutaArchivo) ?: 'application/octet-stream';
            header('Content-Type: ' . $mime);
            header('Content-Disposition: inline; filename="' . $archivo . '"');
            header('Content-Length: ' . filesize($rutaArchivo));
            header('Cache-Control: private, max-age=3600');
            header('X-Content-Type-Options: nosniff');
            readfile($rutaArchivo);
            exit;

        case 'kyc/eliminar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            $input = leerEntradaJson();
            $solicitudId = (int)($input['solicitud_id'] ?? 0);
            if ($solicitudId <= 0) {
                responder(['ok' => false, 'error' => 'solicitud_id es requerido'], 400);
            }
            $usuarioAuth = $validacion['usuario'] ?? null;
            $esAdmin = $usuarioAuth && ($usuarioAuth['rol'] ?? '') === 'admin';
            if (!$esAdmin) {
                $rowOwnership = $db->select(
                    'SELECT id FROM kyc_solicitudes WHERE id = :id AND usuario_id = :uid LIMIT 1',
                    [':id' => $solicitudId, ':uid' => $usuarioAuth['usuario_id'] ?? 0]
                );
                if (empty($rowOwnership)) {
                    responder(['ok' => false, 'error' => 'Solicitud no encontrada'], 404);
                }
            }
            $row = $db->select('SELECT documento_ruta FROM kyc_solicitudes WHERE id = :id LIMIT 1', [':id' => $solicitudId]);
            if (!empty($row) && !empty($row[0]['documento_ruta'])) {
                $directorioKyc = __DIR__ . '/../../storage/app/kyc/';
                $rutaArchivo = $directorioKyc . basename($row[0]['documento_ruta']);
                if (file_exists($rutaArchivo)) {
                    unlink($rutaArchivo);
                }
            }
            $db->execute(
                "UPDATE kyc_solicitudes SET documento_ruta = NULL, estado = 'pendiente_documento', intentos_upload = COALESCE(intentos_upload, 0) + 1 WHERE id = :id",
                [':id' => $solicitudId]
            );
            responder(['ok' => true, 'message' => 'Documento eliminado correctamente']);

        case 'kyc/reemplazar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            $solicitudId = (int)($_POST['solicitud_id'] ?? 0);
            if ($solicitudId <= 0) {
                responder(['ok' => false, 'error' => 'solicitud_id es requerido'], 400);
            }
            $usuarioAuth = $validacion['usuario'] ?? null;
            $esAdmin = $usuarioAuth && ($usuarioAuth['rol'] ?? '') === 'admin';
            if (!$esAdmin) {
                $rowOwnership = $db->select(
                    'SELECT id FROM kyc_solicitudes WHERE id = :id AND usuario_id = :uid LIMIT 1',
                    [':id' => $solicitudId, ':uid' => $usuarioAuth['usuario_id'] ?? 0]
                );
                if (empty($rowOwnership)) {
                    responder(['ok' => false, 'error' => 'Solicitud no encontrada'], 404);
                }
            }
            if (!isset($_FILES['documento']) || $_FILES['documento']['error'] !== UPLOAD_ERR_OK) {
                responder(['ok' => false, 'error' => 'Archivo de documento requerido'], 400);
            }
            $archivo = $_FILES['documento'];
            $extensionesPermitidas = ['pdf', 'jpg', 'jpeg', 'png'];
            $extension = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, $extensionesPermitidas)) {
                responder(['ok' => false, 'error' => 'Tipo de archivo no permitido. Solo PDF, JPG, PNG'], 400);
            }
            if ($archivo['size'] > 5 * 1024 * 1024) {
                responder(['ok' => false, 'error' => 'Archivo demasiado grande. Máximo 5MB'], 400);
            }
            $row = $db->select('SELECT usuario_id, documento_ruta FROM kyc_solicitudes WHERE id = :id LIMIT 1', [':id' => $solicitudId]);
            if (empty($row)) {
                responder(['ok' => false, 'error' => 'Solicitud no encontrada'], 404);
            }
            $directorioKyc = __DIR__ . '/../../storage/app/kyc/';
            if (!empty($row[0]['documento_ruta'])) {
                $rutaVieja = $directorioKyc . basename($row[0]['documento_ruta']);
                if (file_exists($rutaVieja)) {
                    unlink($rutaVieja);
                }
            }
            $usuarioId = $row[0]['usuario_id'];
            $nombreArchivo = 'kyc_' . $usuarioId . '_' . time() . '.' . $extension;
            $rutaCompleta = $directorioKyc . $nombreArchivo;
            if (!move_uploaded_file($archivo['tmp_name'], $rutaCompleta)) {
                responder(['ok' => false, 'error' => 'Error al guardar el archivo'], 500);
            }
            $db->execute(
                "UPDATE kyc_solicitudes SET documento_ruta = :ruta, estado = 'documento_subido', intentos_upload = COALESCE(intentos_upload, 0) + 1 WHERE id = :id",
                [':ruta' => $nombreArchivo, ':id' => $solicitudId]
            );
            responder(['ok' => true, 'message' => 'Documento reemplazado correctamente', 'archivo' => $nombreArchivo]);

        case 'kyc/reutilizar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            $input = leerEntradaJson();
            $usuarioId = (int)($input['usuario_id'] ?? 0);
            $solicitudExistenteId = (int)($input['solicitud_id'] ?? 0);
            $monto = (float)($input['monto'] ?? 0);
            if ($usuarioId <= 0 || $solicitudExistenteId <= 0 || $monto <= 0) {
                responder(['ok' => false, 'error' => 'Campos requeridos: usuario_id, solicitud_id, monto'], 400);
            }
            $usuarioAuth = $validacion['usuario'] ?? null;
            $esAdmin = $usuarioAuth && ($usuarioAuth['rol'] ?? '') === 'admin';
            if (!$esAdmin && ($usuarioAuth['usuario_id'] ?? 0) !== $usuarioId) {
                responder(['ok' => false, 'error' => 'No autorizado'], 403);
            }
            $existente = $db->select(
                'SELECT tipo_documento, numero_documento, documento_ruta FROM kyc_solicitudes WHERE id = :id AND usuario_id = :uid AND documento_ruta IS NOT NULL LIMIT 1',
                [':id' => $solicitudExistenteId, ':uid' => $usuarioId]
            );
            if (empty($existente)) {
                responder(['ok' => false, 'error' => 'Documento de referencia no encontrado'], 404);
            }
            $db->execute(
                'INSERT INTO kyc_solicitudes (usuario_id, orden_id, monto_declarado, tipo_documento, numero_documento, documento_ruta, estado) VALUES (:usuario_id, NULL, :monto, :tipo, :numero, :ruta, :estado)',
                [
                    ':usuario_id' => $usuarioId,
                    ':monto' => $monto,
                    ':tipo' => $existente[0]['tipo_documento'],
                    ':numero' => $existente[0]['numero_documento'],
                    ':ruta' => $existente[0]['documento_ruta'],
                    ':estado' => 'documento_subido',
                ]
            );
            $nuevoId = (int)$db->lastInsertId();
            $db->execute(
                'INSERT INTO alertas_admin (tipo, nivel, titulo, descripcion, datos_extra) VALUES (:tipo, :nivel, :titulo, :descripcion, :datos_extra)',
                [
                    ':tipo' => 'discrepancia_recaudo',
                    ':nivel' => 'info',
                    ':titulo' => 'Nueva solicitud KYC con documento reutilizado',
                    ':descripcion' => "Usuario {$usuarioId} reutilizó documento de solicitud #{$solicitudExistenteId}.",
                    ':datos_extra' => json_encode([
                        'kyc_id' => $nuevoId,
                        'usuario_id' => $usuarioId,
                        'solicitud_origen' => $solicitudExistenteId,
                        'monto' => $monto,
                        'estado' => 'documento_subido',
                    ], JSON_UNESCAPED_UNICODE),
                ]
            );
            responder([
                'ok' => true,
                'kyc_id' => $nuevoId,
                'estado' => 'documento_subido',
                'message' => 'Documento reutilizado correctamente',
            ]);

        case 'conciliacion/reporte':
            $conciliacion = new Conciliacion();
            $fecha = $_GET['fecha'] ?? date('Y-m-d');
            $mes = $_GET['mes'] ?? null;

            if ($mes) {
                $inicio = $mes . '-01';
                $fin = date('Y-m-t', strtotime($inicio));
                $resumen = $db->select(
                    'SELECT fecha, total_registros, total_correctos, total_con_discrepancia FROM conciliaciones_diarias WHERE fecha BETWEEN :inicio AND :fin ORDER BY fecha DESC',
                    [':inicio' => $inicio, ':fin' => $fin]
                );

                responder([
                    'ok' => true,
                    'mes' => $mes,
                    'data' => $resumen,
                ]);
            }

            responder([
                'ok' => true,
                'fecha' => $fecha,
                'data' => $conciliacion->conciliarDia($fecha),
            ]);

        case 'conciliacion/importar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'MÃ©todo no permitido'], 405);
            }

            if (!isset($_FILES['csv']) || $_FILES['csv']['error'] !== UPLOAD_ERR_OK) {
                responder(['ok' => false, 'error' => 'Archivo CSV requerido'], 400);
            }

            $uploadDir = __DIR__ . '/../../storage/app/temp/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            $filename = $uploadDir . uniqid('recaudos_', true) . '.csv';
            if (!move_uploaded_file($_FILES['csv']['tmp_name'], $filename)) {
                responder(['ok' => false, 'error' => 'No se pudo guardar el archivo temporal'], 500);
            }

            try {
                $conciliacion = new Conciliacion();
                $resultado = $conciliacion->importarCSV($filename);
            } finally {
                if (file_exists($filename)) {
                    unlink($filename);
                }
            }

            responder([
                'ok' => true,
                'importados' => $resultado['importados'],
                'errores' => $resultado['errores'],
            ]);

        case 'reportes/rentabilidad':
            $reporte = new Reporte();
            $raw = $reporte->rentabilidadPorCategoria(isset($_GET['forzar']) && $_GET['forzar'] === 'true');
            $data = [];

            foreach ($raw as $row) {
                $data[] = [
                    'categoria' => $row['categoria'] ?? 'General',
                    'rentabilidad' => (float)($row['ganancia_bruta'] ?? 0),
                    'margen' => isset($row['margen_porcentual']) ? ((float)$row['margen_porcentual'] / 100) : 0,
                ];
            }

            responder([
                'ok' => true,
                'data' => $data,
            ]);

        case 'reportes/exportar':
            $reporte = new Reporte();
            $filename = $reporte->exportarCSV();

            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="rentabilidad_productos.csv"');
            header('Cache-Control: no-cache, must-revalidate');
            readfile($filename);
            exit;

        case 'validaciones/cod':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $input = leerEntradaJson();
            if (empty($input['ciudad'])) {
                responder(['ok' => false, 'error' => 'ciudad es requerido'], 400);
            }

            $coordinadora = new CoordinadoraAPI();
            $resultado = $coordinadora->validarCOD((string)$input['ciudad']);
            responder(['ok' => true] + $resultado);

        case 'validaciones/ciudades':
            $coordinadora = new CoordinadoraAPI();
            $ciudades = $coordinadora->obtenerCiudadesDisponibles();
            responder([
                'ok' => true,
                'data' => $ciudades,
            ]);

        case 'pagos/simular':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $notificador = new Notificador();
            $input = leerEntradaJson();
            $usuarioId = (int)($input['usuario_id'] ?? 0);
            $metodo = strtolower((string)($input['metodo'] ?? 'tarjeta'));
            $items = $input['items'] ?? [];

            if ($usuarioId <= 0 || !is_array($items) || count($items) === 0) {
                responder(['ok' => false, 'error' => 'usuario_id e items son requeridos'], 400);
            }

            if (!in_array($metodo, ['tarjeta', 'pse', 'cod'], true)) {
                responder(['ok' => false, 'error' => 'metodo inválido'], 400);
            }

            $detalle = [];
            $total = 0.0;

            foreach ($items as $item) {
                $productoId = (int)($item['producto_id'] ?? 0);
                $cantidad = (int)($item['cantidad'] ?? 0);

                if ($productoId <= 0 || $cantidad <= 0) {
                    responder(['ok' => false, 'error' => 'Items inválidos'], 400);
                }

                $productoRow = $db->select(
                    'SELECT id, nombre, precio FROM productos WHERE id = :id LIMIT 1',
                    [':id' => $productoId]
                );

                if (empty($productoRow)) {
                    responder(['ok' => false, 'error' => "Producto {$productoId} no encontrado"], 404);
                }

                $precioUnitario = (float)$productoRow[0]['precio'];
                $subtotal = $precioUnitario * $cantidad;
                $total += $subtotal;

                $detalle[] = [
                    'producto_id' => $productoId,
                    'nombre' => $productoRow[0]['nombre'],
                    'cantidad' => $cantidad,
                    'precio_unitario' => $precioUnitario,
                    'subtotal' => $subtotal,
                ];
            }

            $umbralKyc = (float)obtenerConfiguracion($db, 'kyc_umbral', 5000000);
            if ($total >= $umbralKyc) {
                $aprobado = $db->select(
                    "SELECT id FROM kyc_solicitudes WHERE usuario_id = :usuario_id AND estado = 'aprobado' ORDER BY creado_en DESC LIMIT 1",
                    [':usuario_id' => $usuarioId]
                );

                if (empty($aprobado)) {
                    responder([
                        'ok' => false,
                        'error' => 'KYC requerido para compras de alto valor',
                        'requires_kyc' => true,
                        'total' => $total,
                        'umbral' => $umbralKyc,
                    ], 403);
                }
            }

            $saldoRow = $db->select(
                'SELECT saldo FROM clientes_saldo WHERE usuario_id = :usuario_id LIMIT 1',
                [':usuario_id' => $usuarioId]
            );

            $saldoActual = isset($saldoRow[0]['saldo']) ? (float)$saldoRow[0]['saldo'] : 0.0;

            if (empty($saldoRow)) {
                $db->execute(
                    'INSERT IGNORE INTO clientes_saldo (usuario_id, saldo) VALUES (:usuario_id, :saldo)',
                    [':usuario_id' => $usuarioId, ':saldo' => $saldoActual]
                );
            }

            $estado = $metodo === 'cod' ? 'pendiente_cod' : 'confirmado';

            // Solo verificar/descontar saldo interno para método 'saldo' (crédito interno)
            // Tarjeta y PSE son métodos externos, no requieren saldo interno
            if ($metodo === 'saldo' && $saldoActual < $total) {
                responder([
                    'ok' => false,
                    'error' => 'Saldo insuficiente',
                    'saldo_actual' => $saldoActual,
                    'total' => $total,
                ], 400);
            }

            if ($metodo === 'saldo') {
                $saldoActual = $saldoActual - $total;
                $db->execute(
                    'UPDATE clientes_saldo SET saldo = :saldo WHERE usuario_id = :usuario_id',
                    [':saldo' => $saldoActual, ':usuario_id' => $usuarioId]
                );
            }

            $db->execute(
                'INSERT INTO pagos_simulados (usuario_id, metodo, total, estado, detalle_json) VALUES (:usuario_id, :metodo, :total, :estado, :detalle)',
                [
                    ':usuario_id' => $usuarioId,
                    ':metodo' => $metodo,
                    ':total' => $total,
                    ':estado' => $estado,
                    ':detalle' => json_encode($detalle, JSON_UNESCAPED_UNICODE),
                ]
            );

            $pagoId = (int)$db->lastInsertId();

            // 🔹 Crear orden real en tabla ordenes (con detección de columnas)
            $numeroOrden = 'ORD-' . date('YmdHis') . '-' . $usuarioId;
            $ordenColumns = array_column($db->select('SHOW COLUMNS FROM ordenes'), 'Field');
            $ordenCol = static fn(string $col): bool => in_array($col, $ordenColumns, true);
            $ordenInsertCols = ['producto_id', 'cantidad', 'precio_unitario', 'subtotal', 'total', 'estado'];
            $ordenInsertVals = [
                ':producto_id' => !empty($detalle) ? $detalle[0]['producto_id'] : 0,
                ':cantidad' => !empty($detalle) ? array_sum(array_column($detalle, 'cantidad')) : 0,
                ':precio_unitario' => !empty($detalle) ? $detalle[0]['precio_unitario'] : 0,
                ':subtotal' => $total,
                ':total' => $total,
                ':estado' => $estado,
            ];
            if ($ordenCol('usuario_id')) {
                $ordenInsertCols[] = 'usuario_id';
                $ordenInsertVals[':usuario_id'] = $usuarioId;
            }
            if ($ordenCol('metodo_pago')) {
                $ordenInsertCols[] = 'metodo_pago';
                $ordenInsertVals[':metodo_pago'] = $metodo;
            }
            if ($ordenCol('numero_orden')) {
                $ordenInsertCols[] = 'numero_orden';
                $ordenInsertVals[':numero_orden'] = $numeroOrden;
            }
            $db->execute(
                'INSERT INTO ordenes (' . implode(', ', $ordenInsertCols) . ') VALUES (' . implode(', ', array_keys($ordenInsertVals)) . ')',
                $ordenInsertVals
            );
            
            $ordenId = (int)$db->lastInsertId();
            
            // 🔹 Crear registro inicial de rastreo
            $estadoInicial = $metodo === 'cod' ? 'pendiente_cod' : 'confirmado';
            $db->execute(
                'INSERT INTO rastreo_ordenes (orden_id, estado, descripcion) VALUES (:orden_id, :estado, :descripcion)',
                [
                    ':orden_id' => $ordenId,
                    ':estado' => $estadoInicial,
                    ':descripcion' => 'Pedido confirmado y en preparación',
                ]
            );

            // Notificar al admin
            $db->execute(
                'INSERT INTO alertas_admin (tipo, nivel, titulo, descripcion, datos_extra) VALUES (:tipo, :nivel, :titulo, :descripcion, :datos_extra)',
                [
                    ':tipo' => 'discrepancia_recaudo',
                    ':nivel' => 'info',
                    ':titulo' => 'Nuevo pago recibido',
                    ':descripcion' => "Pago ID {$pagoId} registrado: Cliente {$usuarioId}, Total {$total} COP, Método {$metodo}, Estado {$estado}.",
                    ':datos_extra' => json_encode([
                        'pago_id' => $pagoId,
                        'usuario_id' => $usuarioId,
                        'metodo' => $metodo,
                        'total' => $total,
                        'estado' => $estado,
                    ], JSON_UNESCAPED_UNICODE),
                ]
            );

            // Obtener email del usuario
            $usuarioRow = $db->select('SELECT email, nombre FROM usuarios WHERE id = :id LIMIT 1', [':id' => $usuarioId]);
            if (!empty($usuarioRow)) {
                // 🔹 USAR el email del formulario si viene, si no usar el de la BD
                $checkoutEmail = trim((string)($input['checkout']['email'] ?? ''));
                if (filter_var($checkoutEmail, FILTER_VALIDATE_EMAIL)) {
                    $emailCliente = $checkoutEmail;
                } else {
                    $emailCliente = $usuarioRow[0]['email'];
                }

                $nombreCliente = trim((string)($input['checkout']['nombre'] ?? $usuarioRow[0]['nombre']));

                // Enviar notificación de recaudo AL EMAIL DEL FORMULARIO
                $notificador->notificarRecaudo($emailCliente, $nombreCliente, $pagoId, $total);

                // Enviar alerta al admin
                $notificador->encolar('admin@luxor.com', 'Nuevo Pago', "Pago ID: $pagoId - Orden: $numeroOrden - Cliente: $nombreCliente - Email: $emailCliente - Total: $total COP - Método: $metodo");
                
                // 🔹 PROCESAR LA COLA DE NOTIFICACIONES INMEDIATAMENTE
                $notificador->procesarCola();

                // 🔹 ENVIAR CONFIRMACIÓN DE PEDIDO FORMAL VIA EMAIL SERVICE
                try {
                    $emailService = new \LuxorCollection\Services\EmailService();
                    $itemsForEmail = array_map(function($item) {
                        return [
                            'nombre' => $item['nombre'],
                            'cantidad' => $item['cantidad'],
                            'precio' => $item['precio_unitario'],
                        ];
                    }, $detalle);
                    $emailService->enviarConfirmacionPedido(
                        $emailCliente,
                        $nombreCliente,
                        $numeroOrden,
                        $total,
                        $itemsForEmail
                    );
                } catch (Throwable $e) {
                    // No bloquear la orden si falla el email
                    error_log("[Email] Error enviando confirmacion: " . $e->getMessage());
                }
            }

            responder([
                'ok' => true,
                'pago_id' => $pagoId,
                'orden_id' => $ordenId,
                'numero_orden' => $numeroOrden,
                'estado' => $estado,
                'total' => $total,
                'saldo_actual' => $saldoActual,
                'detalle' => $detalle,
            ]);

        case 'precios/historial-proveedores':
            $service = new PrecioMercadoService();
            responder([
                'ok' => true,
                'data' => $service->obtenerHistorialProveedores(),
            ]);

        // ENDPOINTS DE RASTREO
        case 'ordenes':
            if ($metodo !== 'GET') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $usuarioId = (int)($_GET['usuario_id'] ?? 0);
            $ordenId = (int)($_GET['id'] ?? 0);
            $estadoFiltro = trim((string)($_GET['estado'] ?? ''));
            $ordenColumns = array_column($db->select('SHOW COLUMNS FROM ordenes'), 'Field');
            $hasOrdenColumn = static fn(string $column): bool => in_array($column, $ordenColumns, true);
            $numeroOrdenExpr = $hasOrdenColumn('numero_orden') ? "COALESCE(o.numero_orden, CONCAT('ORD-', o.id))" : "CONCAT('ORD-', o.id)";
            $metodoPagoExpr = $hasOrdenColumn('metodo_pago') ? "COALESCE(o.metodo_pago, '')" : "''";
            $guiaExpr = $hasOrdenColumn('guia_transporte') ? "COALESCE(o.guia_transporte, CONCAT('GUA-', o.id))" : "CONCAT('GUA-', o.id)";
            $fechaExpr = $hasOrdenColumn('fecha_creacion') ? 'COALESCE(o.fecha_creacion, o.creado_en)' : 'o.creado_en';
            $usuarioSelect = $hasOrdenColumn('usuario_id') ? 'u.nombre AS cliente, u.email' : "'' AS cliente, '' AS email";
            $usuarioJoin = $hasOrdenColumn('usuario_id') ? 'LEFT JOIN usuarios u ON u.id = o.usuario_id' : '';

            if ($ordenId > 0) {
                $sql = "SELECT o.id,
                               {$numeroOrdenExpr} AS numero_orden,
                               o.estado,
                               o.total,
                               {$metodoPagoExpr} AS metodo_pago,
                               {$guiaExpr} AS guia_transporte,
                               {$fechaExpr} AS fecha_creacion,
                               o.creado_en,
                               o.producto_id,
                               o.cantidad,
                               o.precio_unitario,
                               p.nombre AS producto_nombre,
                               {$usuarioSelect}
                        FROM ordenes o
                        LEFT JOIN productos p ON p.id = o.producto_id
                        {$usuarioJoin}
                        WHERE o.id = :id";
                $params = [':id' => $ordenId];
                if ($usuarioId > 0 && $hasOrdenColumn('usuario_id')) {
                    $sql .= ' AND o.usuario_id = :usuario_id';
                    $params[':usuario_id'] = $usuarioId;
                }
                $sql .= ' LIMIT 1';
                $ordenes = $db->select($sql, $params);
            } else {
                $params = [];
                $where = [];

                if ($usuarioId > 0 && $hasOrdenColumn('usuario_id')) {
                    $where[] = 'o.usuario_id = :usuario_id';
                    $params[':usuario_id'] = $usuarioId;
                }

                if ($estadoFiltro !== '' && $estadoFiltro !== 'todos' && $estadoFiltro !== 'undefined') {
                    $where[] = 'o.estado = :estado';
                    $params[':estado'] = $estadoFiltro;
                }

                $sql = "SELECT o.id,
                               {$numeroOrdenExpr} AS numero_orden,
                               o.estado,
                               o.total,
                               {$metodoPagoExpr} AS metodo_pago,
                               {$guiaExpr} AS guia_transporte,
                               {$fechaExpr} AS fecha_creacion,
                               o.creado_en,
                               o.producto_id,
                               o.cantidad,
                               o.precio_unitario,
                               p.nombre AS producto_nombre,
                               {$usuarioSelect}
                        FROM ordenes o
                        LEFT JOIN productos p ON p.id = o.producto_id
                        {$usuarioJoin}";

                if (!empty($where)) {
                    $sql .= ' WHERE ' . implode(' AND ', $where);
                }

                $sql .= " ORDER BY {$fechaExpr} DESC LIMIT 100";
                $ordenes = $db->select($sql, $params);
            }

            responder([
                'ok' => true,
                'data' => $ordenes,
            ]);

        case 'rastreo/orden':
            if ($metodo !== 'GET') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            
            $ordenId = (int)($_GET['orden_id'] ?? 0);
            if ($ordenId <= 0) {
                responder(['ok' => false, 'error' => 'orden_id requerido'], 400);
            }
            
            $rastreo = $db->select(
                'SELECT id, orden_id, estado, descripcion, fecha FROM rastreo_ordenes WHERE orden_id = :orden_id ORDER BY fecha ASC',
                [':orden_id' => $ordenId]
            );
            
            responder([
                'ok' => true,
                'data' => $rastreo,
            ]);

        case 'rastreo/actualizar':
            if ($metodo !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $notificador = new Notificador();
            $input = leerEntradaJson();
            $ordenId = (int)($input['orden_id'] ?? 0);
            $estado = trim((string)($input['estado'] ?? ''));
            $descripcion = trim((string)($input['descripcion'] ?? ''));
            $numeroGuia = trim((string)($input['guia_transporte'] ?? ''));
            
            $descripcionesEstado = [
                'pendiente_cod' => 'Pedido registrado, pendiente de pago contraentrega.',
                'confirmado' => 'Tu pedido ha sido confirmado y está siendo preparado.',
                'en_preparacion' => 'Tu pedido está siendo preparado para envío.',
                'en_transito' => 'Tu pedido ha sido entregado a la transportadora.',
                'entregado' => 'Tu pedido ha sido entregado exitosamente. ¡Gracias por tu compra!',
            ];
            
            if ($ordenId <= 0 || empty($estado)) {
                responder(['ok' => false, 'error' => 'orden_id y estado requeridos'], 400);
            }
            
            // Verificar que la orden existe
            $ordenColumns = array_column($db->select('SHOW COLUMNS FROM ordenes'), 'Field');
            $hasOrdenColumn = static fn(string $column): bool => in_array($column, $ordenColumns, true);
            $numeroOrdenExpr = $hasOrdenColumn('numero_orden') ? "COALESCE(numero_orden, CONCAT('ORD-', id)) AS numero_orden" : "CONCAT('ORD-', id) AS numero_orden";
            $usuarioIdExpr = $hasOrdenColumn('usuario_id') ? 'usuario_id' : 'NULL AS usuario_id';
            $guiaExpr = $hasOrdenColumn('guia_transporte') ? 'guia_transporte' : "'' AS guia_transporte";
            $orden = $db->select("SELECT id, {$numeroOrdenExpr}, {$usuarioIdExpr}, {$guiaExpr}, total FROM ordenes WHERE id = :id LIMIT 1", [':id' => $ordenId]);
            if (empty($orden)) {
                responder(['ok' => false, 'error' => 'Orden no encontrada'], 404);
            }
            
            // Guardar número de guía si se proporciona
            if ($numeroGuia !== '' && $hasOrdenColumn('guia_transporte')) {
                $db->execute(
                    'UPDATE ordenes SET guia_transporte = :guia WHERE id = :id',
                    [':guia' => $numeroGuia, ':id' => $ordenId]
                );
            }
            
            // Insertar nuevo estado de rastreo
            $db->execute(
                'INSERT INTO rastreo_ordenes (orden_id, estado, descripcion) VALUES (:orden_id, :estado, :descripcion)',
                [
                    ':orden_id' => $ordenId,
                    ':estado' => $estado,
                    ':descripcion' => $descripcion ?: (isset($descripcionesEstado[strtolower($estado)]) ? $descripcionesEstado[strtolower($estado)] : 'Cambio de estado: ' . $estado),
                ]
            );
            
            // Actualizar estado de la orden
            $db->execute(
                'UPDATE ordenes SET estado = :estado WHERE id = :id',
                [':estado' => $estado, ':id' => $ordenId]
            );
            
            // Notificar al cliente según el estado
            if (!empty($orden[0]['usuario_id'])) {
                $usuarioRow = $db->select('SELECT email, nombre FROM usuarios WHERE id = :id LIMIT 1', [':id' => $orden[0]['usuario_id']]);
                if (!empty($usuarioRow)) {
                    try {
                        $emailService = new \LuxorCollection\Services\EmailService();
                        $guiaActual = $numeroGuia ?: ($orden[0]['guia_transporte'] ?? 'GUA-' . $ordenId);
                        
                        if (strtolower($estado) === 'en_transito') {
                            $emailService->enviarRastreoEnvio(
                                $usuarioRow[0]['email'],
                                $usuarioRow[0]['nombre'],
                                $orden[0]['numero_orden'],
                                $guiaActual,
                                'Coordinadora'
                            );
                        } elseif (strtolower($estado) === 'entregado') {
                            $emailService->enviarConfirmacionEntrega(
                                $usuarioRow[0]['email'],
                                $usuarioRow[0]['nombre'],
                                $orden[0]['numero_orden']
                            );
                        } elseif (in_array(strtolower($estado), ['confirmado', 'en_preparacion'])) {
                            $notificador->encolar(
                                $usuarioRow[0]['email'],
                                "Actualización de Pedido #{$orden[0]['numero_orden']}",
                                "<h2>Actualización de tu Pedido</h2>
                                <p>Hola {$usuarioRow[0]['nombre']},</p>
                                <p>{$descripcionesEstado[strtolower($estado)]}</p>
                                <p><strong>Pedido:</strong> #{$orden[0]['numero_orden']}</p>
                                <p>Gracias por confiar en Luxor Collection.</p>"
                            );
                            $notificador->procesarCola();
                        }
                    } catch (Throwable $e) {
                        error_log("[Email] Error notificando cambio de estado: " . $e->getMessage());
                    }
                }
            }
            
            responder([
                'ok' => true,
                'mensaje' => 'Rastreo actualizado',
            ]);

        // ENDPOINTS DE NOTIFICACIONES
        case 'notificaciones/enviar-confirmacion':
            if ($metodo !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            
            $input = leerEntradaJson();
            $ordenId = (int)($input['orden_id'] ?? 0);
            
            if ($ordenId <= 0) {
                responder(['ok' => false, 'error' => 'orden_id requerido'], 400);
            }
            
            $orden = $db->select(
                'SELECT o.id, o.numero_orden, o.total, u.email, u.nombre FROM ordenes o JOIN usuarios u ON o.usuario_id = u.id WHERE o.id = :id LIMIT 1',
                [':id' => $ordenId]
            );
            
            if (empty($orden)) {
                responder(['ok' => false, 'error' => 'Orden no encontrada'], 404);
            }
            
            try {
                $items = $db->select(
                    'SELECT oi.producto_id, p.nombre, oi.cantidad, oi.precio_unitario FROM orden_items oi JOIN productos p ON oi.producto_id = p.id WHERE oi.orden_id = :orden_id',
                    [':orden_id' => $ordenId]
                );
            } catch (Throwable $e) {
                $items = $db->select(
                    'SELECT id AS producto_id, p.nombre, cantidad, precio_unitario FROM ordenes WHERE id = :orden_id',
                    [':orden_id' => $ordenId]
                );
            }
            
            try {
                $emailService = new \LuxorCollection\Services\EmailService();
                $emailService->enviarConfirmacionPedido(
                    $orden[0]['email'],
                    $orden[0]['nombre'],
                    $orden[0]['numero_orden'],
                    $orden[0]['total'],
                    $items
                );
                
                responder([
                    'ok' => true,
                    'mensaje' => 'Email de confirmación enviado',
                ]);
            } catch (Exception $e) {
                responder([
                    'ok' => false,
                    'error' => 'No se pudo enviar el email: ' . $e->getMessage(),
                ], 500);
            }

        case 'notificaciones/enviar-rastreo':
            if ($metodo !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }
            
            $input = leerEntradaJson();
            $ordenId = (int)($input['orden_id'] ?? 0);
            $numeroGuia = trim((string)($input['numero_guia'] ?? ''));
            $transportista = trim((string)($input['transportista'] ?? 'Coordinadora'));
            
            if ($ordenId <= 0 || empty($numeroGuia)) {
                responder(['ok' => false, 'error' => 'orden_id y numero_guia requeridos'], 400);
            }
            
            $ordenColsRastreo = array_column($db->select('SHOW COLUMNS FROM ordenes'), 'Field');
            $hasUsuarioCol = in_array('usuario_id', $ordenColsRastreo, true);
            $hasNumeroOrdenCol = in_array('numero_orden', $ordenColsRastreo, true);
            $userJoinRastreo = $hasUsuarioCol ? 'JOIN usuarios u ON o.usuario_id = u.id' : 'CROSS JOIN (SELECT 1) u';
            $userSelectRastreo = $hasUsuarioCol ? 'u.email, u.nombre' : "'' AS email, '' AS nombre";
            $numeroOrdenSelect = $hasNumeroOrdenCol ? "COALESCE(o.numero_orden, CONCAT('ORD-', o.id)) AS numero_orden" : "CONCAT('ORD-', o.id) AS numero_orden";
            $orden = $db->select(
                "SELECT o.id, {$numeroOrdenSelect}, {$userSelectRastreo} FROM ordenes o {$userJoinRastreo} WHERE o.id = :id LIMIT 1",
                [':id' => $ordenId]
            );
            
            if (empty($orden)) {
                responder(['ok' => false, 'error' => 'Orden no encontrada'], 404);
            }
            
            try {
                $emailService = new \LuxorCollection\Services\EmailService();
                $emailService->enviarRastreoEnvio(
                    $orden[0]['email'],
                    $orden[0]['nombre'],
                    $orden[0]['numero_orden'],
                    $numeroGuia,
                    $transportista
                );
                
                responder([
                    'ok' => true,
                    'mensaje' => 'Email de rastreo enviado',
                ]);
            } catch (Exception $e) {
                responder([
                    'ok' => false,
                    'error' => 'No se pudo enviar el email: ' . $e->getMessage(),
                ], 500);
            }

        case 'productos/subir-imagen':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $productoId = (int)($_POST['id'] ?? 0);
            if ($productoId <= 0 || empty($_FILES['imagen'])) {
                responder(['ok' => false, 'error' => 'id de producto e imagen requeridos'], 400);
            }

            $archivo = $_FILES['imagen'];

            if ($archivo['error'] !== UPLOAD_ERR_OK) {
                responder(['ok' => false, 'error' => 'Error al subir el archivo'], 400);
            }

            $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
            $ext = $ext !== '' ? $ext : 'jpg';
            $nombreArchivo = 'producto_' . $productoId . '_' . time() . '.' . $ext;
            $directorio = __DIR__ . '/../../storage/productos/';
            if (!is_dir($directorio)) {
                mkdir($directorio, 0777, true);
            }
            $ruta = $directorio . $nombreArchivo;

            if (!move_uploaded_file($archivo['tmp_name'], $ruta)) {
                responder(['ok' => false, 'error' => 'No se pudo guardar la imagen'], 500);
            }

            $url = '/storage/productos/' . $nombreArchivo;

            try {
                $db->execute(
                    'UPDATE productos SET imagen_url = :url WHERE id = :id',
                    [':url' => $url, ':id' => $productoId]
                );
            } catch (\Throwable $e) {
                responder(['ok' => false, 'error' => 'Error al guardar la URL de la imagen en la base de datos. Ejecutá: ALTER TABLE productos ADD COLUMN imagen_url VARCHAR(500) DEFAULT NULL;'], 500);
            }

            $db->invalidateProductosCache();

            responder([
                'ok' => true,
                'imagen_url' => $url,
                'mensaje' => 'Imagen subida correctamente',
            ]);

        case 'productos/actualizar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $input = leerEntradaJson();
            $id = (int)($input['id'] ?? 0);
            $sku = trim((string)($input['sku'] ?? ''));
            $nombre = trim((string)($input['nombre'] ?? ''));
            $material = trim((string)($input['material'] ?? ''));
            $precio = (float)($input['precio'] ?? 0);
            $stock = (int)($input['stock'] ?? 0);
            $descripcion = trim((string)($input['descripcion'] ?? ''));
            $pesoNeto = (float)($input['peso_neto'] ?? 0);
            $categoria = trim((string)($input['categoria'] ?? ''));
            $pureza = trim((string)($input['pureza'] ?? ''));
            $numeroSerie = trim((string)($input['numero_serie'] ?? ''));

            if ($id <= 0 || empty($sku) || empty($nombre) || empty($material) || $precio <= 0) {
                responder(['ok' => false, 'error' => 'Todos los campos son requeridos'], 400);
            }

            // Verificar que el producto existe
            $existente = $db->select('SELECT id FROM productos WHERE id = :id LIMIT 1', [':id' => $id]);
            if (empty($existente)) {
                responder(['ok' => false, 'error' => 'Producto no encontrado'], 404);
            }

            // Verificar que el SKU no esté duplicado (excepto el mismo producto)
            $duplicado = $db->select('SELECT id FROM productos WHERE sku = :sku AND id != :id LIMIT 1', [':sku' => $sku, ':id' => $id]);
            if (!empty($duplicado)) {
                responder(['ok' => false, 'error' => 'SKU ya está siendo usado por otro producto'], 400);
            }

            $db->execute(
                "UPDATE productos SET sku = :sku, nombre = :nombre, material = :material, precio = :precio, stock = :stock, descripcion = :descripcion, peso_neto = :peso_neto, categoria = :categoria, pureza = :pureza, numero_serie = :numero_serie WHERE id = :id",
                [
                    ':sku' => $sku,
                    ':nombre' => $nombre,
                    ':material' => $material,
                    ':precio' => $precio,
                    ':stock' => $stock,
                    ':descripcion' => $descripcion,
                    ':peso_neto' => $pesoNeto,
                    ':categoria' => $categoria !== '' ? $categoria : 'General',
                    ':pureza' => $pureza !== '' ? $pureza : null,
                    ':numero_serie' => $numeroSerie !== '' ? $numeroSerie : 'AUTO-' . time(),
                    ':id' => $id,
                ]
            );

            // Invalidar caché de productos
            $db->invalidateProductosCache();

            responder([
                'ok' => true,
                'mensaje' => 'Producto actualizado correctamente',
            ]);

        case 'productos/eliminar':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                responder(['ok' => false, 'error' => 'Método no permitido'], 405);
            }

            $input = leerEntradaJson();
            $id = (int)($input['id'] ?? 0);

            if ($id <= 0) {
                responder(['ok' => false, 'error' => 'ID de producto requerido'], 400);
            }

            // Verificar que el producto existe
            $existente = $db->select('SELECT id FROM productos WHERE id = :id LIMIT 1', [':id' => $id]);
            if (empty($existente)) {
                responder(['ok' => false, 'error' => 'Producto no encontrado'], 404);
            }

            $db->execute('DELETE FROM productos WHERE id = :id', [':id' => $id]);

            // Invalidar caché de productos
            $db->invalidateProductosCache();

            responder([
                'ok' => true,
                'mensaje' => 'Producto eliminado correctamente',
            ]);

        case 'imagen':
            $file = basename($_GET['file'] ?? '');
            $subdir = basename($_GET['dir'] ?? 'productos');

            if ($file === '') {
                responder(['ok' => false, 'error' => 'Archivo no especificado'], 400);
            }

            $nuevaUbicacion = __DIR__ . '/../storage/' . $subdir . '/' . $file;
            $viejaUbicacion = __DIR__ . '/../../storage/' . $subdir . '/' . $file;

            if (file_exists($nuevaUbicacion)) {
                $path = $nuevaUbicacion;
            } elseif (file_exists($viejaUbicacion)) {
                $path = $viejaUbicacion;
            } else {
                responder(['ok' => false, 'error' => 'Imagen no encontrada'], 404);
            }

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $mimeTypes = [
                'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
                'gif' => 'image/gif', 'webp' => 'image/webp', 'avif' => 'image/avif',
                'svg' => 'image/svg+xml', 'bmp' => 'image/bmp', 'ico' => 'image/x-icon',
                'tiff' => 'image/tiff', 'tif' => 'image/tiff', 'heic' => 'image/heic', 'heif' => 'image/heif',
            ];
            $mime = $mimeTypes[$ext] ?? mime_content_type($path) ?: 'application/octet-stream';

            header('Content-Type: ' . $mime);
            header('Content-Length: ' . filesize($path));
            header('Cache-Control: public, max-age=86400');
            header('X-Content-Type-Options: nosniff');
            readfile($path);
            exit;

        default:
            responder([
                'ok' => true,
                'mensaje' => 'API central de LuxorCollection',
                'endpoints' => [
                    'GET /public/api/index.php?action=health',
                    'POST /public/api/index.php?action=precios/actualizar',
                    'GET /public/api/index.php?action=productos',
                    'GET /public/api/index.php?action=alertas',
                    'GET /public/api/index.php?action=kyc/listar',
                    'GET /public/api/index.php?action=conciliacion/reporte&fecha=YYYY-MM-DD',
                ],
            ]);
    }
} catch (Throwable $e) {
    responder([
        'ok' => false,
        'error' => 'Error interno del servidor',
        'detalle' => $e->getMessage(),
    ], 500);
}
