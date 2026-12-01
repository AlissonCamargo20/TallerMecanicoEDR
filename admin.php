<?php
session_start();
require_once "conexion.php";

// Verificar que exista una sesión iniciada
if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

// Verificar que sea administrador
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

// Estados disponibles
$estados = [
    "Pendiente",
    "En revisión",
    "Aceptada",
    "Rechazada",
    "En proceso",
    "Finalizada"
];

// Actualizar estado
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id = $_POST["id_cotizacion"] ?? "";
    $estado = $_POST["estado"] ?? "";

    if (ctype_digit((string)$id) && in_array($estado, $estados, true)) {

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

// Obtener cotizaciones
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

    <title>Cotizaciones | Taller Mecánico EDR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header>
        <img src="img/logoEDR.png" alt="Logo de Taller Mecánico EDR">
        <h1>Taller Mecánico EDR</h1>
        <p>Pasión por la mecánica, compromiso con las personas.</p>
    </header>

    <nav>
        <a href="index.php">Inicio</a>
        <a href="admin.php">Cotizaciones</a>

        <div class="dropdown nav-cuenta">
            <button
                class="btn dropdown-toggle boton-cuenta"
                type="button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
            >
                Mi perfil
            </button>

            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="perfil_admin.php">
                        Ver mi perfil
                    </a>
                </li>
                <li>
                    <a class="dropdown-item" href="logout.php">
                        Cerrar sesión
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <main class="admin-contenido container">

        <section class="bienvenida-admin">
            <h2>
                ¡Bienvenido, <?= htmlspecialchars($_SESSION["nombre"]) ?>!
            </h2>

            <p class="mb-0">
                Desde aquí puedes consultar las solicitudes y actualizar
                el estado de las cotizaciones de tus clientes.
            </p>
        </section>

        <section class="resumen-admin">

            <div class="tarjeta-resumen">
                <span>Total de cotizaciones</span>
                <strong><?= count($cotizaciones) ?></strong>
            </div>

            <div class="tarjeta-resumen">
                <span>Pendientes</span>
                <strong>
                    <?= count(array_filter($cotizaciones, function ($c) {
                        return $c["estado"] === "Pendiente";
                    })) ?>
                </strong>
            </div>

            <div class="tarjeta-resumen">
                <span>Finalizadas</span>
                <strong>
                    <?= count(array_filter($cotizaciones, function ($c) {
                        return $c["estado"] === "Finalizada";
                    })) ?>
                </strong>
            </div>

        </section>

        <section class="titulo-admin">
            <h2>Cotizaciones registradas</h2>
            <p>Consulta la información y administra las solicitudes recibidas.</p>
        </section>

        <?php if (count($cotizaciones) > 0): ?>

            <?php foreach ($cotizaciones as $c): ?>

                <article class="cotizacion-admin">

                    <div class="encabezado-cotizacion-admin">
                        <div>
                            <span class="etiqueta-admin">Folio de cotización</span>
                            <h3><?= htmlspecialchars($c["folio"]) ?></h3>
                        </div>

                        <span class="estado-admin">
                            <?= htmlspecialchars($c["estado"]) ?>
                        </span>
                    </div>

                    <div class="row g-4">

                        <div class="col-12 col-lg-6">
                            <h4>Datos del cliente</h4>

                            <p>
                                <strong>Nombre:</strong>
                                <?= htmlspecialchars($c["cliente"]) ?>
                            </p>

                            <p>
                                <strong>Teléfono:</strong>
                                <?= htmlspecialchars($c["telefono"]) ?>
                            </p>

                            <p>
                                <strong>Correo:</strong>
                                <?= htmlspecialchars($c["correo"] ?? "No proporcionado") ?>
                            </p>
                        </div>

                        <div class="col-12 col-lg-6">
                            <h4>Datos del vehículo</h4>

                            <p>
                                <strong>Vehículo:</strong>
                                <?= htmlspecialchars($c["marca_modelo"]) ?>
                                (<?= htmlspecialchars($c["anio"]) ?>)
                            </p>

                            <p>
                                <strong>Placas:</strong>
                                <?= htmlspecialchars($c["placas"] ?? "No proporcionadas") ?>
                            </p>
                        </div>

                        <div class="col-12">
                            <h4>Información del servicio</h4>

                            <p>
                                <strong>Servicio:</strong>
                                <?= htmlspecialchars($c["servicio"]) ?>
                            </p>

                            <p>
                                <strong>Descripción:</strong>
                                <?= nl2br(htmlspecialchars($c["descripcion"])) ?>
                            </p>

                            <p>
                                <strong>Fecha preferida:</strong>
                                <?= htmlspecialchars($c["fecha_preferida"] ?? "Sin especificar") ?>
                            </p>

                            <p>
                                <strong>Fecha de solicitud:</strong>
                                <?= htmlspecialchars($c["fecha_solicitud"]) ?>
                            </p>
                        </div>

                    </div>

                    <form method="POST" class="formulario-estado-admin">

                        <input
                            type="hidden"
                            name="id_cotizacion"
                            value="<?= $c["id_cotizacion"] ?>"
                        >

                        <div class="flex-grow-1">
                            <label for="estado-<?= $c["id_cotizacion"] ?>">
                                Actualizar estado
                            </label>

                            <select
                                name="estado"
                                id="estado-<?= $c["id_cotizacion"] ?>"
                                class="form-select"
                            >
                                <?php foreach ($estados as $estado): ?>

                                    <option
                                        value="<?= htmlspecialchars($estado) ?>"
                                        <?= $c["estado"] === $estado ? "selected" : "" ?>
                                    >
                                        <?= htmlspecialchars($estado) ?>
                                    </option>

                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-dark">
                            Guardar cambios
                        </button>

                    </form>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="sin-cotizaciones-admin">
                <h3>Aún no hay cotizaciones registradas</h3>
                <p>Cuando un cliente solicite un servicio, aparecerá aquí.</p>
            </div>

        <?php endif; ?>

    </main>

    <footer>
        <p>
            &copy; 2026 Taller Mecánico EDR.
            Todos los derechos reservados.
        </p>

        <p>Pasión por la mecánica, compromiso con las personas.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>