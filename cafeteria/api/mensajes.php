<?php
// =============================================
// API DE MENSAJES / AYUDA
// Archivo: api/mensajes.php
// =============================================
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

switch ($action) {
    case 'list':
        $user = getAuthUser();
        listMensajes($user);
        break;
    case 'create':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        $user = getAuthUser();
        createMensaje($user);
        break;
    case 'all':
        requireAdmin();
        getAllMensajes();
        break;
    case 'responder':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        responderMensaje();
        break;
    case 'cerrar':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        cerrarMensaje();
        break;
    default:
        respond(['error' => 'Acción no válida'], 400);
}

function listMensajes($user) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM mensajes WHERE usuario_id = ? ORDER BY created_at DESC LIMIT 30");
    $stmt->execute([$user['id']]);
    respond(['mensajes' => $stmt->fetchAll()]);
}

function createMensaje($user) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['asunto']) || empty($data['mensaje'])) {
        respond(['error' => 'Asunto y mensaje requeridos'], 400);
    }
    
    $pdo = getDB();
    $stmt = $pdo->prepare("INSERT INTO mensajes (usuario_id, asunto, mensaje) VALUES (?, ?, ?)");
    $stmt->execute([$user['id'], trim($data['asunto']), trim($data['mensaje'])]);
    
    respond(['success' => true, 'message' => 'Mensaje enviado. El administrador te responderá pronto.']);
}

function getAllMensajes() {
    $pdo = getDB();
    $estado = isset($_GET['estado']) ? $_GET['estado'] : null;
    
    $sql = "SELECT m.*, u.nombre as usuario_nombre, u.email, u.numero_control, u.rol as usuario_rol
            FROM mensajes m
            JOIN usuarios u ON m.usuario_id = u.id";
    
    $params = [];
    if ($estado) {
        $sql .= " WHERE m.estado = ?";
        $params[] = $estado;
    }
    $sql .= " ORDER BY m.created_at DESC LIMIT 100";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    respond(['mensajes' => $stmt->fetchAll()]);
}

function responderMensaje() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['id']) || empty($data['respuesta'])) {
        respond(['error' => 'ID y respuesta requeridos'], 400);
    }
    
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE mensajes SET respuesta = ?, estado = 'respondido' WHERE id = ?");
    $stmt->execute([$data['respuesta'], $data['id']]);
    respond(['success' => true, 'message' => 'Respuesta enviada']);
}

function cerrarMensaje() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['id'])) respond(['error' => 'ID requerido'], 400);
    
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE mensajes SET estado = 'cerrado' WHERE id = ?");
    $stmt->execute([$data['id']]);
    respond(['success' => true]);
}
?>
