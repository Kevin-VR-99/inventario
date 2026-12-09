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

// Traza: escribe una etapa con el identificador de la solicitud
// y los milisegundos transcurridos desde el inicio.
function registrarEtapa(
    string $id,
    string $etapa,
    float $inicio
): void {
    $tiempoMs = round((microtime(true) - $inicio) * 1000, 2);
    $mensaje = date('c')
        . " | solicitud=$id"
        . " | etapa=$etapa"
        . " | transcurrido_ms=$tiempoMs"
        . PHP_EOL;

    escribirLog($mensaje);
}

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/validaciones.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

registrarEtapa($idSolicitud, 'recepcion', $inicioSolicitud);

// Obtener los datos del formulario
$nombre   = trim($_POST['nombre'] ?? '');
$marca    = trim($_POST['marca'] ?? '');
$cantidad = $_POST['cantidad'] ?? '';

// Validamos en orden: primero nombre, luego marca y al final cantidad.
$error = validarNombre($nombre);

if ($error === null) {
    $error = validarMarca($marca);
}

if ($error === null) {
    $error = validarCantidad($cantidad);
}

if ($error !== null) {
    // cantidad_invalida -> "cantidad invalida", marca_larga -> "marca larga"
    $motivo = str_replace('_', ' ', $error);

    $mensaje = date('c')
        . " | WARNING | solicitud=$idSolicitud"
        . " | Registro rechazado: $motivo"
        . PHP_EOL;

    escribirLog($mensaje);

    header('Location: index.php?estado=' . $error);
    exit;
}

registrarEtapa($idSolicitud, 'validacion_correcta', $inicioSolicitud);

// Guardar en la base de datos
$sentencia = $conexion->prepare(
    'INSERT INTO productos (nombre, marca, cantidad)
     VALUES (:nombre, :marca, :cantidad)'
);

registrarEtapa($idSolicitud, 'inicio_insercion', $inicioSolicitud);

$sentencia->execute([
    'nombre'   => $nombre,
    'marca'    => $marca,
    'cantidad' => (int) $cantidad,
]);

registrarEtapa($idSolicitud, 'fin_insercion', $inicioSolicitud);

$mensaje = date('c')
    . " | INFO | solicitud=$idSolicitud"
    . " | Producto registrado correctamente"
    . PHP_EOL;

escribirLog($mensaje);

registrarEtapa($idSolicitud, 'envio_redireccion', $inicioSolicitud);

header('Location: index.php?estado=guardado');
exit;
