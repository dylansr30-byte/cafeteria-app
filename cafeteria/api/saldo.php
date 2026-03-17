<?php
// =============================================
// API DE SALDO Y ADMIN
// Archivo: api/saldo.php
// =============================================
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'solicitar':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        $user = getAuthUser();
        solicitarRecarga($user);
        break;
    case 'mis_solicitudes':
        $user = getAuthUser();
        misSolicitudes($user);
        break;
    case 'movimientos':
        $user = getAuthUser();
        getMovimientos($user);
        break;
    case 'resumen_admin':
        requireAdmin();
        getResumenAdmin();
        break;
    case 'todas_solicitudes':
        requireAdmin();
        todasSolicitudes();
        break;
    case 'aprobar':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        aprobarSolicitud();
        break;
    case 'rechazar':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        rechazarSolicitud();
        break;
    case 'recargar_directo':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        recargarDirecto();
        break;
    case 'usuarios':
        requireAdmin();
        getUsuarios();
        break;
    default:
        respond(['error' => 'Acción no válida'], 400);
}

function solicitarRecarga($user) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['monto']) || floatval($data['monto']) <= 0) {
        respond(['error' => 'Monto válido requerido'], 400);
    }
    
    $montos_validos = [50, 100, 150, 200, 300, 500];
    $monto = floatval($data['monto']);
    
    if (!in_array($monto, $montos_validos)) {
        respond(['error' => 'Monto no válido. Montos permitidos: ' . implode(', ', $montos_validos)], 400);
    }
    
    $pdo = getDB();
    
    // Verificar que no tenga solicitudes pendientes
    $stmt = $pdo->prepare("SELECT id FROM solicitudes_recarga WHERE usuario_id = ? AND estado = 'pendiente'");
    $stmt->execute([$user['id']]);
    if ($stmt->fetch()) {
        respond(['error' => 'Ya tienes una solicitud de recarga pendiente'], 400);
    }
    
    $stmt = $pdo->prepare("INSERT INTO solicitudes_recarga (usuario_id, monto) VALUES (?, ?)");
    $stmt->execute([$user['id'], $monto]);
    
    respond([
        'success' => true,
        'message' => "Solicitud de recarga por $" . number_format($monto, 2) . " enviada. El admin la procesará pronto."
    ]);
}

function misSolicitudes($user) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM solicitudes_recarga WHERE usuario_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$user['id']]);
    $solicitudes = $stmt->fetchAll();
    
    foreach ($solicitudes as &$s) {
        $s['monto'] = floatval($s['monto']);
    }
    
    respond(['solicitudes' => $solicitudes]);
}

function getMovimientos($user) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM movimientos_saldo WHERE usuario_id = ? ORDER BY created_at DESC LIMIT 30");
    $stmt->execute([$user['id']]);
    $movimientos = $stmt->fetchAll();
    
    foreach ($movimientos as &$m) {
        $m['monto'] = floatval($m['monto']);
    }
    
    respond(['movimientos' => $movimientos]);
}

function todasSolicitudes() {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT s.*, u.nombre as usuario_nombre, u.email, u.numero_control, u.rol as usuario_rol
        FROM solicitudes_recarga s
        JOIN usuarios u ON s.usuario_id = u.id
        ORDER BY s.created_at DESC
        LIMIT 100
    ");
    $stmt->execute();
    $solicitudes = $stmt->fetchAll();
    
    foreach ($solicitudes as &$s) {
        $s['monto'] = floatval($s['monto']);
    }
    
    respond(['solicitudes' => $solicitudes]);
}

function aprobarSolicitud() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['id'])) respond(['error' => 'ID requerido'], 400);
    
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM solicitudes_recarga WHERE id = ? AND estado = 'pendiente'");
    $stmt->execute([$data['id']]);
    $solicitud = $stmt->fetch();
    
    if (!$solicitud) respond(['error' => 'Solicitud no encontrada o ya procesada'], 404);
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE solicitudes_recarga SET estado = 'aprobada', notas_admin = ? WHERE id = ?");
        $stmt->execute([$data['notas'] ?? 'Recarga aprobada', $data['id']]);
        
        $stmt = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
        $stmt->execute([$solicitud['monto'], $solicitud['usuario_id']]);
        
        $stmt = $pdo->prepare("INSERT INTO movimientos_saldo (usuario_id, tipo, monto, descripcion) VALUES (?, 'recarga', ?, ?)");
        $stmt->execute([$solicitud['usuario_id'], $solicitud['monto'], 'Recarga aprobada por admin']);
        
        $pdo->commit();
        respond(['success' => true, 'message' => 'Recarga aprobada y saldo actualizado']);
    } catch (Exception $e) {
        $pdo->rollBack();
        respond(['error' => 'Error al procesar'], 500);
    }
}

