<?php
require_once "conexion.php";

$mensaje = "";
$folioGenerado = "";
$solicitudGuardada = false;

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $vehiculo = trim($_POST["vehiculo"] ?? "");
    $anio = $_POST["anio"] ?? "";
    $servicio = $_POST["servicio"] ?? "";
    $descripcion = trim($_POST["descripcion"] ?? "");
    $fecha = $_POST["fecha"] ?? "";

    if (
        $nombre !== "" &&
        $telefono !== "" &&
        $vehiculo !== "" &&
        $anio !== "" &&
        $servicio !== "" &&
        $descripcion !== ""
    ) {
        try {
            $conexion->beginTransaction();

            // Registrar cliente
            $sql = "INSERT INTO clientes (nombre, telefono)
                    VALUES (:nombre, :telefono)";

            $consulta = $conexion->prepare($sql);
            $consulta->execute([
                ":nombre" => $nombre,
                ":telefono" => $telefono
            ]);

            $idCliente = $conexion->lastInsertId();

            // Registrar vehículo
            $sql = "INSERT INTO vehiculos
                    (id_cliente, marca_modelo, anio)
                    VALUES (:cliente, :vehiculo, :anio)";

            $consulta = $conexion->prepare($sql);
            $consulta->execute([
                ":cliente" => $idCliente,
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
                ":cliente" => $idCliente,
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

    <!-- Uso Bootstrap para adaptar mi página a diferentes pantallas -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link
        href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header class="encabezado-cotizador">
        <img src="img/logoEDR.png" alt="Logo de Taller Mecánico EDR">
        <h1>Taller Mecánico EDR</h1>
        <p>Pasión por la mecánica, compromiso con las personas.</p>
    </header>

    <nav>
        <a href="index.html">Inicio</a>
        <a href="servicios.html">Servicios</a>
        <a href="cotizador.php">Cotizador</a>
        <a href="seguimiento.html">Seguimiento</a>
        <a href="taller.html">Nuestro taller</a>
        <a href="contacto.html">Contacto</a>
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

                    <form id="formularioCotizador" method="POST" action="cotizador.php">

                        <div class="campo-formulario">
                            <label for="nombre">Nombre completo</label>
                            <input
                                type="text"
                                id="nombre"
                                name="nombre"
                                required
                                minlength="3"
                                placeholder="Escribe tu nombre"
                            >
                        </div>

                        <div class="campo-formulario">
                            <label for="telefono">Número de teléfono</label>
                            <input
                                type="tel"
                                id="telefono"
                                name="telefono"
                                required
                                pattern="[0-9 +()-]{10,20}"
                                placeholder="Ej. 773 123 4567"
                            >
                        </div>

                        <div class="campo-formulario">
                            <label for="vehiculo">Marca y modelo del automóvil</label>
                            <input
                                type="text"
                                id="vehiculo"
                                name="vehiculo"
                                required
                                placeholder="Ej. Volkswagen Jetta"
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
                            >
                        </div>

                        <div class="campo-formulario">
                            <label for="servicio">Servicio que necesitas</label>
                            <select id="servicio" name="servicio" required>
                                <option value="">Selecciona un servicio</option>
                                <option value="Mecánica general">Mecánica general</option>
                                <option value="Afinación de motor">Afinación de motor</option>
                                <option value="Servicio eléctrico">Servicio eléctrico</option>
                                <option value="Suspensión">Suspensión</option>
                                <option value="Revisión de aceite y frenos">Revisión de aceite y frenos</option>
                                <option value="Mantenimiento preventivo">Mantenimiento preventivo</option>
                                <option value="Otro servicio">Otro servicio</option>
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
                            ></textarea>
                        </div>

                        <div class="campo-formulario">
                            <label for="fecha">Fecha preferida para llevar tu vehículo</label>
                            <input type="date" id="fecha" name="fecha">
                        </div>

                        <button type="submit">Solicitar cotización</button>

                        <?php if ($solicitudGuardada): ?>
                            <div class="alert alert-success mt-3">
                                <h4>¡Solicitud registrada!</h4>

                                <p><?php echo htmlspecialchars($mensaje); ?></p>

                                <p>
                                    Tu folio de seguimiento es:
                                    <strong>
                                        <?php echo htmlspecialchars($folioGenerado); ?>
                                    </strong>
                                </p>

                                <a href="seguimiento.html" class="btn btn-success">
                                    Consultar seguimiento
                                </a>
                            </div>

                        <?php elseif ($mensaje !== ""): ?>

                            <div class="alert alert-danger mt-3">
                                <?php echo htmlspecialchars($mensaje); ?>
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