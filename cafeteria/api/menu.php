<?php
// =============================================
// API DEL MENÚ
// Archivo: api/menu.php
// =============================================
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

switch ($action) {
    case 'list':
        getMenu();
        break;
    case 'categorias':
        getCategorias();
        break;
    case 'create':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        createItem();
        break;
    case 'update':
        if ($method !== 'PUT') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        updateItem();
        break;
    case 'delete':
        if ($method !== 'DELETE') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        deleteItem();
        break;
    case 'toggle':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        toggleDisponible();
        break;
    default:
        respond(['error' => 'Acción no válida'], 400);
}

function getMenu() {
    $pdo = getDB();
    $categoria = isset($_GET['categoria']) ? intval($_GET['categoria']) : null;
    
    $sql = "SELECT m.*, c.nombre as categoria_nombre, c.icono as categoria_icono 
            FROM menu m 
            LEFT JOIN categorias c ON m.categoria_id = c.id 
            WHERE m.disponible = 1";
    
    $params = [];
    if ($categoria) {
        $sql .= " AND m.categoria_id = ?";
        $params[] = $categoria;
    }
    $sql .= " ORDER BY c.orden, m.nombre";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
    
    // Convertir precios a float
    foreach ($items as &$item) {
        $item['precio'] = floatval($item['precio']);
    }
    
    respond(['items' => $items]);
}

function getCategorias() {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM categorias WHERE activo = 1 ORDER BY orden");
    $stmt->execute();
    respond(['categorias' => $stmt->fetchAll()]);
}

function createItem() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['nombre']) || empty($data['precio'])) {
        respond(['error' => 'Nombre y precio son requeridos'], 400);
    }
    
    $pdo = getDB();
    $stmt = $pdo->prepare("INSERT INTO menu (categoria_id, nombre, descripcion, precio, disponible, stock) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        $data['categoria_id'] ?? null,
        $data['nombre'],
        $data['descripcion'] ?? '',
        floatval($data['precio']),
        isset($data['disponible']) ? intval($data['disponible']) : 1,
        isset($data['stock']) ? intval($data['stock']) : 999
    ]);
    
    respond(['success' => true, 'id' => $pdo->lastInsertId(), 'message' => 'Producto creado']);
}

function updateItem() {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if (!$id) respond(['error' => 'ID requerido'], 400);
    
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE menu SET categoria_id=?, nombre=?, descripcion=?, precio=?, disponible=?, stock=? WHERE id=?");
    $stmt->execute([
        $data['categoria_id'] ?? null,
        $data['nombre'],
        $data['descripcion'] ?? '',
        floatval($data['precio']),
        intval($data['disponible']),
        intval($data['stock']),
        $id
    ]);
    
    respond(['success' => true, 'message' => 'Producto actualizado']);
}

function deleteItem() {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$id) respond(['error' => 'ID requerido'], 400);
    
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE menu SET disponible = 0 WHERE id = ?");
    $stmt->execute([$id]);
    respond(['success' => true, 'message' => 'Producto eliminado']);
}

function toggleDisponible() {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = isset($data['id']) ? intval($data['id']) : 0;
    
    if (!$id) respond(['error' => 'ID requerido'], 400);
    
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE menu SET disponible = NOT disponible WHERE id = ?");
    $stmt->execute([$id]);
    respond(['success' => true]);
}
?>
