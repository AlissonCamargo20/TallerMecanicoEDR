<?php
session_start();
require_once "conexion.php";

$error = "";

// Si ya inició sesión, dirigirlo a su panel correspondiente
if (isset($_SESSION["id_usuario"])) {

    if (($_SESSION["tipo_usuario"] ?? "") === "admin") {
        header("Location: admin.php");
    } else {
        header("Location: mi_cuenta.php");
    }

    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $usuario = trim($_POST["usuario"] ?? "");
    $password = $_POST["password"] ?? "";

    $sql = "SELECT id_usuario, nombre, usuario, password_hash, tipo_usuario
            FROM usuarios
            WHERE usuario = :usuario";

    $consulta = $conexion->prepare($sql);
    $consulta->execute([
        ":usuario" => $usuario
    ]);

    $datos = $consulta->fetch(PDO::FETCH_ASSOC);

    if ($datos && password_verify($password, $datos["password_hash"])) {

        session_regenerate_id(true);

        $_SESSION["id_usuario"] = $datos["id_usuario"];
        $_SESSION["nombre"] = $datos["nombre"];
        $_SESSION["usuario"] = $datos["usuario"];
        $_SESSION["tipo_usuario"] = $datos["tipo_usuario"];

        // Redirigir según el tipo de usuario
        if ($datos["tipo_usuario"] === "admin") {
            header("Location: admin.php");
        } else {
            header("Location: mi_cuenta.php");
        }

        exit;

    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Iniciar sesión | Taller EDR</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header>
        <h1>Taller Mecánico EDR</h1>
        <p>Pasión por la mecánica, compromiso con las personas.</p>
    </header>

    <main class="container my-5">

        <div class="row justify-content-center">
            <div class="col-12 col-md-7 col-lg-5">

                <h2>Iniciar sesión</h2>

                <p>
                    Accede a tu cuenta para solicitar cotizaciones
                    y consultar tus servicios.
                </p>

                <?php if ($error !== ""): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="login.php">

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
                        >
                    </div>

                    <button type="submit" class="btn btn-danger w-100">
                        Iniciar sesión
                    </button>

                </form>

                <p class="mt-3 text-center">
                    ¿No tienes una cuenta?
                    <a href="registro.php">Regístrate aquí</a>
                </p>

                <p class="text-center">
                    <a href="index.html">Volver al inicio</a>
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