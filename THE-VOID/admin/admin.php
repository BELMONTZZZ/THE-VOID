<?php
session_start();
require_once "../conexion.php";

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

if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "eliminar") {
    $id_eliminar = (int)($_POST["id"] ?? 0);
    if ($id_eliminar > 0) {
        $stmt = mysqli_prepare($conexion, "DELETE FROM productos WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_eliminar);
        if (mysqli_stmt_execute($stmt)) {
            $mensaje = "Producto eliminado correctamente.";
        } else {
            $mensaje = "Error al eliminar el producto.";
            $tipo_mensaje = "error";
        }
        mysqli_stmt_close($stmt);
    }
}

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

$resultado_productos = mysqli_query($conexion, "SELECT * FROM productos ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Consola de Administración</title>
    <link rel="stylesheet" href="../style.css">
    <style>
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
    </style>
</head>
<body>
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
                <a class="icon-user" href="../user/logout.php" title="Cerrar Sesión">
                    <img class="icon" src="../assets/images/gui/user-no-eyes.png" alt="Cerrar Sesión">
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
        <p class="welcome">Bienvenido a la tienda digital de anomalías, criptozoología, reliquias prohibidas y mas. | Admin: <?php echo htmlspecialchars($_SESSION["nombre"]); ?> (<a href="../user/logout.php" style="color:#ff0055;">Cerrar sesión</a>)</p>

        <?php if (!empty($mensaje)): ?>
            <p class="welcome" style="color: <?php echo $tipo_mensaje === 'ok' ? '#00ff66' : '#ff0055'; ?>; border-color: <?php echo $tipo_mensaje === 'ok' ? '#00ff66' : '#ff0055'; ?>;">
                <?php echo htmlspecialchars($mensaje); ?>
            </p>
        <?php endif; ?>

        <section class="contenido-admin">
            <h2>Consola de Administración</h2>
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

            <article class="tarjeta-db">
                <h2>Base de Datos</h2>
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