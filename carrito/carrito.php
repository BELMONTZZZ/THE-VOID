<?php
// iniciamos secion y traemos la conexion a mysql
session_start();
require_once "../conexion.php";

// si no a iniciado secion lo mandamos al login
if (!isset($_SESSION["usuario_id"])) {
    header("Location: ../user/login.php");
    exit();
}

// si el carrito esta vacio lo regresamos
if (empty($_SESSION["carrito"])) {
    header("Location: carrito.php");
    exit();
}

$items_carrito = [];
$subtotal_productos = 0.0;

// sacamos los datos y precios de cada uno del producto del carrito
$stmt_info = mysqli_prepare($conexion, "SELECT id, nombre, precio FROM productos WHERE id = ?");
foreach ($_SESSION["carrito"] as $id_p => $cant) {
    mysqli_stmt_bind_param($stmt_info, "i", $id_p);
    mysqli_stmt_execute($stmt_info);
    $res_info = mysqli_stmt_get_result($stmt_info);
    if ($prod = mysqli_fetch_assoc($res_info)) {
        $prod["cantidad"] = (int)$cant;
        $prod["subtotal"] = (float)$prod["precio"] * (int)$cant;
        $items_carrito[] = $prod;
        $subtotal_productos += $prod["subtotal"];
    }
}
mysqli_stmt_close($stmt_info);

if (empty($items_carrito)) {
    header("Location: carrito.php");
    exit();
}

// calculamos el costo del envio y el total final y pusimos un numero random para que no sea siempre el mismo en el costo de envio
if (!isset($_SESSION["costo_envio"])) {
    $_SESSION["costo_envio"] = random_int(15, 65) * 10;
}
$costo_envio = (float)$_SESSION["costo_envio"];
$total_general = $subtotal_productos + $costo_envio;

$mensaje_error = "";