function rechazarSolicitud() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['id'])) respond(['error' => 'ID requerido'], 400);
    
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE solicitudes_recarga SET estado = 'rechazada', notas_admin = ? WHERE id = ? AND estado = 'pendiente'");
    $stmt->execute([$data['notas'] ?? 'Solicitud rechazada', $data['id']]);
    respond(['success' => true, 'message' => 'Solicitud rechazada']);
}

function recargarDirecto() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['usuario_id']) || empty($data['monto'])) {
        respond(['error' => 'Usuario y monto requeridos'], 400);
    }
    
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, nombre FROM usuarios WHERE id = ?");
    $stmt->execute([$data['usuario_id']]);
    $usuario = $stmt->fetch();
    if (!$usuario) respond(['error' => 'Usuario no encontrado'], 404);
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
        $stmt->execute([floatval($data['monto']), $data['usuario_id']]);
        
        $stmt = $pdo->prepare("INSERT INTO movimientos_saldo (usuario_id, tipo, monto, descripcion) VALUES (?, 'recarga', ?, ?)");
        $stmt->execute([$data['usuario_id'], $data['monto'], 'Recarga manual por admin: ' . ($data['notas'] ?? '')]);
        
        $pdo->commit();
        respond(['success' => true, 'message' => 'Saldo recargado a ' . $usuario['nombre']]);
    } catch (Exception $e) {
        $pdo->rollBack();
        respond(['error' => 'Error al recargar'], 500);
    }
}

function getUsuarios() {
    $pdo = getDB();
    $search = isset($_GET['search']) ? '%' . $_GET['search'] . '%' : '%';
    $stmt = $pdo->prepare("SELECT id, nombre, email, rol, numero_control, saldo, activo, created_at FROM usuarios WHERE (nombre LIKE ? OR email LIKE ? OR numero_control LIKE ?) ORDER BY nombre");
    $stmt->execute([$search, $search, $search]);
    $usuarios = $stmt->fetchAll();
    
    foreach ($usuarios as &$u) {
        $u['saldo'] = floatval($u['saldo']);
    }
    
    respond(['usuarios' => $usuarios]);
}

function getResumenAdmin() {
    $pdo = getDB();

    $stmt = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado = 'pendiente'");
    $pedidosPendientes = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado = 'preparando'");
    $pedidosPreparando = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM solicitudes_recarga WHERE estado = 'pendiente'");
    $recargasPendientes = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM mensajes WHERE estado = 'abierto'");
    $mensajesSinResponder = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM pedidos WHERE DATE(created_at) = CURDATE()");
    $pedidosHoy = (int)$stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COALESCE(SUM(total),0) FROM pedidos WHERE DATE(created_at) = CURDATE() AND estado != 'cancelado'");
    $ventasHoy = floatval($stmt->fetchColumn());

    $stmt = $pdo->prepare("
        SELECT p.id, p.total, p.estado, p.metodo_pago, p.pago_estado, p.created_at,
               u.nombre as usuario_nombre, u.rol as usuario_rol
        FROM pedidos p
        JOIN usuarios u ON p.usuario_id = u.id
        ORDER BY p.created_at DESC
        LIMIT 8
    ");
    $stmt->execute();
    $pedidosRecientes = $stmt->fetchAll();
    foreach ($pedidosRecientes as &$p) { $p['total'] = floatval($p['total']); }

    $stmt = $pdo->prepare("
        SELECT ms.*, u.nombre as usuario_nombre, u.numero_control
        FROM movimientos_saldo ms
        JOIN usuarios u ON ms.usuario_id = u.id
        ORDER BY ms.created_at DESC
        LIMIT 6
    ");
    $stmt->execute();
    $movimientos = $stmt->fetchAll();
    foreach ($movimientos as &$m) { $m['monto'] = floatval($m['monto']); }

    respond([
        'stats' => [
            'pedidos_pendientes'  => $pedidosPendientes,
            'pedidos_preparando'  => $pedidosPreparando,
            'recargas_pendientes' => $recargasPendientes,
            'mensajes_sin_resp'   => $mensajesSinResponder,
            'pedidos_hoy'         => $pedidosHoy,
            'ventas_hoy'          => $ventasHoy,
        ],
        'pedidos_recientes' => $pedidosRecientes,
        'movimientos'       => $movimientos,
    ]);
}
?>