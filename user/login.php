<?php
// iniciamos secion y jalamos la conexion a la base de datos
session_start();
require_once "../conexion.php";

$mensaje = "";
// mensaje por si se acaba de registrar en la otra pagina
if (isset($_GET["registro"]) && $_GET["registro"] === "exitoso") {
    $mensaje = "Cuenta creada correctamente. Ya puedes iniciar sesión.";
}

// procesamos el formulario cuando le dan a iniciar secion
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    // checamos que no manden campos vacios
    if (empty($email) || empty($password)) {
        $mensaje = "Ingresa tu correo y contraseña.";
    } else {
        // buscamos al usuario en mysql la DB por su correo
        $stmt = mysqli_prepare($conexion, "SELECT id, nombre, password, rol_id FROM usuarios WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $resultado = mysqli_stmt_get_result($stmt);

        if ($usuario = mysqli_fetch_assoc($resultado)) {
            // checamos que la contraseña coincida con el hash guardado
            if (password_verify($password, $usuario["password"])) {
                session_regenerate_id(true);
                $_SESSION["usuario_id"] = (int)$usuario["id"];
                $_SESSION["nombre"] = $usuario["nombre"];
                $_SESSION["rol_id"] = (int)$usuario["rol_id"];

                // si es rol 1 lo mandamos al panel de admin si no al inicio
                if ($_SESSION["rol_id"] === 1) {
                    header("Location: ../admin/admin.php");
                } else {
                    header("Location: ../inicio/pagina-principal.php");
                }
                exit();
            } else {
                $mensaje = "Contraseña incorrecta.";
            }
        } else {
            $mensaje = "No existe una cuenta con ese correo.";
        }
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesion - THE VOID</title>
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
    <!-- barra de arriba con logo y botones -->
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
                <a href="login.php" title="Usuario">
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
            <h2>Iniciar Sesion</h2>
            <!-- tarjeta con el formulario para entrar -->
            <article class="tarjeta-user">
                <form class="datos-user" method="POST" action="login.php">
                    <!-- aviso por si se equivoca en los datos -->
                    <?php if (!empty($mensaje)): ?>
                        <p style="color: #00ff66; font-weight: bold; margin-bottom: 10px;"><?php echo htmlspecialchars($mensaje); ?></p>
                    <?php endif; ?>

                    <h3>Correo electronico:</h3>
                    <label><input class="mail" type="email" name="email" required></label><br>

                    <h3>Contraseña:</h3>
                    <label><input class="pass" type="password" name="password" required></label><br>

                    <button type="submit" class="boton-user">Iniciar Sesion</button>
                    <p class="signup-desc">o <a class="signup-link" href="signup.php">registrate aquí.</a></p>
                </form>
            </article>
        </section>
    </main>

    <footer>
        <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
    </footer>
</body>
</html>