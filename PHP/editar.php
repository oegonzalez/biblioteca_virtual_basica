<?php
session_start();
include "bd_config.php"; // Conexión a la base de datos

// Verificar si el usuario tiene sesión activa y es administrador
if ((!isset($_SESSION['nombre_usuario']) || !isset($_SESSION['correo_electronico'])) || $_SESSION['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Verificar si se ha proporcionado el nombre del usuario a editar
if (!isset($_GET['nombre_usuario'])) {
    header("Location: mantenimiento.php");
    exit();
}

$nombreUsuarioActual = $_GET['nombre_usuario'];

// Obtener los datos del usuario
$stmt = $conn->prepare("SELECT nombre_usuario, correo_electronico, tipo FROM usuarios WHERE nombre_usuario = ?");
$stmt->bind_param('s', $nombreUsuarioActual);
$stmt->execute();
$result = $stmt->get_result();
$usuario = $result->fetch_assoc();

if (!$usuario) {
    header("Location: mantenimiento.php");
    exit();
}

// Procesar el formulario al enviar
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nuevoNombreUsuario = $_POST['nombre_usuario'];
    $nuevoCorreoElectronico = $_POST['correo_electronico'];
    $nuevoTipo = $_POST['tipo'];

    // Verificar si el nombre de usuario o correo ya existen (excluyendo el actual)
    $stmtVerificar = $conn->prepare(
        "SELECT COUNT(*) AS total FROM usuarios WHERE (nombre_usuario = ? OR correo_electronico = ?) AND nombre_usuario != ?"
    );
    $stmtVerificar->bind_param('sss', $nuevoNombreUsuario, $nuevoCorreoElectronico, $nombreUsuarioActual);
    $stmtVerificar->execute();
    $resultadoVerificar = $stmtVerificar->get_result()->fetch_assoc();

    if ($resultadoVerificar['total'] > 0) {
        $error = "El nombre de usuario o correo electrónico ya existen.";
    } else {
        // Actualizar los datos del usuario
        $stmtActualizar = $conn->prepare(
            "UPDATE usuarios SET nombre_usuario = ?, correo_electronico = ?, tipo = ? WHERE nombre_usuario = ?"
        );
        $stmtActualizar->bind_param('ssss', $nuevoNombreUsuario, $nuevoCorreoElectronico, $nuevoTipo, $nombreUsuarioActual);

        if ($stmtActualizar->execute()) {
            $mensaje = "Usuario actualizado correctamente.";
            $nombreUsuarioActual = $nuevoNombreUsuario; // Actualizar el nombre para futuras operaciones
        } else {
            $error = "Error al actualizar los datos.";
        }
        $stmtActualizar->close();
    }
    $stmtVerificar->close();
}

// Cerrar conexión
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Usuario</title>
    <link rel="stylesheet" href="../css/mantenimiento.css">
</head>
<body>
    <header>
        <h1>Editar Usuario</h1>
    </header>
    <main>
        <section>
            <h2>Modificar Datos del Usuario</h2>

            <?php if (isset($mensaje)) echo "<p class='mensaje'>$mensaje</p>"; ?>
            <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

            <form method="POST" action="editar.php?nombre_usuario=<?= urlencode($nombreUsuarioActual) ?>">
                <label for="nombre_usuario">Nombre de Usuario:</label>
                <input type="text" id="nombre_usuario" name="nombre_usuario" value="<?= htmlspecialchars($usuario['nombre_usuario']) ?>" required><br><br>

                <label for="correo_electronico">Correo Electrónico:</label>
                <input type="email" id="correo_electronico" name="correo_electronico" value="<?= htmlspecialchars($usuario['correo_electronico']) ?>" required><br><br>

                <label for="tipo">Tipo de Usuario:</label>
                <select id="tipo" name="tipo" required>
                    <option value="lector" <?= $usuario['tipo'] === 'lector' ? 'selected' : '' ?>>Lector</option>
                    <option value="bibliotecario" <?= $usuario['tipo'] === 'bibliotecario' ? 'selected' : '' ?>>Bibliotecario</option>
                    <option value="admin" <?= $usuario['tipo'] === 'admin' ? 'selected' : '' ?>>Administrador</option>
                </select><br><br>

                <button type="submit" onsubmit="return confirmarEliminacion('<?= $usuario['nombre_usuario'] ?>')">Guardar Cambios</button><br><br>
            </form>

            <a href="mantenimiento.php" class="volver">Volver al Mantenimiento</a>
        </section>
    </main>

    
    <script>
        function confirmarEliminacion(nombreUsuario) {
            return confirm(`¿Estás seguro de que deseas eliminar al usuario: ${nombreUsuario}?`);
        }
    </script>
</body>
</html>
