<?php
session_start();
require_once "conexion.php";

// Verificar que haya iniciado sesión
if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

// Verificar que sea cliente
if (($_SESSION["tipo_usuario"] ?? "") !== "cliente") {
    header("Location: admin.php");
    exit;
}

// Buscar cliente
$sql = "SELECT id_cliente
        FROM clientes
        WHERE id_usuario = :id_usuario";

$consulta = $conexion->prepare($sql);
$consulta->execute([
    ":id_usuario" => $_SESSION["id_usuario"]
]);

$cliente = $consulta->fetch(PDO::FETCH_ASSOC);

if (!$cliente) {
    die("No se encontraron los datos de tu cuenta.");
}

$resultado = null;
$mensaje = "";
$folioBuscado = "";

// Consultar folio
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $folioBuscado = strtoupper(trim($_POST["folio"] ?? ""));

    if ($folioBuscado !== "") {

        $sql = "SELECT
                    c.folio,
                    c.servicio,
                    c.descripcion,
                    c.fecha_solicitud,
                    c.estado,
                    v.marca_modelo,
                    v.anio
                FROM cotizaciones c
                INNER JOIN vehiculos v
                    ON c.id_vehiculo = v.id_vehiculo
                WHERE c.folio = :folio
                AND c.id_cliente = :id_cliente
                LIMIT 1";

        $consulta = $conexion->prepare($sql);
        $consulta->execute([
            ":folio" => $folioBuscado,
            ":id_cliente" => $cliente["id_cliente"]
        ]);

        $resultado = $consulta->fetch(PDO::FETCH_ASSOC);

        if (!$resultado) {
            $mensaje = "No encontramos ese folio en tus solicitudes. Verifica que esté escrito correctamente.";
        }

    } else {
        $mensaje = "Ingresa tu número de folio.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Consulta el estado de reparación de tu vehículo en Taller Mecánico EDR.">

    <title>Seguimiento | Taller Mecánico EDR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header class="encabezado-seguimiento">
        <img src="img/logoEDR.png" alt="Logo de Taller Mecánico EDR">
        <h1>Taller Mecánico EDR</h1>
        <p>Pasión por la mecánica, compromiso con las personas.</p>
    </header>

    <nav>
        <a href="index.php">Inicio</a>
        <a href="servicios.php">Servicios</a>
        <a href="cotizador.php">Cotizador</a>
        <a href="seguimiento.php">Seguimiento</a>
        <a href="taller.html">Nuestro taller</a>
        <a href="contacto.html">Contacto</a>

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
                    <a class="dropdown-item" href="mi_cuenta.php">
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

    <main>

        <section class="introduccion-seguimiento container-fluid">
            <div class="container">
                <h2>Seguimiento de tu vehículo</h2>
                <p>
                    Consulta el estado de reparación de tu automóvil
                    ingresando el folio que te proporcionó el taller.
                </p>
            </div>
        </section>

        <section class="contenido-seguimiento container">
            <div class="row align-items-center g-4">

                <div class="imagen-seguimiento col-12 col-lg-6">
                    <img
                        src="img/freno.png"
                        alt="Interior de un automóvil en revisión"
                        class="img-fluid"
                    >

                    <h2>Tu vehículo, en buenas manos</h2>
                    <p>
                        Trabajamos para ofrecerte un servicio honesto y
                        mantenerte informado sobre el proceso de reparación.
                    </p>

                    <img
                        src="img/tablita.png"
                        alt="Herramientas del taller mecánico organizadas"
                        class="img-fluid"
                    >
                </div>

                <div class="consulta-seguimiento col-12 col-lg-6">
                    <h2>Consulta tu folio</h2>
                    <p>
                        Ingresa el número de seguimiento que recibiste
                        al solicitar tu cotización.
                    </p>

                    <form id="formularioSeguimiento" method="POST" action="seguimiento.php">

                        <div class="campo-formulario">
                            <label for="folio">Número de folio</label>
                            <input
                                type="text"
                                id="folio"
                                name="folio"
                                required
                                placeholder="Ej. EDR-2F398C1D"
                                value="<?= htmlspecialchars($folioBuscado) ?>"
                            >
                        </div>

                        <button type="submit">Consultar estado</button>
                    </form>

                    <?php if ($resultado): ?>

                        <div class="alert alert-success mt-4" id="resultadoSeguimiento">

                            <h3>¡Encontramos tu solicitud!</h3>

                            <p>
                                <strong>Folio:</strong>
                                <?= htmlspecialchars($resultado["folio"]) ?>
                            </p>

                            <p>
                                <strong>Vehículo:</strong>
                                <?= htmlspecialchars($resultado["marca_modelo"]) ?>
                                (<?= htmlspecialchars($resultado["anio"]) ?>)
                            </p>

                            <p>
                                <strong>Servicio:</strong>
                                <?= htmlspecialchars($resultado["servicio"]) ?>
                            </p>

                            <p>
                                <strong>Descripción:</strong>
                                <?= htmlspecialchars($resultado["descripcion"]) ?>
                            </p>

                            <p>
                                <strong>Estado actual:</strong>
                                <?= htmlspecialchars($resultado["estado"]) ?>
                            </p>

                            <p class="mb-0">
                                <strong>Fecha de solicitud:</strong>
                                <?= htmlspecialchars($resultado["fecha_solicitud"]) ?>
                            </p>

                        </div>

                    <?php elseif ($mensaje !== ""): ?>

                        <div class="alert alert-danger mt-3" id="resultadoSeguimiento">
                            <?= htmlspecialchars($mensaje) ?>
                        </div>

                    <?php endif; ?>

                </div>

            </div>
        </section>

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