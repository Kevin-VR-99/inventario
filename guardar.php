<?php
$idSolicitud = bin2hex(random_bytes(8));
$inicioSolicitud = microtime(true);

// Archivo de registros, fuera de htdocs para que no se pueda abrir desde el navegador.
const ARCHIVO_LOG = 'C:/xampp80/inventario-logs/eventos.log';

// Escribe una línea en el log. En el hosting esa carpeta no existe,
// así que ahí no se escribe nada y la aplicación sigue funcionando igual.
function escribirLog(string $mensaje): void
{
    if (is_dir(dirname(ARCHIVO_LOG))) {
        error_log($mensaje, 3, ARCHIVO_LOG);
    }
}

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/validaciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$nombre   = trim($_POST['nombre'] ?? '');
$cantidad = $_POST['cantidad'] ?? '';

// Validamos en orden: primero nombre, luego cantidad.
$error = validarNombre($nombre);

if ($error === null) {
    $error = validarCantidad($cantidad);
}

if ($error !== null) {
    $motivo = $error === 'cantidad_invalida'
        ? 'cantidad invalida'
        : $error;

    $mensaje = date('c')
        . " | WARNING | solicitud=$idSolicitud"
        . " | Registro rechazado: $motivo"
        . PHP_EOL;

    escribirLog($mensaje);

    header('Location: index.php?estado=' . $error);
    exit;
}

$sentencia = $conexion->prepare(
    'INSERT INTO productos (nombre, cantidad)
     VALUES (:nombre, :cantidad)'
);

$sentencia->execute([
    'nombre'   => $nombre,
    'cantidad' => (int) $cantidad,
]);

$mensaje = date('c')
    . " | INFO | solicitud=$idSolicitud"
    . " | Producto registrado correctamente"
    . PHP_EOL;

escribirLog($mensaje);

header('Location: index.php?estado=guardado');
exit;
