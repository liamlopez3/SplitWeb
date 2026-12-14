<?php
require_once RAIZ_FISICA . 'src/modelos/usuario.php';

switch ($action) {
    case 'login':
        if ($method !== 'POST') {
            respondJson(405, ['estado' => 'error', 'mensaje' => 'Método HTTP no permitido para esta acción.']);
        }
        if ($authUser) {
            respondJson(400, ['estado' => 'error', 'mensaje' => 'Ya hay una sesión iniciada.']);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            respondJson(400, ['estado' => 'error', 'mensaje' => 'Cuerpo de la petición JSON inválido.']);
        }

        $email = is_string($input['email'] ?? null) ? mb_strtolower(trim($input['email'])) : '';
        $password = is_string($input['password'] ?? null) ? $input['password'] : '';
        if ($email === '' || $password === '') {
            respondJson(400, ['estado' => 'error', 'mensaje' => 'Faltan el email o la contraseña.']);
        }

        $user = findUserByEmail($pdo, $email);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            respondJson(401, ['estado' => 'error', 'mensaje' => 'Email o contraseña incorrectos.']);
        }

        // SESIÓN 10: en vez de guardar al usuario en $_SESSION, se le entrega un token firmado (1 hora).
        // En el payload NO va nada secreto: se puede leer sin la clave.
        $newToken = generateJwt([
            'email'    => $user['email'],
            'nickname' => $user['nickname']
        ], JWT_SECRET_KEY, 3600);

        respondJson(200, [
            'estado' => 'ok',
            'mensaje' => 'Sesión iniciada correctamente.',
            'token'   => $newToken,
            'usuario' => ['email' => $user['email'], 'nickname' => $user['nickname']],
        ]);

    case 'logout':
        if ($method !== 'POST') {
            respondJson(405, ['estado' => 'error', 'mensaje' => 'Método HTTP no permitido para esta acción.']);
        }
        // SESIÓN 10: el servidor no guarda nada que destruir.
        // El cierre de sesión real ocurre en el navegador, al borrar el token.
        respondJson(200, ['estado' => 'ok', 'mensaje' => 'Sesión cerrada correctamente.']);

    case 'miperfil':
        if ($method !== 'GET') {
            respondJson(405, ['estado' => 'error', 'mensaje' => 'Método HTTP no permitido para esta acción.']);
        }
        if (!$authUser) {
            respondJson(401, ['estado' => 'error', 'mensaje' => 'Token ausente, inválido o caducado.']);
        }
        respondJson(200, [
            'estado'  => 'ok',
            'usuario' => ['email' => $authUser['email'], 'nickname' => $authUser['nickname']]
        ]);
    
    case 'registro':
        if ($method !== 'POST') {
            respondJson(405, ['estado' => 'error', 'mensaje' => 'Método HTTP no permitido para esta acción.']);
        }
        if ($authUser) {
            respondJson(400, ['estado' => 'error', 'mensaje' => 'Ya hay una sesión iniciada.']);
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            respondJson(400, ['estado' => 'error', 'mensaje' => 'Cuerpo de la petición JSON inválido.']);
        }

        $email     = is_string($input['email'] ?? null) ? mb_strtolower(trim($input['email'])) : '';
        $fullName  = is_string($input['fullName'] ?? null) ? trim($input['fullName']) : '';
        $nickname  = is_string($input['nickname'] ?? null) ? trim($input['nickname']) : '';
        $password  = is_string($input['password'] ?? null) ? $input['password'] : '';
        $password2 = is_string($input['password2'] ?? null) ? $input['password2'] : '';

        $errors = [];
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 255) {
            $errors['email'] = 'Introduce un email válido.';
        }
        if ($fullName === '' || mb_strlen($fullName) > 255) {
            $errors['fullName'] = 'El nombre completo es obligatorio (máximo 255 caracteres).';
        }
        if ($nickname === '' || mb_strlen($nickname) > 255) {
            $errors['nickname'] = 'El alias es obligatorio (máximo 255 caracteres).';
        }
        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors['password'] = 'La contraseña debe tener entre 8 y 72 caracteres.';
        }
        if ($password !== $password2) {
            $errors['password2'] = 'Las contraseñas no coinciden.';
        }
        if (count($errors) > 0) {
            respondJson(400, [
                'estado'  => 'error',
                'mensaje' => 'Errores de validación en los datos enviados.',
                'errores' => $errors,
            ]);
        }

        $result = createUser($pdo, $email, password_hash($password, PASSWORD_DEFAULT), $fullName, $nickname);

        if ($result === OK) {
            respondJson(201, ['estado' => 'ok', 'mensaje' => 'Registro completado. Ya puedes iniciar sesión.']);
        }
        if ($result === ERROR_USUARIO_DUPLICADO) {
            respondJson(409, ['estado' => 'error', 'mensaje' => 'Ya existe una cuenta con ese email.']);
        }
        respondJson(500, ['estado' => 'error', 'mensaje' => 'Error interno. Inténtalo de nuevo más tarde.']);

    default:
        respondJson(404, ['estado' => 'error', 'mensaje' => 'Acción no encontrada.']);
}