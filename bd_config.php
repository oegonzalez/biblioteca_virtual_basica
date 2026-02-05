<?php
$servidor = "localhost";
$usuarioBD = "root"; // Usuario correcto para la base de datos
$contrasenaBD = "";  // Contrase�a vac�a si no es necesaria
$nombreBD = "biblioteca"; // Nombre de la base de datos

// Crear conexi�n a la base de datos

  $conn= mysqli_connect($servidor, $usuarioBD, $contrasenaBD, $nombreBD);
  //verifica la conexion
  if ($conn->connect_error) 
  {
      die( $conn->connect_error); //matamos la conexion con mysqql
      echo "Error de conexion";
  }
	
?>
