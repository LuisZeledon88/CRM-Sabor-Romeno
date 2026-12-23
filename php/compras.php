<?php
/**
 * compras.php
 *
 * Gestión CRUD de compras asociadas a clientes VIP (requiere sesión iniciada).
 */

require_once __DIR__ . '/../conexion/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }

    requireAuth();

    $action = limpiarTexto($_POST['action'] ?? '');

    if ($action === 'crear') {
        $cedulaCliente = limpiarTexto($_POST['cedula_cliente'] ?? '');
        $monto = isset($_POST['monto']) ? (float)$_POST['monto'] : 0;
        $fechaCompra = limpiarTexto($_POST['fecha_compra'] ?? date('Y-m-d'));

        if ($cedulaCliente === '' || $monto <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaCompra)) {
            sendJsonResponse(['success' => false, 'message' => 'Datos inválidos o incompletos.'], 400);
        }

        // Confirmar que el cliente exista
        $checkStmt = $conexion->prepare('SELECT cedula FROM clientes_vip WHERE cedula = ? LIMIT 1');
        $checkStmt->bind_param('s', $cedulaCliente);
        $checkStmt->execute();
        $existe = $checkStmt->get_result()->num_rows > 0;
        $checkStmt->close();

        if (!$existe) {
            sendJsonResponse(['success' => false, 'message' => 'El cliente no existe.'], 404);
        }

        $stmt = $conexion->prepare('INSERT INTO compras (cedula_cliente, monto, fecha_compra) VALUES (?, ?, ?)');
        $stmt->bind_param('sds', $cedulaCliente, $monto, $fechaCompra);
        $stmt->execute();
        $newId = $conexion->insert_id;
        $stmt->close();

        sendJsonResponse([
            'success' => true,
            'message' => 'Compra registrada correctamente',
            'id' => $newId
        ], 201);

    } elseif ($action === 'editar') {
        $idCompra = (int)($_POST['id_compra'] ?? 0);
        $monto = isset($_POST['monto']) ? (float)$_POST['monto'] : 0;
        $fechaCompra = limpiarTexto($_POST['fecha_compra'] ?? '');

        if ($idCompra <= 0 || $monto <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaCompra)) {
            sendJsonResponse(['success' => false, 'message' => 'Datos inválidos para editar.'], 400);
        }

        $stmt = $conexion->prepare('UPDATE compras SET monto = ?, fecha_compra = ? WHERE id_compra = ?');
        $stmt->bind_param('dsi', $monto, $fechaCompra, $idCompra);
        $stmt->execute();
        $stmt->close();

        sendJsonResponse(['success' => true, 'message' => 'Compra actualizada correctamente']);

    } elseif ($action === 'eliminar') {
        $idCompra = (int)($_POST['id_compra'] ?? 0);
        if ($idCompra <= 0) {
            sendJsonResponse(['success' => false, 'message' => 'ID de compra inválido.'], 400);
        }

        $stmt = $conexion->prepare('DELETE FROM compras WHERE id_compra = ?');
        $stmt->bind_param('i', $idCompra);
        $stmt->execute();
        $deleted = $stmt->affected_rows > 0;
        $stmt->close();

        if (!$deleted) {
            sendJsonResponse(['success' => false, 'message' => 'Compra no encontrada.'], 404);
        }

        sendJsonResponse(['success' => true, 'message' => 'Compra eliminada correctamente']);

    } elseif ($action === 'ver') {
        $cedula = limpiarTexto($_POST['cedula'] ?? '');
        if ($cedula === '') {
            sendJsonResponse(['success' => false, 'message' => 'Cédula requerida'], 400);
        }

        $stmt = $conexion->prepare('SELECT id_compra, monto, fecha_compra FROM compras WHERE cedula_cliente = ? ORDER BY fecha_compra DESC, id_compra DESC');
        $stmt->bind_param('s', $cedula);
        $stmt->execute();
        $result = $stmt->get_result();

        $compras = [];
        $total = 0.0;
        while ($row = $result->fetch_assoc()) {
            $compras[] = $row;
            $total += (float)$row['monto'];
        }
        $stmt->close();

        sendJsonResponse(['success' => true, 'compras' => $compras, 'total' => $total]);

    } else {
        sendJsonResponse(['success' => false, 'message' => 'Acción no válida'], 400);
    }
} catch (Throwable $e) {
    error_log('Error en compras.php: ' . $e->getMessage());
    sendJsonResponse(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
