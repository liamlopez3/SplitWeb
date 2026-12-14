<?php
ob_start();

define('RAIZ_FISICA', dirname(__DIR__) . '/');

$scriptActual = $_SERVER['SCRIPT_NAME'];
$posicion = strpos($scriptActual, '/src/controladores/');

if ($posicion !== false){
	$baseUrl = substr($scriptActual,0,$posicion);

} else {
	$baseUrl = dirname($scriptActual);
}

define ('RAIZ_URL', rtrim($baseUrl, '/') . '/');

// SESIÓN 10: la API es STATELESS (JWT), así que ya no se usan sesiones PHP.
// El servidor no crea ni envía la cookie PHPSESSID.
/*
if (session_status() === PHP_SESSION_NONE){
	session_set_cookie_params([
		'httponly' => true,
		'samesite' => 'Lax',
	]);
	session_start();
}
*/

const OK = 0;
const ERROR_ALTA_USUARIO = 1;
const ERROR_USUARIO_DUPLICADO = 2;

require_once __DIR__ . '/db.php';
require_once RAIZ_FISICA . 'inc/jwt.php';
require_once __DIR__ . '/codigo_funciones.php';