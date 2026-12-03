<?php
// abrimos secion y jalamos la conexion a mysql
session_start();
require_once "../conexion.php";

$mensaje = "";

// procesamos el formulario cuando le pican a registrarse
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $password2 = $_POST["password2"] ?? "";

    // checamos que no dejen nada vacio y que las contraseñas coincidan
    if (empty($nombre) || empty($email) || empty($password) || empty($password2)) {
        $mensaje = "Todos los campos son obligatorios.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "El correo electrónico no es válido (revisa que no tenga espacios).";
    } elseif ($password !== $password2) {
        $mensaje = "Las contraseñas no coinciden.";
    } elseif (strlen($password) < 6) {
        $mensaje = "La contraseña debe tener al menos 6 caracteres.";
    } else {
        // revisamos que el correo no exista ya en la base de datos
        $stmt_check = mysqli_prepare($conexion, "SELECT id FROM usuarios WHERE email = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $email);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $mensaje = "Ese correo ya está registrado.";
        } else {
            // encriptamos la contraseña y le ponemos rol 2 de cliente
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $rol_cliente = 2;

            // guardamos el nuevo usuario en la tabla
            $stmt_insert = mysqli_prepare($conexion, "INSERT INTO usuarios (nombre, email, password, rol_id) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_insert, "sssi", $nombre, $email, $hash, $rol_cliente);

            if (mysqli_stmt_execute($stmt_insert)) {
                header("Location: login.php?registro=exitoso");
                exit();
            } else {
                $mensaje = "Error al registrar usuario en la base de datos.";
            }
            mysqli_stmt_close($stmt_insert);
        }
        mysqli_stmt_close($stmt_check);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - THE VOID</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        /* acomodo de la cabecera e iconos */
        header {
            align-items: center !important;
            padding: 12px 30px !important;
        }
        header .title {
            width: auto !important;
        }
        header .title .logo {
            max-width: 240px !important;
            height: auto !important;
        }
        header .barra-superior {
            margin-top: 0 !important;
            width: auto !important;
            padding-right: 0 !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-end !important;
            gap: 18px !important;
        }
        header .botones {
            width: auto !important;
            gap: 10px !important;
        }
        header .botones a {
            flex: 0 0 48px !important;
            width: 48px !important;
            height: 48px !important;
        }
        header .discrecion {
            margin-bottom: 0 !important;
        }
        header .etiqueta-discrecion {
            margin-top: 0 !important;
        }
    </style>
</head>
<body>
    <!-- barra superior con logo y accesos -->
    <header>
        <article class="title">
            <a href="../inicio/pagina-principal.php">
                <img class="logo" src="../assets/images/logo/THEVOID.png" alt="THE VOID.com">
            </a>
        </article>
        <section class="barra-superior">
            <article class="botones">
                <a class="icon-vault" href="../carrito/carrito.php" title="Carrito">
                    <img class="icon" src="../assets/images/gui/carrito.png" alt="Carrito">
                </a>
                <a href="login.php" title="Iniciar sesión">
                    <img class="icon-down" src="../assets/images/gui/user-no-eyes.png" alt="Usuario">
                </a>
                <?php if (isset($_SESSION["rol_id"]) && (int)$_SESSION["rol_id"] === 1): ?>
                    <a class="icon-config" href="../admin/admin.php" title="Consola Admin">
                        <img class="icon" src="../assets/images/gui/config.png" alt="Admin">
                    </a>
                <?php endif; ?>
            </article>
            <article class="discrecion">
                <aside class="etiqueta-discrecion">
                    <?php echo isset($_SESSION["nombre"]) ? htmlspecialchars($_SESSION["nombre"]) : "se recomienda discrecion"; ?>
                </aside>
            </article>
        </section>
    </header>
    <main>
        <p class="welcome">Bienvenido a la tienda digital de anomalías, criptozoología, reliquias prohibidas y mas.</p>
        <section class="contenido-user">
            <h2>Registrarse</h2>
            <!-- tarjeta con el formulario para crear cuenta -->
            <article class="tarjeta-user">
                <form class="datos-user" method="POST" action="signup.php">
                    <!-- alerta roja si hubo algun error al llenar los datos -->
                    <?php if (!empty($mensaje)): ?>
                        <p style="color: #ff0055; font-weight: bold; margin-bottom: 10px;"><?php echo htmlspecialchars($mensaje); ?></p>
                    <?php endif; ?>

                    <h3>Nombre:</h3>
                    <label><input class="mail" type="text" name="nombre" required value="<?php echo htmlspecialchars($_POST['nombre'] ?? ''); ?>"></label><br>

                    <h3>Correo electronico:</h3>
                    <label><input class="mail" type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"></label><br>

                    <h3>Contraseña:</h3>
                    <label><input class="pass" type="password" name="password" required></label><br>

                    <h3>Confirmar Contraseña:</h3>
                    <label><input class="pass2" type="password" name="password2" required></label><br>

                    <button type="submit" class="boton-user">Registrarse</button>
                    <p class="login-desc">¿Ya tienes cuenta? <a class="login-link" href="login.php">inicia sesión aquí.</a></p>
                </form>
            </article>
        </section>
    </main>

    <footer>
        <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
    </footer>
</body>
</html>