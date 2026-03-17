<?php
// =============================================
// CONFIGURACIÓN DE BASE DE DATOS
// Archivo: api/config.php
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Usuario de XAMPP (por defecto: root)
define('DB_PASS', '');             // Contraseña de XAMPP (por defecto: vacía)
define('DB_NAME', 'itsco_cafeteria');

// Zona horaria (México)
date_default_timezone_set('America/Mexico_City');

// Headers para API REST
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Conexión PDO
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Error de conexión a base de datos']);
            exit();
        }
    }
    return $pdo;
}

// Función para obtener datos del usuario autenticado
function getAuthUser() {
    $headers = getallheaders();
    $token = isset($headers['Authorization']) ? str_replace('Bearer ', '', $headers['Authorization']) : null;
    
    if (!$token) {
        // También revisar en cookie
        $token = isset($_COOKIE['auth_token']) ? $_COOKIE['auth_token'] : null;
    }
    
    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'No autenticado']);
        exit();
    }
    
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, nombre, email, rol, numero_control, saldo, foto FROM usuarios WHERE id = ? AND activo = 1");
    
    // Decodificar token simple (base64 del id:timestamp)
    $decoded = base64_decode($token);
    $parts = explode(':', $decoded);
    
    if (count($parts) < 2) {
        http_response_code(401);
        echo json_encode(['error' => 'Token inválido']);
        exit();
    }
    
    $stmt->execute([$parts[0]]);
    $user = $stmt->fetch();
    
    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Usuario no encontrado']);
        exit();
    }
    
    return $user;
}

function requireAdmin() {
    $user = getAuthUser();
    if ($user['rol'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Acceso denegado']);
        exit();
    }
    return $user;
}

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}
?>
