<?php
session_start();
require_once "../conexion.php";

if (!isset($_SESSION["usuario_id"]) || (int)$_SESSION["rol_id"] !== 1) {
    header("Location: ../user/login.php");
    exit();
}

$mensaje = "";
$tipo_mensaje = "ok";
$estados_validos = ["En espera", "Procesado", "Entregado"];

// Actualizar el estado del pedido completo
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "cambiar_estado") {
    $pedido_id = (int)($_POST["pedido_id"] ?? 0);
    $nuevo_estado = trim($_POST["nuevo_estado"] ?? "");

    if ($pedido_id > 0 && in_array($nuevo_estado, $estados_validos, true)) {
        $stmt = mysqli_prepare($conexion, "UPDATE pedidos SET estado = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $nuevo_estado, $pedido_id);
        if (mysqli_stmt_execute($stmt)) {
            $mensaje = "Pedido #" . $pedido_id . " actualizado a: " . $nuevo_estado . ".";
        } else {
            $mensaje = "Error al actualizar el estado del pedido.";
            $tipo_mensaje = "error";
        }
        mysqli_stmt_close($stmt);
    }
}

// Consultar todos los pedidos agrupados por ID de orden
$sql_pedidos = "SELECT ped.id AS pedido_id, ped.destinatario, ped.direccion, ped.envio, ped.total, ped.estado, ped.fecha,
                       u.nombre AS cliente_nombre, u.email AS cliente_email
                FROM pedidos ped
                INNER JOIN usuarios u ON ped.usuario_id = u.id
                ORDER BY ped.id DESC";
$resultado_pedidos = mysqli_query($conexion, $sql_pedidos);

// Preparar consulta para traer los productos de cada pedido
$stmt_items = mysqli_prepare($conexion, "SELECT v.cantidad, v.total AS subtotal_item, p.nombre, p.imagen
                                         FROM ventas v
                                         INNER JOIN productos p ON v.producto_id = p.id
                                         WHERE v.pedido_id = ?");

// Resumen general
$res_totales = mysqli_query($conexion, "SELECT COUNT(*) AS num_pedidos, COALESCE(SUM(total), 0) AS ingresos_totales FROM pedidos");
$stats_ventas = mysqli_fetch_assoc($res_totales);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Pedidos - THE VOID</title>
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
        .tarjeta-db {
            margin: 25px auto;
            width: 95%;
            max-width: 1250px;
            height: auto;
        }
        .tabla-db {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            font-size: 14px;
        }
        .tabla-db th, .tabla-db td {
            border: 1px solid #00ff66;
            padding: 10px 8px;
            text-align: left;
            vertical-align: middle;
        }
        .tabla-db th {
            background-color: #0b3018;
            color: #fff34d;
        }
        .item-pedido-fila {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 6px;
            padding-bottom: 6px;
            border-bottom: 1px dotted #1b4d2b;
        }
        .item-pedido-fila:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        .item-pedido-fila img {
            width: 38px;
            height: 38px;
            object-fit: contain;
            background: #000;
            border: 1px solid #00ff66;
            flex-shrink: 0;
        }
        .resumen-ventas-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: #041d0e;
            border: 1px dashed #fff34d;
            padding: 10px 16px;
            margin-bottom: 14px;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 14px;
            color: #a3ff70;
        }
        .grupo-botones-estado {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        .btn-estado {
            padding: 5px 10px;
            font-family: inherit;
            font-weight: bold;
            font-size: 11px;
            cursor: pointer;
            border: 1px solid #000;
            opacity: 0.45;
            transition: all 0.2s;
            text-align: center;
        }
        .btn-estado:hover {
            opacity: 0.85;
        }
        .btn-est-espera { background-color: #ff0055; color: #ffffff; }
        .btn-est-procesado { background-color: #fff34d; color: #020b05; }
        .btn-est-entregado { background-color: #00ff66; color: #020b05; }
        .btn-estado.activo {
            opacity: 1;
            outline: 2px solid #ffffff;
            box-shadow: 0 0 8px rgba(255, 255, 255, 0.5);
        }
        .btn-volver-admin {
            background-color: #0b3018;
            color: #fff34d;
            border: 1.5px solid #fff34d;
            padding: 8px 18px;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            margin: 12px auto 0 auto;
        }
        .btn-volver-admin:hover {
            background-color: #fff34d;
            color: #020b05;
        }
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
                <a class="icon-user icon-user-logout" href="../user/logout.php" title="Cerrar Sesión">
                    <img class="icon" src="../assets/images/gui/user-no-eyes.png" alt="Cerrar Sesión">
                    <span class="texto-cerrar-sesion">Cerrar sesión</span>
                </a>
                <a href="admin.php" title="Consola Admin">
                    <img class="icon" src="../assets/images/gui/config.png" alt="Admin">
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
        <p class="welcome">Gestión de Pedidos y Despachos | Admin: <strong><?php echo htmlspecialchars($_SESSION["nombre"]); ?></strong></p>

        <?php if (!empty($mensaje)): ?>
            <p class="welcome" style="color: <?php echo $tipo_mensaje === 'ok' ? '#00ff66' : '#ff0055'; ?>; border-color: <?php echo $tipo_mensaje === 'ok' ? '#00ff66' : '#ff0055'; ?>;">
                <?php echo htmlspecialchars($mensaje); ?>
            </p>
        <?php endif; ?>

        <section class="contenido-admin">
            <h2>Pedidos Realizados</h2>

            <div style="text-align:center;">
                <a href="admin.php" class="btn-volver-admin">&larr; Volver a Consola de Administración</a>
            </div>

            <article class="tarjeta-db">
                <h2>Historial de Órdenes Agrupadas</h2>

                <div class="resumen-ventas-bar">
                    <span>Total de pedidos: <strong style="color:#fff34d;"><?php echo (int)$stats_ventas["num_pedidos"]; ?></strong></span>
                    <span>Ingresos totales: <strong style="color:#b7ff3c; font-size:16px;">$<?php echo number_format((float)$stats_ventas["ingresos_totales"], 2); ?> MXN</strong></span>
                </div>

                <section class="datos-db" style="overflow-x:auto;">
                    <table class="tabla-db">
                        <thead>
                            <tr>
                                <th>ID Compra</th>
                                <th>Cliente</th>
                                <th>Productos del Pedido</th>
                                <th>Dirección de Entrega</th>
                                <th>Total</th>
                                <th>Estado del Pedido</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($resultado_pedidos && mysqli_num_rows($resultado_pedidos) > 0): ?>
                                <?php while ($ped = mysqli_fetch_assoc($resultado_pedidos)): ?>
                                    <?php
                                        $pid = (int)$ped["pedido_id"];
                                        $estado = $ped["estado"] ?: "En espera";

                                        mysqli_stmt_bind_param($stmt_items, "i", $pid);
                                        mysqli_stmt_execute($stmt_items);
                                        $res_items = mysqli_stmt_get_result($stmt_items);
                                    ?>
                                    <tr>
                                        <td style="color:#fff34d; font-weight:bold; font-size:16px;">
                                            #<?php echo $pid; ?><br>
                                            <span style="font-size:11px; color:#79ab84; font-weight:normal;"><?php echo htmlspecialchars($ped["fecha"]); ?></span>
                                        </td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($ped["cliente_nombre"]); ?></strong><br>
                                            <span style="font-size:12px; color:#79ab84;"><?php echo htmlspecialchars($ped["cliente_email"]); ?></span>
                                        </td>
                                        <td>
                                            <?php while ($it = mysqli_fetch_assoc($res_items)): ?>
                                                <div class="item-pedido-fila">
                                                    <img src="../<?php echo htmlspecialchars($it["imagen"]); ?>" alt="Producto">
                                                    <div>
                                                        <strong style="color:#fff34d;"><?php echo (int)$it["cantidad"]; ?>x</strong>
                                                        <?php echo htmlspecialchars($it["nombre"]); ?><br>
                                                        <span style="font-size:11px; color:#79ab84;">($<?php echo number_format((float)$it["subtotal_item"], 2); ?>)</span>
                                                    </div>
                                                </div>
                                            <?php endwhile; ?>
                                        </td>
                                        <td style="max-width: 260px; font-size: 13px; line-height: 1.4; color: #d6ffe0;">
                                            <strong style="color:#a3ff70;">Recibe: <?php echo htmlspecialchars($ped["destinatario"]); ?></strong><br>
                                            <?php echo htmlspecialchars($ped["direccion"]); ?>
                                        </td>
                                        <td style="color:#b7ff3c; font-weight:bold;">
                                            $<?php echo number_format((float)$ped["total"], 2); ?><br>
                                            <span style="font-size:11px; color:#fff34d; font-weight:normal;">(Envío: $<?php echo number_format((float)$ped["envio"], 2); ?>)</span>
                                        </td>
                                        <td>
                                            <form method="POST" action="pedidos.php" class="grupo-botones-estado">
                                                <input type="hidden" name="accion" value="cambiar_estado">
                                                <input type="hidden" name="pedido_id" value="<?php echo $pid; ?>">

                                                <button type="submit" name="nuevo_estado" value="En espera" class="btn-estado btn-est-espera <?php echo $estado === 'En espera' ? 'activo' : ''; ?>">
                                                    <?php echo $estado === 'En espera' ? '✔ En espera' : 'En espera'; ?>
                                                </button>
                                                <button type="submit" name="nuevo_estado" value="Procesado" class="btn-estado btn-est-procesado <?php echo $estado === 'Procesado' ? 'activo' : ''; ?>">
                                                    <?php echo $estado === 'Procesado' ? '✔ Procesado' : 'Procesado'; ?>
                                                </button>
                                                <button type="submit" name="nuevo_estado" value="Entregado" class="btn-estado btn-est-entregado <?php echo $estado === 'Entregado' ? 'activo' : ''; ?>">
                                                    <?php echo $estado === 'Entregado' ? '✔ Entregado' : 'Entregado'; ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align:center;">Aún no se ha realizado ningún pedido.</td>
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
<?php mysqli_stmt_close($stmt_items); ?>