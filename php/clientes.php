<?php
/**
 * clientes.php
 *
 * Gestión de clientes VIP y reasignación de tarjetas con transacciones seguras.
 * Nota: `registrar_cliente` sin `num_tarjeta` está permitido para el auto-registro público por QR.
 */

require_once __DIR__ . '/../conexion/conexion.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json; charset=UTF-8');

function validarFechaCumpleanos($fecha) {
    if (!preg_match('/^(\d{2})\/(\d{2})$/', $fecha, $m)) {
        return false;
    }
    $dia = (int)$m[1];
    $mes = (int)$m[2];
    return checkdate($mes, $dia, 2024); // año bisiesto para permitir 29/02
}

try {
    $method = $_SERVER['REQUEST_METHOD'];

    if ($method === 'POST') {
        $action = limpiarTexto($_POST['action'] ?? '');

        if ($action === 'registrar_cliente') {
            $numTarjetaRaw = limpiarTexto($_POST['num_tarjeta'] ?? '');
            $esRegistroExterno = ($numTarjetaRaw === '');

            // El registro interno (con tarjeta manual) requiere sesión iniciada
            if (!$esRegistroExterno) {
                requireAuth();
                if (!preg_match('/^\d{1,10}$/', $numTarjetaRaw)) {
                    sendJsonResponse(['success' => false, 'message' => 'Número de tarjeta inválido (1-10 dígitos).'], 400);
                }
            }

            $cedula = preg_replace('/[\s-]/', '', limpiarTexto($_POST['cedula'] ?? ''));
            $nombre = limpiarTexto($_POST['nombre'] ?? '');
            $fechaCumpleanos = limpiarTexto($_POST['fecha_cumpleanos'] ?? '');
            $telefono = preg_replace('/[\s-]/', '', limpiarTexto($_POST['telefono'] ?? ''));
            $lugarOrigen = limpiarTexto($_POST['lugar_origen'] ?? '');
            $fechaEntrega = limpiarTexto($_POST['fecha_entrega_tarjeta'] ?? date('Y-m-d'));
            $alergias = limpiarTexto($_POST['alergias'] ?? 'Ninguna');
            $gustosEspeciales = limpiarTexto($_POST['gustos_especiales'] ?? '');

            if (!preg_match('/^\d{8,15}$/', $cedula)) {
                sendJsonResponse(['success' => false, 'message' => 'La cédula debe contener entre 8 y 15 dígitos.'], 400);
            }
            if ($nombre === '' || strlen($nombre) < 2) {
                sendJsonResponse(['success' => false, 'message' => 'El nombre completo es requerido.'], 400);
            }
            if (!validarFechaCumpleanos($fechaCumpleanos)) {
                sendJsonResponse(['success' => false, 'message' => 'La fecha de cumpleaños debe tener formato DD/MM válido.'], 400);
            }
            if (!preg_match('/^\d{8,15}$/', $telefono)) {
                sendJsonResponse(['success' => false, 'message' => 'El teléfono debe contener entre 8 y 15 dígitos.'], 400);
            }
            if ($lugarOrigen === '' || strlen($lugarOrigen) < 2) {
                sendJsonResponse(['success' => false, 'message' => 'El lugar de origen es requerido.'], 400);
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaEntrega)) {
                $fechaEntrega = date('Y-m-d');
            }

            $conexion->begin_transaction();
            try {
                // Evitar cédula duplicada
                $checkCedula = $conexion->prepare('SELECT cedula FROM clientes_vip WHERE cedula = ? LIMIT 1');
                $checkCedula->bind_param('s', $cedula);
                $checkCedula->execute();
                $existeCedula = $checkCedula->get_result()->num_rows > 0;
                $checkCedula->close();

                if ($existeCedula) {
                    $conexion->rollback();
                    sendJsonResponse(['success' => false, 'message' => 'Ya existe un cliente registrado con esa cédula.'], 409);
                }

                if ($esRegistroExterno) {
                    $resMax = $conexion->query("SELECT MAX(CAST(num_tarjeta AS UNSIGNED)) AS max_tarjeta FROM clientes_vip WHERE num_tarjeta REGEXP '^[0-9]+$' FOR UPDATE");
                    $rowMax = $resMax->fetch_assoc();
                    $nextNum = ($rowMax && $rowMax['max_tarjeta']) ? ((int)$rowMax['max_tarjeta'] + 1) : 1;
                    $numTarjeta = (string)$nextNum;
                } else {
                    $numTarjeta = $numTarjetaRaw;
                    $checkTarjeta = $conexion->prepare('SELECT cedula FROM clientes_vip WHERE num_tarjeta = ? LIMIT 1');
                    $checkTarjeta->bind_param('s', $numTarjeta);
                    $checkTarjeta->execute();
                    $existeTarjeta = $checkTarjeta->get_result()->num_rows > 0;
                    $checkTarjeta->close();

                    if ($existeTarjeta) {
                        $conexion->rollback();
                        sendJsonResponse(['success' => false, 'message' => 'Ya existe un cliente con ese número de tarjeta.'], 409);
                    }
                }

                $stmt = $conexion->prepare(
                    'INSERT INTO clientes_vip (num_tarjeta, cedula, nombre, fecha_cumpleanos, telefono, lugar_origen, fecha_entrega_tarjeta, alergias, gustos_especiales)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param(
                    'sssssssss',
                    $numTarjeta,
                    $cedula,
                    $nombre,
                    $fechaCumpleanos,
                    $telefono,
                    $lugarOrigen,
                    $fechaEntrega,
                    $alergias,
                    $gustosEspeciales
                );
                $stmt->execute();
                $stmt->close();

                $conexion->commit();
                sendJsonResponse([
                    'success' => true,
                    'message' => 'Cliente registrado correctamente',
                    'id' => $cedula,
                    'num_tarjeta' => $numTarjeta
                ], 201);
            } catch (Throwable $txErr) {
                $conexion->rollback();
                throw $txErr;
            }
        }

        // Resto de acciones POST requieren sesión autenticada
        requireAuth();

        if ($action === 'actualizar_cliente') {
            $numTarjeta = limpiarTexto($_POST['num_tarjeta'] ?? '');
            $cedula = preg_replace('/[\s-]/', '', limpiarTexto($_POST['cedula'] ?? ''));
            $nombre = limpiarTexto($_POST['nombre'] ?? '');
            $fechaCumpleanos = limpiarTexto($_POST['fecha_cumpleanos'] ?? '');
            $telefono = preg_replace('/[\s-]/', '', limpiarTexto($_POST['telefono'] ?? ''));
            $lugarOrigen = limpiarTexto($_POST['lugar_origen'] ?? '');
            $fechaEntrega = limpiarTexto($_POST['fecha_entrega_tarjeta'] ?? '');
            $alergias = limpiarTexto($_POST['alergias'] ?? 'Ninguna');
            $gustosEspeciales = limpiarTexto($_POST['gustos_especiales'] ?? '');

            if (!preg_match('/^\d{1,10}$/', $numTarjeta) || $cedula === '' || $nombre === '' || !validarFechaCumpleanos($fechaCumpleanos)) {
                sendJsonResponse(['success' => false, 'message' => 'Datos inválidos para actualizar el cliente.'], 400);
            }

            $checkTarjeta = $conexion->prepare('SELECT cedula FROM clientes_vip WHERE num_tarjeta = ? AND cedula != ? LIMIT 1');
            $checkTarjeta->bind_param('ss', $numTarjeta, $cedula);
            $checkTarjeta->execute();
            $existe = $checkTarjeta->get_result()->num_rows > 0;
            $checkTarjeta->close();

            if ($existe) {
                sendJsonResponse(['success' => false, 'message' => 'El número de tarjeta ya está asignado a otro cliente.'], 409);
            }

            $stmt = $conexion->prepare(
                'UPDATE clientes_vip
                 SET num_tarjeta = ?, nombre = ?, fecha_cumpleanos = ?, telefono = ?, lugar_origen = ?, fecha_entrega_tarjeta = ?, alergias = ?, gustos_especiales = ?
                 WHERE cedula = ?'
            );
            $stmt->bind_param(
                'sssssssss',
                $numTarjeta,
                $nombre,
                $fechaCumpleanos,
                $telefono,
                $lugarOrigen,
                $fechaEntrega,
                $alergias,
                $gustosEspeciales,
                $cedula
            );
            $stmt->execute();
            $stmt->close();

            sendJsonResponse(['success' => true, 'message' => 'Cliente actualizado correctamente']);

        } elseif ($action === 'reasignar_tarjeta') {
            $cedula = limpiarTexto($_POST['cedula'] ?? '');
            $tarjetaAnterior = limpiarTexto($_POST['tarjeta_anterior'] ?? '');
            $tarjetaNueva = limpiarTexto($_POST['tarjeta_nueva'] ?? '');
            $motivo = limpiarTexto($_POST['motivo'] ?? '');

            if ($cedula === '' || !preg_match('/^\d{1,10}$/', $tarjetaNueva) || $motivo === '') {
                sendJsonResponse(['success' => false, 'message' => 'Datos inválidos para la reasignación.'], 400);
            }

            $conexion->begin_transaction();
            try {
                // Validar que la nueva tarjeta no esté ya asignada
                $checkStmt = $conexion->prepare('SELECT cedula FROM clientes_vip WHERE num_tarjeta = ? LIMIT 1 FOR UPDATE');
                $checkStmt->bind_param('s', $tarjetaNueva);
                $checkStmt->execute();
                $ocupada = $checkStmt->get_result()->num_rows > 0;
                $checkStmt->close();

                if ($ocupada) {
                    $conexion->rollback();
                    sendJsonResponse(['success' => false, 'message' => 'Esta tarjeta ya está asignada a otro cliente.'], 409);
                }

                $updateStmt = $conexion->prepare('UPDATE clientes_vip SET num_tarjeta = ? WHERE cedula = ?');
                $updateStmt->bind_param('ss', $tarjetaNueva, $cedula);
                $updateStmt->execute();
                $updated = $updateStmt->affected_rows;
                $updateStmt->close();

                if ($updated === 0) {
                    $conexion->rollback();
                    sendJsonResponse(['success' => false, 'message' => 'Cliente no encontrado para reasignación.'], 404);
                }

                $histStmt = $conexion->prepare(
                    'INSERT INTO historial_cambios_tarjeta (cedula_cliente, tarjeta_anterior, tarjeta_nueva, motivo_cambio, fecha_cambio)
                     VALUES (?, ?, ?, ?, NOW())'
                );
                $histStmt->bind_param('ssss', $cedula, $tarjetaAnterior, $tarjetaNueva, $motivo);
                $histStmt->execute();
                $histStmt->close();

                $conexion->commit();
                sendJsonResponse(['success' => true, 'message' => 'Tarjeta reasignada correctamente']);
            } catch (Throwable $txErr) {
                $conexion->rollback();
                throw $txErr;
            }

        } elseif ($action === 'eliminar_cliente') {
            $cedula = limpiarTexto($_POST['cedula'] ?? '');
            if ($cedula === '') {
                sendJsonResponse(['success' => false, 'message' => 'Cédula requerida.'], 400);
            }

            $stmt = $conexion->prepare('DELETE FROM clientes_vip WHERE cedula = ?');
            $stmt->bind_param('s', $cedula);
            $stmt->execute();
            $deleted = $stmt->affected_rows > 0;
            $stmt->close();

            if (!$deleted) {
                sendJsonResponse(['success' => false, 'message' => 'Cliente no encontrado.'], 404);
            }

            sendJsonResponse(['success' => true, 'message' => 'Cliente eliminado correctamente']);

        } else {
            sendJsonResponse(['success' => false, 'message' => 'Acción no reconocida.'], 400);
        }

    } elseif ($method === 'GET') {
        requireAuth();
        $action = limpiarTexto($_GET['action'] ?? '');

        if ($action === 'obtener_clientes') {
            $result = $conexion->query(
                'SELECT num_tarjeta, cedula, nombre, fecha_cumpleanos, telefono, lugar_origen, fecha_entrega_tarjeta, alergias, gustos_especiales
                 FROM clientes_vip ORDER BY nombre ASC'
            );
            $clientes = $result->fetch_all(MYSQLI_ASSOC);
            sendJsonResponse(['success' => true, 'data' => $clientes]);

        } elseif ($action === 'obtener_cliente') {
            $cedula = limpiarTexto($_GET['cedula'] ?? '');
            if ($cedula === '') {
                sendJsonResponse(['success' => false, 'message' => 'Cédula no proporcionada.'], 400);
            }
            $stmt = $conexion->prepare(
                'SELECT num_tarjeta, cedula, nombre, fecha_cumpleanos, telefono, lugar_origen, fecha_entrega_tarjeta, alergias, gustos_especiales
                 FROM clientes_vip WHERE cedula = ? LIMIT 1'
            );
            $stmt->bind_param('s', $cedula);
            $stmt->execute();
            $cliente = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$cliente) {
                sendJsonResponse(['success' => false, 'message' => 'Cliente no encontrado.'], 404);
            }
            sendJsonResponse(['success' => true, 'data' => $cliente]);

        } elseif ($action === 'verificar_tarjeta') {
            $numero = limpiarTexto($_GET['numero'] ?? '');
            if ($numero === '') {
                sendJsonResponse(['success' => false, 'message' => 'Número de tarjeta no proporcionado.'], 400);
            }
            $stmt = $conexion->prepare('SELECT COUNT(*) AS count FROM clientes_vip WHERE num_tarjeta = ?');
            $stmt->bind_param('s', $numero);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            sendJsonResponse(['success' => true, 'existe' => ((int)$row['count'] > 0)]);

        } elseif ($action === 'historial_cambios' || $action === 'obtener_historial_cambios') {
            $cedula = limpiarTexto($_GET['cedula'] ?? '');
            if ($cedula === '') {
                sendJsonResponse(['success' => false, 'message' => 'Cédula no proporcionada.'], 400);
            }
            $stmt = $conexion->prepare(
                "SELECT tarjeta_anterior, tarjeta_nueva, motivo_cambio AS motivo,
                        DATE_FORMAT(fecha_cambio, '%d/%m/%Y %H:%i') AS fecha
                 FROM historial_cambios_tarjeta
                 WHERE cedula_cliente = ?
                 ORDER BY fecha_cambio DESC"
            );
            $stmt->bind_param('s', $cedula);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            sendJsonResponse(['success' => true, 'data' => $data]);

        } else {
            sendJsonResponse(['success' => false, 'message' => 'Acción no reconocida.'], 400);
        }

    } else {
        sendJsonResponse(['success' => false, 'message' => 'Método no permitido.'], 405);
    }
} catch (Throwable $e) {
    error_log('Error en clientes.php: ' . $e->getMessage());
    sendJsonResponse(['success' => false, 'message' => 'Error interno del servidor.'], 500);
}
