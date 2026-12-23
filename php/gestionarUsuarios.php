<?php
/**
 * gestionarUsuarios.php
 *
 * Administración de usuarios del sistema (alta, consulta, edición y baja).
 * Requiere sesión iniciada y validación de roles en el servidor.
 */

require_once __DIR__ . '/../conexion/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=UTF-8');

const ROLES_VALIDOS = ['Salonero', 'Propietario', 'Desarrollador'];
const ROLES_ADMIN = ['Desarrollador', 'Propietario'];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }

    $action = limpiarTexto($_POST['action'] ?? '');

    switch ($action) {
        case 'registrar_usuario':
            requireRole(ROLES_ADMIN);

            $nombre = limpiarTexto($_POST['nombre'] ?? '');
            $correo = limpiarTexto($_POST['correo'] ?? '');
            $contrasena = (string)($_POST['contrasena'] ?? '');
            $rol = limpiarTexto($_POST['rol'] ?? '');

            if ($nombre === '' || strlen($nombre) < 2) {
                sendJsonResponse(['success' => false, 'message' => 'El nombre es obligatorio.'], 400);
            }
            if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                sendJsonResponse(['success' => false, 'message' => 'El correo electrónico no es válido.'], 400);
            }
            if (strlen($contrasena) < 8) {
                sendJsonResponse(['success' => false, 'message' => 'La contraseña debe tener al menos 8 caracteres.'], 400);
            }
            if (!in_array($rol, ROLES_VALIDOS, true)) {
                sendJsonResponse(['success' => false, 'message' => 'Rol no válido.'], 400);
            }

            $checkStmt = $conexion->prepare('SELECT id FROM usuarios WHERE correo = ? LIMIT 1');
            $checkStmt->bind_param('s', $correo);
            $checkStmt->execute();
            $exists = $checkStmt->get_result()->num_rows > 0;
            $checkStmt->close();

            if ($exists) {
                sendJsonResponse(['success' => false, 'message' => 'El correo ya está en uso.'], 409);
            }

            $passwordHash = password_hash($contrasena, PASSWORD_DEFAULT);
            $stmt = $conexion->prepare('INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $nombre, $correo, $passwordHash, $rol);
            $stmt->execute();
            $stmt->close();

            sendJsonResponse(['success' => true, 'message' => 'Usuario registrado correctamente.'], 201);

        case 'editar_usuario':
            requireRole(ROLES_ADMIN);

            $id = (int)($_POST['id'] ?? 0);
            $nombre = limpiarTexto($_POST['nombre'] ?? '');
            $correo = limpiarTexto($_POST['correo'] ?? '');
            $rol = limpiarTexto($_POST['rol'] ?? '');
            $contrasena = (string)($_POST['contrasena'] ?? '');

            if ($id <= 0 || $nombre === '' || !filter_var($correo, FILTER_VALIDATE_EMAIL) || !in_array($rol, ROLES_VALIDOS, true)) {
                sendJsonResponse(['success' => false, 'message' => 'Datos inválidos para actualizar.'], 400);
            }
            if ($contrasena !== '' && strlen($contrasena) < 8) {
                sendJsonResponse(['success' => false, 'message' => 'La contraseña debe tener al menos 8 caracteres.'], 400);
            }

            $checkStmt = $conexion->prepare('SELECT id FROM usuarios WHERE correo = ? AND id != ? LIMIT 1');
            $checkStmt->bind_param('si', $correo, $id);
            $checkStmt->execute();
            $exists = $checkStmt->get_result()->num_rows > 0;
            $checkStmt->close();

            if ($exists) {
                sendJsonResponse(['success' => false, 'message' => 'El correo ya está en uso por otro usuario.'], 409);
            }

            if ($contrasena !== '') {
                $passwordHash = password_hash($contrasena, PASSWORD_DEFAULT);
                $stmt = $conexion->prepare('UPDATE usuarios SET nombre = ?, correo = ?, contrasena = ?, rol = ? WHERE id = ?');
                $stmt->bind_param('ssssi', $nombre, $correo, $passwordHash, $rol, $id);
            } else {
                $stmt = $conexion->prepare('UPDATE usuarios SET nombre = ?, correo = ?, rol = ? WHERE id = ?');
                $stmt->bind_param('sssi', $nombre, $correo, $rol, $id);
            }
            $stmt->execute();
            $stmt->close();

            sendJsonResponse(['success' => true, 'message' => 'Usuario actualizado correctamente.']);

        case 'eliminar_usuario':
            $sessionUser = requireAuth();
            $id = (int)($_POST['id'] ?? 0);
            $isAdmin = in_array($sessionUser['rol'], ROLES_ADMIN, true);

            if ($id <= 0) {
                sendJsonResponse(['success' => false, 'message' => 'ID inválido para eliminación.'], 400);
            }

            // Solo un administrador puede eliminar a otros usuarios; cada usuario puede eliminar su propia cuenta
            if (!$isAdmin && $id !== (int)$sessionUser['id']) {
                sendJsonResponse(['success' => false, 'message' => 'No tienes permisos para eliminar esta cuenta.'], 403);
            }

            $stmt = $conexion->prepare('DELETE FROM usuarios WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $deleted = $stmt->affected_rows > 0;
            $stmt->close();

            if (!$deleted) {
                sendJsonResponse(['success' => false, 'message' => 'Usuario no encontrado.'], 404);
            }

            // Si eliminó su propia cuenta, cerrar sesión
            if ($id === (int)$sessionUser['id']) {
                $_SESSION = [];
                session_destroy();
            }

            sendJsonResponse(['success' => true, 'message' => 'Usuario eliminado correctamente.']);

        case 'obtener_usuarios':
            $sessionUser = requireAuth();
            $id = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;
            $isAdmin = in_array($sessionUser['rol'], ROLES_ADMIN, true);

            if ($id !== null) {
                if (!$isAdmin && $id !== (int)$sessionUser['id']) {
                    sendJsonResponse(['success' => false, 'message' => 'No tienes permisos para consultar otro usuario.'], 403);
                }
                $stmt = $conexion->prepare('SELECT id, nombre, correo, rol FROM usuarios WHERE id = ? LIMIT 1');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $result = $stmt->get_result();
                $datos = $result->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
            } else {
                requireRole(ROLES_ADMIN);
                $result = $conexion->query('SELECT id, nombre, correo, rol FROM usuarios ORDER BY id ASC');
                $datos = $result->fetch_all(MYSQLI_ASSOC);
            }

            sendJsonResponse(['success' => true, 'data' => $datos]);

        default:
            sendJsonResponse(['success' => false, 'message' => 'Acción no válida.'], 400);
    }
} catch (Throwable $e) {
    error_log('Error en gestionarUsuarios.php: ' . $e->getMessage());
    sendJsonResponse(['success' => false, 'message' => 'Error interno del servidor.'], 500);
}
