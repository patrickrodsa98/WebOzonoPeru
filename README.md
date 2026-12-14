# Web Ozono Perú

**Autor:** Patrick Rodriguez

Sitio web institucional de Ozono Perú, construido con **WordPress + Elementor**. Este repositorio contiene el código propio (plugins, tema hijo, plantillas), la configuración de Docker y una copia de la base de datos de desarrollo, para poder levantar el sitio en cualquier ambiente.

---

## Introducción

### Ambientes

| Ambiente | Para qué sirve | URL |
|---|---|---|
| Local (Docker) | Desarrollo | `http://localhost:8080` |
| Pruebas | Validación antes de publicar | `https://<url-de-pruebas>` |
| Producción | Sitio público | `https://<dominio-de-produccion>` |

### Tecnología

- WordPress 6.9 · PHP 8.3 · MySQL 8.4
- Elementor (versión gratuita) + tema Astra con tema hijo `astra-child`
- Docker Compose para el ambiente local

### Estructura del repositorio

```
.
├── docker-compose.yml          # Servicios: base de datos, WordPress y WP-CLI
├── .env.example                # Plantilla de variables (copiar a .env)
├── backups/
│   └── dev.sql                 # Copia de la base de datos de desarrollo
├── php/
│   └── uploads.ini             # Límites de subida de archivos (local)
├── scripts/
│   └── cambiar-url.sh          # Cambia la URL del sitio al migrar de ambiente
├── elementor-templates/        # Plantillas JSON de Elementor
├── wp-config-produccion.example.php
├── DESPLIEGUE.md               # Guía detallada de publicación
└── wp-content/
    ├── themes/astra-child/     # Tema hijo
    ├── plugins/                # Plugins (propios y de terceros)
    ├── mu-plugins/             # Plugins de carga obligatoria
    └── uploads/                # Archivos multimedia
```

### Plugins propios

| Plugin | Qué hace | Shortcode |
|---|---|---|
| `documentos-descargables` | Listado de documentos (normativa, NTP, guías) con paginación | `[documentos_descargables]` |
| `recursos-carrusel` | Infografías en carrusel con ventana emergente | `[infografias_descargables]` |
| `agenda-eventos` | Agenda de eventos con paginación por puntos | `[agenda_eventos]` |
| `casos-de-exito`, `notas-casos-exito`, `migracion-empresas` | Contenido propio del sitio | — |

Todos tienen también un widget equivalente dentro de Elementor.

---

## Uso de los plugins propios (cómo agregar datos)

Cada plugin agrega un menú en el panel de WordPress (`/wp-admin`). El flujo siempre es el mismo:

1. **Cargar los datos** desde el menú del plugin (*Añadir …*).
2. **Mostrarlos** en una página con el widget de Elementor o con el shortcode.

### Documentos descargables

Para normativa, Normas Técnicas Peruanas y guías.

**Agregar un documento**

1. Ve a **Documentos descargables → Añadir documento**.
2. Escribe el **título**.
3. En el cuadro *Datos del documento* completa:
   - **Categoría:** Normativa, Norma Técnica Peruana o Guías e instructivos.
   - **Descripción** (opcional): texto corto que aparece debajo del título.
   - **Archivo de «Descargar»:** pulsa *Elegir archivo* para tomarlo de la biblioteca de medios, o pega una dirección directa. Si lo dejas vacío, no se muestra el botón.
   - **Peso** (opcional): si lo dejas vacío, se calcula solo cuando el archivo está en la biblioteca de medios.
   - **Fecha de actualización** (opcional): si la dejas vacía, se usa la fecha de la última edición.
4. **Publicar**.

El **tipo** (PDF, DOCX, etc.) se toma solo de la extensión del archivo. Para ordenar manualmente, usa el campo *Orden* en *Atributos de página*.

**Mostrarlos en una página**

- Con **Elementor:** agrega el widget *Documentos descargables* y elige la categoría.
- Con **shortcode:**

```
[documentos_descargables categoria="normativa" por_pagina="3" descripcion="si" tipo="no" peso="no" fecha="no"]
[documentos_descargables categoria="guias-e-instructivos" descripcion="no"]
```

Categorías disponibles: `normativa`, `norma-tecnica-peruana`, `guias-e-instructivos`.

Opciones útiles: `por_pagina` (cuántos se ven antes de paginar, por defecto 10), `descripcion`, `tipo`, `peso`, `fecha` (`si` o `no`), `orden`, y los tamaños de letra `tam_titulo` (18 por defecto) y `tam_desc`, `tam_meta`, `tam_boton` (16 por defecto). En Elementor estas opciones están en el panel del widget.

