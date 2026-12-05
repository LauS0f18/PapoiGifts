# PapoiGift
 
Plataforma web para organizar y sortear intercambios de regalos (amigo secreto). La persona organizadora crea grupos, registra participantes y realiza el sorteo aplicando una **regla de repetición ($K$)** que evita que a alguien le toque la misma persona en los últimos $K$ sorteos. Cada participante recibe su asignación por correo electrónico y confirma su participación con un enlace, sin necesidad de crear una cuenta.
 
Aplicación en producción: `https://papoigifts.onrender.com`
 
---
 
## Integrantes
 
* **Laura Sofia Ornelas Valenzuela**: base del proyecto, grupos, historial, sorteo, maquetación e integración
* **Christian Rafael Landeros Portillo**: diseño de interfaz, autenticación y participantes 
* **Montserrat Cruz Valadez**: diseño de interfaz, correos, intercambio y almacenamiento de imágenes
 
---
 
## Funcionalidades
 
* **Cuentas:** registro con verificación de correo, inicio de sesión, recuperación y cambio de contraseña, cambio de correo y eliminación de cuenta.
* **Grupos:** crear, editar y eliminar grupos; la persona anfitriona queda como participante confirmada.
* **Participantes:** agregar, editar y eliminar; cada invitado recibe un correo con un enlace de confirmación (con vencimiento) y se puede reenviar.
* **Sorteo:** temática (Navidad, 14 de febrero, Halloween, Año nuevo o sin temática), fecha y hora, mensaje personalizado, dirección o ubicación, imagen opcional para la tarjeta y regla $K$ configurable.
* **Correos:** invitaciones, asignaciones, verificación de cuenta y reenvíos, con plantilla distinta por temática y vista previa antes de sortear.
* **Seguimiento:** tabla de envíos del sorteo activo y reprogramación de la fecha.
* **Historial:** sorteos anteriores del grupo, usados para aplicar la regla $K$.
* **Ciclo de vida:** un sorteo `activo` bloquea el grupo y pasa a `finalizado` automáticamente al terminar el día del evento.
 
### Reglas del sorteo
 
* Mínimo **3** participantes confirmados y máximo **50**.
* $K_{máx} = \max(0, \min(\text{sorteos previos}, \text{confirmados} - 2))$.
* Las asignaciones nunca se envían al navegador mientras el sorteo está activo; solo se entregan por correo.
 
---
 
## Tecnologías
 
* **Aplicación web y lógica de negocio:** PHP 8.3 con POO y patrón MVC, sin framework
* **Base de datos:** PostgreSQL en Supabase (acceso con PDO)
* **Almacenamiento:** Supabase Storage (imágenes de las tarjetas)
* **Interfaz:** HTML5, CSS3, JavaScript (ES6+) y Bootstrap Icons
* **Correos:** Brevo (API transaccional)
* **Despliegue:** Render con Docker (PHP + Apache)
 
---
 
## Estructura del proyecto
 
```text
.
├── README.md
├── .env.example
├── .gitignore
├── database/
│   └── schema.sql
└── web-php/
    ├── Dockerfile
    ├── .dockerignore
    ├── composer.json
    ├── config/
    ├── core/
    ├── routes/
    ├── controllers/
    ├── models/
    ├── services/
    │   └── plantillas/
    ├── views/
    │   ├── layouts/
    │   ├── auth/
    │   ├── dashboard/
    │   │   └── grupo/
    │   └── publico/
    └── public/
        ├── index.php
        ├── .htaccess
        ├── css/
        ├── js/
        └── img/
```
 
