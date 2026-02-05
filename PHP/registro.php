<?php
include "bd_config.php";
include "funciones.php";

// Obtener configuraciones globales
$config = obtenerConfiguracion($conn);

// Determinar tema
$tema = isset($config['tema_aplicacion']) && $config['tema_aplicacion'] === 'oscuro' ? 'tema-oscuro' : 'tema-claro';

// Verificar si el formulario ha sido enviado
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recoger los datos del formulario
    $correo = $_POST['correo'];
    $usuario = $_POST['usuario'];
    $contrasena = $_POST['contrasena'];
    $repetirContrasena = $_POST['repetirContrasena'];

    // Validación de las contraseñas
    if ($contrasena !== $repetirContrasena) {
        echo "Las contraseñas no coinciden.";
    } else {
        // Establecer el tipo de usuario como 'lector'
        $tipo = "lector";

        // Preparar la consulta SQL para insertar los datos
        $stmt = $conn->prepare("INSERT INTO usuarios (correo_electronico, nombre_usuario, contrasena, tipo) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $correo, $usuario, $contrasena, $tipo);

        // Ejecutar la consulta
        if ($stmt->execute()) {
            echo "<script>
                    alert('Registro exitoso. Puedes iniciar sesión ahora.');
                    window.location.href = 'login.php';
                  </script>";
        } else {
            echo "Error: " . $stmt->error;
        }

        // Cerrar la declaración
        $stmt->close();
    }
}

// Cerrar la conexión
$conn->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($config['nombre_aplicacion'] ?? 'Biblioteca Virtual'); ?> - Registro</title>
    <link rel="stylesheet" href="../css/registro.css">
</head>
<body class="<?php echo $tema; ?>">
    <header>
        <h1>Registro <?php echo htmlspecialchars($config['nombre_aplicacion'] ?? 'Biblioteca Virtual'); ?></h1>
    </header>

    <main>
        <section id="formulario-registro">
            <h2>Crea tu cuenta</h2>
            <form action="registro.php" method="POST">
                <div class="campo">
                    <label for="correo">Correo electrónico:</label>
                    <input type="email" id="correo" name="correo" required>
                </div>
                <div class="campo">
                    <label for="usuario">Nombre de usuario:</label>
                    <input type="text" id="usuario" name="usuario" required>
                </div>
                <div class="campo">
                    <label for="contrasena">Contraseña:</label>
                    <input type="password" id="contrasena" name="contrasena" required>
                    <button type="button" id="togglePassword">Mostrar</button>
                </div>
                <div class="campo">
                    <label for="repetirContrasena">Repetir contraseña:</label>
                    <input type="password" id="repetirContrasena" name="repetirContrasena" required>
                    <button type="button" id="toggleRepeatPassword">Mostrar</button>
                </div>
                <div class="boton-login">
                    <button type="submit" class="btn">Registrarse</button>
                </div>
                <div class="botones">
                    <p>¿Ya tienes cuenta? <a href="login.php">Iniciar sesión</a></p>
                    <p><a href="../index.php">Inicio</a></p>
                </div>
            </form>
        </section>
    </main>

    <footer>
        <p>&copy; 2024 Biblioteca Virtual. Todos los derechos reservados.</p>
    </footer>

    <script>
        // Script para mostrar u ocultar la contraseña
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordField = document.getElementById('contrasena');
            const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordField.setAttribute('type', type);
            this.textContent = type === 'password' ? 'Mostrar' : 'Ocultar';
        });

        // Script para mostrar u ocultar la repetición de la contraseña
        document.getElementById('toggleRepeatPassword').addEventListener('click', function() {
            const repeatPasswordField = document.getElementById('repetirContrasena');
            const type = repeatPasswordField.getAttribute('type') === 'password' ? 'text' : 'password';
            repeatPasswordField.setAttribute('type', type);
            this.textContent = type === 'password' ? 'Mostrar' : 'Ocultar';
        });
    </script>
</body>
</html>
