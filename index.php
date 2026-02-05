<?php
include "bd_config.php";
include "PHP/funciones.php";

// Obtener configuraciones globales
$config = obtenerConfiguracion($conn);

// Determinar tema
$tema = isset($config['tema_aplicacion']) && $config['tema_aplicacion'] === 'oscuro' ? 'tema-oscuro' : 'tema-claro';

// Obtener géneros únicos
$generos = [];
$sqlGeneros = "SELECT DISTINCT genero FROM libros";
$resultGeneros = mysqli_query($conn, $sqlGeneros);

if ($resultGeneros) {
    while ($row = mysqli_fetch_assoc($resultGeneros)) {
        $generos[] = $row['genero'];
    }
    mysqli_free_result($resultGeneros);
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['nombre_aplicacion'] ?? 'Biblioteca Virtual'); ?> - Lector No Registrado</title>
    <link rel="stylesheet" href="css/lector_noRegistrado2.css">
</head>
<body class="<?php echo $tema; ?>">
    <header>
        <h1 id="inicio"><?php echo htmlspecialchars($config['nombre_aplicacion'] ?? 'Biblioteca Virtual'); ?></h1>
        <nav>
            <ul>
                <li><a href="PHP/login.php">Iniciar Sesión</a></li>
                <li><a href="PHP/registro.php">Registrarse</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <section id="catalogo">
            <h2>Catálogo de Libros</h2>
            <p>Explora el catálogo de libros disponibles en la biblioteca.</p>

            <!-- Formulario de búsqueda -->
            <form action="index.php" method="POST" id="busqueda">
                <input type="text" name="buscar" placeholder="Buscar libros..." 
                       value="<?php echo isset($_POST['buscar']) ? htmlspecialchars($_POST['buscar']) : ''; ?>">
                 
                       <!-- Select para filtrar por género -->
                 <select name="genero">
                    <option value="">Todos los géneros</option>
                    <?php foreach ($generos as $genero): ?>
                        <option value="<?php echo htmlspecialchars($genero); ?>" <?php echo isset($_POST['genero']) && $_POST['genero'] === $genero ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($genero); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Buscar</button>
            </form>

            <div id="lista-libros">
            <?php
                // Verificar si se envió una búsqueda
                if (isset($_POST['buscar']) || isset($_POST['genero'])) {
                    $busqueda = isset($_POST['buscar']) ? trim($_POST['buscar']) : '';
                    $genero = isset($_POST['genero']) ? $_POST['genero'] : '';

                    // Construir la consulta SQL
                    $sql = "SELECT * FROM libros WHERE (nombre LIKE ? OR autor LIKE ? OR genero LIKE ? OR anio LIKE ?)";
                    if (!empty($genero)) {
                        $sql .= " AND genero = ?";
                    }
                    $stmt = mysqli_prepare($conn, $sql);

                    if ($stmt) {
                        $busquedaParam = "%" . $busqueda . "%";
                        if (!empty($genero)) {
                            // Vincular parámetros para la consulta
                            mysqli_stmt_bind_param($stmt, "sssss", $busquedaParam, $busquedaParam, $busquedaParam, $busquedaParam, $genero);
                        } else {
                            mysqli_stmt_bind_param($stmt, "ssss", $busquedaParam, $busquedaParam, $busquedaParam, $busquedaParam);
                        }

                        mysqli_stmt_execute($stmt);
                        $resultados = mysqli_stmt_get_result($stmt);

                        if (mysqli_num_rows($resultados) > 0) {
                            while ($libro = mysqli_fetch_assoc($resultados)) {
                                echo "<div class='resultado'>";
                                echo "<div class='campo'><strong>Nombre:</strong> " . htmlspecialchars($libro['nombre']) . "</div>";
                                echo "<div class='campo'><strong>Autor:</strong> " . htmlspecialchars($libro['autor']) . "</div>";
                                echo "<div class='campo'><strong>Género:</strong> " . htmlspecialchars($libro['genero']) . "</div>";
                                echo "<div class='campo'><strong>Año:</strong> " . htmlspecialchars($libro['anio']) . "</div>";
                                echo "</div>";
                            }
                        } else {
                            echo "<p>No se encontraron resultados.</p>";
                        }

                        mysqli_stmt_close($stmt);
                    } else {
                        echo "<p>Error al preparar la consulta: " . mysqli_error($conn) . "</p>";
                    }
                }
            ?>
            </div>
        </section>
    </main>
</body>
</html>
