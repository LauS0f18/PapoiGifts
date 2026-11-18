# Intercambio Secreto

Plataforma web para gestionar y sortear intercambios de regalos. El organizador crea grupos, registra participantes y realiza el sorteo aplicando una regla de límite de repetición histórica ($K$). Cada participante recibe su asignación por correo electrónico, sin necesidad de crear una cuenta.

---

## Integrantes

* **Laura Sofia Ornelas Valenzuela**
* **Christian Rafael Landeros Portillo**
* **Montserrat Cruz Valadez**

---

## Tecnologías

* **Aplicación web y lógica de negocio:** PHP 8.3 con POO y patrón arquitectónico MVC
* **Base de datos y almacenamiento:** Supabase (PostgreSQL + Supabase Storage)
* **Interfaz:** HTML5, CSS3, Bootstrap 5 y JavaScript (ES6+)
* **Notificaciones:** Brevo (API / SMTP)
* **Despliegue:** Render (Docker con Apache)

---

## Estructura del proyecto

| Carpeta o archivo | Descripción |
| :--- | :--- |
| `database/schema.sql` | Esquema relacional de la base de datos (6 tablas) para PostgreSQL. |
| `web-php/` | Aplicación web principal en PHP 8.3. |
| `web-php/config/` | Configuración general y conexión a Supabase (`Conexion.php` con patrón Singleton y PDO). |
| `web-php/core/` | Núcleo del MVC: enrutador (`Router`), peticiones (`Request`), sesiones (`Session`), validaciones (`Validator`) y controlador base (`Controller`). |
| `web-php/routes/` | Definición modular de rutas (`auth.php`, `grupos.php`, `participantes.php`, `intercambios.php`, `publico.php`, `api.php`). |
| `web-php/controllers/` | Controladores que reciben las peticiones y coordinan las respuestas (`Auth`, `Grupo`, `Participante`, `Intercambio`, `Sorteo`, `Historial`, `Publico`). |
| `web-php/models/` | Modelos con consultas SQL hacia Supabase (`Usuario`, `Grupo`, `Participantes`, `Intercambio`, `Asistencia`, `Historial` y clase base `Modelo`). |
| `web-php/services/` | Lógica de negocio e integraciones: algoritmo de sorteo (`AlgoritmoSorteo.php`), validación de regla $K$ (`ValidadorK.php`), envío de correos (`MailService.php`) y almacenamiento de imágenes (`StorageService.php`). |
| `web-php/public/` | Única carpeta accesible desde el navegador (`index.php` como *Front Controller* y `.htaccess`). |
| `web-php/composer.json` | Dependencias y autoloading de clases de PHP. |
| `web-php/Dockerfile` | Configuración de contenedor Docker (PHP 8.3 + Apache + `pdo_pgsql`) para despliegue en Render. |
| `.env.example` | Plantilla de variables de entorno. Copiar como `.env` y llenar con valores reales. |
| `.gitignore` | Archivos excluidos del repositorio (credenciales, `vendor/`, archivos temporales). |
| `web-php/views/` | Vistas (la V del MVC): páginas en `.php` con HTML y un poco de PHP. Solo muestran datos, no consultan la base de datos. |
| `web-php/views/layouts/` | Partes compartidas: `header.php`, `navbar.php` y `footer.php`. |
| `web-php/views/auth/` | Pantallas de login, registro y recuperación de contraseña. |
| `web-php/views/dashboard/` | Panel del organizador: grupos, participantes, sorteo, intercambio activo e historial. |
| `web-php/views/publico/` | Página pública de confirmación de participación por token. |
| `web-php/services/plantillas/` | Plantillas HTML de los correos por temática (patrón Factory). |
| `web-php/public/css/`, `js/`, `img/` | Estilos, scripts e imágenes accesibles desde el navegador. |

---

## Configuración

1. Copia el archivo `.env.example` en la raíz del proyecto y renómbralo a `.env`:
   ```bash
   cp .env.example .env