// cuando le pican a generar orden guardamos la direccion y el pedido en la base de datos y vaciamos el carrito
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "confirmar_orden") {
    $destinatario = trim($_POST["destinatario"] ?? "");
    $calle = trim($_POST["calle"] ?? "");
    $colonia = trim($_POST["colonia"] ?? "");
    $ciudad = trim($_POST["ciudad"] ?? "");
    $cp = trim($_POST["cp"] ?? "");
    $referencias = trim($_POST["referencias"] ?? "");

    // validamos que no dejen vacios los campos obligatorios 
    if (empty($destinatario) || empty($calle) || empty($colonia) || empty($ciudad) || empty($cp)) {
        $mensaje_error = "Completa todos los campos obligatorios de dirección de entrega.";
    } else {
        $usuario_id = (int)$_SESSION["usuario_id"];

        // juntamos toda la direccion en un solo texto
        $direccion_completa = $calle . ", Col. " . $colonia . ", " . $ciudad . ", C.P. " . $cp;
        if (!empty($referencias)) {
            $direccion_completa .= " (Ref: " . $referencias . ")";
        }

        // guardamos el pedido general en la tabla de pedidos
        $stmt_pedido = mysqli_prepare($conexion, "INSERT INTO pedidos (usuario_id, destinatario, direccion, envio, total, estado) VALUES (?, ?, ?, ?, ?, 'En espera')");
        mysqli_stmt_bind_param($stmt_pedido, "issdd", $usuario_id, $destinatario, $direccion_completa, $costo_envio, $total_general);

        if (mysqli_stmt_execute($stmt_pedido)) {
            // agarramos el id unico que se genero para esta compra
            $pedido_id = mysqli_insert_id($conexion);
            mysqli_stmt_close($stmt_pedido);

            // metemos cada producto en ventas que esta conectada al mismo pedido_id
            $stmt_venta = mysqli_prepare($conexion, "INSERT INTO ventas (pedido_id, usuario_id, producto_id, cantidad, total) VALUES (?, ?, ?, ?, ?)");
            foreach ($items_carrito as $item) {
                $id_p = (int)$item["id"];
                $cant = (int)$item["cantidad"];
                $sub = (float)$item["subtotal"];
                mysqli_stmt_bind_param($stmt_venta, "iiiid", $pedido_id, $usuario_id, $id_p, $cant, $sub);
                mysqli_stmt_execute($stmt_venta);
            }
            mysqli_stmt_close($stmt_venta);

            // guardamos los datos en sesion para enseñarlos en el ticket final de la compra
            $_SESSION["orden_compra"] = [
                "pedido_id"    => $pedido_id,
                "fecha"        => date("d/m/Y H:i"),
                "destinatario" => $destinatario,
                "direccion"    => $direccion_completa,
                "items"        => $items_carrito,
                "subtotal"     => $subtotal_productos,
                "envio"        => $costo_envio,
                "total"        => $total_general
            ];

            // vaciamos el carrito porque ya se compro todote
            $_SESSION["carrito"] = [];
            unset($_SESSION["costo_envio"]);

            header("Location: ../pantalla de agradecimiento/agradecimiento.php");
            exit();
        } else {
            $mensaje_error = "Error al registrar el pedido en la base de datos.";
            mysqli_stmt_close($stmt_pedido);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>THE VOID - Dirección de Envío</title>
  <link rel="stylesheet" href="carrito.css">
  <style>
    /* acomodo de dos columnas para el formulario y el resumen  de la comprA*/
    .caja-envio {
      display: grid;
      grid-template-columns: 1.3fr 1fr;
      gap: 24px;
      margin-top: 20px;
    }
    @media (max-width: 820px) {
      .caja-envio {
        grid-template-columns: 1fr;
      }
    }
    .panel-formulario, .panel-resumen-orden {
      background-color: #031409;
      border: 1.5px solid #00ff66;
      padding: 20px;
      box-shadow: 0 0 12px rgba(0, 255, 102, 0.15);
    }
    .panel-formulario h3, .panel-resumen-orden h3 {
      color: #fff34d;
      margin-bottom: 14px;
      border-bottom: 1px dashed #00ff66;
      padding-bottom: 6px;
    }
    /* estilos de los cuadros de texto de la direccion */
    .campo-envio {
      margin-bottom: 12px;
    }
    .campo-envio label {
      display: block;
      font-size: 13px;
      color: #a3ff70;
      margin-bottom: 4px;
      font-weight: bold;
    }
    .campo-envio input, .campo-envio textarea {
      width: 100%;
      background-color: #020b05;
      color: #ffffff;
      border: 1px solid #00ff66;
      padding: 8px;
      font-family: inherit;
      font-size: 14px;
      box-sizing: border-box;
    }
    .campo-envio input:focus, .campo-envio textarea:focus {
      outline: none;
      border-color: #fff34d;
      box-shadow: 0 0 6px rgba(255, 243, 77, 0.4);
    }
    .fila-doble {
      display: grid;
      grid-template-columns: 1.5fr 1fr;
      gap: 12px;
    }
    .lista-mini {
      list-style: none;
      padding: 0;
      margin: 0 0 14px 0;
    }
    .lista-mini li {
      display: flex;
      justify-content: space-between;
      border-bottom: 1px dotted #1b4d2b;
      padding: 6px 0;
      font-size: 13px;
      color: #d6ffe0;
    }
  </style>
</head>
<body>

  <main class="pantalla-principal">
    <section class="contenido-tienda">
      
      <!-- cabecera con el titulo y el usuario ya logeado -->
      <header class="encabezado">
        <a href="../inicio/pagina-principal.php" style="text-decoration:none;">
          <h1>THE VOID.com</h1>
        </a>
        <aside class="etiqueta-discrecion">
          <?php echo isset($_SESSION["nombre"]) ? htmlspecialchars($_SESSION["nombre"]) : "se recomienda discrecion"; ?>
        </aside>
      </header>

      <header class="titulo-seccion">
        <h2>COORDENADAS DE ENTREGA:</h2>
        <span class="alerta-stock">ENVÍO BLINDADO SIN RASTRO</span>
      </header>

      <!-- mensaje por si falta algun dato -->
      <?php if (!empty($mensaje_error)): ?>
        <p style="color:#ff0055; border:1px solid #ff0055; padding:10px; margin-top:16px; text-align:center; font-weight:bold;">
          <?php echo htmlspecialchars($mensaje_error); ?>
        </p>
      <?php endif; ?>

      <div class="caja-envio">
        <!-- formulario para escribir la direccion -->
        <section class="panel-formulario">
          <h3>DATOS DEL DESTINATARIO</h3>
          <form method="POST" action="envio.php">
            <input type="hidden" name="accion" value="confirmar_orden">

            <div class="campo-envio">
              <label>Nombre o alias de quien recibe *:</label>
              <input type="text" name="destinatario" required value="<?php echo htmlspecialchars($_POST['destinatario'] ?? $_SESSION['nombre'] ?? ''); ?>">
            </div>

            <div class="campo-envio">
              <label>Calle y número exterior / interior *:</label>
              <input type="text" name="calle" placeholder="Ej. Av. Revolución #404, Int. B" required value="<?php echo htmlspecialchars($_POST['calle'] ?? ''); ?>">
            </div>

            <div class="campo-envio">
              <label>Colonia / Sector *:</label>
              <input type="text" name="colonia" placeholder="Ej. Zona Centro" required value="<?php echo htmlspecialchars($_POST['colonia'] ?? ''); ?>">
            </div>

            <div class="fila-doble">
              <div class="campo-envio">
                <label>Ciudad y Estado *:</label>
                <input type="text" name="ciudad" placeholder="Ej. Guadalajara, Jalisco" required value="<?php echo htmlspecialchars($_POST['ciudad'] ?? ''); ?>">
              </div>

              <div class="campo-envio">
                <label>Código Postal *:</label>
                <input type="text" name="cp" maxlength="10" placeholder="Ej. 45400" required value="<?php echo htmlspecialchars($_POST['cp'] ?? ''); ?>">
              </div>
            </div>

            <div class="campo-envio">
              <label>Referencias del punto de entrega (opcional):</label>
              <textarea name="referencias" rows="2" placeholder="Ej. Portón negro, dejar en buzón blindado sin tocar timbre..."><?php echo htmlspecialchars($_POST['referencias'] ?? ''); ?></textarea>
            </div>

            <div style="display:flex; gap:12px; margin-top:18px; flex-wrap:wrap;">
              <a href="carrito.php" class="boton-cancelar" style="text-decoration:none; text-align:center; display:inline-block;">&larr; VOLVER AL CARRITO</a>
              <button type="submit" class="boton-finalizar">GENERAR ORDEN DE COMPRA</button>
            </div>
          </form>
        </section>

        <!-- cuadro lateral con el resumen de productos y totales -->
        <aside class="panel-resumen-orden">
          <h3>RESUMEN DE ANOMALÍAS</h3>
          <ul class="lista-mini">
            <?php foreach ($items_carrito as $it): ?>
              <li>
                <span><?php echo (int)$it["cantidad"]; ?>x <?php echo htmlspecialchars($it["nombre"]); ?></span>
                <strong>$<?php echo number_format($it["subtotal"], 2); ?></strong>
              </li>
            <?php endforeach; ?>
          </ul>

          <p style="font-size: 13px; color: #79ab84; display:flex; justify-content:space-between; margin: 6px 0;">
            <span>Subtotal productos:</span>
            <strong style="color:#fff;">$<?php echo number_format($subtotal_productos, 2); ?></strong>
          </p>
          <p style="font-size: 13px; color: #fff34d; display:flex; justify-content:space-between; margin: 6px 0;">
            <span>Envío clandestino blindado:</span>
            <strong>$<?php echo number_format($costo_envio, 2); ?></strong>
          </p>
          <hr style="border: 0; border-top: 1px dashed #00ff66; margin: 12px 0;">
          <p style="font-size: 18px; color: #b7ff3c; display:flex; justify-content:space-between; margin: 0; font-weight:bold;">
            <span>TOTAL A PAGAR:</span>
            <span>$<?php echo number_format($total_general, 2); ?></span>
          </p>
        </aside>
      </div>

    </section>
  </main>

  <footer class="pie-pagina">
    <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
  </footer>

</body>
</html>