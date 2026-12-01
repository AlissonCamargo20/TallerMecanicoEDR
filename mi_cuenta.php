<?php
session_start();
require_once "conexion.php";

// Verificar que haya iniciado sesión
if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

// Verificar que sea cliente
if ($_SESSION["tipo_usuario"] !== "cliente") {
    header("Location: admin.php");
    exit;
}

// Buscar datos del cliente
$sql = "SELECT id_cliente, nombre, telefono
        FROM clientes
        WHERE id_usuario = :id_usuario";

$consulta = $conexion->prepare($sql);
$consulta->execute([
    ":id_usuario" => $_SESSION["id_usuario"]
]);

$cliente = $consulta->fetch(PDO::FETCH_ASSOC);

if (!$cliente) {
    die("No se encontraron los datos del cliente.");
}

// Buscar sus cotizaciones
$sql = "SELECT c.folio, c.servicio, c.descripcion,
               c.fecha_preferida, c.fecha_solicitud, c.estado,
               v.marca_modelo, v.anio, v.placas
        FROM cotizaciones c
        INNER JOIN vehiculos v ON c.id_vehiculo = v.id_vehiculo
        WHERE c.id_cliente = :id_cliente
        ORDER BY c.fecha_solicitud DESC";

$consulta = $conexion->prepare($sql);
$consulta->execute([
    ":id_cliente" => $cliente["id_cliente"]
]);

$cotizaciones = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi cuenta | Taller Mecánico EDR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="container py-5">

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Mi cuenta</h1>
            <a href="logout.php" class="btn btn-outline-danger">Cerrar sesión</a>
        </div>

        <div class="card p-4 mb-4">
            <h3>Mis datos</h3>

            <p><strong>Nombre:</strong>
                <?= htmlspecialchars($cliente["nombre"]) ?>
            </p>

            <p><strong>Teléfono:</strong>
                <?= htmlspecialchars($cliente["telefono"]) ?>
            </p>

            <p><strong>Usuario:</strong>
                <?= htmlspecialchars($_SESSION["usuario"]) ?>
            </p>
        </div>

        <div class="card p-4">
            <h3>Mis cotizaciones</h3>

            <?php if (count($cotizaciones) > 0): ?>

                <?php foreach ($cotizaciones as $cotizacion): ?>

                    <div class="border rounded p-3 mb-3">

                        <h5>
                            Folio:
                            <?= htmlspecialchars($cotizacion["folio"]) ?>
                        </h5>

                        <p><strong>Vehículo:</strong>
                            <?= htmlspecialchars($cotizacion["marca_modelo"]) ?>
                            (<?= htmlspecialchars($cotizacion["anio"]) ?>)
                        </p>

                        <p><strong>Placas:</strong>
                            <?= htmlspecialchars($cotizacion["placas"] ?? "No registradas") ?>
                        </p>

                        <p><strong>Servicio:</strong>
                            <?= htmlspecialchars($cotizacion["servicio"]) ?>
                        </p>

                        <p><strong>Descripción:</strong>
                            <?= htmlspecialchars($cotizacion["descripcion"]) ?>
                        </p>

                        <p><strong>Fecha solicitada:</strong>
                            <?= htmlspecialchars($cotizacion["fecha_preferida"] ?? "Sin fecha") ?>
                        </p>

                        <p><strong>Estado:</strong>
                            <span class="badge bg-primary">
                                <?= htmlspecialchars($cotizacion["estado"]) ?>
                            </span>
                        </p>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p>Aún no tienes cotizaciones registradas.</p>

            <?php endif; ?>
        </div>

        <div class="mt-4">
            <a href="index.php" class="btn btn-secondary">Volver al inicio</a>
            <a href="cotizador.php" class="btn btn-primary">Solicitar cotización</a>
        </div>

    </div>

</body>
</html>