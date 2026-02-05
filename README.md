# Biblioteca Virtual

Este proyecto es una aplicación web sencilla para la gestión de una biblioteca virtual. Permite a los usuarios buscar libros en el catálogo, y cuenta con funcionalidades de registro e inicio de sesión para diferentes roles de usuario (administradores, bibliotecarios, usuarios registrados).

## Descripción

La aplicación está desarrollada en PHP nativo y utiliza una base de datos MySQL. Ofrece una interfaz para que los visitantes puedan consultar el catálogo de libros disponibles, filtrar por género y realizar búsquedas por nombre o autor.

### Funcionalidades Principales
- **Catálogo Público**: Búsqueda y filtrado de libros por título, autor, género y año.
- **Gestión de Usuarios**: Registro y autenticación de usuarios.
- **Roles**:
  - **Administrador**: Gestión completa del sistema (`admin.php`).
  - **Bibliotecario**: Gestión de libros y préstamos (`bibliotecario.php`).
  - **Usuario Registrado**: Acceso a perfil y préstamos (`registrado.php`).

## Estructura del Proyecto

Archivos y directorios importantes:

- **`index.php`**: Página principal de la aplicación pública. Muestra el catálogo y el buscador.
- **`bd_config.php`**: Archivo de configuración para la conexión a la base de datos MySQL.
- **`biblioteca.sql`**: Script SQL para crear la estructura de la base de datos e importar datos de prueba.
- **`instalar_aplicacion.html`**: Guía básica original de instalación.
- **`PHP/`**: Directorio que contiene la lógica del backend y las páginas de los diferentes roles.
  - `login.php`: Página de inicio de sesión.
  - `registro.php`: Página de registro de nuevos usuarios.
  - `funciones.php`: Funciones auxiliares reutilizables.
- **`css/`**: Hojas de estilo para la apariencia de la aplicación.
- **`imagenes/`**: Recursos gráficos.

## Instalación

Para poner en marcha el proyecto, necesitas un entorno de servidor web con PHP y MySQL, como XAMPP.

### Requisitos Previo
- **XAMPP** (o similar: WAMP, LAMP, Docker con Apache/PHP/MySQL).

### Pasos

1.  **Configurar Base de Datos**:
    *   Inicia el servicio MySQL en XAMPP.
    *   Sube los servicios de Apache y MySQL.
    *   Accede a phpMyAdmin (usualmente `http://localhost/phpmyadmin`).
    *   Crea una nueva base de datos llamada `biblioteca`.
    *   Selecciona la base de datos `biblioteca` e importa el archivo `biblioteca.sql` incluido en este proyecto.

2.  **Configurar Archivos**:
    *   Copia la carpeta del proyecto dentro del directorio `htdocs` de tu instalación de XAMPP (ej. `C:\xampp\htdocs\bloque2_GO1_web1`).
    *   Verifica la configuración de conexión en `bd_config.php`. Por defecto está configurado para XAMPP:
        ```php
        $servidor = "localhost";
        $usuarioBD = "root";
        $contrasenaBD = "";
        $nombreBD = "biblioteca";
        ```

3.  **Ejecutar**:
    *   Abre tu navegador y accede a: `http://localhost/bloque2_GO1_web1/bloque2_GO1_web1/` (o la ruta correspondiente según donde hayas copiado la carpeta).

## Tecnologías
- **Backend**: PHP
- **Frontend**: HTML5, CSS3
- **Base de Datos**: MySQL
