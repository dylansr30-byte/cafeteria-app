<?php
// =============================================
// API DE PEDIDOS
// Archivo: api/pedidos.php
// =============================================
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : 'list';

switch ($action) {
    case 'list':
        $user = getAuthUser();
        listPedidos($user);
        break;
    case 'create':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        $user = getAuthUser();
        createPedido($user);
        break;
    case 'all':
        requireAdmin();
        getAllPedidos();
        break;
    case 'update_estado':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        updateEstado();
        break;
    case 'confirmar_pago':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        requireAdmin();
        confirmarPago();
        break;
    case 'detail':
        $user = getAuthUser();
        getPedidoDetail($user);
        break;
    default:
        respond(['error' => 'Acción no válida'], 400);
}

function listPedidos($user) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT p.id, p.total, p.estado, p.metodo_pago, p.pago_estado, p.notas, p.created_at,
               COUNT(pi.id) as total_items 
        FROM pedidos p
        LEFT JOIN pedido_items pi ON p.id = pi.pedido_id
        WHERE p.usuario_id = ?
        GROUP BY p.id
        ORDER BY p.created_at DESC
        LIMIT 50
    ");
    $stmt->execute([$user['id']]);
    $pedidos = $stmt->fetchAll();
    
    foreach ($pedidos as &$p) {
        $p['total'] = floatval($p['total']);
    }
    
    respond(['pedidos' => $pedidos]);
}

function getPedidoDetail($user) {
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if (!$id) respond(['error' => 'ID requerido'], 400);
    
    $pdo = getDB();
    
    // Verificar que el pedido pertenece al usuario (o es admin)
    $sql = "SELECT p.*, u.nombre as usuario_nombre, u.numero_control 
            FROM pedidos p 
            JOIN usuarios u ON p.usuario_id = u.id 
            WHERE p.id = ?";
    $params = [$id];
    
    if ($user['rol'] !== 'admin') {
        $sql .= " AND p.usuario_id = ?";
        $params[] = $user['id'];
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pedido = $stmt->fetch();
    
    if (!$pedido) respond(['error' => 'Pedido no encontrado'], 404);
    
    // Obtener items
    $stmt = $pdo->prepare("
        SELECT pi.*, m.nombre, m.descripcion 
        FROM pedido_items pi
        JOIN menu m ON pi.menu_id = m.id
        WHERE pi.pedido_id = ?
    ");
    $stmt->execute([$id]);
    $items = $stmt->fetchAll();
    
    foreach ($items as &$item) {
        $item['precio_unitario'] = floatval($item['precio_unitario']);
        $item['subtotal'] = floatval($item['subtotal']);
    }
    
    $pedido['items'] = $items;
    $pedido['total'] = floatval($pedido['total']);
    
    respond(['pedido' => $pedido]);
}

function createPedido($user) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['items']) || !is_array($data['items'])) {
        respond(['error' => 'Se requieren items en el pedido'], 400);
    }
    
    $metodos_validos = ['saldo', 'efectivo', 'tarjeta', 'transferencia'];
    $metodo_pago = isset($data['metodo_pago']) && in_array($data['metodo_pago'], $metodos_validos)
        ? $data['metodo_pago'] : 'saldo';
    
    $pdo = getDB();
    
    // Calcular total y verificar disponibilidad
    $total = 0;
    $itemsValidados = [];
    
    foreach ($data['items'] as $item) {
        $stmt = $pdo->prepare("SELECT id, nombre, precio, disponible FROM menu WHERE id = ? AND disponible = 1");
        $stmt->execute([$item['menu_id']]);
        $menuItem = $stmt->fetch();
        
        if (!$menuItem) {
            respond(['error' => "Producto no disponible: ID {$item['menu_id']}"], 400);
        }
        
        $cantidad = max(1, intval($item['cantidad']));
        $subtotal = floatval($menuItem['precio']) * $cantidad;
        $total += $subtotal;
        
        $itemsValidados[] = [
            'menu_id' => $menuItem['id'],
            'nombre' => $menuItem['nombre'],
            'cantidad' => $cantidad,
            'precio_unitario' => floatval($menuItem['precio']),
            'subtotal' => $subtotal
        ];
    }
    
    // Solo verificar saldo si el método de pago es saldo
    $pago_estado = 'pendiente_pago';
    if ($metodo_pago === 'saldo') {
        $stmt = $pdo->prepare("SELECT saldo FROM usuarios WHERE id = ?");
        $stmt->execute([$user['id']]);
        $userSaldo = floatval($stmt->fetchColumn());
        if ($userSaldo < $total) {
            respond(['error' => 'Saldo insuficiente. Tu saldo: $' . number_format($userSaldo, 2) . ', Total: $' . number_format($total, 2)], 400);
        }
        $pago_estado = 'pagado';
    }
    
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO pedidos (usuario_id, total, estado, metodo_pago, pago_estado, notas) VALUES (?, ?, 'pendiente', ?, ?, ?)");
        $stmt->execute([$user['id'], $total, $metodo_pago, $pago_estado, $data['notas'] ?? '']);
        $pedidoId = $pdo->lastInsertId();
        
        foreach ($itemsValidados as $item) {
            $stmt = $pdo->prepare("INSERT INTO pedido_items (pedido_id, menu_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$pedidoId, $item['menu_id'], $item['cantidad'], $item['precio_unitario'], $item['subtotal']]);
        }
        
        // Solo descontar si paga con saldo
        if ($metodo_pago === 'saldo') {
            $stmt = $pdo->prepare("UPDATE usuarios SET saldo = saldo - ? WHERE id = ?");
            $stmt->execute([$total, $user['id']]);
            $stmt = $pdo->prepare("INSERT INTO movimientos_saldo (usuario_id, tipo, monto, descripcion, pedido_id) VALUES (?, 'compra', ?, ?, ?)");
            $stmt->execute([$user['id'], $total, 'Pedido #' . $pedidoId . ' (saldo)', $pedidoId]);
        }
        
        $pdo->commit();
        
        $stmt = $pdo->prepare("SELECT saldo FROM usuarios WHERE id = ?");
        $stmt->execute([$user['id']]);
        $nuevoSaldo = floatval($stmt->fetchColumn());
        
        respond([
            'success' => true,
            'pedido_id' => $pedidoId,
            'total' => $total,
            'metodo_pago' => $metodo_pago,
            'pago_estado' => $pago_estado,
            'saldo_restante' => $nuevoSaldo,
            'message' => '¡Pedido realizado exitosamente!'
        ]);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        respond(['error' => 'Error al procesar el pedido'], 500);
    }
}

