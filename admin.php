<?php
session_start();
require_once "conexion.php";

// Verificar que exista una sesión iniciada
if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

// Verificar que el usuario tenga permisos de administrador
$sql = "SELECT tipo_usuario
        FROM usuarios
        WHERE id_usuario = :id";

$consulta = $conexion->prepare($sql);
$consulta->execute([
    ":id" => $_SESSION["id_usuario"]
]);

$usuarioActual = $consulta->fetch(PDO::FETCH_ASSOC);

if (!$usuarioActual || $usuarioActual["tipo_usuario"] !== "admin") {
    header("Location: login.php");
    exit;
}

// Estados disponibles para las cotizaciones
$estados = [
    "Pendiente",
    "En revisión",
    "Aceptada",
    "Rechazada",
    "En proceso",
    "Finalizada"
];

// Actualizar estado de una cotización
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = $_POST["id_cotizacion"] ?? "";
    $estado = $_POST["estado"] ?? "";

    if (is_numeric($id) && in_array($estado, $estados, true)) {

        $sql = "UPDATE cotizaciones
                SET estado = :estado,
                    id_usuario = :usuario
                WHERE id_cotizacion = :id";

        $consulta = $conexion->prepare($sql);

        $consulta->execute([
            ":estado" => $estado,
            ":usuario" => $_SESSION["id_usuario"],
            ":id" => $id
        ]);
    }

    header("Location: admin.php");
    exit;
}

// Obtener todas las cotizaciones registradas
$sql = "SELECT
            c.id_cotizacion,
            c.folio,
            c.servicio,
            c.descripcion,
            c.fecha_preferida,
            c.fecha_solicitud,
            c.estado,
            cl.nombre AS cliente,
            cl.telefono,
            cl.correo,
            v.marca_modelo,
            v.anio,
            v.placas
        FROM cotizaciones c
        INNER JOIN clientes cl
            ON c.id_cliente = cl.id_cliente
        INNER JOIN vehiculos v
            ON c.id_vehiculo = v.id_vehiculo
        ORDER BY c.fecha_solicitud DESC";

$consulta = $conexion->query($sql);
$cotizaciones = $consulta->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel administrativo | Taller EDR</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header>
        <h1>Taller Mecánico EDR</h1>
        <p>Panel administrativo</p>
    </header>

    <main>
        <h2>Bienvenido, <?php echo htmlspecialchars($_SESSION["nombre"]); ?></h2>

        <p>Solicitudes de cotización recibidas:
            <?php echo count($cotizaciones); ?>
        </p>

        <p>
            <a href="index.html">Ver sitio web</a> |
            <a href="logout.php">Cerrar sesión</a>
        </p>

        <h2>Cotizaciones registradas</h2>

        <?php if (count($cotizaciones) > 0): ?>

            <?php foreach ($cotizaciones as $c): ?>

                <section>
                    <h3>Folio: <?php echo htmlspecialchars($c["folio"]); ?></h3>

                    <p><strong>Cliente:</strong>
                        <?php echo htmlspecialchars($c["cliente"]); ?>
                    </p>

                    <p><strong>Teléfono:</strong>
                        <?php echo htmlspecialchars($c["telefono"]); ?>
                    </p>

                    <p><strong>Correo:</strong>
                        <?php echo htmlspecialchars($c["correo"] ?? "No proporcionado"); ?>
                    </p>

                    <p><strong>Vehículo:</strong>
                        <?php echo htmlspecialchars($c["marca_modelo"]); ?>
                        (<?php echo htmlspecialchars($c["anio"]); ?>)
                    </p>

                    <p><strong>Placas:</strong>
                        <?php echo htmlspecialchars($c["placas"] ?? "No proporcionadas"); ?>
                    </p>

                    <p><strong>Servicio:</strong>
                        <?php echo htmlspecialchars($c["servicio"]); ?>
                    </p>

                    <p><strong>Descripción:</strong>
                        <?php echo htmlspecialchars($c["descripcion"]); ?>
                    </p>

                    <p><strong>Fecha preferida:</strong>
                        <?php echo htmlspecialchars($c["fecha_preferida"] ?? "Sin especificar"); ?>
                    </p>

                    <p><strong>Estado actual:</strong>
                        <?php echo htmlspecialchars($c["estado"]); ?>
                    </p>

                    <form method="POST">
                        <input type="hidden" name="id_cotizacion"
                               value="<?php echo $c["id_cotizacion"]; ?>">

                        <label>Actualizar estado:</label>

                        <select name="estado">
                            <?php foreach ($estados as $estado): ?>
                                <option value="<?php echo htmlspecialchars($estado); ?>"
                                    <?php echo $c["estado"] === $estado ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($estado); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <button type="submit">Guardar cambios</button>
                    </form>

                    <hr>

                </section>

            <?php endforeach; ?>

        <?php else: ?>

            <p>Aún no hay cotizaciones registradas.</p>

        <?php endif; ?>

    </main>

</body>
</html>