<?php
// iniciamos secion y jalamos la conexion a la base de datos
session_start();
require_once "conexion.php";

// si no existe el carrito en secion lo creamos vacio
if (!isset($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

// agarramos la categoria de la url o del formulario si no ponemos una por defecto
$categoria = trim($_GET["cat"] ?? $_POST["cat_actual"] ?? "Reliquias Históricas");
$mensaje_agregado = "";

// metemos el producto al carrito cuando le pican al boton de agregar
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "agregar_local") {
    $id_agregar = (int)($_POST["producto_id"] ?? 0);
    if ($id_agregar > 0) {
        if (isset($_SESSION["carrito"][$id_agregar])) {
            $_SESSION["carrito"][$id_agregar]++;
        } else {
            $_SESSION["carrito"][$id_agregar] = 1;
        }
        $mensaje_agregado = "¡Anomalía añadida a tu carrito!";
    }
}

// sacamos de mysql todos los productos que sean de esa categoria
$stmt = mysqli_prepare($conexion, "SELECT * FROM productos WHERE categoria = ? ORDER BY id DESC");
mysqli_stmt_bind_param($stmt, "s", $categoria);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($categoria); ?> - THE VOID</title>
  <link rel="stylesheet" href="objetos malitos/Objetos_Malditos.css">
  <style>
    /* acomodo de los iconos de arriba a la derecha */
    .barra-derecha-cat {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .botones-cat {
      display: flex;
      align-items: flex-start;
      gap: 12px;
    }
    .botones-cat a {
      display: block;
      width: 45px;
      height: 45px;
    }
    .botones-cat a img {
      width: 100%;
      height: 100%;
      object-fit: contain;
      cursor: pointer;
      transition: filter 0.3s ease;
    }
    .botones-cat a img:hover {
      filter: drop-shadow(0px 0px 8px rgba(106, 255, 0, 0.5)) brightness(1.3);
    }
    .botones-cat a.btn-logout-cat {
      width: auto;
      height: auto;
      display: flex;
      flex-direction: column;
      align-items: center;
      text-decoration: none;
      gap: 3px;
    }
    .botones-cat a.btn-logout-cat img {
      width: 45px;
      height: 45px;
    }
    .texto-cerrar-sesion {
      font-size: 10px;
      color: #ff0055;
      font-weight: bold;
      line-height: 1.1;
      text-align: center;
      white-space: nowrap;
    }
    /* cartel verde que avisa cuando metes algo al carrito */
    .alerta-carrito-cat {
      background-color: #021a09;
      border: 1.5px solid #00ff66;
      color: #b7ff3c;
      padding: 10px 16px;
      text-align: center;
      font-weight: bold;
      margin-top: 15px;
      box-shadow: 0 0 10px rgba(0, 255, 102, 0.3);
    }
  </style>
</head>
<body>
  <main class="pantalla-principal">
    <section class="contenido-tienda">
      <!-- encabezado con logo e iconos de carrito, usuario y admin -->
      <header class="encabezado">
        <a href="inicio/pagina-principal.php" style="text-decoration:none;">
          <h1>THE VOID.com</h1>
        </a>

        <div class="barra-derecha-cat">
          <article class="botones-cat">
            <a href="carrito/carrito.php" title="Carrito">
              <img src="assets/images/gui/carrito.png" alt="Carrito">
            </a>

            <!-- si ya inicio secion mostramos cerrar secion si no el login -->
            <?php if (isset($_SESSION["usuario_id"])): ?>
              <a class="btn-logout-cat" href="user/logout.php" title="Cerrar sesión">
                <img src="assets/images/gui/user-no-eyes.png" alt="Cerrar sesión">
                <span class="texto-cerrar-sesion">Cerrar sesión</span>
              </a>
            <?php else: ?>
              <a href="user/login.php" title="Iniciar sesión">
                <img src="assets/images/gui/user-no-eyes.png" alt="Iniciar sesión">
              </a>
            <?php endif; ?>

            <!-- boton de configuracion solo si es admin (rol 1) -->
            <?php if (isset($_SESSION["rol_id"]) && (int)$_SESSION["rol_id"] === 1): ?>
              <a href="admin/admin.php" title="Consola Admin">
                <img src="assets/images/gui/config.png" alt="Admin">
              </a>
            <?php endif; ?>
          </article>

          <aside class="etiqueta-discrecion">
            <?php echo isset($_SESSION["nombre"]) ? htmlspecialchars($_SESSION["nombre"]) : "se recomienda discrecion"; ?>
          </aside>
        </div>
      </header>

      <!-- aviso con enlace al carrito cuando agregas un producto -->
      <?php if (!empty($mensaje_agregado)): ?>
        <div class="alerta-carrito-cat">
          <?php echo htmlspecialchars($mensaje_agregado); ?>
          — <a href="carrito/carrito.php" style="color: #fff34d; text-decoration: underline;">Ver carrito (<?php echo array_sum($_SESSION["carrito"]); ?>)</a>
        </div>
      <?php endif; ?>

      <nav class="descripcion">
        <p>Tienda digital de anomalías, criptozoología, reliquias prohibidas y mas.<br>ofertas los viernes!!!</p>
      </nav>

      <!-- barra de botones para cambiar de categoria -->
      <nav class="barra-categorias">
        <a href="categoria.php?cat=<?php echo urlencode('Reliquias Históricas'); ?>" class="boton-categoria" style="text-decoration:none;">RELIQUIAS<br>HISTÓRICAS</a>
        <a href="categoria.php?cat=<?php echo urlencode('Objetos Malditos'); ?>" class="boton-categoria" style="text-decoration:none;">OBJETOS<br>MALDITOS</a>
        <a href="categoria.php?cat=<?php echo urlencode('Tecnología Robada'); ?>" class="boton-categoria" style="text-decoration:none;">TECNOLOGIA<br>ROBADA</a>
        <a href="categoria.php?cat=<?php echo urlencode('Seres y Objetos Multidimensionales'); ?>" class="boton-categoria" style="text-decoration:none;">SERES Y OBJETOS<br>MULTIDIMENSIONALES</a>
      </nav>

      <header class="titulo-seccion">
        <h2><?php echo mb_strtoupper(htmlspecialchars($categoria)); ?>:</h2>
        <span class="alerta-stock">¡STOCK LIMITADO!</span>
      </header>

      <!-- cuadricula donde se dibujan los productos de la categoria elegida -->
      <section class="rejilla-productos">
        <?php if (mysqli_num_rows($resultado) > 0): ?>
          <?php while ($prod = mysqli_fetch_assoc($resultado)): ?>
            <article class="tarjeta-producto">
              <a href="producto.php?id=<?php echo $prod['id']; ?>" class="caja-imagen">
                <img class="imagen-producto-inicio" src="<?php echo htmlspecialchars($prod['imagen']); ?>" alt="<?php echo htmlspecialchars($prod['nombre']); ?>">
              </a>
              <div class="datos-producto">
                <div>
                  <h3><a href="producto.php?id=<?php echo $prod['id']; ?>" style="color:#fff; text-decoration:none;"><?php echo htmlspecialchars($prod['nombre']); ?></a></h3>
                  <p class="precio">$<?php echo number_format((float)$prod['precio'], 2); ?></p>
                  <p class="descripcion"><?php echo htmlspecialchars($prod['descripcion']); ?></p>
                </div>
                <!-- botones para ver detalle o meter al carrito -->
                <div style="display:flex; gap:8px;">
                  <a href="producto.php?id=<?php echo $prod['id']; ?>" class="boton-comprar" style="text-decoration:none;">ANALIZAR</a>
                  <form method="POST" action="categoria.php?cat=<?php echo urlencode($categoria); ?>" style="width:100%;">
                    <input type="hidden" name="accion" value="agregar_local">
                    <input type="hidden" name="producto_id" value="<?php echo $prod['id']; ?>">
                    <input type="hidden" name="cat_actual" value="<?php echo htmlspecialchars($categoria); ?>">
                    <button type="submit" class="boton-comprar">AGREGAR AL CARRITO</button>
                  </form>
                </div>
              </div>
            </article>
          <?php endwhile; ?>
        <?php else: ?>
          <p style="grid-column: 1 / -1; text-align:center; padding: 30px;">No hay productos registrados en esta categoría todavía.</p>
        <?php endif; ?>
      </section>

    </section>
  </main>

  <footer class="pie-pagina">
    <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
  </footer>
</body>
</html>
<?php mysqli_stmt_close($stmt); ?>