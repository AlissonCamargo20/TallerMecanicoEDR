<?php
session_start();

$sesionIniciada = isset($_SESSION["id_usuario"]);
$tipoUsuario = $_SESSION["tipo_usuario"] ?? "";

$vistaAdmin = $sesionIniciada && $tipoUsuario === "admin";
$vistaCliente = $sesionIniciada && $tipoUsuario === "cliente";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Taller Mecánico EDR: experiencia, honestidad y compromiso con tu vehículo.">

    <title>Inicio | Taller Mecánico EDR</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header>
        <img src="img/logoEDR.png" alt="Logo de Taller Mecánico EDR">
        <h1>Taller Mecánico EDR</h1>

        <?php if ($vistaAdmin): ?>
            <p>Panel de administración</p>
        <?php else: ?>
            <p>Pasión por la mecánica, compromiso con las personas.</p>
        <?php endif; ?>
    </header>

    <nav>
        <a href="index.php">Inicio</a>

        <?php if ($vistaAdmin): ?>

            <a href="admin.php">Cotizaciones</a>

            <div class="dropdown nav-cuenta">
                <button class="btn dropdown-toggle boton-cuenta"
                        type="button"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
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

        <?php elseif ($vistaCliente): ?>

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

        <?php else: ?>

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
                    Mi cuenta
                </button>

                <ul class="dropdown-menu dropdown-menu-end">
                    <li>
                        <a class="dropdown-item" href="login.php">
                            Iniciar sesión
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="registro.php">
                            Registrarse
                        </a>
                    </li>
                </ul>
            </div>

        <?php endif; ?>
    </nav>

    <main>

        <?php if ($vistaAdmin): ?>

            <section class="bienvenida-admin container">
                <h2>
                    ¡Bienvenido, <?= htmlspecialchars($_SESSION["nombre"]) ?>!
                </h2>

                <p>
                    Desde aquí puedes administrar las solicitudes
                    de cotización y consultar la información de tus clientes.
                </p>

                <a href="admin.php" class="boton-inicio">
                    Ver cotizaciones
                </a>
            </section>

        <?php else: ?>

            <section class="portada-inicio container-fluid">
                <div class="row align-items-center">

                    <div class="texto-portada col-12 col-md-6">
                        <h2>Tu confianza es nuestro mejor respaldo.</h2>

                        <p>
                            En Taller Mecánico EDR trabajamos con más de 20 años
                            de experiencia, ofreciendo atención honesta y responsable
                            para cuidar lo que te mueve.
                        </p>

                        <a href="cotizador.php" class="boton-inicio">
                            Solicitar cotización
                        </a>
                    </div>

                    <div class="imagen-portada col-12 col-md-6">
                        <img
                            src="img/Inicio.png"
                            alt="Vehículo en Taller Mecánico EDR"
                            class="img-fluid"
                        >
                    </div>

                </div>
            </section>

            <section class="experiencia-inicio container">
                <div class="row justify-content-center">

                    <div class="col-12 col-md-4">
                        <h2>20+</h2>
                        <p>Años de experiencia</p>
                    </div>

                    <div class="col-12 col-md-4">
                        <h2>🔧</h2>
                        <p>Pasión por nuestro trabajo</p>
                    </div>

                    <div class="col-12 col-md-4">
                        <h2>🤝</h2>
                        <p>Compromiso contigo</p>
                    </div>

                </div>
            </section>

            <section class="historia-inicio container-fluid">
                <div class="row align-items-center">
                    <div class="col-12">

                        <p class="etiqueta-inicio">CONÓCENOS</p>
                        <h2>Un taller con experiencia y compromiso</h2>

                        <p>
                            Detrás de cada reparación hay personas que confían
                            en nuestro trabajo. Por eso, creemos en la honestidad,
                            la responsabilidad y el trato cercano con cada cliente.
                        </p>

                        <a href="taller.php" class="enlace-inicio">
                            Conoce nuestra historia →
                        </a>

                    </div>
                </div>
            </section>

            <section class="cierre-inicio container-fluid">
                <div class="row justify-content-center">
                    <div class="col-12 col-lg-10">

                        <h2>¿Listo para poner tu auto en buenas manos?</h2>

                        <p>
                            Cuéntanos qué necesita tu vehículo y solicita información
                            para tu próximo servicio.
                        </p>

                        <a href="cotizador.php" class="boton-inicio">
                            Cotiza tu servicio
                        </a>

                    </div>
                </div>
            </section>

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