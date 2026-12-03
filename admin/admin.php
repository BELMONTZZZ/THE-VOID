<?php
// iniciamos secion y conectamos a la base de datos ou yeah
session_start();
require_once "../conexion.php";

// checamos que solo entren administradores (rol 1)
if (!isset($_SESSION["usuario_id"]) || (int)$_SESSION["rol_id"] !== 1) {
    header("Location: ../user/login.php");
    exit();
}

$mensaje = "";
$tipo_mensaje = "ok";

$categorias_validas = [
    "Reliquias Históricas",
    "Objetos Malditos",
    "Tecnología Robada",
    "Seres y Objetos Multidimensionales"
];

// esto rive para registrar un nuevo admin (que tiene rol_id = 1 en la Db)
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "crear_admin") {
    $nombre_admin = trim($_POST["nombre_admin"] ?? "");
    $email_admin = trim($_POST["email_admin"] ?? "");
    $pass_admin = $_POST["pass_admin"] ?? "";
    $pass_admin2 = $_POST["pass_admin2"] ?? "";

    // checar que no falten datos y que coincidan las contraseñas
    if (empty($nombre_admin) || empty($email_admin) || empty($pass_admin) || empty($pass_admin2)) {
        $mensaje = "Completa todos los campos para registrar al administrador.";
        $tipo_mensaje = "error";
    } elseif (!filter_var($email_admin, FILTER_VALIDATE_EMAIL)) {
        $mensaje = "El correo electrónico del administrador no es válido.";
        $tipo_mensaje = "error";
    } elseif ($pass_admin !== $pass_admin2) {
        $mensaje = "Las contraseñas del administrador no coinciden.";
        $tipo_mensaje = "error";
    } elseif (strlen($pass_admin) < 6) {
        $mensaje = "La contraseña del administrador debe tener al menos 6 caracteres.";
        $tipo_mensaje = "error";
    } else {
        // revisar si el correo ya existe antes de guardar
        $stmt_check = mysqli_prepare($conexion, "SELECT id FROM usuarios WHERE email = ?");
        mysqli_stmt_bind_param($stmt_check, "s", $email_admin);
        mysqli_stmt_execute($stmt_check);
        mysqli_stmt_store_result($stmt_check);

        if (mysqli_stmt_num_rows($stmt_check) > 0) {
            $mensaje = "Ese correo electrónico ya está registrado en la base de datos.";
            $tipo_mensaje = "error";
        } else {
            // encriptamos la contraseña para mas seguridad
            $hash_admin = password_hash($pass_admin, PASSWORD_DEFAULT);
            $rol_admin = 1;

            $stmt_ins_admin = mysqli_prepare($conexion, "INSERT INTO usuarios (nombre, email, password, rol_id) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt_ins_admin, "sssi", $nombre_admin, $email_admin, $hash_admin, $rol_admin);

            if (mysqli_stmt_execute($stmt_ins_admin)) {
                $mensaje = "Nuevo administrador '" . $nombre_admin . "' registrado correctamente.";
            } else {
                $mensaje = "Error al registrar el administrador en MySQL.";
                $tipo_mensaje = "error";
            }
            mysqli_stmt_close($stmt_ins_admin);
        }
        mysqli_stmt_close($stmt_check);
    }
}

// borrar producto de la base de datos por su id
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "eliminar") {
    $id_eliminar = (int)($_POST["id"] ?? 0);
    if ($id_eliminar > 0) {
        $stmt = mysqli_prepare($conexion, "DELETE FROM productos WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_eliminar);
        if (mysqli_stmt_execute($stmt)) {
            $mensaje = "Producto eliminado correctamente.";
        } else {
            $mensaje = "Error al eliminar el producto (puede tener ventas asociadas).";
            $tipo_mensaje = "error";
        }
        mysqli_stmt_close($stmt);
    }
}

// crear o editar un producto ya existente
if ($_SERVER["REQUEST_METHOD"] === "POST" && in_array(($_POST["accion"] ?? ""), ["crear", "actualizar"])) {
    $accion = $_POST["accion"];
    $nombre = trim($_POST["nombre"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");
    $precio = (float)($_POST["precio"] ?? 0);
    $categoria = trim($_POST["categoria"] ?? "");
    $id_editar = (int)($_POST["id"] ?? 0);
    $imagen_actual = trim($_POST["imagen_actual"] ?? "");

    if (empty($nombre) || empty($descripcion) || $precio <= 0 || !in_array($categoria, $categorias_validas)) {
        $mensaje = "Completa todos los campos correctamente (precio mayor a 0 y categoría válida).";
        $tipo_mensaje = "error";
    } else {
        $ruta_imagen_bd = $imagen_actual;

        // subir la imagen al servidor si se selecciono archivo
        if (isset($_FILES["imagen"]) && $_FILES["imagen"]["error"] === UPLOAD_ERR_OK) {
            $ext_permitidas = ["jpg", "jpeg", "png", "webp", "gif"];
            $extension = strtolower(pathinfo($_FILES["imagen"]["name"], PATHINFO_EXTENSION));

            if (!in_array($extension, $ext_permitidas)) {
                $mensaje = "Formato de imagen no válido. Usa JPG, PNG, WEBP o GIF.";
                $tipo_mensaje = "error";
            } else {
                $carpeta_destino = "../assets/images/productos/";
                if (!is_dir($carpeta_destino)) {
                    mkdir($carpeta_destino, 0755, true);
                }
                // nombre unico para que no se encimen las fotos
                $nombre_archivo = uniqid("void_") . "." . $extension;
                if (move_uploaded_file($_FILES["imagen"]["tmp_name"], $carpeta_destino . $nombre_archivo)) {
                    $ruta_imagen_bd = "assets/images/productos/" . $nombre_archivo;
                } else {
                    $mensaje = "Error al guardar la imagen en el servidor.";
                    $tipo_mensaje = "error";
                }
            }
        } elseif ($accion === "crear") {
            $mensaje = "Debes seleccionar una imagen para registrar el producto.";
            $tipo_mensaje = "error";
        }

        // guardar datos en mysql si todo salio bien
        if ($tipo_mensaje === "ok") {
            if ($accion === "crear") {
                $stmt = mysqli_prepare($conexion, "INSERT INTO productos (nombre, descripcion, precio, categoria, imagen) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "ssdss", $nombre, $descripcion, $precio, $categoria, $ruta_imagen_bd);
                if (mysqli_stmt_execute($stmt)) {
                    $mensaje = "Producto agregado a la base de datos.";
                } else {
                    $mensaje = "Error al registrar producto en MySQL.";
                    $tipo_mensaje = "error";
                }
                mysqli_stmt_close($stmt);
            } else {
                $stmt = mysqli_prepare($conexion, "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, categoria = ?, imagen = ? WHERE id = ?");
                mysqli_stmt_bind_param($stmt, "ssdssi", $nombre, $descripcion, $precio, $categoria, $ruta_imagen_bd, $id_editar);
                if (mysqli_stmt_execute($stmt)) {
                    $mensaje = "Producto actualizado correctamente.";
                } else {
                    $mensaje = "Error al actualizar producto.";
                    $tipo_mensaje = "error";
                }
                mysqli_stmt_close($stmt);
            }
        }
    }
}

// cargar datos del producto cuando le dan clic a editar
$producto_editar = null;
if (isset($_GET["editar"])) {
    $id_get = (int)$_GET["editar"];
    $stmt_ed = mysqli_prepare($conexion, "SELECT * FROM productos WHERE id = ?");
    mysqli_stmt_bind_param($stmt_ed, "i", $id_get);
    mysqli_stmt_execute($stmt_ed);
    $res_ed = mysqli_stmt_get_result($stmt_ed);
    $producto_editar = mysqli_fetch_assoc($res_ed);
    mysqli_stmt_close($stmt_ed);
}

// consultas para llenar las tablas y el contador de pedidos
$resultado_productos = mysqli_query($conexion, "SELECT * FROM productos ORDER BY id DESC");
$resultado_admins = mysqli_query($conexion, "SELECT id, nombre, email FROM usuarios WHERE rol_id = 1 ORDER BY id ASC");

$res_count = mysqli_query($conexion, "SELECT COUNT(*) AS total FROM pedidos");
$total_pedidos = (int)(mysqli_fetch_assoc($res_count)["total"] ?? 0);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consola de Administración</title>
    <link rel="stylesheet" href="../style.css">
    <style>
        /* estilos de la cabecera y tarjetas del admin */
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
            gap: 12px !important;
            align-items: flex-start !important;
        }
        header .botones a {
            flex: 0 0 48px !important;
            width: 48px !important;
            height: 48px !important;
        }
        header .botones a.icon-user-logout {
            flex: 0 0 auto !important;
            width: auto !important;
            height: auto !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: center !important;
            text-decoration: none !important;
            gap: 3px !important;
        }
        header .botones a.icon-user-logout img {
            width: 48px !important;
            height: 48px !important;
        }
        .texto-cerrar-sesion {
            font-size: 10px;
            color: #ff0055;
            font-weight: bold;
            line-height: 1.1;
            text-align: center;
            white-space: nowrap;
        }
        header .discrecion {
            margin-bottom: 0 !important;
        }
        header .etiqueta-discrecion {
            margin-top: 0 !important;
        }
        .tarjeta-reg, .tarjeta-db {
            margin: 25px auto;
            width: 90%;
            max-width: 1000px;
            height: auto;
        }
        .datos-reg input, .datos-reg select {
            width: 100%;
            max-width: 450px;
            background-color: #020b05;
            color: #a3ff70;
            border: 1px solid #00ff66;
            padding: 6px;
            font-family: inherit;
        }
        /* diseño de la tabla de productos */
        .tabla-db {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 14px;
        }
        .tabla-db th, .tabla-db td {
            border: 1px solid #00ff66;
            padding: 8px;
            text-align: left;
            vertical-align: middle;
        }
        .tabla-db th {
            background-color: #0b3018;
            color: #fff34d;
        }
        .tabla-db img {
            width: 55px;
            height: 55px;
            object-fit: contain;
            background: #000;
            border: 1px solid #00ff66;
        }
        .btn-db {
            padding: 5px 10px;
            font-family: inherit;
            font-weight: bold;
            font-size: 12px;
            cursor: pointer;
            text-decoration: none;
            border: 1px solid #000;
            display: inline-block;
        }
        .btn-ed { background-color: #fff34d; color: #020b05; }
        .btn-del { background-color: #ff0055; color: #ffffff; }
        .barra-nav-admin {
            display: flex;
            justify-content: center;
            margin: 15px auto 5px auto;
        }
        .btn-ir-pedidos {
            background-color: #0b3018;
            color: #b7ff3c;
            border: 2px solid #00ff66;
            padding: 12px 26px;
            font-size: 16px;
            font-weight: bold;
            text-decoration: none;
            box-shadow: 0 0 12px rgba(0, 255, 102, 0.3);
            transition: all 0.2s ease;
        }
        .btn-ir-pedidos:hover {
            background-color: #00ff66;
            color: #020b05;
        }
    </style>
</head>
<body>
    <!-- barra superior con logo e iconos -->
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
                <a class="icon-user icon-user-logout" href="../user/logout.php" title="Cerrar Sesión">
                    <img class="icon" src="../assets/images/gui/user-no-eyes.png" alt="Cerrar Sesión">
                    <span class="texto-cerrar-sesion">Cerrar sesión</span>
                </a>
                <a>
                    <img class="icon-down" src="../assets/images/gui/config.png" alt="Admin">
                </a>
            </article>
            <article class="discrecion">
                <aside class="etiqueta-discrecion">
                    <?php echo isset($_SESSION["nombre"]) ? htmlspecialchars($_SESSION["nombre"]) : "se recomienda discrecion"; ?>
                </aside>
            </article>
        </section>
    </header>
    <main>
        <p class="welcome">Bienvenido a la tienda digital de anomalías, criptozoología, reliquias prohibidas y mas. | Admin: <strong><?php echo htmlspecialchars($_SESSION["nombre"]); ?></strong></p>

        <!-- alerta de exito o error -->
        <?php if (!empty($mensaje)): ?>
            <p class="welcome" style="color: <?php echo $tipo_mensaje === 'ok' ? '#00ff66' : '#ff0055'; ?>; border-color: <?php echo $tipo_mensaje === 'ok' ? '#00ff66' : '#ff0055'; ?>;">
                <?php echo htmlspecialchars($mensaje); ?>
            </p>
        <?php endif; ?>

        <section class="contenido-admin">
            <h2>Consola de Administración</h2>

            <!-- boton para ver los pedidos -->
            <div class="barra-nav-admin">
                <a href="pedidos.php" class="btn-ir-pedidos">
                    VER PEDIDOS REALIZADOS (<?php echo $total_pedidos; ?>) &rarr;
                </a>
            </div>

            <!-- formulario para agregar o editar productos -->
            <article class="tarjeta-reg">
                <h2><?php echo $producto_editar ? "Editar producto #" . $producto_editar["id"] : "Registro de productos"; ?></h2>
                <form class="datos-reg" method="POST" action="admin.php" enctype="multipart/form-data">
                    <input type="hidden" name="accion" value="<?php echo $producto_editar ? 'actualizar' : 'crear'; ?>">
                    <?php if ($producto_editar): ?>
                        <input type="hidden" name="id" value="<?php echo $producto_editar["id"]; ?>">
                        <input type="hidden" name="imagen_actual" value="<?php echo htmlspecialchars($producto_editar["imagen"]); ?>">
                    <?php endif; ?>

                    <h3>Nombre del producto:</h3>
                    <label><input class="mail" type="text" name="nombre" required value="<?php echo htmlspecialchars($producto_editar["nombre"] ?? ""); ?>"></label><br>

                    <h3>Descripcion del producto:</h3>
                    <label><input class="pass" type="text" name="descripcion" required value="<?php echo htmlspecialchars($producto_editar["descripcion"] ?? ""); ?>"></label><br>

                    <h3>Precio del producto:</h3>
                    <label><input class="pass" type="number" step="0.01" min="1" name="precio" required value="<?php echo htmlspecialchars($producto_editar["precio"] ?? ""); ?>"></label><br>

                    <h3>Categoría del producto:</h3>
                    <label>
                        <select name="categoria" required>
                            <option value="">-- Selecciona categoría --</option>
                            <?php foreach ($categorias_validas as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo (isset($producto_editar["categoria"]) && $producto_editar["categoria"] === $cat) ? "selected" : ""; ?>>
                                    <?php echo htmlspecialchars($cat); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label><br>

                    <h3>Imagen del producto <?php echo $producto_editar ? "(opcional al editar)" : ""; ?>:</h3>
                    <label><input type="file" name="imagen" accept="image/*" <?php echo $producto_editar ? "" : "required"; ?>></label><br>

                    <button type="submit" class="boton-reg">
                        <?php echo $producto_editar ? "Guardar Cambios" : "Agregar Producto"; ?>
                    </button>
                    <?php if ($producto_editar): ?>
                        <a href="admin.php" style="color:#ff0055; text-align:center; margin-top:8px;">Cancelar edición</a>
                    <?php endif; ?>
                </form>
            </article>

            <!-- formulario para poder registrar a  otro administradorson -->
            <article class="tarjeta-reg">
                <h2>Registrar Nuevo Administrador</h2>
                <form class="datos-reg" method="POST" action="admin.php">
                    <input type="hidden" name="accion" value="crear_admin">

                    <h3>Nombre del administrador:</h3>
                    <label><input class="mail" type="text" name="nombre_admin" required></label><br>

                    <h3>Correo electrónico:</h3>
                    <label><input class="mail" type="email" name="email_admin" required></label><br>

                    <h3>Contraseña:</h3>
                    <label><input class="pass" type="password" name="pass_admin" minlength="6" required></label><br>

                    <h3>Confirmar contraseña:</h3>
                    <label><input class="pass" type="password" name="pass_admin2" minlength="6" required></label><br>

                    <button type="submit" class="boton-reg" style="background-color: #fff34d; color: #020b05;">
                        Crear Administrador
                    </button>
                </form>

                <!-- lista de los adminstradorsones registrados -->
                <?php if ($resultado_admins && mysqli_num_rows($resultado_admins) > 0): ?>
                    <div style="margin-top: 20px; border-top: 1px dashed #00ff66; padding-top: 12px;">
                        <h3 style="color: #fff34d; margin-bottom: 8px;">Administradores activos:</h3>
                        <ul style="list-style: none; padding-left: 0; font-size: 14px; color: #a3ff70;">
                            <?php while ($adm = mysqli_fetch_assoc($resultado_admins)): ?>
                                <li style="margin-bottom: 4px;">
                                    #<?php echo (int)$adm["id"]; ?> — <strong><?php echo htmlspecialchars($adm["nombre"]); ?></strong> (<?php echo htmlspecialchars($adm["email"]); ?>)
                                </li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </article>

            <!-- tabla con todos los productos guardados -->
            <article class="tarjeta-db">
                <h2>Base de Datos (Productos)</h2>
                <section class="datos-db" style="overflow-x:auto;">
                    <table class="tabla-db">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Imagen</th>
                                <th>Nombre</th>
                                <th>Categoría</th>
                                <th>Precio</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($resultado_productos) > 0): ?>
                                <?php while ($prod = mysqli_fetch_assoc($resultado_productos)): ?>
                                    <tr>
                                        <td><?php echo $prod["id"]; ?></td>
                                        <td><img src="../<?php echo htmlspecialchars($prod["imagen"]); ?>" alt="Producto"></td>
                                        <td><?php echo htmlspecialchars($prod["nombre"]); ?></td>
                                        <td><?php echo htmlspecialchars($prod["categoria"]); ?></td>
                                        <td>$<?php echo number_format((float)$prod["precio"], 2); ?></td>
                                        <td>
                                            <a href="admin.php?editar=<?php echo $prod["id"]; ?>" class="btn-db btn-ed">Editar</a>
                                            <form method="POST" action="admin.php" style="display:inline;" onsubmit="return confirm('¿Eliminar este producto?');">
                                                <input type="hidden" name="accion" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $prod["id"]; ?>">
                                                <button type="submit" class="btn-db btn-del">Eliminar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align:center;">No hay productos registrados todavía.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </section>
            </article>
        </section>
    </main>
    <footer>
        <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
    </footer>
</body>
</html>