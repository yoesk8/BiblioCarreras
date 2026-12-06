# BiblioCarreras

Sistema web de recomendaciones bibliográficas por carreras académicas.

La biblioteca registra carreras, asignaturas y libros, y asocia cada libro con las asignaturas en las que se recomienda (lectura básica o complementaria). Los estudiantes consultan qué leer para cada asignatura, si el libro está disponible y en qué estante encontrarlo.

Proyecto del examen del segundo parcial de la asignatura **Desarrollo de Aplicaciones Web**.

## Funcionalidades

**Sitio público (estudiantes)**
- Inicio con buscador, listado de carreras y recomendaciones recientes
- Bibliografía de cada carrera organizada por semestre y asignatura
- Búsqueda con filtros por texto, carrera, asignatura, área de conocimiento y disponibilidad
- Ficha de cada libro con su estado, ubicación y asignaturas que lo recomiendan

**Panel de administración (bibliotecarios)**
- Inicio de sesión con contraseñas cifradas (`password_hash`)
- CRUD de carreras, asignaturas, áreas de conocimiento, libros y recomendaciones
- Resumen con totales y asignaturas que aún no tienen libros recomendados
- Validación en el cliente (JavaScript) y en el servidor (PHP)
- Confirmación antes de eliminar, filtro instantáneo de tablas y lista de asignaturas dependiente de la carrera

## Tecnologías

| Capa | Tecnología |
|---|---|
| Estructura | HTML5 semántico |
| Presentación | CSS3 (Flexbox, Grid, media queries, mobile first) |
| Interactividad | JavaScript (DOM, eventos, validación) |
| Servidor | PHP 8.1+ sin frameworks |
| Datos | MySQL / MariaDB con PDO y consultas preparadas |
| Accesibilidad | WCAG 2.2 nivel AA |

## Seguridad

- Consultas preparadas en todas las operaciones (sin inyección SQL)
- Escape de toda salida HTML con `htmlspecialchars` (sin XSS)
- Token CSRF en todos los formularios POST
- Regeneración del id de sesión al iniciar sesión y cookies `HttpOnly` / `SameSite`
- Credenciales fuera del repositorio (`config/config.php` en `.gitignore`)

## Accesibilidad (WCAG 2.2 AA)

- Estructura semántica, jerarquía de encabezados y enlace para saltar al contenido
- Todas las etiquetas `label` asociadas a sus campos; errores anunciados con `aria-invalid`, `aria-describedby` y regiones `aria-live`
- Contraste mínimo de 4.5:1 en textos y foco visible en todos los controles
- El estado de los libros se indica con texto e icono, no solo con color
- Navegación completa por teclado y áreas táctiles de al menos 44 px

## Estructura del proyecto

```
bibliocarreras/
├── BaseDeDatos/
│   └── bibliocarreras.sql        Creación de tablas y datos de prueba
├── CodigoFuente/                 Raíz web de la aplicación
│   ├── admin/                    Panel de administración (CRUD)
│   ├── assets/
│   │   ├── css/estilos.css
│   │   └── js/                   app.js (interactividad) y validacion.js
│   ├── config/
│   │   └── config.example.php    Plantilla de configuración
│   ├── includes/                 Conexión, sesión, funciones y plantillas
│   ├── index.php, carrera.php, libro.php, buscar.php
│   └── login.php, logout.php
└── Documentacion/                Informe y evidencias
```

## Modelo de datos

```
carreras 1──N asignaturas N──M libros N──1 areas_conocimiento
                         (recomendaciones)
usuarios (administradores)
```

- `recomendaciones` es la tabla intermedia libro–asignatura, con el tipo (`basica` / `complementaria`) y un comentario.
- No se puede eliminar una carrera que tenga asignaturas (`ON DELETE RESTRICT`).
- Al eliminar un libro o una asignatura se eliminan sus recomendaciones (`ON DELETE CASCADE`).

## Instalación local (XAMPP)

1. Copiar la carpeta del proyecto dentro de `htdocs` de XAMPP (en macOS: `/Applications/XAMPP/xamppfiles/htdocs/bibliocarreras`).
2. Iniciar Apache y MySQL desde el panel de XAMPP.
3. Importar `BaseDeDatos/bibliocarreras.sql` desde phpMyAdmin (`http://localhost/phpmyadmin`).
4. Copiar `CodigoFuente/config/config.example.php` como `CodigoFuente/config/config.php`. Con XAMPP los valores por defecto ya funcionan.
5. Abrir `http://localhost/bibliocarreras/CodigoFuente/`.

Usuario de prueba: `admin@bibliocarreras.test` / `Admin123!`

## Publicación en InfinityFree

1. Crear la cuenta y una base de datos MySQL desde el panel; anotar host, usuario, contraseña y nombre.
2. En el phpMyAdmin del hosting, importar `bibliocarreras.sql` **sin** las líneas `CREATE DATABASE` y `USE`.
3. Subir el contenido de `CodigoFuente/` a la carpeta `htdocs`.
4. Crear `config/config.php` con los datos del hosting, `base_url` vacío (`''`) y `depuracion` en `false`.
5. Iniciar sesión y cambiar la contraseña del usuario de prueba en **Mi cuenta**.

## Autor

Yoel Gutierrez
