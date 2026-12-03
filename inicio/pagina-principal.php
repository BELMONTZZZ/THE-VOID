<?php
// iniciamos secion y jalamos la conexion a la base de datos
session_start();
require_once "../conexion.php";

// si no existe el carrito en secion lo creamos vacio
if (!isset($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

$mensaje_agregado = "";

// metemos el producto al carrito cuando le pican al boton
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

// consulta para sacar los 20 productos mas vendidos juntando productos y ventas y se vean en orden
$sql = "SELECT p.id, p.nombre, p.descripcion, p.precio, p.categoria, p.imagen, SUM(v.cantidad) AS total_vendidos
        FROM productos p
        INNER JOIN ventas v ON p.id = v.producto_id
        GROUP BY p.id, p.nombre, p.descripcion, p.precio, p.categoria, p.imagen
        ORDER BY total_vendidos DESC, p.id DESC
        LIMIT 20";

$resultado = mysqli_query($conexion,$sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>THE VOID</title>
  <link rel="stylesheet" href="../style.css">
  <style>
    /* acomodo de la head e iconos de arriba */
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

    /* estilos de las tarjetas donde salen los productos */
    .tarjeta-producto {
      display: flex !important;
      gap: 16px !important;
      padding: 14px !important;
    }
    .caja-imagen {
      width: 140px;
      height: 140px;
      background-color: #000000;
      border: 1px solid #00ff66;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 4px;
      flex-shrink: 0;
    }
    .imagen-producto-inicio {
      width: 100%;
      height: 100%;
      object-fit: contain;
      display: block;
      border-radius: 0 !important;
    }
    .datos-producto {
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      flex-grow: 1;
    }
    .datos-producto h3 {
      font-size: 17px;
      color: #ffffff;
      line-height: 20px;
    }
    .datos-producto .descripcion {
      background: transparent !important;
      border: none !important;
      padding: 0 !important;
      margin-top: 0 !important;
      margin-bottom: 10px !important;
      text-align: left !important;
      font-size: 13px;
      color: #79ab84;
      line-height: 17px;
    }
    /* aviso verde que sale cuando agregas algo al carrito */
    .alerta-carrito-flotante {
      background-color: #021a09;
      border: 1.5px solid #00ff66;
      color: #b7ff3c;
      padding: 10px 16px;
      text-align: center;
      font-weight: bold;
      margin: 15px auto 0 auto;
      max-width: 1200px;
      width: calc(100% - 60px);
      box-shadow: 0 0 10px rgba(0, 255, 102, 0.3);
    }
  </style>
</head>
<body>

  <!-- encabezado con logo y accesos rapidos -->
  <header>
    <article class="title">
      <a href="pagina-principal.php">
        <img class="logo" src="../assets/images/logo/THEVOID.png" alt="THE VOID.com">
      </a>
    </article>
    <section class="barra-superior">
      <article class="botones">
        <a class="icon-vault" href="../carrito/carrito.php" title="Carrito">
          <img class="icon" src="../assets/images/gui/carrito.png" alt="Carrito">
        </a>
        <!-- si ya inicio secion mostramos cerrar secion, si no el login -->
        <?php if (isset($_SESSION["usuario_id"])): ?>
          <a class="icon-user icon-user-logout" href="../user/logout.php" title="Cerrar sesión">
            <img class="icon" src="../assets/images/gui/user-no-eyes.png" alt="Cerrar sesión">
            <span class="texto-cerrar-sesion">Cerrar sesión</span>
          </a>
        <?php else: ?>
          <a class="icon-user" href="../user/login.php" title="Iniciar sesión">
            <img class="icon" src="../assets/images/gui/user-no-eyes.png" alt="Login">
          </a>
        <?php endif; ?>

        <!-- el engrane de admin solo sale si tiene rol 1 -->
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

  <!-- alerta con link directo al carrito cuando añades un articulo -->
  <?php if (!empty($mensaje_agregado)): ?>
    <div class="alerta-carrito-flotante">
      <?php echo htmlspecialchars($mensaje_agregado); ?>
      — <a href="../carrito/carrito.php" style="color: #fff34d; text-decoration: underline;">Ver carrito (<?php echo array_sum($_SESSION["carrito"]); ?>)</a>
    </div>
  <?php endif; ?>

  <main>
    <section class="contenido-tienda">

      <article class="descripcion">
        <p>
          ofertas los viernes!!!
          <?php if (isset($_SESSION["nombre"])): ?>
            | Bienvenido, <strong><?php echo htmlspecialchars($_SESSION["nombre"]); ?></strong>
          <?php else: ?>
            | <a href="../user/login.php" style="color:#00ff66;">Inicia sesión</a> o <a href="../user/signup.php" style="color:#fff34d;">Regístrate</a>
          <?php endif; ?>
        </p>
      </article>

      <!-- barra de botones para filtrar por categoria -->
      <nav class="barra-categorias">
        <a href="../categoria.php?cat=<?php echo urlencode('Reliquias Históricas'); ?>" class="boton-categoria">RELIQUIAS<br>HISTÓRICAS</a>
        <a href="../categoria.php?cat=<?php echo urlencode('Objetos Malditos'); ?>" class="boton-categoria">OBJETOS<br>MALDITOS</a>
        <a href="../categoria.php?cat=<?php echo urlencode('Tecnología Robada'); ?>" class="boton-categoria">TECNOLOGIA<br>ROBADA</a>
        <a href="../categoria.php?cat=<?php echo urlencode('Seres y Objetos Multidimensionales'); ?>" class="boton-categoria">SERES Y OBJETOS<br>MULTIDIMENSIONALES</a>
      </nav>

      <header class="titulo-seccion">
        <h2>MÁS VENDIDOS:</h2>
        <span class="alerta-stock">¡STOCK LIMITADO!</span>
      </header>
    </section>

    <!-- cuadricula donde se imprimen los productos mas vendidos -->
    <section class="rejilla-productos" style="padding: 0 30px 40px 30px;">
      <?php if (mysqli_num_rows($resultado) > 0): ?>
        <?php while ($prod = mysqli_fetch_assoc($resultado)): ?>
          <article class="tarjeta-producto">
            <a href="../producto.php?id=<?php echo $prod['id']; ?>" class="caja-imagen">
              <img class="imagen-producto-inicio" src="../<?php echo htmlspecialchars($prod['imagen']); ?>" alt="<?php echo htmlspecialchars($prod['nombre']); ?>">
            </a>
            <div class="datos-producto">
              <div>
                <h3><a href="../producto.php?id=<?php echo $prod['id']; ?>" style="color:#fff; text-decoration:none;"><?php echo htmlspecialchars($prod['nombre']); ?></a></h3>
                <p class="precio">$<?php echo number_format((float)$prod['precio'], 2); ?></p>
                <p class="descripcion"><?php echo htmlspecialchars($prod['descripcion']); ?></p>
              </div>
              <!-- botones para ver detalle o meter al carrito -->
              <div style="display:flex; gap:8px;">
                <a href="../producto.php?id=<?php echo $prod['id']; ?>" class="boton-comprar" style="text-decoration:none;">ANALIZAR</a>
                <form method="POST" action="pagina-principal.php" style="width:100%;">
                  <input type="hidden" name="accion" value="agregar_local">
                  <input type="hidden" name="producto_id" value="<?php echo $prod['id']; ?>">
                  <button type="submit" class="boton-comprar">AGREGAR AL CARRITO</button>
                </form>
              </div>
            </div>
          </article>
        <?php endwhile; ?>
      <?php else: ?>
        <p style="text-align:center; grid-column: 1 / -1;">Aún no hay ventas registradas. Explora las categorías para ver todo el catálogo.</p>
      <?php endif; ?>
    </section>

  </main>

  <footer>
    <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
  </footer>

</body>
</html>