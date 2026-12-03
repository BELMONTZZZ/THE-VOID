<?php
session_start();
require_once "conexion.php";

if (!isset($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

$id = (int)($_GET["id"] ?? $_POST["producto_id"] ?? 0);
if ($id <= 0) {
    header("Location: inicio/pagina-principal.php");
    exit();
}

$mensaje_agregado = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";

    if ($accion === "agregar_y_quedarse") {
        if (isset($_SESSION["carrito"][$id])) {
            $_SESSION["carrito"][$id]++;
        } else {
            $_SESSION["carrito"][$id] = 1;
        }
        $mensaje_agregado = "¡Anomalía añadida a tu carrito!";
    } elseif ($accion === "comprar_ya") {
        if (isset($_SESSION["carrito"][$id])) {
            $_SESSION["carrito"][$id]++;
        } else {
            $_SESSION["carrito"][$id] = 1;
        }
        header("Location: carrito/carrito.php");
        exit();
    }
}

$stmt = mysqli_prepare($conexion, "SELECT * FROM productos WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
$producto = mysqli_fetch_assoc($resultado);
mysqli_stmt_close($stmt);

if (!$producto) {
    header("Location: inicio/pagina-principal.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($producto['nombre']); ?> - THE VOID</title>
  <link rel="stylesheet" href="objetos malitos/productos-malditos.css">
  <style>
    html, body {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .pantalla-principal {
      flex: 1;
    }
    .alerta-carrito-producto {
      background-color: #021a09;
      border: 1.5px solid #00ff66;
      color: #b7ff3c;
      padding: 10px 16px;
      text-align: center;
      font-weight: bold;
      margin: 15px auto 0 auto;
      max-width: 1400px;
      width: calc(100% - 40px);
      box-shadow: 0 0 10px rgba(0, 255, 102, 0.3);
    }
  </style>
</head>
<body>

  <header class="encabezado">
    <a href="inicio/pagina-principal.php" style="text-decoration:none;">
      <h1>THE VOID.com</h1>
    </a>
    <aside class="etiqueta-discrecion">
      <?php echo isset($_SESSION["nombre"]) ? htmlspecialchars($_SESSION["nombre"]) : "se recomienda discrecion"; ?>
    </aside>
  </header>

  <?php if (!empty($mensaje_agregado)): ?>
    <div class="alerta-carrito-producto">
      <?php echo htmlspecialchars($mensaje_agregado); ?>
      — <a href="carrito/carrito.php" style="color: #fff34d; text-decoration: underline;">Ver carrito (<?php echo array_sum($_SESSION["carrito"]); ?>)</a>
    </div>
  <?php endif; ?>

  <main class="pantalla-principal">
    <article class="tarjeta-producto">
      
      <figure class="caja-imagen">
        <img class="imagen-producto-inicio" src="<?php echo htmlspecialchars($producto['imagen']); ?>" alt="<?php echo htmlspecialchars($producto['nombre']); ?>">
      </figure>

      <section class="datos-producto">
        <header class="info-cabecera">
          <p style="color:#fff34d; font-size:14px; margin-bottom:6px;">CATEGORÍA: <?php echo mb_strtoupper(htmlspecialchars($producto['categoria'])); ?></p>
          <h3><?php echo htmlspecialchars($producto['nombre']); ?></h3>
        </header>
        
        <p class="descripcion"><?php echo nl2br(htmlspecialchars($producto['descripcion'])); ?></p>
        <a href="inicio/pagina-principal.php" style="color:#00ff66; text-decoration:none; margin-top:auto;">&larr; Volver al catálogo</a>
      </section>

      <aside class="botones-comprar">
        <p class="precio">$<?php echo number_format((float)$producto['precio'], 2); ?></p>

        <form method="POST" action="producto.php?id=<?php echo $producto['id']; ?>">
          <input type="hidden" name="accion" value="comprar_ya">
          <input type="hidden" name="producto_id" value="<?php echo $producto['id']; ?>">
          <button type="submit" class="boton-comprar">COMPRAR YA</button>
        </form>

        <form method="POST" action="producto.php?id=<?php echo $producto['id']; ?>">
          <input type="hidden" name="accion" value="agregar_y_quedarse">
          <input type="hidden" name="producto_id" value="<?php echo $producto['id']; ?>">
          <button type="submit" class="boton-carrito">AGREGAR AL CARRITO MALDITO</button>
        </form>
      </aside>
    </article>
  </main>

  <footer class="pie-pagina">
    <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
  </footer>
</body>
</html>