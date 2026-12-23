<?php
/**
 * buscarClientes.php
 *
 * Búsqueda de clientes VIP por número de tarjeta (requiere sesión iniciada).
 */

require_once __DIR__ . '/../conexion/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        sendJsonResponse(['success' => false, 'message' => 'Método no permitido'], 405);
    }

    requireAuth();

    $numTarjeta = limpiarTexto($_POST['num_tarjeta'] ?? '');
    if ($numTarjeta === '') {
        sendJsonResponse(['success' => false, 'message' => 'Número de tarjeta requerido'], 400);
    }

    $stmt = $conexion->prepare(
        'SELECT num_tarjeta, cedula, nombre, fecha_cumpleanos, telefono, lugar_origen, fecha_entrega_tarjeta, alergias, gustos_especiales
         FROM clientes_vip
         WHERE num_tarjeta = ?
         LIMIT 1'
    );
    $stmt->bind_param('s', $numTarjeta);
    $stmt->execute();
    $cliente = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($cliente) {
        sendJsonResponse(['success' => true, 'data' => $cliente]);
    } else {
        sendJsonResponse(['success' => false, 'message' => 'Cliente no encontrado'], 404);
    }
} catch (Throwable $e) {
    error_log('Error en buscarClientes.php: ' . $e->getMessage());
    sendJsonResponse(['success' => false, 'message' => 'Error interno del servidor'], 500);
}
