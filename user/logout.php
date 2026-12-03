<?php
// agarramos la secion que ya esta abierta
session_start();

// vaciamos todos los datos y destruimos la secion
$_SESSION = [];
session_destroy();

// regresa a la pagna principal
header("Location: ../inicio/pagina-principal.php");
exit();
?>