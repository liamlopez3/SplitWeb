<?php
require_once __DIR__ . '/inc/codigo_inicializacion.php';

header('Content-Type: application/json; charset=UTF-8');

$method     = $_SERVER['REQUEST_METHOD'];
$resource   = $_GET['recurso'] ?? '';
$action     = $_GET['accion'] ?? '';
$id         = isset($_GET['id']) ? intval($_GET['id']) : null;

function respondJson(int $httpCode, array $data): void {
    http_response_code($httpCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit();
}

$token    = extractBearerToken();
$authUser = $token ? verifyJwt($token, JWT_SECRET_KEY) : false;

switch ($resource) {
    case 'auth':
        require_once RAIZ_FISICA . 'src/controladores/usuario_rest.php';
        break;

    case 'gastos':
        if (!$authUser) {
            respondJson(401, ['estado' => 'error', 'mensaje' => 'Token ausente, inválido o caducado. Debes iniciar sesión para acceder a este recurso.']);
        }
        require_once RAIZ_FISICA . 'src/controladores/gasto_rest.php';
        break;
    
    case 'balance':
        if (!$authUser) {
            respondJson(401, ['estado' => 'error', 'mensaje' => 'Token ausente, inválido o caducado. Debes iniciar sesión para acceder a este recurso.']);
        }
        require_once RAIZ_FISICA . 'src/controladores/balance_rest.php';
        break;

    default:
        respondJson(404, ['estado' => 'error', 'mensaje' => 'Recurso no encontrado.']);
}