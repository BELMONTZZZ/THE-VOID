<?php
// iniciamos secion para leer los datos de la compra recien echa
session_start();

// agarramos la info del ticket y la borramos de sesion para que no se duplique al recargar
$orden = $_SESSION["orden_compra"] ?? null;
unset($_SESSION["orden_compra"]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>THE VOID - Orden de Compra</title>
  <link rel="stylesheet" href="agradecimiento.css">
  <style>
    /* recuadro punteado donde resalta el id unico de la compra */
    .banner-id-compra {
      border: 1.5px dashed #00ff66;
      background-color: #02160a;
      padding: 12px 24px;
      color: #fff34d;
      font-size: 20px;
      font-weight: bold;
      margin: 12px auto;
      max-width: 720px;
      width: 100%;
      box-sizing: border-box;
      text-align: center;
      box-shadow: 0 0 12px rgba(0, 255, 102, 0.25);
    }
    /* caja principal del comprobante o orden de compra */
    .ticket-orden {
      background-color: #021208;
      border: 2px solid #00ff66;
      padding: 22px;
      margin: 18px auto;
      max-width: 720px;
      width: 100%;
      text-align: left;
      box-shadow: 0 0 18px rgba(0, 255, 102, 0.25);
      box-sizing: border-box;
    }
    .ticket-cabecera {
      display: flex;
      justify-content: space-between;
      align-items: center;
      border-bottom: 1.5px dashed #00ff66;
      padding-bottom: 10px;
      margin-bottom: 14px;
      flex-wrap: wrap;
      gap: 8px;
    }
    .ticket-cabecera h3 {
      color: #fff34d;
      margin: 0;
      font-size: 18px;
    }
    .ticket-folio {
      background-color: #0b3018;
      border: 1px solid #fff34d;
      color: #fff34d;
      padding: 4px 10px;
      font-weight: bold;
      font-size: 14px;
    }
    /* cuadro con la direccion y datos de entrega */
    .ticket-datos-envio {
      background-color: #041d0e;
      border-left: 3px solid #00ff66;
      padding: 10px 14px;
      margin-bottom: 16px;
      font-size: 13px;
      line-height: 1.5;
      color: #d6ffe0;
    }
    /* tabla con el desglose de productos comprados */
    .tabla-ticket {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 14px;
      font-size: 13px;
    }
    .tabla-ticket th, .tabla-ticket td {
      border-bottom: 1px solid #164726;
      padding: 7px 6px;
    }
    .tabla-ticket th {
      color: #fff34d;
      text-align: left;
      border-bottom: 1.5px solid #00ff66;
    }
    .ticket-totales {
      text-align: right;
      font-size: 14px;
      line-height: 1.6;
      color: #a3ff70;
    }
    .ticket-totales .gran-total {
      font-size: 19px;
      color: #b7ff3c;
      font-weight: bold;
      margin-top: 4px;
    }
  </style>
</head>
<body>

  <main class="pantalla-principal">
    <section class="contenido-tienda">
      <!-- encabezado con logo y nombre del cliente -->
      <header class="encabezado">
        <a href="../inicio/pagina-principal.php" style="text-decoration:none;">
          <h1>THE VOID.com</h1>
        </a>
        <aside class="etiqueta-discrecion">
          <?php echo isset($_SESSION["nombre"]) ? htmlspecialchars($_SESSION["nombre"]) : "se recomienda discrecion"; ?>
        </aside>
      </header>

      <!-- botones para ir a las categorias -->
      <nav class="barra-categorias">
        <a href="../categoria.php?cat=<?php echo urlencode('Reliquias Históricas'); ?>" class="boton-categoria" style="text-decoration:none; text-align:center;">RELIQUIAS<br>HISTÓRICAS</a>
        <a href="../categoria.php?cat=<?php echo urlencode('Objetos Malditos'); ?>" class="boton-categoria" style="text-decoration:none; text-align:center;">OBJETOS<br>MALDITOS</a>
        <a href="../categoria.php?cat=<?php echo urlencode('Tecnología Robada'); ?>" class="boton-categoria" style="text-decoration:none; text-align:center;">TECNOLOGIA<br>ROBADA</a>
        <a href="../categoria.php?cat=<?php echo urlencode('Seres y Objetos Multidimensionales'); ?>" class="boton-categoria" style="text-decoration:none; text-align:center;">SERES Y OBJETOS<br>MULTIDIMENSIONALES</a>
      </nav>

      <section>
        <h2>Gracias por tu compra<?php echo isset($_SESSION["nombre"]) ? ", " . htmlspecialchars($_SESSION["nombre"]) : ""; ?></h2>

        <!-- si existe la orden en sesion dibujamos el id y todo el ticket -->
        <?php if ($orden): ?>
          <div class="banner-id-compra">
            ID DE COMPRA REGISTRADO: #<?php echo (int)$orden["pedido_id"]; ?>
          </div>

          <article class="ticket-orden">
            <div class="ticket-cabecera">
              <h3>ORDEN DE COMPRA OFICIAL</h3>
              <span class="ticket-folio">
                ID COMPRA: #<?php echo (int)$orden["pedido_id"]; ?>
              </span>
            </div>

            <!-- datos de a donde va el paquete -->
            <div class="ticket-datos-envio">
              <p style="margin:0;"><strong>Fecha de emisión:</strong> <?php echo htmlspecialchars($orden["fecha"]); ?></p>
              <p style="margin:0;"><strong>Destinatario:</strong> <?php echo htmlspecialchars($orden["destinatario"]); ?></p>
              <p style="margin:0;"><strong>Dirección de entrega:</strong> <?php echo htmlspecialchars($orden["direccion"]); ?></p>
            </div>

            <!-- lista de articulos que venian en esa orden -->
            <table class="tabla-ticket">
              <thead>
                <tr>
                  <th>Anomalía</th>
                  <th style="text-align:center;">Cant.</th>
                  <th style="text-align:right;">Precio Unit.</th>
                  <th style="text-align:right;">Subtotal</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($orden["items"] as $item): ?>
                  <tr>
                    <td><?php echo htmlspecialchars($item["nombre"]); ?></td>
                    <td style="text-align:center;"><?php echo (int)$item["cantidad"]; ?></td>
                    <td style="text-align:right;">$<?php echo number_format((float)$item["precio"], 2); ?></td>
                    <td style="text-align:right;">$<?php echo number_format((float)$item["subtotal"], 2); ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>

            <!-- sumatoria final con envio -->
            <div class="ticket-totales">
              <div>Subtotal: <strong>$<?php echo number_format((float)$orden["subtotal"], 2); ?></strong></div>
              <div>Envío blindado: <strong>$<?php echo number_format((float)$orden["envio"], 2); ?></strong></div>
              <div class="gran-total">TOTAL PAGADO: $<?php echo number_format((float)$orden["total"], 2); ?> MXN</div>
            </div>
          </article>
        <?php endif; ?>

        <p>Tu pedido ha sido registrado en la base de datos y está siendo preparado para despacho.</p>
        <a href="../inicio/pagina-principal.php" class="boton-volver">Volver a la tienda</a>
      </section>
    </section>
  </main>

  <footer class="pie-pagina">
    <p class="pie-de-pagina">© 2026 THE VOID.com. Todos los derechos reservados.</p>
  </footer>

</body>
</html>