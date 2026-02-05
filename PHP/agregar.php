<?php
session_start();
include "bd_config.php"; // Conexión a la base de datos

// Verificar si el usuario tiene sesión activa y es administrador
if ((!isset($_SESSION['nombre_usuario']) || !isset($_SESSION['correo_electronico'])) || $_SESSION['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Procesar el formulario al enviar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevoNombreUsuario = $_POST['nombre_usuario'];
    $nuevoCorreoElectronico = $_POST['correo_electronico'];
    $nuevaContrasena = $_POST['contrasena'];
    $nuevoTipo = $_POST['tipo'];

    // Verificar si el nombre de usuario o correo ya existen
    $stmtVerificar = $conn->prepare(
        "SELECT COUNT(*) AS total FROM usuarios WHERE nombre_usuario = ? OR correo_electronico = ?"
    );
    $stmtVerificar->bind_param('ss', $nuevoNombreUsuario, $nuevoCorreoElectronico);
    $stmtVerificar->execute();
    $resultadoVerificar = $stmtVerificar->get_result()->fetch_assoc();

    if ($resultadoVerificar['total'] > 0) {
        $error = "El nombre de usuario o correo electrónico ya existen.";
    } else {
        // Insertar los nuevos datos del usuario
        $stmtInsertar = $conn->prepare(
            "INSERT INTO usuarios (nombre_usuario, correo_electronico, contrasena, tipo) VALUES (?, ?, ?, ?)"
        );
        $stmtInsertar->bind_param('ssss', $nuevoNombreUsuario, $nuevoCorreoElectronico, $nuevaContrasena, $nuevoTipo);

        if ($stmtInsertar->execute()) {
            $mensaje = "Usuario agregado correctamente.";
        } else {
            $error = "Error al agregar los datos.";
        }
        $stmtInsertar->close();
    }
    $stmtVerificar->close();
}

// Cerrar conexión
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agregar Usuario</title>
    <link rel="stylesheet" href="../css/mantenimiento.css">
</head>
<body>
    <header>
        <h1>Agregar Usuario</h1>
    </header>
    <main>
        <section>
            <h2>Ingresar Datos del Nuevo Usuario</h2>

            <?php if (isset($mensaje)) echo "<p class='mensaje'>$mensaje</p>"; ?>
            <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

            <form method="POST" action="agregar.php">
                <label for="nombre_usuario">Nombre de Usuario:</label>
                <input type="text" id="nombre_usuario" name="nombre_usuario" required><br><br>

                <label for="correo_electronico">Correo Electrónico:</label>
                <input type="email" id="correo_electronico" name="correo_electronico" required><br><br>

                <label for="contrasena">Contraseña:</label>
                <input type="password" id="contrasena" name="contrasena" required><br><br>

                <label for="tipo">Tipo de Usuario:</label>
                <select id="tipo" name="tipo" required>
                    <option value="lector">Lector</option>
                    <option value="bibliotecario">Bibliotecario</option>
                    <option value="admin">Administrador</option>
                </select><br><br>

                <button type="submit">Agregar Usuario</button><br><br>
            </form>

            <a href="mantenimiento.php" class="volver">Volver al Mantenimiento</a>
        </section>
    </main>
</body>
</html>