| Carpeta o archivo | Descripción |
| :--- | :--- |
| `database/schema.sql` | Esquema relacional de PostgreSQL (7 tablas: `usuarios`, `grupos`, `participantes`, `intercambios`, `asistencia`, `historial` y `password_resets`). |
| `web-php/config/` | `config.php` (carga de `.env`, zona horaria y modo de ejecución) y `Conexion.php` (conexión PDO con patrón Singleton y SSL obligatorio). |
| `web-php/core/` | Núcleo del MVC: `Router` (rutas con parámetros `{id}`), `Request`, `Session` (sesión y token CSRF), `Validator` y `Controller` (vistas, JSON y redirecciones). |
| `web-php/routes/` | Rutas por módulo: `auth.php`, `grupos.php`, `participantes.php`, `intercambios.php`, `correos.php`, `publico.php` y `api.php`. |
| `web-php/controllers/` | `AuthController`, `GrupoController`, `ParticipanteController`, `IntercambioController`, `CorreoController`, `PublicoController` y `ApiController` (endpoints JSON internos para validar $K$ y sortear). |
| `web-php/models/` | Consultas SQL: `Usuario`, `Grupo`, `Participante`, `Intercambio`, `Asistencia`, `Historial`, `Invitacion`, `PasswordReset` y la clase base `Modelo`. |
| `web-php/services/` | Lógica de negocio e integraciones: `SorteoService`, `AlgoritmoSorteo`, `ValidadorK`, `CorreoService`, `MailService` (Brevo), `StorageService` (Supabase Storage) y `FormatoFecha`. |
| `web-php/services/plantillas/` | Plantillas HTML de correo por temática (`PlantillaBase` y una subclase por temática, elegidas con `PlantillaFactory`). |
| `web-php/views/` | Vistas (la V del MVC): `layouts/` (encabezado, barra, pie y logo), `auth/` (acceso, recuperar y restablecer), `dashboard/` (grupos y detalle de grupo con participantes, nuevo sorteo, sorteo activo e historial) y `publico/` (confirmación por token). |
| `web-php/public/` | Única carpeta accesible desde el navegador: `index.php` (*Front Controller*), `.htaccess`, `css/`, `js/` (organizado por módulo: `auth`, `comun`, `dashboard`, `grupo` y `publico`) e `img/` (logos y banners de correo). |
| `web-php/Dockerfile` | Imagen PHP 8.3 + Apache con `pdo_pgsql`, `mod_rewrite` y raíz en `public/`. |
| `web-php/.dockerignore` | Evita copiar `.env` a la imagen. |
| `.env.example` | Plantilla de variables de entorno. |
 
---
 
## Variables de entorno
 
Copia `.env.example` como `.env` en la raíz de `web-php/` (o la ubicación que use tu `config.php`) y llena los valores:
 
| Variable | Descripción |
| :--- | :--- |
| `APP_ENV` | `local` o `production`. |
| `APP_URL` | URL pública de la app, sin barra final (ej. `https://papoigifts.onrender.com`). Se usa en los enlaces e imágenes de los correos. |
| `APP_TIMEZONE` | Zona horaria (ej. `America/Mexico_City`). |
| `DATABASE_URL` | Cadena de conexión de Supabase (Session pooler). La contraseña va codificada en la URL. |
| `SUPABASE_URL` | URL del proyecto de Supabase. |
| `SUPABASE_SERVICE_KEY` | Clave de servicio para subir imágenes al bucket. |
| `SUPABASE_BUCKET` | Nombre del bucket (`imagenes-correo`). |
| `BREVO_API_KEY` | Clave de la API de Brevo. |
| `MAIL_FROM` | Remitente verificado en Brevo. |
| `MAIL_FROM_NAME` | Nombre que aparece como remitente. |
 
> No subas `.env` al repositorio ni compartas estas claves.
 
---
 
## Ejecución local
 
1. Crea un proyecto en Supabase y ejecuta `database/schema.sql` en el **SQL Editor**.
2. Crea el bucket `imagenes-correo` en Supabase Storage.
3. Verifica un remitente en Brevo y obtén la clave de API.
4. Configura el `.env` con los valores anteriores.
5. Inicia el servidor desde `web-php/` (requiere PHP 8.3 con la extensión `pdo_pgsql`):
```bash
cd web-php
php -S localhost:8000 -t public
```
6. Abre `http://localhost:8000`.
 
Con Docker:
 
```bash
cd web-php
docker build -t papoigift .
docker run --env-file .env -p 8000:80 papoigift
```
 
> Para que los correos muestren logos y banners en un teléfono, `APP_URL` debe ser una URL pública (por ejemplo la de Render o un túnel como ngrok), no `localhost`.
 
---
 
## Despliegue en Render
 
1. Crea un **Web Service** conectado al repositorio.
2. Rama `main`, **Root Directory** `web-php`, lenguaje **Docker**, región Virginia (US East).
3. Agrega las variables de entorno de la tabla anterior (`APP_ENV=production`).
4. Despliega. Cada push a `main` redespliega automáticamente.
 
---
 
## Notas de seguridad
 
* Consultas preparadas con PDO, salida escapada y token CSRF en los formularios.
* Contraseñas guardadas con hash; enlaces de verificación, confirmación y recuperación con token y vencimiento.
* Conexión a la base con SSL obligatorio y RLS activado en Supabase (la app se conecta con el rol de servicio).
