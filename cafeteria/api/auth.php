<?php
// =============================================
// API DE AUTENTICACIÓN
// Archivo: api/auth.php
// =============================================
require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

switch ($action) {
    case 'login':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        handleLogin();
        break;
    case 'register':
        if ($method !== 'POST') respond(['error' => 'Método no permitido'], 405);
        handleRegister();
        break;
    case 'me':
        $user = getAuthUser();
        respond($user);
        break;
    case 'logout':
        respond(['success' => true, 'message' => 'Sesión cerrada']);
        break;
    default:
        respond(['error' => 'Acción no válida'], 400);
}

function handleLogin() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['email']) || empty($data['password'])) {
        respond(['error' => 'Email y contraseña requeridos'], 400);
    }
    
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE email = ? AND activo = 1");
    $stmt->execute([trim($data['email'])]);
    $user = $stmt->fetch();
    
    if (!$user || !password_verify($data['password'], $user['password'])) {
        respond(['error' => 'Credenciales incorrectas'], 401);
    }
    
    // Generar token simple
    $token = base64_encode($user['id'] . ':' . time() . ':' . bin2hex(random_bytes(8)));
    
    respond([
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'nombre' => $user['nombre'],
            'email' => $user['email'],
            'rol' => $user['rol'],
            'numero_control' => $user['numero_control'],
            'saldo' => floatval($user['saldo']),
            'foto' => $user['foto']
        ]
    ]);
}

function handleRegister() {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $required = ['nombre', 'email', 'password', 'numero_control'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            respond(['error' => "Campo requerido: $field"], 400);
        }
    }
    
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        respond(['error' => 'Email no válido'], 400);
    }
    
    if (strlen($data['password']) < 6) {
        respond(['error' => 'La contraseña debe tener al menos 6 caracteres'], 400);
    }
    
    $pdo = getDB();
    
    // Verificar email único
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ? OR numero_control = ?");
    $stmt->execute([$data['email'], $data['numero_control']]);
    if ($stmt->fetch()) {
        respond(['error' => 'Email o número de control ya registrado'], 409);
    }
    
    $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
    $rol = isset($data['rol']) && in_array($data['rol'], ['alumno', 'maestro']) ? $data['rol'] : 'alumno';
    
    $stmt = $pdo->prepare("INSERT INTO usuarios (nombre, email, password, rol, numero_control, saldo) VALUES (?, ?, ?, ?, ?, 0.00)");
    $stmt->execute([$data['nombre'], $data['email'], $hashedPassword, $rol, $data['numero_control']]);
    
    respond(['success' => true, 'message' => 'Usuario registrado exitosamente'], 201);
}
?>
