<?php
require_once "conexion.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si ya inició sesión, dirigirlo a su panel
if (isset($_SESSION["id_usuario"])) {

    if (($_SESSION["tipo_usuario"] ?? "") === "admin") {
        header("Location: admin.php");
    } else {
        header("Location: mi_cuenta.php");
    }

    exit;
}

$mensaje = "";
$tipoMensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nombre = trim($_POST["nombre"] ?? "");
    $telefono = trim($_POST["telefono"] ?? "");
    $usuario = trim($_POST["usuario"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmar = $_POST["confirmar"] ?? "";

    if (
        $nombre === "" ||
        $telefono === "" ||
        $usuario === "" ||
        $password === "" ||
        $confirmar === ""
    ) {
        $mensaje = "Completa todos los campos.";
        $tipoMensaje = "danger";

    } elseif (strlen($password) < 8) {
        $mensaje = "La contraseña debe tener al menos 8 caracteres.";
        $tipoMensaje = "danger";

    } elseif ($password !== $confirmar) {
        $mensaje = "Las contraseñas no coinciden.";
        $tipoMensaje = "danger";

    } else {
        try {
            $conexion->beginTransaction();

            // Registrar cuenta del cliente
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $sql = "INSERT INTO usuarios
                    (nombre, usuario, password_hash, tipo_usuario)
                    VALUES (:nombre, :usuario, :password, 'cliente')";

            $consulta = $conexion->prepare($sql);

            $consulta->execute([
                ":nombre" => $nombre,
                ":usuario" => $usuario,
                ":password" => $passwordHash
            ]);

            $idUsuario = $conexion->lastInsertId();

            // Registrar datos personales del cliente
            $sql = "INSERT INTO clientes
                    (nombre, telefono, correo, id_usuario)
                    VALUES (:nombre, :telefono, NULL, :usuario)";

            $consulta = $conexion->prepare($sql);

            $consulta->execute([
                ":nombre" => $nombre,
                ":telefono" => $telefono,
                ":usuario" => $idUsuario
            ]);

            $conexion->commit();

            $mensaje = "¡Tu cuenta se creó correctamente! Ya puedes iniciar sesión.";
            $tipoMensaje = "success";

        } catch (PDOException $e) {

            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }

            if ($e->getCode() === "23000") {
                $mensaje = "Ese nombre de usuario ya está registrado.";
            } else {
                $mensaje = "No fue posible crear la cuenta. Intenta nuevamente.";
            }

            $tipoMensaje = "danger";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Registro | Taller Mecánico EDR</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header class="encabezado-cotizador">
        <h1>Taller Mecánico EDR</h1>
        <p>Pasión por la mecánica, compromiso con las personas.</p>
    </header>

    <main class="container my-5">

        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">

                <h2>Crear una cuenta</h2>

                <p>
                    Regístrate para solicitar cotizaciones y consultar
                    el estado de tus vehículos.
                </p>

                <?php if ($mensaje !== ""): ?>
                    <div class="alert alert-<?php echo $tipoMensaje; ?>">
                        <?php echo htmlspecialchars($mensaje); ?>

                        <?php if ($tipoMensaje === "success"): ?>
                            <a href="login.php" class="alert-link">
                                Iniciar sesión
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="registro.php">

                    <div class="mb-3">
                        <label for="nombre" class="form-label">
                            Nombre completo
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="nombre"
                            name="nombre"
                            required
                            minlength="3"
                            maxlength="100"
                            value="<?php echo htmlspecialchars($_POST["nombre"] ?? ""); ?>"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="telefono" class="form-label">
                            Número de teléfono
                        </label>

                        <input
                            type="tel"
                            class="form-control"
                            id="telefono"
                            name="telefono"
                            required
                            pattern="[0-9 +()-]{10,20}"
                            value="<?php echo htmlspecialchars($_POST["telefono"] ?? ""); ?>"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="usuario" class="form-label">
                            Nombre de usuario
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="usuario"
                            name="usuario"
                            required
                            minlength="3"
                            maxlength="50"
                            value="<?php echo htmlspecialchars($_POST["usuario"] ?? ""); ?>"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">
                            Contraseña
                        </label>

                        <input
                            type="password"
                            class="form-control"
                            id="password"
                            name="password"
                            required
                            minlength="8"
                        >
                    </div>

                    <div class="mb-3">
                        <label for="confirmar" class="form-label">
                            Confirmar contraseña
                        </label>

                        <input
                            type="password"
                            class="form-control"
                            id="confirmar"
                            name="confirmar"
                            required
                            minlength="8"
                        >
                    </div>

                    <button type="submit" class="btn btn-danger w-100">
                        Registrarme
                    </button>

                </form>

                <p class="mt-3 text-center">
                    ¿Ya tienes cuenta?
                    <a href="login.php">Inicia sesión</a>
                </p>

                <p class="text-center">
                    <a href="index.php">Volver al inicio</a>
                </p>

            </div>
        </div>

    </main>

    <footer>
        <p>&copy; 2026 Taller Mecánico EDR. Todos los derechos reservados.</p>
        <p>Pasión por la mecánica, compromiso con las personas.</p>
    </footer>

</body>
</html>