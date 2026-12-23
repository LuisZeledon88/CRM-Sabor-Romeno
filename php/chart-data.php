<?php
/**
 * chart-data.php
 *
 * Provee datos para los gráficos de ganancias (requiere sesión iniciada).
 */

require_once __DIR__ . '/../conexion/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    requireAuth();

    $period = $_GET['period'] ?? 'day';
    $response = [];

    switch ($period) {
        case 'day':
            $result = $conexion->query(
                'SELECT DATE(fecha_compra) AS fecha, COALESCE(SUM(monto), 0) AS total
                 FROM compras
                 WHERE fecha_compra >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                 GROUP BY DATE(fecha_compra)
                 ORDER BY fecha'
            );

            $labels = [];
            $data = [];
            for ($i = 6; $i >= 0; $i--) {
                $date = date('Y-m-d', strtotime("-$i day"));
                $labels[] = date('d/m', strtotime($date));
                $data[] = 0;
            }

            while ($row = $result->fetch_assoc()) {
                $dayIndex = array_search(date('d/m', strtotime($row['fecha'])), $labels, true);
                if ($dayIndex !== false) {
                    $data[$dayIndex] = (float)$row['total'];
                }
            }

            $response = [
                'labels' => $labels,
                'data' => $data,
                'title' => 'Ganancias por Día - Últimos 7 días'
            ];
            break;

        case 'week':
            $result = $conexion->query(
                "SELECT WEEK(fecha_compra, 1) AS semana_num,
                        YEAR(fecha_compra) AS anio,
                        COALESCE(SUM(monto), 0) AS total,
                        DATE_FORMAT(MIN(fecha_compra), '%d/%m') AS inicio,
                        DATE_FORMAT(MAX(fecha_compra), '%d/%m') AS fin
                 FROM compras
                 WHERE fecha_compra >= DATE_SUB(CURDATE(), INTERVAL 28 DAY)
                 GROUP BY YEAR(fecha_compra), WEEK(fecha_compra, 1)
                 ORDER BY anio, semana_num"
            );

            $labels = [];
            $data = [];
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    $labels[] = 'Sem ' . $row['semana_num'] . ' (' . $row['inicio'] . ' - ' . $row['fin'] . ')';
                    $data[] = (float)$row['total'];
                }
            } else {
                for ($i = 3; $i >= 0; $i--) {
                    $weekStart = date('d/m', strtotime('-' . ($i * 7 + 6) . ' days'));
                    $weekEnd = date('d/m', strtotime('-' . ($i * 7) . ' days'));
                    $weekNum = date('W', strtotime('-' . ($i * 7) . ' days'));
                    $labels[] = "Sem $weekNum ($weekStart - $weekEnd)";
                    $data[] = 0;
                }
            }

            $response = [
                'labels' => $labels,
                'data' => $data,
                'title' => 'Ganancias por Semana - Últimas 4 semanas'
            ];
            break;

        case 'month':
            $mesesEs = [
                1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
                5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
                9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
            ];
            $result = $conexion->query(
                'SELECT DAY(fecha_compra) AS dia, COALESCE(SUM(monto), 0) AS total
                 FROM compras
                 WHERE MONTH(fecha_compra) = MONTH(CURDATE())
                   AND YEAR(fecha_compra) = YEAR(CURDATE())
                 GROUP BY DAY(fecha_compra)
                 ORDER BY dia'
            );

            $daysInMonth = (int)date('t');
            $labels = range(1, $daysInMonth);
            $data = array_fill(0, $daysInMonth, 0);

            while ($row = $result->fetch_assoc()) {
                $day = (int)$row['dia'];
                if ($day >= 1 && $day <= $daysInMonth) {
                    $data[$day - 1] = (float)$row['total'];
                }
            }

            $nombreMes = $mesesEs[(int)date('n')] ?? date('F');
            $response = [
                'labels' => $labels,
                'data' => $data,
                'title' => 'Ganancias por Día - ' . $nombreMes . ' ' . date('Y')
            ];
            break;

        default:
            sendJsonResponse(['success' => false, 'error' => 'Período no válido.'], 400);
    }

    sendJsonResponse(['success' => true, 'chart' => $response]);
} catch (Throwable $e) {
    error_log('Error en chart-data.php: ' . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => 'Error interno del servidor.'], 500);
}
