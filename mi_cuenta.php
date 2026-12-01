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

// Crear token de seguridad
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mensaje = "";
$tipoMensaje = "";

// Buscar datos del cliente
$sql = "SELECT id_cliente, nombre, telefono, correo, foto_perfil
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

// Procesar cambios del perfil
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $mensaje = "La solicitud no es válida. Intenta nuevamente.";
        $tipoMensaje = "danger";

    } elseif (($_POST["accion"] ?? "") === "actualizar_foto") {

        if (!isset($_FILES["foto_perfil"]) || $_FILES["foto_perfil"]["error"] === UPLOAD_ERR_NO_FILE) {
            $mensaje = "Selecciona una imagen antes de guardar.";
            $tipoMensaje = "warning";

        } elseif ($_FILES["foto_perfil"]["error"] !== UPLOAD_ERR_OK) {
            $mensaje = "No se pudo recibir la imagen. Intenta nuevamente.";
            $tipoMensaje = "danger";

        } elseif ($_FILES["foto_perfil"]["size"] > 2 * 1024 * 1024) {
            $mensaje = "La imagen no debe superar los 2 MB.";
            $tipoMensaje = "danger";

        } else {
            $archivoTemporal = $_FILES["foto_perfil"]["tmp_name"];
            $tiposPermitidos = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $tipoArchivo = $finfo->file($archivoTemporal);

            if (!isset($tiposPermitidos[$tipoArchivo])) {
                $mensaje = "Formato no válido. Utiliza JPG, PNG o WEBP.";
                $tipoMensaje = "danger";

            } elseif (getimagesize($archivoTemporal) === false) {
                $mensaje = "El archivo seleccionado no es una imagen válida.";
                $tipoMensaje = "danger";

            } else {
                $carpetaPerfiles = __DIR__ . "/uploads/perfiles";

                if (!is_dir($carpetaPerfiles) && !mkdir($carpetaPerfiles, 0755, true)) {
                    $mensaje = "No se pudo preparar la carpeta para guardar la imagen.";
                    $tipoMensaje = "danger";

                } else {
                    $nombreArchivo = bin2hex(random_bytes(16)) . "." . $tiposPermitidos[$tipoArchivo];
                    $rutaRelativa = "uploads/perfiles/" . $nombreArchivo;
                    $rutaDestino = $carpetaPerfiles . "/" . $nombreArchivo;

                    if (move_uploaded_file($archivoTemporal, $rutaDestino)) {
                        try {
                            $sql = "UPDATE clientes
                                    SET foto_perfil = :foto_perfil
                                    WHERE id_cliente = :id_cliente
                                    AND id_usuario = :id_usuario";
                            $consulta = $conexion->prepare($sql);
                            $consulta->execute([
                                ":foto_perfil" => $rutaRelativa,
                                ":id_cliente" => $cliente["id_cliente"],
                                ":id_usuario" => $_SESSION["id_usuario"]
                            ]);

                            $fotoAnterior = $cliente["foto_perfil"] ?? null;
                            $cliente["foto_perfil"] = $rutaRelativa;

                            // Eliminar la fotografía anterior si estaba dentro de la carpeta de perfiles
                            if (
                                $fotoAnterior &&
                                strpos($fotoAnterior, "uploads/perfiles/") === 0
                            ) {
                                $rutaAnterior = __DIR__ . "/" . $fotoAnterior;
                                if (is_file($rutaAnterior)) {
                                    unlink($rutaAnterior);
                                }
                            }

                            $mensaje = "Tu fotografía de perfil se actualizó correctamente.";
                            $tipoMensaje = "success";

                        } catch (PDOException $e) {
                            if (is_file($rutaDestino)) {
                                unlink($rutaDestino);
                            }
                            $mensaje = "Ocurrió un error al guardar la fotografía.";
                            $tipoMensaje = "danger";
                        }
                    } else {
                        $mensaje = "No se pudo guardar la imagen en el servidor.";
                        $tipoMensaje = "danger";
                    }
                }
            }
        }

    } else {

        $campo = $_POST["campo"] ?? "";
        $valor = trim($_POST["valor"] ?? "");

        $camposPermitidos = ["nombre", "telefono", "correo"];

        if (!in_array($campo, $camposPermitidos, true)) {
            $mensaje = "El campo seleccionado no es válido.";
            $tipoMensaje = "danger";

        } elseif ($campo === "nombre" && $valor === "") {
            $mensaje = "El nombre no puede estar vacío.";
            $tipoMensaje = "danger";

        } elseif ($campo === "telefono" && $valor === "") {
            $mensaje = "El teléfono no puede estar vacío.";
            $tipoMensaje = "danger";

        } elseif (
            ($campo === "nombre" && strlen($valor) > 100) ||
            ($campo === "telefono" && strlen($valor) > 20) ||
            ($campo === "correo" && strlen($valor) > 100)
        ) {
            $mensaje = "El dato supera la longitud permitida.";
            $tipoMensaje = "danger";

        } elseif (
            $campo === "correo" &&
            $valor !== "" &&
            !filter_var($valor, FILTER_VALIDATE_EMAIL)
        ) {
            $mensaje = "Ingresa un correo electrónico válido.";
            $tipoMensaje = "danger";

        } else {

            try {
                $conexion->beginTransaction();

                // Actualizar el dato seleccionado
                $sql = "UPDATE clientes
                        SET $campo = :valor
                        WHERE id_cliente = :id_cliente
                        AND id_usuario = :id_usuario";

                $consulta = $conexion->prepare($sql);
                $consulta->execute([
                    ":valor" => $valor !== "" ? $valor : null,
                    ":id_cliente" => $cliente["id_cliente"],
                    ":id_usuario" => $_SESSION["id_usuario"]
                ]);

                // Sincronizar el nombre en la tabla de usuarios
                if ($campo === "nombre") {
                    $sql = "UPDATE usuarios
                            SET nombre = :nombre
                            WHERE id_usuario = :id_usuario";

                    $consulta = $conexion->prepare($sql);
                    $consulta->execute([
                        ":nombre" => $valor,
                        ":id_usuario" => $_SESSION["id_usuario"]
                    ]);
                }

                $conexion->commit();

                $cliente[$campo] = $valor;

                $mensaje = "Tus datos se actualizaron correctamente.";
                $tipoMensaje = "success";

            } catch (PDOException $e) {

                if ($conexion->inTransaction()) {
                    $conexion->rollBack();
                }

                $mensaje = "Ocurrió un error al actualizar tus datos.";
                $tipoMensaje = "danger";
            }
        }
    }
}

