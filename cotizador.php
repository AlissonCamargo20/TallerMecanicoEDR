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
    die("No se encontraron los datos de tu cuenta.");
}

$mensaje = "";
$folioGenerado = "";
$solicitudGuardada = false;

// Procesar cotización
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $vehiculo = trim($_POST["vehiculo"] ?? "");
    $anio = $_POST["anio"] ?? "";
    $servicio = $_POST["servicio"] ?? "";
    $descripcion = trim($_POST["descripcion"] ?? "");
    $fecha = $_POST["fecha"] ?? "";

    if (
        $vehiculo !== "" &&
        $anio !== "" &&
        $servicio !== "" &&
        $descripcion !== ""
    ) {
        try {
            $conexion->beginTransaction();

            // Registrar vehículo
            $sql = "INSERT INTO vehiculos
                    (id_cliente, marca_modelo, anio)
                    VALUES (:cliente, :vehiculo, :anio)";

            $consulta = $conexion->prepare($sql);
            $consulta->execute([
                ":cliente" => $cliente["id_cliente"],
                ":vehiculo" => $vehiculo,
                ":anio" => $anio
            ]);

            $idVehiculo = $conexion->lastInsertId();

            // Generar folio
            $folioGenerado = "EDR-" . strtoupper(bin2hex(random_bytes(4)));

            // Registrar cotización
            $sql = "INSERT INTO cotizaciones
                    (id_cliente, id_vehiculo, folio, servicio,
                    descripcion, fecha_preferida)
                    VALUES
                    (:cliente, :vehiculo, :folio, :servicio,
                    :descripcion, :fecha)";

            $consulta = $conexion->prepare($sql);
            $consulta->execute([
                ":cliente" => $cliente["id_cliente"],
                ":vehiculo" => $idVehiculo,
                ":folio" => $folioGenerado,
                ":servicio" => $servicio,
                ":descripcion" => $descripcion,
                ":fecha" => $fecha !== "" ? $fecha : null
            ]);

            $conexion->commit();

            $solicitudGuardada = true;
            $mensaje = "Tu solicitud se guardó correctamente.";

        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            $mensaje = "No fue posible guardar tu solicitud. Intenta nuevamente.";
        }
    } else {
        $mensaje = "Completa todos los campos obligatorios.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Solicita una cotización para el servicio de tu automóvil en Taller Mecánico EDR.">

    <title>Cotizador | Taller Mecánico EDR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header class="encabezado-cotizador">
        <img src="img/logoEDR.png" alt="Logo de Taller Mecánico EDR">
        <h1>Taller Mecánico EDR</h1>
        <p>Pasión por la mecánica, compromiso con las personas.</p>
    </header>

    <nav>
        <a href="index.php">Inicio</a>
        <a href="servicios.php">Servicios</a>
        <a href="cotizador.php">Cotizador</a>
        <a href="seguimiento.php">Seguimiento</a>
        <a href="taller.php">Nuestro taller</a>
        <a href="contacto.php">Contacto</a>

        <div class="dropdown nav-cuenta">
            <button class="btn dropdown-toggle boton-cuenta"
                    type="button"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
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

        <section class="introduccion-cotizador container-fluid">
            <div class="container">
                <h2>Solicita tu cotización</h2>
                <p>
                    Cuéntanos qué necesita tu automóvil y te orientaremos
                    sobre el servicio adecuado.
                </p>
            </div>
        </section>

        <section class="contenido-cotizador container">
            <div class="row g-3 align-items-stretch">

                <div class="imagenes-cotizador col-12 col-lg-6">
                    <img
                        src="img/EDERYKEVIN.png"
                        alt="Personal del Taller Mecánico EDR"
                        class="img-fluid"
                    >

                    <div class="texto-imagen-cotizador">
                        <h2>Tu auto en buenas manos</h2>
                        <p>Honestidad y experiencia al servicio de tu auto.</p>
                        <p>Más de 20 años de experiencia en mecánica automotriz.</p>
                    </div>

                    <img
                        src="img/escaner.png"
                        alt="Equipo de diagnóstico automotriz"
                        class="img-fluid"
                    >
                </div>

                <div class="formulario-cotizador col-12 col-lg-6">
                    <h2>Datos de tu vehículo</h2>

                    <p>
                        Completa el formulario con la información necesaria
                        para solicitar tu cotización.
                    </p>

                    <div class="mb-3">
                        <label class="form-label">Nombre del cliente</label>
                        <input
                            type="text"
                            class="form-control"
                            value="<?= htmlspecialchars($cliente["nombre"]) ?>"
                            readonly
                        >
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Número de teléfono</label>
                        <input
                            type="text"
                            class="form-control"
                            value="<?= htmlspecialchars($cliente["telefono"]) ?>"
                            readonly
                        >
                    </div>

                    <form id="formularioCotizador" method="POST" action="cotizador.php">

                        <div class="campo-formulario">
                            <label for="vehiculo">Marca y modelo del automóvil</label>
                            <input
                                type="text"
                                id="vehiculo"
                                name="vehiculo"
                                required
                                placeholder="Ej. Volkswagen Jetta"
                                value="<?= htmlspecialchars($_POST["vehiculo"] ?? "") ?>"
                            >
                        </div>

                        <div class="campo-formulario">
                            <label for="anio">Año del vehículo</label>
                            <input
                                type="number"
                                id="anio"
                                name="anio"
                                min="1950"
                                max="2035"
                                required
                                placeholder="Ej. 2018"
                                value="<?= htmlspecialchars($_POST["anio"] ?? "") ?>"
                            >
                        </div>

                        <div class="campo-formulario">
                            <label for="servicio">Servicio que necesitas</label>
                            <select id="servicio" name="servicio" required>
                                <option value="">Selecciona un servicio</option>

                                <?php
                                $servicios = [
                                    "Mecánica general",
                                    "Afinación de motor",
                                    "Servicio eléctrico",
                                    "Suspensión",
                                    "Revisión de aceite y frenos",
                                    "Mantenimiento preventivo",
                                    "Otro servicio"
                                ];

                                foreach ($servicios as $opcion):
                                ?>
                                    <option
                                        value="<?= htmlspecialchars($opcion) ?>"
                                        <?= ($_POST["servicio"] ?? "") === $opcion ? "selected" : "" ?>
                                    >
                                        <?= htmlspecialchars($opcion) ?>
                                    </option>
                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="campo-formulario">
                            <label for="descripcion">Describe la falla o el servicio requerido</label>
                            <textarea
                                id="descripcion"
                                name="descripcion"
                                rows="4"
                                required
                                minlength="10"
                                placeholder="Describe qué le sucede a tu automóvil o qué servicio necesitas"
                            ><?= htmlspecialchars($_POST["descripcion"] ?? "") ?></textarea>
                        </div>

                        <div class="campo-formulario">
                            <label for="fecha">Fecha preferida para llevar tu vehículo</label>
                            <input
                                type="date"
                                id="fecha"
                                name="fecha"
                                value="<?= htmlspecialchars($_POST["fecha"] ?? "") ?>"
                            >
                        </div>

                        <button type="submit">Solicitar cotización</button>

                        <?php if ($solicitudGuardada): ?>

                            <div class="alert alert-success mt-3">
                                <h4>¡Solicitud registrada!</h4>
                                <p><?= htmlspecialchars($mensaje) ?></p>

                                <p>
                                    Tu folio de seguimiento es:
                                    <strong><?= htmlspecialchars($folioGenerado) ?></strong>
                                </p>

                                <a href="seguimiento.php" class="btn btn-success">
                                    Consultar seguimiento
                                </a>
                            </div>

                        <?php elseif ($mensaje !== ""): ?>

                            <div class="alert alert-danger mt-3">
                                <?= htmlspecialchars($mensaje) ?>
                            </div>

                        <?php endif; ?>

                    </form>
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

    <script src="script.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>