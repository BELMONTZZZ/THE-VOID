<?php
session_start();
require_once "../conexion.php";

if (!isset($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

$mensaje_error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    $producto_id = (int)($_POST["producto_id"] ?? 0);

    if ($accion === "agregar" && $producto_id > 0) {
        if (isset($_SESSION["carrito"][$producto_id])) {
            $_SESSION["carrito"][$producto_id]++;
        } else {
            $_SESSION["carrito"][$producto_id] = 1;
        }
        header("Location: carrito.php");
        exit();
    }

    if ($accion === "actualizar" && $producto_id > 0) {
        $nueva_cantidad = (int)($_POST["cantidad"] ?? 1);
        if ($nueva_cantidad <= 0) {
            unset($_SESSION["carrito"][$producto_id]);
        } else {
            $_SESSION["carrito"][$producto_id] = $nueva_cantidad;
        }
        if (empty($_SESSION["carrito"])) {
            unset($_SESSION["costo_envio"]);
        }
        header("Location: carrito.php");
        exit();
    }

    if ($accion === "eliminar" && $producto_id > 0) {
        unset($_SESSION["carrito"][$producto_id]);
        if (empty($_SESSION["carrito"])) {
            unset($_SESSION["costo_envio"]);
        }
        header("Location: carrito.php");
        exit();
    }

    if ($accion === "vaciar") {
        $_SESSION["carrito"] = [];
        unset($_SESSION["costo_envio"]);
        header("Location: ../inicio/pagina-principal.php");
        exit();
    }

    if ($accion === "finalizar") {
        if (!isset($_SESSION["usuario_id"])) {
            $mensaje_error = "Debes iniciar sesión antes de finalizar tu compra.";
        } elseif (empty($_SESSION["carrito"])) {
            $mensaje_error = "Tu carrito está vacío.";
        } else {
            $usuario_id = (int)$_SESSION["usuario_id"];
            $stmt_prod = mysqli_prepare($conexion, "SELECT precio FROM productos WHERE id = ?");
            $stmt_venta = mysqli_prepare($conexion, "INSERT INTO ventas (usuario_id, producto_id, cantidad, total) VALUES (?, ?, ?, ?)");
            $ids_generados = [];

            foreach ($_SESSION["carrito"] as $id_p => $cant) {
                mysqli_stmt_bind_param($stmt_prod, "i", $id_p);
                mysqli_stmt_execute($stmt_prod);
                $res_p = mysqli_stmt_get_result($stmt_prod);

                if ($fila_p = mysqli_fetch_assoc($res_p)) {
                    $subtotal_item = (float)$fila_p["precio"] * (int)$cant;
                    mysqli_stmt_bind_param($stmt_venta, "iiid", $usuario_id, $id_p, $cant, $subtotal_item);
                    if (mysqli_stmt_execute($stmt_venta)) {
                        $ids_generados[] = mysqli_insert_id($conexion);
                    }
                }
            }

            mysqli_stmt_close($stmt_prod);
            mysqli_stmt_close($stmt_venta);

            $_SESSION["ids_compra"] = $ids_generados;
            $_SESSION["carrito"] = [];
            unset($_SESSION["costo_envio"]);
            header("Location: ../pantalla de agradecimiento/agradecimiento.php");
            exit();
        }
    }
}

$items_carrito = [];
$subtotal_productos = 0.0;
$total_articulos = 0;

if (!empty($_SESSION["carrito"])) {
    $stmt_info = mysqli_prepare($conexion, "SELECT id, nombre, descripcion, precio, imagen FROM productos WHERE id = ?");
    foreach ($_SESSION["carrito"] as $id_p => $cant) {
        mysqli_stmt_bind_param($stmt_info, "i", $id_p);
        mysqli_stmt_execute($stmt_info);
        $res_info = mysqli_stmt_get_result($stmt_info);
        if ($prod = mysqli_fetch_assoc($res_info)) {
            $prod["cantidad"] = $cant;
            $prod["subtotal"] = (float)$prod["precio"] * $cant;
            $items_carrito[] = $prod;
            $subtotal_productos += $prod["subtotal"];
            $total_articulos += $cant;
        } else {
            unset($_SESSION["carrito"][$id_p]);
        }
    }
    mysqli_stmt_close($stmt_info);
}

$costo_envio = 0.0;
if (!empty($items_carrito)) {
    if (!isset($_SESSION["costo_envio"])) {
        $_SESSION["costo_envio"] = random_int(15, 65) * 10;
    }
    $costo_envio = (float)$_SESSION["costo_envio"];
} else {
    unset($_SESSION["costo_envio"]);
}

$total_general = $subtotal_productos + $costo_envio;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>THE VOID - Carrito de Compras</title>
  <link rel="stylesheet" href="carrito.css">
</head>
<body>

  <main class="pantalla-principal">
    <section class="contenido-tienda">
      
      <header class="encabezado">
        <a href="../inicio/pagina-principal.php" style="text-decoration:none;">
          <h1>THE VOID.com</h1>
        </a>
        <aside class="etiqueta-discrecion">
          <?php echo isset($_SESSION["nombre"]) ? htmlspecialchars($_SESSION["nombre"]) : "se recomienda discrecion"; ?>
        </aside>
      </header>

      <nav class="barra-categorias">
        <a href="../categoria.php?cat=<?php echo urlencode('Reliquias Históricas'); ?>" class="boton-categoria" style="text-decoration:none; text-align:center;">RELIQUIAS<br>HISTÓRICAS</a>
        <a href="../categoria.php?cat=<?php echo urlencode('Objetos Malditos'); ?>" class="boton-categoria" style="text-decoration:none; text-align:center;">OBJETOS<br>MALDITOS</a>
        <a href="../categoria.php?cat=<?php echo urlencode('Tecnología Robada'); ?>" class="boton-categoria" style="text-decoration:none; text-align:center;">TECNOLOGIA<br>ROBADA</a>
        <a href="../categoria.php?cat=<?php echo urlencode('Seres y Objetos Multidimensionales'); ?>" class="boton-categoria" style="text-decoration:none; text-align:center;">SERES Y OBJETOS<br>MULTIDIMENSIONALES</a>
      </nav>

      <?php if (!empty($mensaje_error)): ?>
        <p style="color:#ff0055; border:1px solid #ff0055; padding:10px; margin-top:16px; text-align:center; font-weight:bold;">
          <?php echo htmlspecialchars($mensaje_error); ?>
          <?php if (!isset($_SESSION["usuario_id"])): ?>
            — <a href="../user/login.php" style="color:#b7ff3c;">Iniciar sesión aquí</a>
          <?php endif; ?>
        </p>
      <?php endif; ?>

      <header class="titulo-seccion">
        <h2>CARRITO DE COMPRAS:</h2>
        <span class="alerta-stock"><?php echo $total_articulos; ?> ARTÍCULO(S) EN COLA</span>
      </header>

      <section class="lista-carrito">
        <?php if (!empty($items_carrito)): ?>
          <?php foreach ($items_carrito as $item): ?>
            <article class="tarjeta-producto tarjeta-carrito">
              <figure class="caja-imagen">
                <img class="imagen-producto-inicio" src="../<?php echo htmlspecialchars($item["imagen"]); ?>" alt="<?php echo htmlspecialchars($item["nombre"]); ?>">
              </figure>
              <section class="datos-producto">
                <header>
                  <h3><?php echo htmlspecialchars($item["nombre"]); ?></h3>
                  <p class="precio">$<?php echo number_format($item["precio"], 2); ?> c/u — Subtotal: $<?php echo number_format($item["subtotal"], 2); ?></p>
                  <p class="envio">Embalaje blindado al vacío</p>
                </header>
                <p class="descripcion"><?php echo htmlspecialchars($item["descripcion"]); ?></p>

                <div style="display:flex; gap:10px; align-items:center; margin-top:10px; flex-wrap:wrap;">
                  <form method="POST" action="carrito.php" style="display:flex; gap:6px; align-items:center;">
                    <input type="hidden" name="accion" value="actualizar">
                    <input type="hidden" name="producto_id" value="<?php echo $item["id"]; ?>">
                    <label style="font-size:13px;">Cantidad:</label>
                    <input type="number" name="cantidad" min="1" max="99" value="<?php echo $item["cantidad"]; ?>" style="width:60px; background:#020b05; color:#00ff66; border:1px solid #00ff66; padding:4px; font-family:inherit;">
                    <button type="submit" style="background:#b7ff3c; color:#020b05; border:1px solid #000; padding:5px 10px; font-family:inherit; font-weight:bold; cursor:pointer;">Actualizar</button>
                  </form>

                  <form method="POST" action="carrito.php">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="producto_id" value="<?php echo $item["id"]; ?>">
                    <button type="submit" style="background:#2b0b14; color:#ff3366; border:1px solid #ff0055; padding:5px 10px; font-family:inherit; font-weight:bold; cursor:pointer;">Retirar</button>
                  </form>
                </div>
              </section>
            </article>
          <?php endforeach; ?>
        <?php else: ?>
          <p style="text-align:center; padding:30px; border:1px dashed #00ff66;">No tienes anomalías en tu carrito todavía. <a href="../inicio/pagina-principal.php" style="color:#b7ff3c;">Explorar catálogo</a></p>
        <?php endif; ?>
      </section>

      <?php if (!empty($items_carrito)): ?>
        <section class="panel-acciones-carrito">
          <div class="resumen-total" style="flex-direction: column; align-items: flex-start; gap: 6px;">
            <p style="font-size: 14px; color: #79ab84; margin: 0;">
              SUBTOTAL ANOMALÍAS: <strong style="color: #ffffff;">$<?php echo number_format($subtotal_productos, 2); ?></strong>
            </p>
            <p style="font-size: 14px; color: #fff34d; margin: 0;">
              ENVÍO CLANDESTINO BLINDADO: <strong>$<?php echo number_format($costo_envio, 2); ?></strong>
            </p>
            <div style="display: flex; align-items: baseline; gap: 15px; margin-top: 4px;">
              <p class="total-texto" style="margin: 0;">TOTAL ESTIMADO:</p>
              <p class="total-precio" style="margin: 0;">$<?php echo number_format($total_general, 2); ?></p>
            </div>
          </div>
          
          <div class="botones-acciones">
            <form method="POST" action="carrito.php">
              <input type="hidden" name="accion" value="vaciar">
              <button type="submit" class="boton-cancelar">CANCELAR PEDIDO</button>
            </form>

            <form method="POST" action="carrito.php">
              <input type="hidden" name="accion" value="finalizar">
              <button type="submit" class="boton-finalizar">FINALIZAR COMPRA</button>
            </form>
          </div>
        </section>
      <?php endif; ?>

    </section>
  </main>

  <footer class="pie-pagina">
    <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
  </footer>

</body>
</html>