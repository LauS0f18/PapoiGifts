Readme · MD
Intercambio Secreto

Plataforma web para gestionar y sortear intercambios de regalos. El organizador crea grupos, registra participantes y realiza el sorteo aplicando una regla de límite de repetición histórica (K). Cada participante recibe su asignación por correo, sin necesidad de crear una cuenta.

Integrantes
Laura Sofia Ornelas Valenzuela
Christian Rafael Landeros Portillo
Montserrat Cruz Valadez
Tecnologías
Aplicación web: PHP 8.x con POO y patrón MVC
Microservicio de sorteo: Python (FastAPI)
Base de datos: Supabase (PostgreSQL)
Interfaz: HTML5, CSS3, Bootstrap 5 y JavaScript
Correos: Brevo
Despliegue: Render (Docker)
Estructura del proyecto
Carpeta o archivo	Para qué sirve
docs/	Diagramas (Chen, ER, UML, navegación) y entregas en PDF.
database/schema.sql	Esquema de la base de datos (6 tablas) para PostgreSQL.
api-python/	Microservicio REST que calcula el sorteo y valida la regla K. No accede a la base de datos.
api-python/app.py	Endpoints de la API (/sortear y /validar-k).
api-python/backtracking.py	Algoritmo de sorteo con backtracking y regla K.
api-python/validacion.py	Verifica si la combinación de asistentes (N) y K es viable.
api-python/tests/	Pruebas del algoritmo.
api-python/requirements.txt	Dependencias de Python para ejecutar la API.
api-python/requirements-dev.txt	Dependencias extra para pruebas locales.
web-php/	Aplicación web principal.
web-php/core/	Núcleo del MVC: enrutador, controlador base y manejo de sesión.
web-php/config/	Configuración y conexión a la base de datos (Singleton con PDO).
web-php/controllers/	Controladores: reciben las peticiones y coordinan la respuesta.
web-php/models/	Modelos: consultas SQL a las tablas.
web-php/views/	Vistas HTML (login, panel, vista pública de confirmación y plantillas de correo).
web-php/services/	Servicios externos: cliente de la API de Python, envío de correos y plantillas por temática.
web-php/public/	Única carpeta accesible desde el navegador: index.php, CSS, JS e imágenes.
web-php/public/index.php	Front Controller: punto de entrada de todas las rutas.
web-php/composer.json	Dependencias y autoload de PHP.
Dockerfile (en web-php/ y api-python/)	Configuración para construir y desplegar cada servicio.
.env.example	Plantilla de variables de entorno. Copiar como .env y llenar con valores reales.
.gitignore	Archivos que no se suben al repositorio (credenciales, vendor/, __pycache__/).
Configuración
Copia .env.example como .env y completa los valores (base de datos, API de correo, URL del microservicio).
Nunca subas el archivo .env al repositorio.
Ejecución local

Pendiente de documentar.