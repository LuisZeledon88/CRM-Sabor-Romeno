<?php
/**
 * conexion.php
 *
 * Conexión global a MySQL mediante MySQLi para Sabor Romeño CRM.
 * Configura excepciones para manejo seguro de errores y transacciones.
 */

require_once __DIR__ . "/global.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conexion = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    $conexion->set_charset(DB_ENCODE);
} catch (mysqli_sql_exception $e) {
    error_log("Error de conexión MySQL: " . $e->getMessage());
    http_response_code(500);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode([
        "success" => false,
        "message" => "Error de conexión con la base de datos."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!function_exists('limpiarTexto')) {
    /**
     * Normaliza texto de entrada (sin escapar HTML ni SQL).
     * Use siempre consultas preparadas para SQL y escape al renderizar HTML.
     */
    function limpiarTexto($str) {
        return trim((string)($str ?? ''));
    }
}
