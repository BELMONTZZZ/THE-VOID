<?php
// abrimos secion para checar si ya hay un usuario logeado
session_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>THE VOID</title>
  <link rel="stylesheet" href="style.css">
  <style>
    /* acomodo de la cabecera e iconos de arriba */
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
  <!-- barra de arriba con logo y accesos directos -->
  <header>
    <article class="title">
      <a href="inicio/pagina-principal.php">
        <img class="logo" src="assets/images/logo/THEVOID.png" alt="THE VOID.com">
      </a>
    </article>
    <section class="barra-superior">
      <article class="botones">
        <a class="icon-vault" href="carrito/carrito.php" title="Carrito">
          <img class="icon" src="assets/images/gui/carrito.png" alt="Carrito">
        </a>
        <!-- si ya inicio secion mostramos el boton de salir si no el de login -->
        <?php if (isset($_SESSION["usuario_id"])): ?>
          <a class="icon-user" href="user/logout.php" title="Cerrar sesión">
            <img class="icon" src="assets/images/gui/user-no-eyes.png" alt="Salir">
          </a>
        <?php else: ?>
          <a class="icon-user" href="user/login.php" title="Iniciar sesión">
            <img class="icon" src="assets/images/gui/user-no-eyes.png" alt="Login">
          </a>
        <?php endif; ?>
        <!-- el icono de configuracion solo sale si es admin (rol 1) -->
        <?php if (isset($_SESSION["rol_id"]) && (int)$_SESSION["rol_id"] === 1): ?>
          <a class="icon-config" href="admin/admin.php" title="Consola Admin">
            <img class="icon" src="assets/images/gui/config.png" alt="Admin">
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

  <!-- pantalla de bienvenida con boton para entrar al catalogo -->
  <main>
    <section class="contenido-tienda">
      <nav class="descripcion">
        <p>Tienda digital de anomalías, criptozoología, reliquias prohibidas y mas.<br>ofertas los viernes!!!</p>
        <br>
        <a href="inicio/pagina-principal.php" class="boton-comprar" style="display:inline-block; width:auto; padding:12px 30px; text-decoration:none;">ENTRAR A THE VOID</a>
      </nav>
    </section>
  </main>

  <footer>
    <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
  </footer>
</body>
</html>