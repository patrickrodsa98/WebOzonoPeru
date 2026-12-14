# Despliegue a producción — Web Ozono Perú

**URL final:** `https://ozonoperu.produce.gob.pe`
**URL local (la que está guardada en `backups/dev.sql`):** `http://localhost:8080`

La idea: el repositorio queda siempre con `localhost:8080`. El día de la publicación solo se
cambia esa dirección por la final. El código (plugins, tema, plantillas) no se toca.

## Qué ya está listo en el repositorio

| Cosa | Estado |
|---|---|
| Plugins, mu-plugins y tema hijo sin direcciones fijas a `localhost` | Listo |
| `backups/dev.sql` con la URL local (`http://localhost:8080`) | Listo |
| `scripts/cambiar-url.sh`: cambia la URL en toda la base de datos | Listo |
| `wp-config-produccion.example.php`: lo que lleva el `wp-config.php` del servidor | Guía |
| `.env.example`: variables para levantar el entorno local | Guía |

## Antes del día de la publicación (una sola vez)

1. Pedir al equipo del servidor: versión de PHP (8.3 o más), MySQL (8.4 o más), certificado HTTPS y si hay acceso SSH con WP-CLI.
2. Pedir los datos de la base de datos nueva (nombre, usuario, contraseña). **Contraseñas distintas a las de local.**
3. Anotar la dirección de acceso del panel (la que fija WPS Hide Login). **No usar `/wp-admin`.**
4. Confirmar que `backups/dev.sql` esté exportado con la URL `http://localhost:8080` (no con una IP):
   `docker compose run --rm -T wpcli wp option get siteurl`

## Día de la publicación

### 1. Subir los archivos
Copiar `wp-content` (plugins, mu-plugins, themes) al servidor. La carpeta `uploads` se sube aparte (no está en el repositorio).

### 2. Crear el `wp-config.php` del servidor
Usar `wp-config-produccion.example.php` como guía. **Este archivo no se sube al repositorio.**

### 3. Importar la base de datos
Con phpMyAdmin → Importar → `backups/dev.sql`.
O con SSH: `mysql -u USUARIO -p NOMBRE_BD < backups/dev.sql`

### 4. Cambiar la URL

**Con WP-CLI (recomendado):**
```
./scripts/cambiar-url.sh              # simulacro: muestra qué cambiaría
./scripts/cambiar-url.sh --aplicar    # aplica el cambio
```

**Sin WP-CLI:**
1. Instalar el plugin **Better Search Replace**.
2. «Buscar»: `http://localhost:8080` → «Reemplazar»: `https://ozonoperu.produce.gob.pe`.
3. Marcar **todas las tablas**, desmarcar «Reemplazar GUIDs», dejar «Ejecutar como simulacro» y probar. Luego quitar el simulacro y ejecutar.
4. Repetir con las barras escapadas: `http:\/\/localhost:8080` → `https:\/\/ozonoperu.produce.gob.pe`.
5. En **Elementor → Herramientas → Reemplazar URL**: poner la URL antigua y la nueva.
6. En el mismo menú, pulsar **Regenerar CSS y datos**.

### 5. Revisar
- **Ajustes → Generales**: «Dirección de WordPress» y «Dirección del sitio» deben decir `https://ozonoperu.produce.gob.pe`.
- **Ajustes → Enlaces permanentes**: pulsar «Guardar cambios» sin cambiar nada.
- Abrir la página de inicio, una página interna, el menú en celular y los listados (documentos, infografías, eventos, videos).
- Probar que el panel responda solo en la dirección nueva y que `/wp-admin` no abra.
- Probar el envío del formulario de contacto (cambiar el remitente `@localhost` por un correo del dominio).
- Revisar los ajustes de Rank Math y de los plugins de seguridad.

## Si algo sale mal

Volver a importar `backups/dev.sql` (tiene la URL local) y repetir el paso 4. La base de datos local en Docker no se toca.

## Qué NO hacer
- No subir `wp-config.php`, `.env` ni la carpeta `uploads` al repositorio.
- No usar en producción las mismas contraseñas de local o pruebas.
- No ejecutar `docker compose down -v` en local (borra la base de datos).
