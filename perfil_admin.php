<?php
session_start();
require_once "conexion.php";

// Verificar que haya iniciado sesión
if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.php");
    exit;
}

// Verificar que sea administrador
$sql = "SELECT id_usuario, nombre, usuario, tipo_usuario
        FROM usuarios
        WHERE id_usuario = :id";

$consulta = $conexion->prepare($sql);
$consulta->execute([
    ":id" => $_SESSION["id_usuario"]
]);

$administrador = $consulta->fetch(PDO::FETCH_ASSOC);

if (!$administrador || $administrador["tipo_usuario"] !== "admin") {
    header("Location: login.php");
    exit;
}

// Actualizar nombre de sesión
$_SESSION["nombre"] = $administrador["nombre"];
$_SESSION["usuario"] = $administrador["usuario"];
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

    <main class="perfil-admin-contenido container">

        <section class="bienvenida-admin">
            <h2>
                ¡Hola, <?= htmlspecialchars($administrador["nombre"]) ?>!
            </h2>

            <p class="mb-0">
                Este es tu perfil de administrador del Taller Mecánico EDR.
                Desde aquí puedes consultar los datos de tu cuenta.
            </p>
        </section>

        <section class="tarjeta-admin-perfil">

            <div class="encabezado-perfil-admin">
                <h2>Mis datos personales</h2>
                <span>Administrador</span>
            </div>

            <div class="dato-admin-perfil">
                <strong>Nombre completo</strong>
                <p><?= htmlspecialchars($administrador["nombre"]) ?></p>
            </div>

            <div class="dato-admin-perfil">
                <strong>Nombre de usuario</strong>
                <p><?= htmlspecialchars($administrador["usuario"]) ?></p>
            </div>

            <div class="dato-admin-perfil">
                <strong>ID de usuario</strong>
                <p><?= htmlspecialchars($administrador["id_usuario"]) ?></p>
            </div>

            <div class="dato-admin-perfil">
                <strong>Tipo de cuenta</strong>
                <p>Administrador</p>
            </div>

        </section>

        <div class="acciones-perfil-admin">
            <a href="admin.php" class="btn btn-dark">
                Ver cotizaciones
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>