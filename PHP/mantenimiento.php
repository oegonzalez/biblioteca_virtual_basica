<?php
session_start();
include "bd_config.php"; // Conexión a la base de datos

// Verificar si el usuario tiene sesión activa y es administrador
if ((!isset($_SESSION['nombre_usuario']) || !isset($_SESSION['correo_electronico'])) || $_SESSION['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Variables para filtros y paginación
$filtro = isset($_GET['filtro']) ? $_GET['filtro'] : 'todos';
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$usuariosPorPagina = 10;
$offset = ($pagina - 1) * $usuariosPorPagina;

// Consulta para obtener los usuarios
$sqlFiltro = $filtro !== 'todos' ? "WHERE tipo = ?" : "";
$sql = "SELECT nombre_usuario, correo_electronico, tipo FROM usuarios $sqlFiltro LIMIT ? OFFSET ?";
$stmt = $conn->prepare($sql);

// Vincular parámetros si hay filtro
if ($filtro !== 'todos') {
    $stmt->bind_param('sii', $filtro, $usuariosPorPagina, $offset);
} else {
    $stmt->bind_param('ii', $usuariosPorPagina, $offset);
}
$stmt->execute();
$result = $stmt->get_result();

// Contar el total de usuarios para la paginación
$sqlConteo = "SELECT COUNT(*) AS total FROM usuarios $sqlFiltro";
$stmtConteo = $conn->prepare($sqlConteo);
if ($filtro !== 'todos') {
    $stmtConteo->bind_param('s', $filtro);
}
$stmtConteo->execute();
$totalUsuarios = $stmtConteo->get_result()->fetch_assoc()['total'];
$totalPaginas = ceil($totalUsuarios / $usuariosPorPagina);

// Manejar la eliminación de usuarios
if (isset($_POST['eliminar'])) {
    $nombreUsuario = $_POST['nombre_usuario'];

    // Evitar que un admin se elimine a sí mismo
    if ($nombreUsuario === $_SESSION['nombre_usuario']) {
        $error = "No puedes eliminarte a ti mismo.";
    } else {
        $stmtEliminar = $conn->prepare("DELETE FROM usuarios WHERE nombre_usuario = ?");
        $stmtEliminar->bind_param('s', $nombreUsuario);
        if ($stmtEliminar->execute()) {
            $mensaje = "Usuario eliminado correctamente.";
        } else {
            $error = "Error al eliminar al usuario.";
        }
        $stmtEliminar->close();
    }
}

// Cerrar conexión
$stmt->close();
$stmtConteo->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mantenimiento de Usuarios</title>
    <link rel="stylesheet" href="../css/mantenimiento.css">
    <script>
        function confirmarEliminacion(nombreUsuario) {
            return confirm(`¿Estás seguro de que deseas eliminar al usuario: ${nombreUsuario}?`);
        }
    </script>
</head>
<body>
    <header>
        <h1>Panel de Mantenimiento de Usuarios</h1>
    </header>
    <main>
        <section>
            <h2>Usuarios</h2>
            <form method="GET" action="mantenimiento.php">
                <label for="filtro">Filtrar por tipo de usuario:</label>
                <select name="filtro" id="filtro" onchange="this.form.submit()">
                    <option value="todos" <?= $filtro === 'todos' ? 'selected' : '' ?>>Todos</option>
                    <option value="lector" <?= $filtro === 'lector' ? 'selected' : '' ?>>Lector</option>
                    <option value="bibliotecario" <?= $filtro === 'bibliotecario' ? 'selected' : '' ?>>Bibliotecario</option>
                    <option value="admin" <?= $filtro === 'admin' ? 'selected' : '' ?>>Administrador</option>
                </select>
            </form>

            <?php if (isset($mensaje)) echo "<p class='mensaje'>$mensaje</p>"; ?>
            <?php if (isset($error)) echo "<p class='error'>$error</p>"; ?>

            <table>
                <thead>
                    <tr>
                        <th>Nombre de Usuario</th>
                        <th>Correo Electrónico</th>
                        <th>Tipo</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($usuario = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($usuario['nombre_usuario']) ?></td>
                            <td><?= htmlspecialchars($usuario['correo_electronico']) ?></td>
                            <td><?= htmlspecialchars($usuario['tipo']) ?></td>
                            <td>
                                <a href="editar.php?nombre_usuario=<?= urlencode($usuario['nombre_usuario']) ?>" class="editar">Editar</a>
                                <form method="POST" style="display:inline;" onsubmit="return confirmarEliminacion('<?= $usuario['nombre_usuario'] ?>')">
                                    <input type="hidden" name="nombre_usuario" value="<?= $usuario['nombre_usuario'] ?>">
                                    <button type="submit" name="eliminar">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>

            <!-- Paginación -->
            <div class="paginacion">
                <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                    <a href="mantenimiento.php?filtro=<?= urlencode($filtro) ?>&pagina=<?= $i ?>" <?= $i === $pagina ? 'class="activo"' : '' ?>>
                        <?= $i ?>
                    </a>
                <?php endfor; ?>
            </div>
            <a href="agregar.php">Agregar Usuario</a><br><br>
            <a href="admin.php">Volver a Página de Administrador</a>
        </section>
    </main>
</body>
</html>
