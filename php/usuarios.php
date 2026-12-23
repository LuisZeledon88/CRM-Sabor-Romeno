<?php
/**
 * usuarios.php
 *
 * Backend de autenticación, sesión y gestión del perfil propio.
 */

require_once __DIR__ . '/../conexion/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=UTF-8');

function sendResponse($success, $message = '', $data = null, $httpCode = 200) {
    sendJsonResponse([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], $httpCode);
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendResponse(false, 'Método no permitido', null, 405);
    }

    $rawBody = file_get_contents('php://input');
    $input = json_decode($rawBody, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
        $input = $_POST;
    }

    $action = limpiarTexto($input['action'] ?? '');
    if ($action === '') {
        sendResponse(false, 'Acción no especificada', null, 400);
    }

    if ($action === 'login') {
        $correo = limpiarTexto($input['correo'] ?? '');
        $contrasena = (string)($input['contrasena'] ?? '');

        if ($correo === '' || $contrasena === '') {
            sendResponse(false, 'Correo y contraseña son requeridos', null, 400);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            sendResponse(false, 'Formato de correo inválido', null, 400);
        }

        $stmt = $conexion->prepare('SELECT id, nombre, correo, rol, contrasena FROM usuarios WHERE correo = ? LIMIT 1');
        $stmt->bind_param('s', $correo);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            sendResponse(false, 'Credenciales incorrectas', null, 401);
        }

        $usuario = $result->fetch_assoc();
        $stmt->close();

        $storedPassword = (string)($usuario['contrasena'] ?? '');
        $passwordInfo = password_get_info($storedPassword);
        $isHashedPassword = $passwordInfo['algo'] !== null;
        $passwordIsValid = $isHashedPassword
            ? password_verify($contrasena, $storedPassword)
            : hash_equals($storedPassword, $contrasena);

        if (!$passwordIsValid) {
            sendResponse(false, 'Credenciales incorrectas', null, 401);
        }

        // Migrar contraseñas heredadas en texto plano y actualizar hashes antiguos.
        if (!$isHashedPassword || password_needs_rehash($storedPassword, PASSWORD_DEFAULT)) {
            $nuevoHash = password_hash($contrasena, PASSWORD_DEFAULT);
            $rehashStmt = $conexion->prepare('UPDATE usuarios SET contrasena = ? WHERE id = ?');
            $rehashStmt->bind_param('si', $nuevoHash, $usuario['id']);
            $rehashStmt->execute();
            $rehashStmt->close();
        }

        unset($usuario['contrasena']);

        iniciarSesionSegura();
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int)$usuario['id'],
            'nombre' => $usuario['nombre'],
            'correo' => $usuario['correo'],
            'rol' => $usuario['rol'],
        ];

        sendResponse(true, 'Autenticación exitosa', $_SESSION['user'], 200);

    } elseif ($action === 'logout') {
        iniciarSesionSegura();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        sendResponse(true, 'Sesión cerrada correctamente', null, 200);

    } elseif ($action === 'sesion_actual') {
        $sessionUser = requireAuth();
        sendResponse(true, 'Sesión activa', $sessionUser, 200);

    } elseif ($action === 'obtener_usuarios') {
        $sessionUser = requireAuth();
        $requestedId = isset($input['id']) ? (int)$input['id'] : (int)$sessionUser['id'];
        $isAdmin = in_array($sessionUser['rol'], ['Desarrollador', 'Propietario'], true);

        if (!$isAdmin && $requestedId !== (int)$sessionUser['id']) {
            sendResponse(false, 'No tienes permisos para consultar otro usuario', null, 403);
        }

        $stmt = $conexion->prepare('SELECT id, nombre, correo, rol FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $requestedId);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            sendResponse(false, 'Usuario no encontrado', null, 404);
        }

        $usuario = $result->fetch_assoc();
        $stmt->close();

        sendResponse(true, 'Usuario obtenido', [$usuario], 200);

    } elseif ($action === 'editar_usuario') {
        $sessionUser = requireAuth();
        $targetId = (int)$sessionUser['id'];
        $nombre = limpiarTexto($input['nombre'] ?? '');
        $correo = limpiarTexto($input['correo'] ?? '');
        $contrasena = (string)($input['contrasena'] ?? '');

        if ($nombre === '' || strlen($nombre) < 2 || $correo === '') {
            sendResponse(false, 'Nombre y correo válidos son requeridos', null, 400);
        }

        if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            sendResponse(false, 'El correo electrónico no es válido', null, 400);
        }

        if ($contrasena !== '' && strlen($contrasena) < 8) {
            sendResponse(false, 'La nueva contraseña debe tener al menos 8 caracteres', null, 400);
        }

        // Verificar correo único para otro usuario
        $checkStmt = $conexion->prepare('SELECT id FROM usuarios WHERE correo = ? AND id != ? LIMIT 1');
        $checkStmt->bind_param('si', $correo, $targetId);
        $checkStmt->execute();
        $exists = $checkStmt->get_result()->num_rows > 0;
        $checkStmt->close();

        if ($exists) {
            sendResponse(false, 'El correo electrónico ya está en uso por otro usuario', null, 400);
        }

        // Nota: el usuario no puede cambiar su propio rol desde EditarPerfil
        if ($contrasena === '') {
            $stmt = $conexion->prepare('UPDATE usuarios SET nombre = ?, correo = ? WHERE id = ?');
            $stmt->bind_param('ssi', $nombre, $correo, $targetId);
        } else {
            $passwordHash = password_hash($contrasena, PASSWORD_DEFAULT);
            $stmt = $conexion->prepare('UPDATE usuarios SET nombre = ?, correo = ?, contrasena = ? WHERE id = ?');
            $stmt->bind_param('sssi', $nombre, $correo, $passwordHash, $targetId);
        }

        $stmt->execute();
        $stmt->close();

        $fetchStmt = $conexion->prepare('SELECT id, nombre, correo, rol FROM usuarios WHERE id = ? LIMIT 1');
        $fetchStmt->bind_param('i', $targetId);
        $fetchStmt->execute();
        $usuario = $fetchStmt->get_result()->fetch_assoc();
        $fetchStmt->close();

        $_SESSION['user'] = [
            'id' => (int)$usuario['id'],
            'nombre' => $usuario['nombre'],
            'correo' => $usuario['correo'],
            'rol' => $usuario['rol'],
        ];

        sendResponse(true, 'Perfil actualizado correctamente', $_SESSION['user'], 200);

    } else {
        sendResponse(false, 'Acción no válida', null, 400);
    }
} catch (Throwable $e) {
    error_log('Error en usuarios.php: ' . $e->getMessage());
    sendResponse(false, 'Error interno del servidor', null, 500);
}
