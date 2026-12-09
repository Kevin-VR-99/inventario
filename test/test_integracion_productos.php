<?php
$conexion = null;
$codigoSalida = 0;
try {
    require __DIR__ . '/conexion_pruebas.php';
    echo "Conectado: Se conectó a la base inventarioPruebas." . PHP_EOL;
    $conexion->beginTransaction();
    $nombre = 'Prueba';
    $marca = 'Marca de prueba';
    $cantidad = 5;
    $consulta = $conexion->prepare(
        'INSERT INTO productos (nombre, marca, cantidad)
         VALUES (:nombre, :marca, :cantidad)'
    );
    $consulta->execute([
        'nombre' => $nombre,
        'marca' => $marca,
        'cantidad' => $cantidad
    ]);
    $id = $conexion->lastInsertId();
    echo "Correcto: inserción realizada. ID: $id" . PHP_EOL;


    $consulta = $conexion->prepare(
    'SELECT nombre, marca, cantidad
     FROM productos
     WHERE id = :id'
    );

    $consulta->execute(['id' => $id]);
    $producto = $consulta->fetch();

    if (
        $producto !== false
        && $producto['nombre'] === $nombre
        && $producto['marca'] === $marca
        && (int) $producto['cantidad'] === $cantidad
    ) {
    echo "CORRECTO: nombre, marca y cantidad coinciden." . PHP_EOL;
    } else {
        echo "ERROR: producto no encontrado o datos diferentes."
            . PHP_EOL;
        $codigoSalida = 1;
    }
} catch (PDOException $error) {
    echo "ERROR: " . $error->getMessage() . PHP_EOL;
    $codigoSalida = 1;
} finally {
    if ($conexion !== null && $conexion->inTransaction()) {
        $conexion->rollBack();
        echo "Limpieza: inserción eliminada." . PHP_EOL;
    }
}
exit($codigoSalida);
