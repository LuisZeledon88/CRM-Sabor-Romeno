<?php
/**
 * historialVentas.php
 *
 * Devuelve el historial completo de ventas y resúmenes agrupados (requiere sesión iniciada).
 */

require_once __DIR__ . '/../conexion/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    requireAuth();

    $ventas = $conexion->query(
        'SELECT c.fecha_compra AS fecha, cv.nombre AS cliente, c.monto
         FROM compras c
         LEFT JOIN clientes_vip cv ON c.cedula_cliente = cv.cedula
         ORDER BY c.fecha_compra DESC, c.id_compra DESC'
    )->fetch_all(MYSQLI_ASSOC);

    $dias = $conexion->query(
        'SELECT DATE(fecha_compra) AS dia, SUM(monto) AS total
         FROM compras
         GROUP BY dia
         ORDER BY dia ASC'
    )->fetch_all(MYSQLI_ASSOC);

    $semanas = $conexion->query(
        'SELECT YEAR(fecha_compra) AS anio, WEEK(fecha_compra, 1) AS semana, SUM(monto) AS total
         FROM compras
         GROUP BY anio, semana
         ORDER BY anio ASC, semana ASC'
    )->fetch_all(MYSQLI_ASSOC);

    $anios = $conexion->query(
        'SELECT YEAR(fecha_compra) AS anio, SUM(monto) AS total
         FROM compras
         GROUP BY anio
         ORDER BY anio ASC'
    )->fetch_all(MYSQLI_ASSOC);

    $totalDia = (float)($conexion->query('SELECT COALESCE(SUM(monto), 0) AS total FROM compras WHERE DATE(fecha_compra) = CURDATE()')->fetch_assoc()['total'] ?? 0);
    $totalSemana = (float)($conexion->query('SELECT COALESCE(SUM(monto), 0) AS total FROM compras WHERE YEARWEEK(fecha_compra, 1) = YEARWEEK(CURDATE(), 1)')->fetch_assoc()['total'] ?? 0);
    $totalMes = (float)($conexion->query('SELECT COALESCE(SUM(monto), 0) AS total FROM compras WHERE MONTH(fecha_compra) = MONTH(CURDATE()) AND YEAR(fecha_compra) = YEAR(CURDATE())')->fetch_assoc()['total'] ?? 0);
    $totalAnio = (float)($conexion->query('SELECT COALESCE(SUM(monto), 0) AS total FROM compras WHERE YEAR(fecha_compra) = YEAR(CURDATE())')->fetch_assoc()['total'] ?? 0);

    sendJsonResponse([
        'success' => true,
        'historial' => $ventas,
        'totales' => [
            'dia' => $totalDia,
            'semana' => $totalSemana,
            'mes' => $totalMes,
            'anio' => $totalAnio
        ],
        'resumen' => [
            'dias' => $dias,
            'semanas' => $semanas,
            'anios' => $anios
        ]
    ]);
} catch (Throwable $e) {
    error_log('Error en historialVentas.php: ' . $e->getMessage());
    sendJsonResponse(['success' => false, 'message' => 'Error interno del servidor.'], 500);
}
