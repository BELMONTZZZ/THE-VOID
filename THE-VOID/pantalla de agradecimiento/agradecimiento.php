<?php
session_start();

$ids_compra = $_SESSION["ids_compra"] ?? [];
// Limpiamos la variable para que no se quede pegada si entra después sin comprar
unset($_SESSION["ids_compra"]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>THE VOID - Compra Confirmada</title>
  <link rel="stylesheet" href="agradecimiento.css">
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
      <section>
        <h2>Gracias por tu compra<?php echo isset($_SESSION["nombre"]) ? ", " . htmlspecialchars($_SESSION["nombre"]) : ""; ?></h2>

        <?php if (!empty($ids_compra)): ?>
          <p style="border: 1.5px dashed #00ff66; background-color: #02160a; padding: 12px 24px; color: #fff34d; font-size: 18px; font-weight: bold;">
            <?php if (count($ids_compra) === 1): ?>
              ID DE COMPRA REGISTRADO: #<?php echo (int)$ids_compra[0]; ?>
            <?php else: ?>
              IDs DE COMPRA REGISTRADOS: #<?php echo implode(", #", array_map("intval", $ids_compra)); ?>
            <?php endif; ?>
          </p>
        <?php endif; ?>

        <p>Tu pedido ha sido recibido y está siendo procesado.</p>
        <p>Continúa navegando en nuestros productos</p>
        <a href="../inicio/pagina-principal.php" class="boton-volver">Volver a la tienda</a>
      </section>
    </section>
  </main>

  <footer class="pie-pagina">
    <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
  </footer>

</body>
</html>