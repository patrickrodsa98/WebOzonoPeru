<?php
/**
 * EJEMPLO de lo que va en el wp-config.php del SERVIDOR (produccion).
 * Este archivo NO se copia tal cual: es solo una guia. El wp-config.php real
 * vive en el servidor y NUNCA se sube al repositorio (tiene contrasenas).
 */

// --- Base de datos (los datos los da quien administra el servidor) ---
define( 'DB_NAME',     'NOMBRE_DE_LA_BASE' );
define( 'DB_USER',     'USUARIO_DE_LA_BASE' );
define( 'DB_PASSWORD', 'CONTRASENA_DISTINTA_A_LA_LOCAL' );
define( 'DB_HOST',     'localhost' );

// --- Direccion del sitio (solo esto cambia respecto a local) ---
define( 'WP_HOME',    'https://ozonoperu.produce.gob.pe' );
define( 'WP_SITEURL', 'https://ozonoperu.produce.gob.pe' );

// --- Modo produccion ---
define( 'WP_ENVIRONMENT_TYPE', 'production' );
define( 'WP_DEBUG',         false );
define( 'WP_DEBUG_LOG',     false );
define( 'WP_DEBUG_DISPLAY', false );

// --- Seguridad ---
define( 'DISALLOW_FILE_EDIT', true );        // sin editor de archivos en el panel
define( 'WP_AUTO_UPDATE_CORE', 'minor' );    // solo actualizaciones menores del nucleo

// Si el servidor esta detras de un proxy con HTTPS, descomenta:
// if ( isset( $_SERVER['HTTP_X_FORWARDED_PROTO'] ) && 'https' === $_SERVER['HTTP_X_FORWARDED_PROTO'] ) {
//     $_SERVER['HTTPS'] = 'on';
// }

// Las 8 claves (AUTH_KEY, SECURE_AUTH_KEY, ...) se generan nuevas en:
// https://api.wordpress.org/secret-key/1.1/salt/
