<?php
/**
 * dashboard.php
 *
 * Estadísticas del panel principal (requiere sesión iniciada).
 */

require_once __DIR__ . '/../conexion/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=UTF-8');

try {
    requireAuth();

    $response = [];

    // 1. Clientes nuevos (últimos 30 días)
    $res = $conexion->query(
        'SELECT COUNT(*) AS count FROM clientes_vip
         WHERE fecha_entrega_tarjeta >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
           AND fecha_entrega_tarjeta IS NOT NULL'
    );
    $response['newClients'] = (int)($res->fetch_assoc()['count'] ?? 0);

    // 2. Próximos cumpleaños (hoy + próximos 7 días, formato dd/mm)
    $todayDm = date('d/m');
    $tomorrowDm = date('d/m', strtotime('+1 day'));
    $nextDays = [];
    for ($i = 0; $i <= 7; $i++) {
        $nextDays[] = date('d/m', strtotime("+$i day"));
    }
    $placeholders = implode(',', array_fill(0, count($nextDays), '?'));
    $types = str_repeat('s', count($nextDays));

    $stmtBirthCount = $conexion->prepare("SELECT COUNT(*) AS count FROM clientes_vip WHERE fecha_cumpleanos IN ($placeholders)");
    $stmtBirthCount->bind_param($types, ...$nextDays);
    $stmtBirthCount->execute();
    $response['upcomingBirthdays'] = (int)($stmtBirthCount->get_result()->fetch_assoc()['count'] ?? 0);
    $stmtBirthCount->close();

    // 3. Clientes frecuentes (más de 3 compras)
    $res = $conexion->query(
        'SELECT COUNT(*) AS count FROM (
            SELECT cedula_cliente
            FROM compras
            GROUP BY cedula_cliente
            HAVING COUNT(*) > 3
         ) AS frequent_clients'
    );
    $response['frequentClients'] = (int)($res->fetch_assoc()['count'] ?? 0);

    // 4. Ganancias diarias, semanales y mensuales
    $res = $conexion->query('SELECT COALESCE(SUM(monto), 0) AS total FROM compras WHERE DATE(fecha_compra) = CURDATE()');
    $dailyTotal = (float)($res->fetch_assoc()['total'] ?? 0);

    if ($dailyTotal == 0.0) {
        $lastActiveRes = $conexion->query(
            'SELECT COALESCE(SUM(monto), 0) AS total
             FROM compras
             GROUP BY DATE(fecha_compra)
             ORDER BY DATE(fecha_compra) DESC
             LIMIT 1'
        );
        $lastActiveRow = $lastActiveRes->fetch_assoc();
        $response['dailyEarnings'] = number_format((float)($lastActiveRow['total'] ?? 0), 0);
    } else {
        $response['dailyEarnings'] = number_format($dailyTotal, 0);
    }

    $res = $conexion->query('SELECT COALESCE(SUM(monto), 0) AS total FROM compras WHERE fecha_compra >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)');
    $response['weeklyEarnings'] = number_format((float)($res->fetch_assoc()['total'] ?? 0), 0);

    $res = $conexion->query('SELECT COALESCE(SUM(monto), 0) AS total FROM compras WHERE MONTH(fecha_compra) = MONTH(CURDATE()) AND YEAR(fecha_compra) = YEAR(CURDATE())');
    $response['monthlyEarnings'] = number_format((float)($res->fetch_assoc()['total'] ?? 0), 0);

    // 5. Lista de clientes nuevos
    $newClientsList = [];
    $res = $conexion->query(
        'SELECT nombre, fecha_entrega_tarjeta
         FROM clientes_vip
         WHERE fecha_entrega_tarjeta >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
           AND fecha_entrega_tarjeta IS NOT NULL
         ORDER BY fecha_entrega_tarjeta DESC
         LIMIT 5'
    );
    while ($row = $res->fetch_assoc()) {
        $newClientsList[] = [
            'nombre' => $row['nombre'],
            'fecha' => date('d/m/Y', strtotime($row['fecha_entrega_tarjeta']))
        ];
    }
    if (empty($newClientsList)) {
        $res = $conexion->query('SELECT nombre FROM clientes_vip ORDER BY cedula DESC LIMIT 5');
        while ($row = $res->fetch_assoc()) {
            $newClientsList[] = [
                'nombre' => $row['nombre'],
                'fecha' => 'Cliente registrado'
            ];
        }
    }
    $response['newClientsList'] = $newClientsList;

    // 6. Lista de próximos cumpleaños
    $stmtBirthList = $conexion->prepare(
        "SELECT nombre, fecha_cumpleanos, telefono
         FROM clientes_vip
         WHERE fecha_cumpleanos IN ($placeholders)
         ORDER BY CASE
            WHEN fecha_cumpleanos = ? THEN 1
            WHEN fecha_cumpleanos = ? THEN 2
            ELSE 3
         END
         LIMIT 5"
    );
    $listParams = array_merge($nextDays, [$todayDm, $tomorrowDm]);
    $stmtBirthList->bind_param($types . 'ss', ...$listParams);
    $stmtBirthList->execute();
    $birthRes = $stmtBirthList->get_result();

    $birthdaysList = [];
    while ($row = $birthRes->fetch_assoc()) {
        $birthday = $row['fecha_cumpleanos'];
        if ($birthday === $todayDm) {
            $displayDate = 'Hoy 🎂';
        } elseif ($birthday === $tomorrowDm) {
            $displayDate = 'Mañana 🎉';
        } else {
            $displayDate = $birthday;
        }
        $birthdaysList[] = [
            'nombre' => $row['nombre'],
            'fecha' => $displayDate,
            'telefono' => $row['telefono']
        ];
    }
    $stmtBirthList->close();

    if (empty($birthdaysList)) {
        $birthdaysList = [['nombre' => 'No hay cumpleaños', 'fecha' => 'próximos', 'telefono' => '']];
    }
    $response['birthdaysList'] = $birthdaysList;

    // 7. Lista de clientes frecuentes
    $frequentClientsList = [];
    $res = $conexion->query(
        'SELECT cv.nombre, COUNT(c.id_compra) AS total_compras, SUM(c.monto) AS total_gastado
         FROM clientes_vip cv
         INNER JOIN compras c ON cv.cedula = c.cedula_cliente
         GROUP BY cv.cedula, cv.nombre
         HAVING total_compras > 3
         ORDER BY total_compras DESC, total_gastado DESC
         LIMIT 5'
    );
    while ($row = $res->fetch_assoc()) {
        $comprasText = ((int)$row['total_compras'] === 1) ? 'compra' : 'compras';
        $frequentClientsList[] = [
            'nombre' => $row['nombre'],
            'compras' => $row['total_compras'] . ' ' . $comprasText . ' (₡' . number_format((float)$row['total_gastado'], 0) . ')'
        ];
    }
    if (empty($frequentClientsList)) {
        $frequentClientsList = [['nombre' => 'No hay clientes', 'compras' => 'con más de 3 compras']];
    }
    $response['frequentClientsList'] = $frequentClientsList;

    $response['success'] = true;
    sendJsonResponse($response);
} catch (Throwable $e) {
    error_log('Error en dashboard.php: ' . $e->getMessage());
    sendJsonResponse(['success' => false, 'error' => 'Error interno del servidor.'], 500);
}