function getAllPedidos() {
    $pdo = getDB();
    $estado = isset($_GET['estado']) ? $_GET['estado'] : null;
    
    $sql = "
        SELECT p.id, p.total, p.estado, p.metodo_pago, p.pago_estado, p.notas, p.created_at, p.updated_at,
               u.nombre as usuario_nombre, u.numero_control, u.rol as usuario_rol,
               COUNT(pi.id) as total_items
        FROM pedidos p
        JOIN usuarios u ON p.usuario_id = u.id
        LEFT JOIN pedido_items pi ON p.id = pi.pedido_id
    ";
    
    $params = [];
    if ($estado) {
        $sql .= " WHERE p.estado = ?";
        $params[] = $estado;
    }
    
    $sql .= " GROUP BY p.id ORDER BY p.created_at DESC LIMIT 100";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $pedidos = $stmt->fetchAll();
    
    foreach ($pedidos as &$p) {
        $p['total'] = floatval($p['total']);
    }
    
    respond(['pedidos' => $pedidos]);
}

function updateEstado() {
    $data = json_decode(file_get_contents('php://input'), true);
    $estados_validos = ['pendiente', 'preparando', 'listo', 'entregado', 'cancelado'];
    
    if (empty($data['id']) || empty($data['estado']) || !in_array($data['estado'], $estados_validos)) {
        respond(['error' => 'ID y estado válido requeridos'], 400);
    }
    
    $pdo = getDB();
    
    // Si se cancela, devolver saldo
    if ($data['estado'] === 'cancelado') {
        $stmt = $pdo->prepare("SELECT usuario_id, total, estado FROM pedidos WHERE id = ?");
        $stmt->execute([$data['id']]);
        $pedido = $stmt->fetch();
        
        if ($pedido && $pedido['estado'] === 'pendiente') {
            $pdo->beginTransaction();
            try {
                $stmt = $pdo->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
                $stmt->execute([$data['estado'], $data['id']]);
                
                $stmt = $pdo->prepare("UPDATE usuarios SET saldo = saldo + ? WHERE id = ?");
                $stmt->execute([$pedido['total'], $pedido['usuario_id']]);
                
                $stmt = $pdo->prepare("INSERT INTO movimientos_saldo (usuario_id, tipo, monto, descripcion, pedido_id) VALUES (?, 'devolucion', ?, ?, ?)");
                $stmt->execute([$pedido['usuario_id'], $pedido['total'], 'Devolución pedido #' . $data['id'], $data['id']]);
                
                $pdo->commit();
                respond(['success' => true, 'message' => 'Pedido cancelado y saldo devuelto']);
            } catch (Exception $e) {
                $pdo->rollBack();
                respond(['error' => 'Error al cancelar'], 500);
            }
        }
    }
    
    $stmt = $pdo->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
    $stmt->execute([$data['estado'], $data['id']]);
    respond(['success' => true, 'message' => 'Estado actualizado']);
}
function confirmarPago() {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['id'])) respond(['error' => 'ID requerido'], 400);
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE pedidos SET pago_estado = 'pagado' WHERE id = ?");
    $stmt->execute([$data['id']]);
    respond(['success' => true, 'message' => 'Pago confirmado']);
}
?>