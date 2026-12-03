
<?php
//esto pues es lo que establece la conexion con la base de datos THE-VOID aqui abajo se piden los datos para poderse conectar directamente a sql
$servidor = "localhost";
$usuario = "root";
$password = "";
$base_datos = "THE_VOID";
//y aqui se envian en este orden para que se pueda establecer la conexion con la DB
$conexion = new mysqli($servidor, $usuario, $password, $base_datos);

if ($conexion->connect_error) {
    die("Error de conexión: " . $conexion->connect_error);
}
?>