### Infografías descargables

Carrusel de infografías que muestra 3 a la vez, con flechas.

**Agregar una infografía**

1. Ve a **Infografías descargables → Añadir infografía**.
2. Escribe el **título**.
3. En el panel lateral, en **Imagen destacada**, sube la imagen de la infografía. Tamaño recomendado: **470 × 462 px** (se ve nítida en pantallas de alta resolución).
4. En el cuadro *Datos de la infografía*:
   - **Enlace de «Ver»** (opcional): si lo dejas vacío, el botón *Ver* abre la imagen en una ventana emergente. Si pones el enlace de una imagen, abre esa imagen; si es otra dirección, la abre en una pestaña nueva.
   - **Archivo de «Descargar»:** con *Elegir archivo* o una dirección directa. Si está vacío, no se muestra el botón.
5. **Publicar**.

**Mostrarlas:** widget *Infografías descargables* de Elementor, o el shortcode:

```
[infografias_descargables]
```

### Agenda de eventos

Lista de eventos agrupados por mes, de a 3 por vista. Si hay más de 3, aparecen los puntos de paginación a la derecha.

**Agregar un evento**

1. Ve a **Agenda de eventos → Añadir evento**.
2. Escribe el **título** del evento.
3. En el cuadro *Datos del evento*:
   - **Fecha del evento** (obligatoria): define el mes, el día y el orden.
   - **Hora**, **Ciudad** y **Lugar** (opcionales): se muestran en una línea debajo del título.
   - **Enlace del evento** (opcional): hace clic en el título.
4. **Publicar**.

Los eventos ya pasados se ocultan solos (por defecto solo se muestran los próximos). Para que esto funcione bien, la **zona horaria** del sitio debe ser `America/Lima` (*Ajustes → Generales*).

**Mostrarla:** widget *Agenda de eventos* de Elementor, o el shortcode:

```
[agenda_eventos por_vista="3" mostrar="proximos"]
```

Opciones útiles: `mostrar` (`proximos` o `todos`), `por_vista`, `cantidad`, `mes` (para un solo mes), `autoplay` (cambio automático), `dots` (`derecha` o `abajo`) y `vacio` (texto cuando no hay eventos).

> El fondo de la sección (color o imagen) se define en Elementor, en la sección que contiene el widget.

### Galería de videos (plantilla de Elementor)

No es un plugin: es una plantilla en `elementor-templates/videos-galeria.json`. Para usarla:

1. En Elementor, ve a **Plantillas → Plantillas guardadas → Importar plantillas** y sube el archivo.
2. Inserta la plantilla en la página.
3. Edita el bloque HTML y reemplaza los elementos de la lista `ovg-datos` con tus videos:

```html
<li data-dur="3:25" data-desc="Texto corto" data-img="">
  <a href="https://www.youtube.com/watch?v=ID_DEL_VIDEO">Título del video</a>
</li>
```

- **YouTube:** pega el enlace normal del video.
- **Google Drive:** pega el enlace del archivo, que debe estar compartido como *Cualquier persona con el enlace*.
- El **primer** elemento de la lista es el video grande; los demás van en la lista de la derecha.
- La duración (`data-dur`) se escribe a mano.

### Otros plugins de contenido

`casos-de-exito`, `notas-casos-exito` y `migracion-empresas` se administran desde su propio menú en el panel, igual que las entradas: *Añadir nuevo*, completar los campos y publicar. Se muestran con sus widgets de Elementor.

### Después de cargar contenido

- Si agregaste contenido en **local** y quieres llevarlo a otros ambientes, exporta la base de datos (ver *Compilación y prueba*) y súbela al repositorio.
- Si el contenido incluye archivos nuevos, también hay que llevar `wp-content/uploads/` al otro ambiente.
- En pruebas y producción, el contenido se carga directamente desde el panel de ese ambiente; la base de datos del repositorio solo sirve como punto de partida.

---

## Tareas iniciales (ambiente local)

### 1. Requisitos

- Docker Desktop
- Git
- Un editor de código (por ejemplo VS Code)

### 2. Clonar el repositorio

```
git clone <URL-del-repositorio>
cd WebOzonoPeru
```

### 3. Crear el archivo `.env`

Copia la plantilla y completa los valores. **Este archivo nunca se sube al repositorio** (ya está en `.gitignore`).

```
copy .env.example .env
```

Variables que usa el proyecto (los valores son ejemplos, usa los tuyos):