// Buscar cotizaciones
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

    <title>Mi perfil | Taller Mecánico EDR</title>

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
        <a href="servicios.php">Servicios</a>
        <a href="cotizador.php">Cotizador</a>
        <a href="seguimiento.php">Seguimiento</a>
        <a href="taller.php">Nuestro taller</a>
        <a href="contacto.php">Contacto</a>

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

    <main class="perfil-contenido container">

        <section class="bienvenida-perfil">
            <h2>¡Hola, <?= htmlspecialchars($cliente["nombre"]) ?>!</h2>
            <p class="mb-0">
                Bienvenido a tu perfil. Aquí puedes consultar tus datos
                y revisar el estado de tus solicitudes.
            </p>
        </section>

        <div class="row g-4">

            <div class="col-12 col-lg-6">
                <section class="tarjeta-perfil">
                    <h3>Mis datos personales</h3>

                    <style>
                        .foto-perfil-edr {
                            display: flex;
                            flex-direction: column;
                            align-items: center;
                            gap: 12px;
                            margin: 20px 0 24px;
                            text-align: center;
                        }

                        .foto-perfil-edr img,
                        .foto-perfil-placeholder {
                            width: 120px;
                            height: 120px;
                            border: 3px solid #e32636;
                            border-radius: 50%;
                            object-fit: cover;
                        }

                        .foto-perfil-placeholder {
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            background: #f3f3f3;
                            color: #777;
                            font-size: 48px;
                        }

                        .form-foto-perfil {
                            width: 100%;
                            max-width: 380px;
                        }

                        .form-foto-perfil .form-control {
                            margin-bottom: 10px;
                        }
                    </style>

                    <div class="foto-perfil-edr">
                        <?php if (!empty($cliente["foto_perfil"])): ?>
                            <img
                                src="<?= htmlspecialchars($cliente["foto_perfil"], ENT_QUOTES, "UTF-8") ?>"
                                alt="Fotografía de perfil"
                            >
                        <?php else: ?>
                            <div class="foto-perfil-placeholder" aria-label="Sin fotografía de perfil">👤</div>
                        <?php endif; ?>

                        <form
                            method="POST"
                            action="mi_cuenta.php"
                            enctype="multipart/form-data"
                            class="form-foto-perfil"
                        >
                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                            >

                            <input type="hidden" name="accion" value="actualizar_foto">

                            <label for="foto_perfil" class="form-label">Fotografía de perfil</label>

                            <input
                                type="file"
                                class="form-control"
                                id="foto_perfil"
                                name="foto_perfil"
                                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                                required
                            >

                            <small class="text-muted d-block mb-2">
                                JPG, PNG o WEBP. Tamaño máximo: 2 MB.
                            </small>

                            <button type="submit" class="btn btn-dark btn-sm">
                                Guardar fotografía
                            </button>
                        </form>
                    </div>

                    <?php if ($mensaje !== ""): ?>
                        <div class="alert alert-<?= $tipoMensaje ?> mt-3" role="alert">
                            <?= htmlspecialchars($mensaje) ?>
                        </div>
                    <?php endif; ?>

                    <?php
                    $datosPersonales = [
                        "nombre" => [
                            "titulo" => "Nombre completo",
                            "valor" => $cliente["nombre"],
                            "tipo" => "text",
                            "max" => 100,
                            "placeholder" => "Escribe tu nombre completo"
                        ],
                        "telefono" => [
                            "titulo" => "Número de teléfono",
                            "valor" => $cliente["telefono"],
                            "tipo" => "tel",
                            "max" => 20,
                            "placeholder" => "Escribe tu teléfono"
                        ],
                        "correo" => [
                            "titulo" => "Correo electrónico",
                            "valor" => $cliente["correo"] ?? "",
                            "tipo" => "email",
                            "max" => 100,
                            "placeholder" => "Escribe tu correo electrónico"
                        ]
                    ];
                    ?>

                    <?php foreach ($datosPersonales as $campo => $dato): ?>

                        <div class="dato-perfil dato-editable">

                            <div class="dato-informacion">
                                <strong><?= htmlspecialchars($dato["titulo"]) ?></strong>

                                <span id="valor-<?= $campo ?>">
                                    <?= htmlspecialchars($dato["valor"] !== "" ? $dato["valor"] : "No registrado") ?>
                                </span>
                            </div>

                            <button
                                type="button"
                                class="boton-editar"
                                aria-label="Editar <?= htmlspecialchars($dato["titulo"]) ?>"
                                title="Editar"
                                onclick="editarDato('<?= $campo ?>')"
                            >
                                ✎
                            </button>

                            <form
                                method="POST"
                                action="mi_cuenta.php"
                                class="formulario-edicion"
                                id="form-<?= $campo ?>"
                                hidden
                            >
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                                >

                                <input
                                    type="hidden"
                                    name="campo"
                                    value="<?= $campo ?>"
                                >

                                <label for="input-<?= $campo ?>" class="form-label">
                                    <?= htmlspecialchars($dato["titulo"]) ?>
                                </label>

                                <input
                                    type="<?= $dato["tipo"] ?>"
                                    class="form-control"
                                    id="input-<?= $campo ?>"
                                    name="valor"
                                    maxlength="<?= $dato["max"] ?>"
                                    placeholder="<?= htmlspecialchars($dato["placeholder"]) ?>"
                                    value="<?= htmlspecialchars($dato["valor"]) ?>"
                                    <?= $campo !== "correo" ? "required" : "" ?>
                                >

                                <div class="botones-edicion">
                                    <button type="submit" class="btn btn-dark btn-sm">
                                        Guardar
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-outline-secondary btn-sm"
                                        onclick="cancelarEdicion('<?= $campo ?>')"
                                    >
                                        Cancelar
                                    </button>
                                </div>
                            </form>

                        </div>

                    <?php endforeach; ?>

                    <div class="dato-perfil">
                        <strong>Nombre de usuario</strong>
                        <span><?= htmlspecialchars($_SESSION["usuario"]) ?></span>
                    </div>

                </section>
            </div>

            <div class="col-12 col-lg-6">
                <section class="tarjeta-perfil">
                    <h3>Mi actividad</h3>

                    <div class="dato-perfil">
                        <strong>Total de solicitudes</strong>
                        <span><?= count($cotizaciones) ?></span>
                    </div>

                    <div class="dato-perfil">
                        <strong>Acceso a cotizaciones</strong>
                        <span>Disponible</span>
                    </div>

                    <div class="dato-perfil">
                        <strong>Tipo de cuenta</strong>
                        <span>Cliente</span>
                    </div>
                </section>
            </div>

        </div>

        <section class="titulo-cotizaciones">
            <h2>Mis cotizaciones</h2>
            <p>Consulta las solicitudes que has realizado en el taller.</p>
        </section>

        <?php if (count($cotizaciones) > 0): ?>

            <?php foreach ($cotizaciones as $cotizacion): ?>

                <article class="cotizacion-perfil">

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

                        <span class="folio-perfil">
                            <?= htmlspecialchars($cotizacion["folio"]) ?>
                        </span>

                        <span class="estado-perfil">
                            <?= htmlspecialchars($cotizacion["estado"]) ?>
                        </span>

                    </div>

                    <div class="row g-3">

                        <div class="col-12 col-md-6">
                            <strong>Vehículo</strong>
                            <p class="mb-0">
                                <?= htmlspecialchars($cotizacion["marca_modelo"]) ?>
                                (<?= htmlspecialchars($cotizacion["anio"]) ?>)
                            </p>
                        </div>

                        <div class="col-12 col-md-6">
                            <strong>Placas</strong>
                            <p class="mb-0">
                                <?= htmlspecialchars($cotizacion["placas"] ?? "No registradas") ?>
                            </p>
                        </div>

                        <div class="col-12 col-md-6">
                            <strong>Servicio solicitado</strong>
                            <p class="mb-0">
                                <?= htmlspecialchars($cotizacion["servicio"]) ?>
                            </p>
                        </div>

                        <div class="col-12 col-md-6">
                            <strong>Fecha preferida</strong>
                            <p class="mb-0">
                                <?= htmlspecialchars($cotizacion["fecha_preferida"] ?? "Sin fecha") ?>
                            </p>
                        </div>

                        <div class="col-12">
                            <strong>Descripción</strong>
                            <p class="mb-0">
                                <?= htmlspecialchars($cotizacion["descripcion"]) ?>
                            </p>
                        </div>

                        <div class="col-12">
                            <strong>Fecha de solicitud</strong>
                            <p class="mb-0">
                                <?= htmlspecialchars($cotizacion["fecha_solicitud"]) ?>
                            </p>
                        </div>

                    </div>

                    <div class="mt-3">
                        <a href="seguimiento.php" class="btn btn-outline-dark">
                            Consultar seguimiento
                        </a>
                    </div>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="sin-cotizaciones">
                <h4>Aún no tienes cotizaciones</h4>
                <p>
                    Cuando solicites un servicio, podrás consultar
                    aquí toda la información.
                </p>
                <a href="cotizador.php" class="btn btn-dark">
                    Solicitar cotización
                </a>
            </div>

        <?php endif; ?>

        <div class="acciones-perfil">
            <a href="cotizador.php" class="btn btn-dark">
                Nueva cotización
            </a>

            <a href="index.php" class="btn btn-outline-secondary">
                Volver al inicio
            </a>
        </div>

    </main>

    <footer>
        <p>
            &copy; 2026 Taller Mecánico EDR.
            Todos los derechos reservados.
        </p>

        <p>Pasión por la mecánica, compromiso con las personas.</p>
    </footer>

    <script>
        function editarDato(campo) {
            document.querySelectorAll(".formulario-edicion").forEach(formulario => {
                formulario.hidden = true;
            });

            document.querySelectorAll(".dato-informacion").forEach(dato => {
                dato.hidden = false;
            });

            document.querySelectorAll(".boton-editar").forEach(boton => {
                boton.hidden = false;
            });

            const formulario = document.getElementById("form-" + campo);
            const contenedor = formulario.closest(".dato-perfil");

            contenedor.querySelector(".dato-informacion").hidden = true;
            contenedor.querySelector(".boton-editar").hidden = true;

            formulario.hidden = false;
            formulario.querySelector("input[name='valor']").focus();
        }

        function cancelarEdicion(campo) {
            const formulario = document.getElementById("form-" + campo);
            const contenedor = formulario.closest(".dato-perfil");

            formulario.hidden = true;
            contenedor.querySelector(".dato-informacion").hidden = false;
            contenedor.querySelector(".boton-editar").hidden = false;
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>