```env
DB_NAME=nombre_de_la_base
DB_USER=usuario_de_la_base
DB_PASSWORD=<contraseña-segura>
DB_ROOT_PASSWORD=<contraseña-segura-distinta>
```

> Cada ambiente debe tener **credenciales distintas**. No reutilices las de producción en local.

### 4. Levantar los servicios

```
docker compose up -d
```

El sitio queda en `http://localhost:8080`.

### 5. Importar la base de datos

Con los contenedores levantados:

```
docker compose exec -T db sh -c "mysql -u root -p$MYSQL_ROOT_PASSWORD $MYSQL_DATABASE" < backups\dev.sql
```

> No uses `wp db import` ni `wp db export`: el cliente de WP-CLI no es compatible con la autenticación de MySQL 8.4 y falla. Usa siempre `mysql` y `mysqldump` dentro del contenedor `db`.

### 6. Verificar

Abre `http://localhost:8080`. El panel está en `/wp-admin`.

### Límite de subida de archivos (local)

El archivo `php/uploads.ini` sube el límite a 200 MB. Se activa agregando esta línea al servicio `wordpress` en `docker-compose.yml`:

```yaml
volumes:
  - ./php/uploads.ini:/usr/local/etc/php/conf.d/uploads.ini
```

---

## Compilación y prueba

Comandos de uso diario:

| Acción | Comando |
|---|---|
| Levantar | `docker compose up -d` |
| Detener | `docker compose stop` |
| Ver registros | `docker compose logs -f wordpress` |
| Ejecutar WP-CLI | `docker compose run --rm -T wpcli wp <comando>` |
| Exportar la base de datos | ver abajo |

**Exportar la base de datos** antes de subir cambios:

```
docker compose exec -T db sh -c "mysqldump -u root -p$MYSQL_ROOT_PASSWORD --single-transaction --no-tablespaces $MYSQL_DATABASE" > backups\dev.sql
```

Comprobaciones antes de hacer commit:

```
dir backups\dev.sql
findstr /c:"192.168." backups\dev.sql
```

- El tamaño debe ser de varios MB.
- El segundo comando **no debe mostrar nada** (si muestra líneas, la URL quedó con una IP local).

> **Importante:** nunca ejecutes `docker compose down -v`. Borra los volúmenes y se pierde la base de datos local.

---

## Instalación en Azure DevOps

### 1. Subir el código al repositorio de Azure

En tu carpeta local, agrega Azure como segundo remoto:

```
git remote add azure <URL-de-clonacion-de-Azure-DevOps>
git push azure main
```

Si el repositorio de Azure ya tiene una rama por defecto distinta (por ejemplo `master` con solo un README), tienes dos opciones:

- Subir `main` y cambiar la rama por defecto: **Repos → Branches → ⋮ en `main` → Set as default branch**.
- O subir a `master` si el equipo prefiere conservarla: `git push azure main:master` (puede requerir forzar si las historias no coinciden; consúltalo antes).

### 2. Qué NO debe subirse

- `.env` y `wp-config.php` (contienen credenciales)
- `wp-content/uploads/fluentform/` (archivos privados de formularios)
- Cachés y registros (`cache/`, `upgrade/`, `debug.log`)
- Contraseñas, tokens o llaves de cualquier tipo

Si algo sensible se subió por error, **cambia esa credencial** (borrar el archivo después no basta, queda en el historial).

### 3. Secretos en Azure DevOps

Las credenciales de pruebas y producción se guardan en **Pipelines → Library → Variable groups** (marcando cada valor como secreto) o en una conexión de servicio. Nunca en el repositorio.

### 4. Publicación

La forma de publicar depende de la infraestructura del servidor, que define el equipo de sistemas. Las opciones habituales son:

- **Manual:** descargar el repositorio, subir `wp-content/` por SFTP o el administrador de archivos e importar la base de datos.
- **Con pipeline:** un pipeline en Azure Pipelines que copia los archivos al servidor al hacer cambios en la rama principal.

Antes de elegir, conviene confirmar con el equipo de sistemas:

- ¿Hay acceso por SSH y WP-CLI en el servidor?
- Versiones de PHP y MySQL disponibles (se necesita PHP 8.3 y MySQL 8.x).
- ¿Quién importa la base de datos y con qué herramienta?
- ¿El certificado HTTPS está instalado en el dominio?

---

## Migración entre ambientes

El proceso es el mismo para pasar de local a pruebas y de pruebas a producción.

### Resumen

1. Subir los archivos del sitio (`wp-content/`).
2. Crear la base de datos vacía en el servidor e importar `dev.sql`.
3. Configurar `wp-config.php` del servidor con sus propias credenciales (hay una plantilla en `wp-config-produccion.example.php`).
4. **Cambiar la URL** guardada en la base de datos.
5. Regenerar enlaces permanentes y caché.
6. Revisar la lista de verificación.

### Cambiar la URL

WordPress y Elementor guardan la dirección del sitio dentro de la base de datos, en dos formas: normal (`http://localhost:8080`) y con barras escapadas (`http:\/\/localhost:8080`). Hay que reemplazar **ambas**.

Con WP-CLI (recomendado), usando el script del repositorio:

```
bash scripts/cambiar-url.sh                 # simulación, no cambia nada
bash scripts/cambiar-url.sh --aplicar       # aplica el cambio
```

O a mano:

```
wp search-replace "http://localhost:8080" "https://<dominio-destino>" --all-tables --skip-columns=guid --precise
wp search-replace "http:\/\/localhost:8080" "https:\/\/<dominio-destino>" --all-tables --skip-columns=guid --precise
wp cache flush
wp rewrite flush
wp elementor flush-css
```

Si el servidor **no** tiene WP-CLI: reemplaza el texto directamente en `dev.sql` antes de importarlo, o usa un plugin como *Better Search Replace* (que maneja datos serializados). Nunca hagas un reemplazo de texto simple en una base ya importada, porque rompe los datos serializados.

### Diferencias entre ambientes

| Elemento | Local | Pruebas / Producción |
|---|---|---|
| Credenciales de base de datos | Archivo `.env` | `wp-config.php` del servidor |
| Límite de subida (200 MB) | `php/uploads.ini` | Lo configura el servidor (ver abajo) |
| Zona horaria del sitio | `America/Lima` | `America/Lima` |
| Plugins de caché | Desactivados | Según el servidor (LiteSpeed solo si el servidor lo usa) |
| `WP_DEBUG` | Activado | **Desactivado** |

### Límite de subida en el servidor

El archivo `php/uploads.ini` **no se aplica** en el servidor. El equipo de sistemas debe configurar estos valores en PHP:

```
upload_max_filesize = 200M
post_max_size = 210M
memory_limit = 512M
max_execution_time = 300
max_input_time = 300
```

Si el servidor usa nginx, también `client_max_body_size 210M;`.

### Archivos multimedia (`uploads`)

Si la carpeta es muy pesada, no la subas por Git: comprímela y envíala por otro medio (SFTP, administrador de archivos o unidad compartida). GitHub rechaza archivos de más de 100 MB.

### Lista de verificación después de migrar

- [ ] La portada abre y las imágenes se ven.
- [ ] Todas las páginas internas abren (si dan error 404, guardar de nuevo **Ajustes → Enlaces permanentes**).
- [ ] No quedan referencias a `localhost` (buscar en el código fuente de la página).
- [ ] El sitio carga con HTTPS sin avisos de contenido mixto.
- [ ] Los formularios envían correctamente.
- [ ] Los widgets propios (documentos, infografías, agenda) se muestran bien.
- [ ] La zona horaria es `America/Lima`.
- [ ] `WP_DEBUG` está desactivado.
- [ ] Las contraseñas de los usuarios de prueba fueron cambiadas o eliminadas.

---

## Seguridad

- La base de datos `dev.sql` contiene usuarios de WordPress y sus contraseñas cifradas: el repositorio debe ser **privado**.
- Usa credenciales distintas en cada ambiente.
- No compartas contraseñas por chat ni correo; usa los gestores de secretos de la institución.
- Para integraciones, usa tokens de acceso temporales con los mínimos permisos, nunca contraseñas personales.
- Mantén un solo plugin de limitación de intentos de login activo.

---

## Contribución

1. Actualiza tu copia: `git pull origin main`.
2. Haz tus cambios y pruébalos en local.
3. Si cambiaste contenido o ajustes del sitio, exporta la base de datos (ver *Compilación y prueba*) con la URL en `http://localhost:8080`.
4. Revisa qué vas a subir: `git status`.
5. Confirma y sube:
   ```
   git add .
   git commit -m "Descripción breve del cambio"
   git push origin main
   ```
6. Si trabajas con Azure DevOps, también: `git push azure main`.

**Consejos:** mensajes de commit claros, cambios pequeños y frecuentes, y nunca subir `.env`.

---

## Más información

- Guía paso a paso de publicación: [DESPLIEGUE.md](DESPLIEGUE.md)
- Plantilla de `wp-config.php` para el servidor: `wp-config-produccion.example.php`

---

**Autor:** Patrick Rodriguez
