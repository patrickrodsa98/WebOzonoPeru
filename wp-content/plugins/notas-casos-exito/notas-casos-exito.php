<?php
/**
 * Plugin Name: Notas y Casos de Éxito
 * Description: Campos simples para ingresar notas (bajada, leyenda de la imagen, autor/fuente y los campos nuevos que tú crees), categorías y etiquetas opcionales, y una página individual con cabecera general, título de la nota, bajada, foto, texto y notas recientes al costado. Todo se configura en Ajustes → Notas y Casos de Éxito.
 * Version: 1.9.5
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * Text Domain: notas-casos-exito
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NCE_VERSION', '1.9.5' );
define( 'NCE_PATH', plugin_dir_path( __FILE__ ) );
define( 'NCE_URL', plugin_dir_url( __FILE__ ) );

/* -------------------------------------------------------------------------
 * 0. Ajustes (se guardan en la tabla wp_options, clave "nce_options")
 * ---------------------------------------------------------------------- */
function nce_defaults() {
	return array(
		'post_types'   => array( 'nota' ),
		'plantilla'    => 'tema',      // "tema" = dentro de la plantilla de tu tema | "plugin" = plantilla propia.
		'ocultar_tema' => 1,
		'diseno'       => 'secciones', // "secciones" = cabecera general + título + bajada + foto + texto | "banner" = foto y título en la cabecera.
		'hero_texto'   => 'Noticias y casos de éxito',
		'hero_imagen'  => 0,
		'recientes'    => 5,
		'recientes_pos' => 'lateral', // lateral | abajo
		'hero_degradado' => 1,
		'hero_posicion' => 'auto', // auto = justo debajo del menú | dentro = dentro del contenido
		'url'          => 'noticias',
		'taxonomias'   => array( 'tipo_nota' ), // tipo_nota | category | post_tag (solo para "Notas").
		'elementor'    => 0,
		'elementor_estilos' => 1,
		'campos'       => array(
			'bajada'  => array( 'activo' => 1, 'etiqueta' => 'Bajada' ),
			'leyenda' => array( 'activo' => 1, 'etiqueta' => 'Leyenda de la imagen' ),
			'fuente'  => array( 'activo' => 1, 'etiqueta' => 'Autor o fuente' ),
			'cabecera' => array( 'activo' => 0, 'etiqueta' => 'Imagen de la cabecera (opcional)' ),
		),
		'extras'       => array(),
	);
}

function nce_opt() {
	$d     = nce_defaults();
	$saved = get_option( 'nce_options', array() );
	$saved = is_array( $saved ) ? $saved : array();
	$o     = array_merge( $d, $saved );
	foreach ( $d['campos'] as $k => $c ) {
		$s                 = ( isset( $saved['campos'][ $k ] ) && is_array( $saved['campos'][ $k ] ) ) ? $saved['campos'][ $k ] : array();
		$o['campos'][ $k ] = array_merge( $c, $s );
	}
	$o['taxonomias'] = ( isset( $saved['taxonomias'] ) && is_array( $saved['taxonomias'] ) ) ? $saved['taxonomias'] : $d['taxonomias'];
	$o['extras']     = ( isset( $saved['extras'] ) && is_array( $saved['extras'] ) ) ? $saved['extras'] : array();
	return $o;
}

function nce_tipos_activos() {
	$o = nce_opt();
	return (array) $o['post_types'];
}

function nce_campo_activo( $clave ) {
	$o = nce_opt();
	return ! empty( $o['campos'][ $clave ]['activo'] );
}

function nce_campos_def() {
	return array(
		'bajada'  => array(
			'meta'   => 'nce_bajada',
			'tipo'   => 'textarea',
			'max'    => 300,
			'nombre' => 'Bajada',
			'ayuda'  => 'Resumen corto que aparece bajo el título de la nota.',
		),
		'leyenda' => array(
			'meta'   => 'nce_leyenda_imagen',
			'tipo'   => 'text',
			'max'    => 160,
			'nombre' => 'Leyenda de la imagen',
			'ayuda'  => 'Texto que aparece bajo la foto de la nota (crédito o descripción).',
		),
		'fuente'  => array(
			'meta'   => 'nce_fuente',
			'tipo'   => 'text',
			'max'    => 120,
			'nombre' => 'Autor o fuente',
			'ayuda'  => 'Opcional. Se muestra junto a la fecha.',
		),
		'cabecera' => array(
			'meta'   => 'nce_hero_imagen',
			'tipo'   => 'image',
			'max'    => 0,
			'nombre' => 'Imagen de la cabecera (opcional)',
			'ayuda'  => 'Cambia la imagen del banner solo para esta nota. Si la dejas vacía se usa la imagen general de Ajustes.',
		),
	);
}

function nce_tipos_campo() {
	return array(
		'text'     => 'Texto corto',
		'textarea' => 'Párrafo',
		'number'   => 'Número',
		'url'      => 'Enlace (URL)',
		'date'     => 'Fecha',
		'image'    => 'Imagen',
		'select'   => 'Lista de opciones',
		'checkbox' => 'Casilla (sí / no)',
	);
}

function nce_lineas( $texto ) {
	return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $texto ) ) ) );
}

function nce_sanear_valor( $tipo, $raw, $opciones = '' ) {
	$raw = (string) $raw;
	switch ( $tipo ) {
		case 'textarea':
			return sanitize_textarea_field( $raw );
		case 'number':
			return is_numeric( $raw ) ? (string) ( 0 + $raw ) : '';
		case 'url':
			return esc_url_raw( $raw );
		case 'date':
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw ) ? $raw : '';
		case 'image':
			return absint( $raw ) ? (string) absint( $raw ) : '';
		case 'select':
			return in_array( $raw, nce_lineas( $opciones ), true ) ? $raw : '';
		case 'checkbox':
			return ( '1' === $raw ) ? '1' : '';
	}
	return sanitize_text_field( $raw );
}

// update_post_meta quita las barras invertidas: se las ponemos antes.
function nce_meta( $post_id, $clave, $valor ) {
	update_post_meta( $post_id, $clave, wp_slash( $valor ) );
}

/* -------------------------------------------------------------------------
 * 1. Tipo de contenido "Nota", taxonomías y campos (base de datos:
 *    la nota en wp_posts y los campos en wp_postmeta)
 * ---------------------------------------------------------------------- */
function nce_register_content() {
	$o = nce_opt();

	register_post_type( 'nota', array(
		'labels'        => array(
			'name'               => 'Notas',
			'singular_name'      => 'Nota',
			'add_new'            => 'Añadir nota',
			'add_new_item'       => 'Añadir nueva nota',
			'edit_item'          => 'Editar nota',
			'new_item'           => 'Nueva nota',
			'view_item'          => 'Ver nota',
			'search_items'       => 'Buscar notas',
			'not_found'          => 'No hay notas todavía',
			'not_found_in_trash' => 'No hay notas en la papelera',
			'all_items'          => 'Todas las notas',
			'menu_name'          => 'Notas',
		),
		'public'        => true,
		'has_archive'   => false,
		'rewrite'       => array( 'slug' => $o['url'], 'with_front' => false ),
		'menu_icon'     => 'dashicons-megaphone',
		'menu_position' => 5,
		'show_in_menu'  => in_array( 'nota', $o['post_types'], true ),
		'supports'      => array( 'title', 'editor', 'thumbnail', 'author' ),
		'show_in_rest'  => true,
	) );

	if ( in_array( 'tipo_nota', $o['taxonomias'], true ) ) {
		register_taxonomy( 'tipo_nota', 'nota', array(
			'labels'            => array(
				'name'          => 'Tipos de nota',
				'singular_name' => 'Tipo de nota',
				'add_new_item'  => 'Añadir tipo',
				'all_items'     => 'Todos los tipos',
			),
			'hierarchical'      => true,
			'show_admin_column' => true,
			'show_in_rest'      => true,
			'rewrite'           => array( 'slug' => 'tipo-de-nota' ),
		) );
	}

	foreach ( array( 'category', 'post_tag' ) as $tax ) {
		if ( in_array( $tax, $o['taxonomias'], true ) ) {
			register_taxonomy_for_object_type( $tax, 'nota' );
		}
	}

	$auth = function () {
		return current_user_can( 'edit_posts' );
	};
	foreach ( array( 'post', 'nota' ) as $tipo ) {
		foreach ( nce_campos_def() as $def ) {
			register_post_meta( $tipo, $def['meta'], array(
				'type'              => 'string',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => ( 'textarea' === $def['tipo'] ) ? 'sanitize_textarea_field' : 'sanitize_text_field',
				'auth_callback'     => $auth,
			) );
		}
	}
}
add_action( 'init', 'nce_register_content' );

add_action( 'init', function () {
	if ( get_option( 'nce_flush' ) ) {
		delete_option( 'nce_flush' );
		flush_rewrite_rules();
	}
}, 99 );

register_activation_hook( __FILE__, function () {
	nce_register_content();
	foreach ( array( 'Noticia', 'Caso de éxito' ) as $term ) {
		if ( taxonomy_exists( 'tipo_nota' ) && ! term_exists( $term, 'tipo_nota' ) ) {
			wp_insert_term( $term, 'tipo_nota' );
		}
	}
	flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/* -------------------------------------------------------------------------
 * 2. Página de ajustes
 * ---------------------------------------------------------------------- */
add_action( 'admin_menu', function () {
	add_options_page( 'Notas y Casos de Éxito', 'Notas y Casos de Éxito', 'manage_options', 'nce-ajustes', 'nce_render_ajustes' );
} );

add_action( 'admin_init', function () {
	register_setting( 'nce_grupo', 'nce_options', array(
		'type'              => 'array',
		'sanitize_callback' => 'nce_sanitize_options',
		'default'           => nce_defaults(),
	) );
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=nce-ajustes' ) ) . '">Ajustes</a>' );
	return $links;
} );

function nce_sanitize_options( $in ) {
	$d   = nce_defaults();
	$in  = is_array( $in ) ? $in : array();
	$out = array();

	$tipos = array();
	if ( isset( $in['post_types'] ) && is_array( $in['post_types'] ) ) {
		$tipos = array_values( array_intersect( array( 'post', 'nota' ), array_map( 'sanitize_key', $in['post_types'] ) ) );
	}
	$out['post_types'] = $tipos ? $tipos : array( 'nota' );

	$taxs = array();
	if ( isset( $in['taxonomias'] ) && is_array( $in['taxonomias'] ) ) {
		$taxs = array_values( array_intersect( array( 'tipo_nota', 'category', 'post_tag' ), array_map( 'sanitize_key', $in['taxonomias'] ) ) );
	}
	$out['taxonomias'] = $taxs;

	$out['plantilla']    = ( isset( $in['plantilla'] ) && 'plugin' === $in['plantilla'] ) ? 'plugin' : 'tema';
	$out['ocultar_tema'] = empty( $in['ocultar_tema'] ) ? 0 : 1;
	$out['elementor']    = empty( $in['elementor'] ) ? 0 : 1;
	$out['elementor_estilos'] = empty( $in['elementor_estilos'] ) ? 0 : 1;
	$out['diseno']       = ( isset( $in['diseno'] ) && 'banner' === $in['diseno'] ) ? 'banner' : 'secciones';
	$out['hero_texto']   = isset( $in['hero_texto'] ) ? sanitize_text_field( $in['hero_texto'] ) : $d['hero_texto'];
	$out['hero_imagen']  = isset( $in['hero_imagen'] ) ? absint( $in['hero_imagen'] ) : 0;
	$out['recientes']    = isset( $in['recientes'] ) ? max( 1, min( 12, (int) $in['recientes'] ) ) : 5;
	$out['recientes_pos'] = ( isset( $in['recientes_pos'] ) && 'abajo' === $in['recientes_pos'] ) ? 'abajo' : 'lateral';
	$out['hero_degradado'] = empty( $in['hero_degradado'] ) ? 0 : 1;
	$out['hero_posicion'] = ( isset( $in['hero_posicion'] ) && 'dentro' === $in['hero_posicion'] ) ? 'dentro' : 'auto';
	$url                 = isset( $in['url'] ) ? sanitize_title( $in['url'] ) : '';
	$out['url']          = $url ? $url : 'noticias';
	$anterior            = nce_opt();
	if ( $anterior['url'] !== $out['url'] ) {
		update_option( 'nce_flush', 1 ); // Se recalculan las direcciones en la siguiente carga.
	}

	foreach ( $d['campos'] as $k => $c ) {
		$etiqueta            = isset( $in['campos'][ $k ]['etiqueta'] ) ? sanitize_text_field( $in['campos'][ $k ]['etiqueta'] ) : '';
		$out['campos'][ $k ] = array(
			'activo'   => empty( $in['campos'][ $k ]['activo'] ) ? 0 : 1,
			'etiqueta' => $etiqueta ? $etiqueta : $c['etiqueta'],
		);
	}

	// Campos nuevos creados por quien administra.
	$extras = array();
	$claves = array();
	$tipos  = array_keys( nce_tipos_campo() );
	$envio  = ( isset( $in['extras'] ) && is_array( $in['extras'] ) ) ? $in['extras'] : array();
	foreach ( $envio as $f ) {
		if ( ! is_array( $f ) ) {
			continue;
		}
		$etiqueta = isset( $f['etiqueta'] ) ? sanitize_text_field( $f['etiqueta'] ) : '';
		if ( '' === $etiqueta ) {
			continue;
		}
		$clave = isset( $f['clave'] ) ? sanitize_key( $f['clave'] ) : '';
		if ( '' === $clave ) {
			$clave = sanitize_key( str_replace( '-', '_', sanitize_title( $etiqueta ) ) );
		}
		$clave = substr( $clave, 0, 30 );
		if ( '' === $clave ) {
			$clave = 'campo';
		}
		$base = $clave;
		$n    = 1;
		while ( in_array( $clave, $claves, true ) ) {
			++$n;
			$clave = substr( $base, 0, 27 ) . '_' . $n;
		}
		$claves[]  = $clave;
		$extras[]  = array(
			'etiqueta' => $etiqueta,
			'clave'    => $clave,
			'tipo'     => ( isset( $f['tipo'] ) && in_array( $f['tipo'], $tipos, true ) ) ? $f['tipo'] : 'text',
			'opciones' => isset( $f['opciones'] ) ? sanitize_textarea_field( $f['opciones'] ) : '',
			'ayuda'    => isset( $f['ayuda'] ) ? sanitize_text_field( $f['ayuda'] ) : '',
			'mostrar'  => empty( $f['mostrar'] ) ? 0 : 1,
		);
	}
	$out['extras'] = $extras;

	return $out;
}

function nce_render_extra_fila( $i, $c ) {
	$c = wp_parse_args( $c, array( 'etiqueta' => '', 'clave' => '', 'tipo' => 'text', 'opciones' => '', 'ayuda' => '', 'mostrar' => 1 ) );
	$n = 'nce_options[extras][' . $i . ']';
	?>
	<div class="nce-fila">
		<div class="nce-fila__cab">
			<button type="button" class="button-link nce-fila__subir" title="Subir">&uarr;</button>
			<button type="button" class="button-link nce-fila__bajar" title="Bajar">&darr;</button>
			<strong class="nce-fila__nombre"><?php echo esc_html( $c['etiqueta'] ? $c['etiqueta'] : 'Campo nuevo' ); ?></strong>
			<button type="button" class="button-link button-link-delete nce-fila__quitar">Quitar</button>
		</div>
		<div class="nce-fila__cuerpo">
			<label>Nombre del campo
				<input type="text" class="nce-f-etiqueta" name="<?php echo esc_attr( $n ); ?>[etiqueta]" value="<?php echo esc_attr( $c['etiqueta'] ); ?>" placeholder="Ej. Lugar">
			</label>
			<label>Clave interna
				<input type="text" class="nce-f-clave" name="<?php echo esc_attr( $n ); ?>[clave]" value="<?php echo esc_attr( $c['clave'] ); ?>" data-auto="<?php echo $c['clave'] ? '0' : '1'; ?>">
			</label>
			<label>Tipo
				<select class="nce-f-tipo" name="<?php echo esc_attr( $n ); ?>[tipo]">
					<?php foreach ( nce_tipos_campo() as $valor => $nombre ) : ?>
						<option value="<?php echo esc_attr( $valor ); ?>" <?php selected( $c['tipo'], $valor ); ?>><?php echo esc_html( $nombre ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label>Ayuda para quien escribe (opcional)
				<input type="text" name="<?php echo esc_attr( $n ); ?>[ayuda]" value="<?php echo esc_attr( $c['ayuda'] ); ?>">
			</label>
			<label class="nce-fila__opciones">Opciones (una por línea)
				<textarea rows="3" name="<?php echo esc_attr( $n ); ?>[opciones]"><?php echo esc_textarea( $c['opciones'] ); ?></textarea>
			</label>
			<label class="nce-fila__check">
				<input type="checkbox" name="<?php echo esc_attr( $n ); ?>[mostrar]" value="1" <?php checked( ! empty( $c['mostrar'] ) ); ?>> Mostrar este dato en la página de la nota
			</label>
		</div>
	</div>
	<?php
}

function nce_render_ajustes() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$o      = nce_opt();
	$defs   = nce_campos_def();
	$extras = array_values( $o['extras'] );
	$hero   = $o['hero_imagen'] ? wp_get_attachment_image( (int) $o['hero_imagen'], 'medium' ) : '';
	?>
	<div class="wrap">
		<h1>Notas y Casos de Éxito</h1>
		<form method="post" action="options.php">
			<?php settings_fields( 'nce_grupo' ); ?>

			<h2 class="title">¿Dónde se usan los campos y la página de la nota?</h2>
			<p>
				<label>
					<input type="checkbox" name="nce_options[post_types][]" value="post" <?php checked( in_array( 'post', $o['post_types'], true ) ); ?>>
					<strong>Entradas</strong> — las entradas normales del sitio (con sus categorías y etiquetas de siempre).
				</label><br>
				<label>
					<input type="checkbox" name="nce_options[post_types][]" value="nota" <?php checked( in_array( 'nota', $o['post_types'], true ) ); ?>>
					<strong>Notas</strong> — tipo de contenido propio de este plugin, con menú «Notas».
				</label>
			</p>
			<p>
				<label>Dirección (URL) de las notas:
					<code><?php echo esc_html( home_url( '/' ) ); ?></code><input type="text" name="nce_options[url]" value="<?php echo esc_attr( $o['url'] ); ?>" style="width:150px"><code>/titulo-de-la-nota/</code>
				</label>
			</p>
			<p class="description">Puedes tener una página llamada «Noticias» (el listado) y las notas en <code>/noticias/titulo-de-la-nota/</code> sin problema. Si prefieres que no se parezcan, usa otra palabra (por ejemplo «nota» o «caso»). Esto aplica a las <strong>Notas</strong>; las Entradas mantienen su dirección normal.</p>

			<h2 class="title">Clasificación de las Notas</h2>
			<p>Marca cómo quieres clasificar las notas (las Entradas ya tienen categorías y etiquetas).</p>
			<p>
				<label><input type="checkbox" name="nce_options[taxonomias][]" value="tipo_nota" <?php checked( in_array( 'tipo_nota', $o['taxonomias'], true ) ); ?>> <strong>Tipos</strong> propios (Noticia, Caso de éxito…)</label><br>
				<label><input type="checkbox" name="nce_options[taxonomias][]" value="category" <?php checked( in_array( 'category', $o['taxonomias'], true ) ); ?>> <strong>Categorías</strong> del sitio</label><br>
				<label><input type="checkbox" name="nce_options[taxonomias][]" value="post_tag" <?php checked( in_array( 'post_tag', $o['taxonomias'], true ) ); ?>> <strong>Etiquetas</strong> (se muestran al final de la nota)</label>
			</p>

			<h2 class="title">Campos básicos</h2>
			<p>Desmarca los que no necesites: desaparecen de la pantalla de edición y de la página. Lo ya escrito no se borra.</p>
			<table class="widefat striped" style="max-width:760px">
				<thead><tr><th>Campo</th><th style="width:70px">Usar</th><th>Nombre que verá quien escribe</th></tr></thead>
				<tbody>
				<?php foreach ( $defs as $k => $d ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $d['nombre'] ); ?></strong><br><span class="description"><?php echo esc_html( $d['ayuda'] ); ?></span></td>
						<td><input type="checkbox" name="nce_options[campos][<?php echo esc_attr( $k ); ?>][activo]" value="1" <?php checked( ! empty( $o['campos'][ $k ]['activo'] ) ); ?>></td>
						<td><input type="text" class="regular-text" name="nce_options[campos][<?php echo esc_attr( $k ); ?>][etiqueta]" value="<?php echo esc_attr( $o['campos'][ $k ]['etiqueta'] ); ?>"></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="description">La foto de la nota se elige con «Imagen destacada» de WordPress.</p>

			<h2 class="title">Campos nuevos</h2>
			<p>Agrega los datos extra que necesites (lugar, fecha del evento, enlace, documento, imagen…). Aparecen debajo del título al escribir la nota.</p>
			<div id="nce-extras" data-next="<?php echo (int) count( $extras ); ?>">
				<?php foreach ( $extras as $i => $c ) : ?>
					<?php nce_render_extra_fila( $i, $c ); ?>
				<?php endforeach; ?>
			</div>
			<p><button type="button" class="button button-secondary" id="nce-extra-add">+ Agregar campo</button></p>
			<template id="nce-extra-tpl"><?php nce_render_extra_fila( '__i__', array() ); ?></template>

			<h2 class="title">Diseño de la página de la nota</h2>
			<p>
				<label><input type="radio" name="nce_options[diseno]" value="secciones" <?php checked( $o['diseno'], 'secciones' ); ?>> <strong>Cabecera general</strong>, y debajo: título de la nota → bajada → foto → texto</label><br>
				<label><input type="radio" name="nce_options[diseno]" value="banner" <?php checked( $o['diseno'], 'banner' ); ?>> <strong>Banner con la foto de la nota</strong> y su título encima; debajo bajada y texto</label>
			</p>
			<table class="form-table" role="presentation"><tbody>
				<tr>
					<th><label for="nce_hero_texto">Texto de la cabecera general</label></th>
					<td><input type="text" id="nce_hero_texto" class="regular-text" name="nce_options[hero_texto]" value="<?php echo esc_attr( $o['hero_texto'] ); ?>"></td>
				</tr>
				<tr>
					<th>Imagen de la cabecera general</th>
					<td>
						<div class="nce-imagen">
							<input type="hidden" name="nce_options[hero_imagen]" value="<?php echo $o['hero_imagen'] ? esc_attr( (int) $o['hero_imagen'] ) : ''; ?>">
							<div class="nce-imagen__vista"><?php echo $hero; // phpcs:ignore ?></div>
							<button type="button" class="button nce-imagen__elegir">Elegir imagen</button>
							<button type="button" class="button-link nce-imagen__quitar">Quitar</button>
						</div>
						<p class="description">Opcional. Tamaño recomendado: 1600 × 500 px. Sin imagen se usa el fondo azul.</p>
						<p><label><input type="checkbox" name="nce_options[hero_degradado]" value="1" <?php checked( ! empty( $o['hero_degradado'] ) ); ?>> Agregar degradado azul sobre la imagen (desmárcalo si tu imagen ya trae el degradado)</label></p>
					</td>
				</tr>
				<tr>
					<th><label for="nce_recientes">Notas recientes</label></th>
					<td>
						<input type="number" id="nce_recientes" min="1" max="12" name="nce_options[recientes]" value="<?php echo esc_attr( (int) $o['recientes'] ); ?>" style="width:70px"> notas<br>
						<label><input type="radio" name="nce_options[recientes_pos]" value="lateral" <?php checked( $o['recientes_pos'], 'lateral' ); ?>> Al costado de la nota (tarjetas en columna)</label><br>
						<label><input type="radio" name="nce_options[recientes_pos]" value="abajo" <?php checked( $o['recientes_pos'], 'abajo' ); ?>> Debajo de la nota (tarjetas en fila, título centrado; conviene 3 o 6 notas)</label>
					</td>
				</tr>
				<tr>
					<th>Posición de la cabecera</th>
					<td>
						<label><input type="radio" name="nce_options[hero_posicion]" value="auto" <?php checked( $o['hero_posicion'], 'auto' ); ?>> Justo debajo del menú, a todo el ancho (recomendado)</label><br>
						<label><input type="radio" name="nce_options[hero_posicion]" value="dentro" <?php checked( $o['hero_posicion'], 'dentro' ); ?>> Dentro del contenido (queda con el margen que le da el tema)</label>
					</td>
				</tr>
			</tbody></table>

			<h2 class="title">Cómo se dibuja la página</h2>
			<p>
				<label>
					<input type="radio" name="nce_options[plantilla]" value="tema" <?php checked( $o['plantilla'], 'tema' ); ?>>
					<strong>Dentro de la plantilla de tu tema</strong> (recomendado)
				</label><br>
				<label>
					<input type="radio" name="nce_options[plantilla]" value="plugin" <?php checked( $o['plantilla'], 'plugin' ); ?>>
					<strong>Plantilla propia del plugin</strong>
				</label><br>
				<label style="margin-left:24px">
					<input type="checkbox" name="nce_options[ocultar_tema]" value="1" <?php checked( ! empty( $o['ocultar_tema'] ) ); ?>>
					Ocultar el título y la imagen que el tema muestra por su cuenta (para que no se repitan).
				</label>
			</p>

			<?php if ( defined( 'ELEMENTOR_VERSION' ) ) : ?>
				<h2 class="title">Elementor</h2>
				<p>
					<label>
						<input type="checkbox" name="nce_options[elementor]" value="1" <?php checked( ! empty( $o['elementor'] ) ); ?>>
						Activar Elementor para las Notas (las agrega a Elementor → Ajustes → Tipos de entrada).
					</label><br>
					<label>
						<input type="checkbox" name="nce_options[elementor_estilos]" value="1" <?php checked( ! empty( $o['elementor_estilos'] ) ); ?>>
						Cargar los estilos globales de Elementor (tipografías y colores del sitio) en estas páginas, para que el menú y el pie se vean igual que en el resto del sitio.
					</label>
				</p>
			<?php endif; ?>

			<h2 class="title">Banner justo debajo de tu menú</h2>
			<p>Si el banner no queda bajo el menú, colócalo tú en tu plantilla de cabecera con este shortcode: <code>[nce_banner]</code></p>
			<p class="description">
				Solo se muestra en las páginas de nota (en el resto del sitio no aparece nada), así que puedes ponerlo en la plantilla de cabecera de Elementor sin afectar tus otras páginas. Si ya sale en la cabecera, no se repite dentro de la nota.<br>
				Para usar el mismo banner en otra página (por ejemplo «Noticias»): <code>[nce_banner en="siempre" texto="Noticias"]</code>. Opcional: <code>imagen="ID"</code> con el número de una imagen de tu biblioteca.
			</p>

			<h2 class="title">Listado de todas las notas (para tu página «Noticias»)</h2>
			<p>Pega este shortcode en cualquier página (en Elementor, con el widget «Shortcode») y se muestran las notas con el mismo diseño de tarjeta:</p>
			<p><code>[nce_notas]</code></p>
			<p class="description">
				Opciones: <code>cantidad="9"</code> (por página) · <code>columnas="3"</code> · <code>tipo="caso-de-exito"</code> (solo ese tipo o categoría; varios separados por coma) ·
				<code>orden="recientes"</code> (o <code>antiguas</code>, <code>titulo</code>) · <code>paginacion="no"</code> · <code>de="entradas"</code> (para mostrar tus Entradas en vez de las Notas).<br>
				Ejemplo: <code>[nce_notas cantidad="6" columnas="3" tipo="caso-de-exito"]</code>
			</p>

			<h2 class="title">Listado con nota destacada (para tu página «Noticias»)</h2>
			<p>En Elementor: widget <strong>«Listado de notas»</strong>. O con el shortcode:</p>
			<p><code>[nce_listado]</code></p>
			<p class="description">
				La nota más reciente se muestra grande y las demás en tarjetas, con paginación. Opciones: <code>cantidad="9"</code> (tarjetas por página) · <code>columnas="3"</code> · <code>tipo="caso-de-exito"</code> · <code>destacada="no"</code> · <code>paginacion="no"</code> · <code>orden="recientes"</code> · <code>ancho="1200"</code> (ancho máximo de la caja, en px).
			</p>

			<h2 class="title">Carrusel «Últimas noticias» (para portada u otras páginas)</h2>
			<p>En Elementor: busca el widget <strong>«Carrusel de notas»</strong> y arrástralo a tu página. También puedes usar el shortcode:</p>
			<p><code>[nce_carrusel]</code></p>
			<p class="description">
				Opciones: <code>titulo="Últimas noticias"</code> (opcional; por defecto no lleva título; la última palabra sale en azul oscuro y el resto en celeste) · <code>ancho="1200"</code> (ancho máximo de la caja, en px) · <code>cantidad="8"</code> · <code>tipo="caso-de-exito"</code> ·
				<code>extracto="no"</code> (oculta el texto) · <code>fecha="no"</code> · <code>de="entradas"</code>.<br>
				Ejemplo: <code>[nce_carrusel titulo="Casos de éxito" tipo="caso-de-exito" cantidad="6"]</code>
			</p>

			<?php submit_button( 'Guardar cambios' ); ?>
		</form>
	</div>
	<?php
}

// Elementor: agrega "nota" a los tipos de contenido que Elementor reconoce (solo si se marcó).
add_action( 'admin_init', function () {
	if ( ! defined( 'ELEMENTOR_VERSION' ) ) {
		return;
	}
	$o = nce_opt();
	if ( empty( $o['elementor'] ) || ! in_array( 'nota', $o['post_types'], true ) ) {
		return;
	}
	$soportados = get_option( 'elementor_cpt_support', array( 'page', 'post' ) );
	if ( is_array( $soportados ) && ! in_array( 'nota', $soportados, true ) ) {
		$soportados[] = 'nota';
		update_option( 'elementor_cpt_support', $soportados );
	}
} );

/* -------------------------------------------------------------------------
 * 3. Pantalla de edición amigable
 * ---------------------------------------------------------------------- */
add_filter( 'enter_title_here', function ( $text, $post ) {
	return ( $post && 'nota' === $post->post_type ) ? 'Escribe el título de la nota' : $text;
}, 10, 2 );

add_action( 'edit_form_after_title', function ( $post ) {
	if ( in_array( $post->post_type, nce_tipos_activos(), true ) ) {
		nce_render_panel( $post );
	}
} );

add_action( 'add_meta_boxes', function ( $post_type ) {
	if ( ! in_array( $post_type, nce_tipos_activos(), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && method_exists( $screen, 'is_block_editor' ) && $screen->is_block_editor() ) {
		add_meta_box( 'nce_datos', 'Datos de la nota', 'nce_render_panel', $post_type, 'normal', 'high' );
	}
} );

function nce_campo_input( $tipo, $id, $nom, $val, $opciones = '', $max = 0 ) {
	$maxattr = $max ? sprintf( ' maxlength="%1$d" data-nce-max="%1$d"', (int) $max ) : '';
	switch ( $tipo ) {
		case 'textarea':
			printf( '<textarea id="%s" name="%s" rows="%d"%s>%s</textarea>', esc_attr( $id ), esc_attr( $nom ), $max ? 3 : 4, $maxattr, esc_textarea( $val ) ); // phpcs:ignore
			break;
		case 'number':
			printf( '<input type="number" step="any" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $nom ), esc_attr( $val ) );
			break;
		case 'url':
			printf( '<input type="url" id="%s" name="%s" value="%s" placeholder="https://">', esc_attr( $id ), esc_attr( $nom ), esc_attr( $val ) );
			break;
		case 'date':
			printf( '<input type="date" id="%s" name="%s" value="%s">', esc_attr( $id ), esc_attr( $nom ), esc_attr( $val ) );
			break;
		case 'select':
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $nom ) . '"><option value="">—</option>';
			foreach ( nce_lineas( $opciones ) as $linea ) {
				printf( '<option value="%1$s" %2$s>%1$s</option>', esc_attr( $linea ), selected( $val, $linea, false ) ); // phpcs:ignore
			}
			echo '</select>';
			break;
		case 'checkbox':
			printf( '<span class="nce-check"><input type="checkbox" id="%s" name="%s" value="1" %s> Sí</span>', esc_attr( $id ), esc_attr( $nom ), checked( '1', (string) $val, false ) ); // phpcs:ignore
			break;
		case 'image':
			$adj = (int) $val;
			echo '<div class="nce-imagen">';
			printf( '<input type="hidden" name="%s" value="%s">', esc_attr( $nom ), $adj ? esc_attr( $adj ) : '' );
			echo '<div class="nce-imagen__vista">' . ( $adj ? wp_get_attachment_image( $adj, 'thumbnail' ) : '' ) . '</div>'; // phpcs:ignore
			echo '<button type="button" class="button nce-imagen__elegir">Elegir imagen</button> <button type="button" class="button-link nce-imagen__quitar">Quitar</button>';
			echo '</div>';
			break;
		default:
			printf( '<input type="text" id="%s" name="%s" value="%s"%s>', esc_attr( $id ), esc_attr( $nom ), esc_attr( $val ), $maxattr ); // phpcs:ignore
	}
}

function nce_render_panel( $post ) {
	$o = nce_opt();
	wp_nonce_field( 'nce_guardar', 'nce_nonce' );
	echo '<div class="nce-panel"><h2 class="nce-panel__titulo">Datos de la nota</h2>';

	foreach ( nce_campos_def() as $k => $d ) {
		if ( empty( $o['campos'][ $k ]['activo'] ) ) {
			continue;
		}
		$id = 'nce_campo_' . $k;
		echo '<div class="nce-campo"><label for="' . esc_attr( $id ) . '">' . esc_html( $o['campos'][ $k ]['etiqueta'] ) . '</label>';
		nce_campo_input( $d['tipo'], $id, 'nce[' . $k . ']', get_post_meta( $post->ID, $d['meta'], true ), '', $d['max'] );
		echo '<p class="nce-ayuda">' . esc_html( $d['ayuda'] ) . ' <span class="nce-contador"></span></p></div>';
	}

	foreach ( $o['extras'] as $c ) {
		$id = 'nce_x_' . $c['clave'];
		echo '<div class="nce-campo"><label for="' . esc_attr( $id ) . '">' . esc_html( $c['etiqueta'] ) . '</label>';
		nce_campo_input( $c['tipo'], $id, 'nce_x[' . $c['clave'] . ']', get_post_meta( $post->ID, 'nce_x_' . $c['clave'], true ), $c['opciones'] );
		if ( ! empty( $c['ayuda'] ) ) {
			echo '<p class="nce-ayuda">' . esc_html( $c['ayuda'] ) . '</p>';
		}
		echo '</div>';
	}

	echo '<p class="nce-ayuda nce-ayuda--imagen"><strong>Foto de la nota:</strong> elígela en «Imagen destacada» (columna derecha). Categorías y etiquetas también están en la columna derecha, si las activaste en Ajustes.</p>';
	echo '</div>';
}

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$ajustes = ( 'settings_page_nce-ajustes' === $hook );
	if ( ! $ajustes ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}
		$screen = get_current_screen();
		if ( ! $screen || ! in_array( $screen->post_type, nce_tipos_activos(), true ) ) {
			return;
		}
	}
	wp_enqueue_media();
	wp_enqueue_style( 'nce-admin', NCE_URL . 'assets/admin.css', array(), NCE_VERSION );
	wp_enqueue_script( 'nce-admin', NCE_URL . 'assets/admin.js', array(), NCE_VERSION, true );
} );

add_action( 'save_post', function ( $post_id, $post ) {
	if ( ! isset( $_POST['nce_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nce_nonce'] ) ), 'nce_guardar' ) ) {
		return;
	}
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_type, nce_tipos_activos(), true ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$o       = nce_opt();
	$enviado = ( isset( $_POST['nce'] ) && is_array( $_POST['nce'] ) ) ? wp_unslash( $_POST['nce'] ) : array();
	foreach ( nce_campos_def() as $k => $d ) {
		if ( ! nce_campo_activo( $k ) || ! isset( $enviado[ $k ] ) || is_array( $enviado[ $k ] ) ) {
			continue; // Un campo desactivado conserva lo ya guardado.
		}
		nce_meta( $post_id, $d['meta'], nce_sanear_valor( $d['tipo'], $enviado[ $k ] ) );
	}

	$extras = ( isset( $_POST['nce_x'] ) && is_array( $_POST['nce_x'] ) ) ? wp_unslash( $_POST['nce_x'] ) : array();
	foreach ( $o['extras'] as $c ) {
		$raw = ( isset( $extras[ $c['clave'] ] ) && ! is_array( $extras[ $c['clave'] ] ) ) ? $extras[ $c['clave'] ] : '';
		nce_meta( $post_id, 'nce_x_' . $c['clave'], nce_sanear_valor( $c['tipo'], $raw, $c['opciones'] ) );
	}
}, 10, 2 );

// Columna con miniatura en el listado de notas.
add_filter( 'manage_nota_posts_columns', function ( $cols ) {
	$new = array();
	foreach ( $cols as $key => $label ) {
		if ( 'title' === $key ) {
			$new['nce_thumb'] = 'Imagen';
		}
		$new[ $key ] = $label;
	}
	return $new;
} );

add_action( 'manage_nota_posts_custom_column', function ( $col, $post_id ) {
	if ( 'nce_thumb' === $col ) {
		$thumb = get_the_post_thumbnail( $post_id, array( 60, 60 ) );
		echo $thumb ? $thumb : '—'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}, 10, 2 );

/* -------------------------------------------------------------------------
 * 4. Página individual de la nota
 *    Modo "tema": el contenido de la nota se reemplaza dentro de la plantilla
 *    normal de tu tema. Modo "plugin": se usa templates/single-nota.php.
 * ---------------------------------------------------------------------- */

// Valor de un campo nuevo listo para mostrar.
function nce_extra_html( $p, $c ) {
	$raw = get_post_meta( $p->ID, 'nce_x_' . $c['clave'], true );
	if ( '' === $raw || null === $raw || false === $raw ) {
		return '';
	}
	switch ( $c['tipo'] ) {
		case 'image':
			return $raw ? wp_get_attachment_image( (int) $raw, 'large' ) : '';
		case 'url':
			return '<a href="' . esc_url( $raw ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', $raw ) ) . '</a>';
		case 'date':
			$t = strtotime( $raw );
			return $t ? esc_html( wp_date( get_option( 'date_format' ), $t, new DateTimeZone( 'UTC' ) ) ) : '';
		case 'checkbox':
			return ( '1' === (string) $raw ) ? 'Sí' : '';
		case 'textarea':
			return nl2br( esc_html( $raw ) );
	}
	return esc_html( $raw );
}

// Nombres de los términos principales de una taxonomía.
function nce_nombres_terminos( $id, $tax ) {
	if ( ! taxonomy_exists( $tax ) ) {
		return array();
	}
	$terms = get_the_terms( $id, $tax );
	if ( ! $terms || is_wp_error( $terms ) ) {
		return array();
	}
	$terms = array_values( $terms );
	$raiz  = array_values( array_filter( $terms, function ( $t ) {
		return 0 === (int) $t->parent;
	} ) );
	return wp_list_pluck( $raiz ? $raiz : $terms, 'name' );
}

// Cabecera (banner) con su leyenda. Se imprime justo debajo del menú o dentro del contenido.
function nce_html_hero( $p = null, $args = array() ) {
	$o        = nce_opt();
	$banner   = ( $p && 'banner' === $o['diseno'] );
	$foto_url = $p ? get_the_post_thumbnail_url( $p->ID, 'full' ) : '';
	$leyenda  = ( $p && nce_campo_activo( 'leyenda' ) ) ? get_post_meta( $p->ID, 'nce_leyenda_imagen', true ) : '';
	$texto    = ( ! empty( $args['texto'] ) ) ? (string) $args['texto'] : (string) $o['hero_texto'];

	$hero_url = '';
	if ( $banner ) {
		$hero_url = (string) $foto_url;
	} else {
		if ( $p && nce_campo_activo( 'cabecera' ) ) {
			$adj = (int) get_post_meta( $p->ID, 'nce_hero_imagen', true );
			if ( $adj ) {
				$hero_url = (string) wp_get_attachment_image_url( $adj, 'full' );
			}
		}
		if ( '' === $hero_url && ! empty( $args['imagen'] ) ) {
			$hero_url = (string) wp_get_attachment_image_url( (int) $args['imagen'], 'full' );
		}
		if ( '' === $hero_url && $o['hero_imagen'] ) {
			$hero_url = (string) wp_get_attachment_image_url( (int) $o['hero_imagen'], 'full' );
		}
	}

	if ( ! $banner && '' === trim( $texto ) && '' === $hero_url ) {
		return '';
	}

	$style = $hero_url ? ' style="--nce-img:url(\'' . esc_url( $hero_url ) . '\')"' : '';
	$clase = 'nce-hero' . ( ( $hero_url && empty( $o['hero_degradado'] ) ) ? ' nce-hero--sin-degradado' : '' );

	ob_start();
	?>
	<header class="<?php echo esc_attr( $clase ); ?>"<?php echo $style; // phpcs:ignore ?>>
		<div class="nce-hero__inner">
			<?php if ( $banner ) : ?>
				<h1 class="nce-hero__titulo"><?php echo esc_html( get_the_title( $p ) ); ?></h1>
			<?php else : ?>
				<p class="nce-hero__titulo"><?php echo esc_html( $texto ); ?></p>
			<?php endif; ?>
		</div>
	</header>
	<?php if ( $banner && $foto_url && $leyenda ) : ?>
		<p class="nce-leyenda"><?php echo esc_html( $leyenda ); ?></p>
	<?php endif; ?>
	<?php
	return ob_get_clean();
}

// Una tarjeta (foto, título, fecha y "Leer más"). La usan "Notas recientes" y el listado [nce_notas].
function nce_html_card( $r ) {
	$img = has_post_thumbnail( $r ) ? get_the_post_thumbnail( $r, 'medium_large' ) : '';
	return '<article class="nce-card"><a class="nce-card__enlace" href="' . esc_url( get_permalink( $r ) ) . '">'
		. '<span class="nce-card__img">' . $img . '</span>'
		. '<span class="nce-card__cuerpo">'
		. '<span class="nce-card__titulo">' . esc_html( get_the_title( $r ) ) . '</span>'
		. '<span class="nce-card__pie"><span class="nce-card__fecha">' . esc_html( get_the_date( 'd/m/Y', $r ) ) . '</span>'
		. '<span class="nce-card__mas">Leer más <span aria-hidden="true">&rarr;</span></span></span>'
		. '</span></a></article>';
}

// "Notas recientes": título en dos colores + tarjetas.
function nce_html_recientes( $recientes ) {
	$html = '<h2 class="nce-recientes__titulo"><span class="nce-t-a">Notas</span> <span class="nce-t-b">recientes</span></h2>';
	if ( ! $recientes ) {
		return $html . '<p class="nce-vacio">Aún no hay otras notas.</p>';
	}
	$html .= '<div class="nce-cards">';
	foreach ( $recientes as $r ) {
		$html .= nce_html_card( $r );
	}
	return $html . '</div>';
}

function nce_render_pagina( $p, $contenido ) {
	$o       = nce_opt();
	$id      = $p->ID;
	$banner  = ( 'banner' === $o['diseno'] );
	$abajo   = ( 'abajo' === $o['recientes_pos'] );
	$bajada  = nce_campo_activo( 'bajada' ) ? get_post_meta( $id, 'nce_bajada', true ) : '';
	$fuente  = nce_campo_activo( 'fuente' ) ? get_post_meta( $id, 'nce_fuente', true ) : '';
	$leyenda = nce_campo_activo( 'leyenda' ) ? get_post_meta( $id, 'nce_leyenda_imagen', true ) : '';

	// Tipo / categoría que se muestra junto a la fecha.
	$taxs = ( 'post' === $p->post_type ) ? array( 'category' ) : array( 'tipo_nota', 'category' );
	$tipo = array();
	foreach ( $taxs as $tx ) {
		if ( 'post' === $p->post_type || in_array( $tx, $o['taxonomias'], true ) ) {
			$tipo = array_merge( $tipo, nce_nombres_terminos( $id, $tx ) );
		}
	}
	$tipo = implode( ', ', array_unique( $tipo ) );

	// Etiquetas (al final de la nota).
	$tags = array();
	if ( 'post' === $p->post_type || in_array( 'post_tag', $o['taxonomias'], true ) ) {
		$t    = get_the_terms( $id, 'post_tag' );
		$tags = ( $t && ! is_wp_error( $t ) ) ? $t : array();
	}

	$foto_url = get_the_post_thumbnail_url( $id, 'full' );

	// Campos nuevos que se muestran en la página.
	$ficha = array();
	foreach ( $o['extras'] as $c ) {
		if ( empty( $c['mostrar'] ) ) {
			continue;
		}
		$v = nce_extra_html( $p, $c );
		if ( '' !== $v ) {
			$ficha[] = array( $c['etiqueta'], $v );
		}
	}

	$recientes = get_posts( array(
		'post_type'   => $p->post_type,
		'post_status' => 'publish',
		'numberposts' => (int) apply_filters( 'nce_recientes_cantidad', (int) $o['recientes'] ),
		'exclude'     => array( $id ),
	) );

	ob_start();
	?>
	<div class="nce-pagina">

		<?php echo nce_html_hero_bloque( $p ); // phpcs:ignore WordPress.Security.EscapeOutput ?>

		<div class="nce-wrap<?php echo $abajo ? ' nce-wrap--solo' : ''; ?>">

			<div class="nce-articulo">
				<?php if ( ! $banner ) : ?>
					<h1 class="nce-titulo"><?php echo esc_html( get_the_title( $p ) ); ?></h1>
				<?php endif; ?>

				<p class="nce-meta">
					<?php echo esc_html( implode( ' | ', array_filter( array( $tipo, get_the_date( '', $p ), $fuente ) ) ) ); ?>
				</p>

				<?php if ( $bajada ) : ?>
					<p class="nce-bajada"><?php echo esc_html( $bajada ); ?></p>
				<?php endif; ?>

				<?php if ( ! $banner && $foto_url ) : ?>
					<figure class="nce-foto">
						<?php echo get_the_post_thumbnail( $p, 'large' ); // phpcs:ignore ?>
						<?php if ( $leyenda ) : ?>
							<figcaption><?php echo esc_html( $leyenda ); ?></figcaption>
						<?php endif; ?>
					</figure>
				<?php endif; ?>

				<div class="nce-contenido">
					<?php echo $contenido; // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</div>

				<?php if ( $ficha ) : ?>
					<dl class="nce-ficha">
						<?php foreach ( $ficha as $fila ) : ?>
							<div class="nce-ficha__fila">
								<dt><?php echo esc_html( $fila[0] ); ?></dt>
								<dd><?php echo $fila[1]; // phpcs:ignore WordPress.Security.EscapeOutput ?></dd>
							</div>
						<?php endforeach; ?>
					</dl>
				<?php endif; ?>

				<?php if ( $tags ) : ?>
					<ul class="nce-tags" aria-label="Etiquetas">
						<?php foreach ( $tags as $t ) : ?>
							<li><?php echo esc_html( $t->name ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<?php if ( ! $abajo ) : ?>
				<aside class="nce-lateral nce-recientes" aria-label="Notas recientes">
					<?php echo nce_html_recientes( $recientes ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
				</aside>
			<?php endif; ?>

		</div>

		<?php if ( $abajo ) : ?>
			<section class="nce-recientes nce-recientes--abajo" aria-label="Notas recientes">
				<?php echo nce_html_recientes( $recientes ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
			</section>
		<?php endif; ?>

	</div>
	<?php
	return ob_get_clean();
}

// Modo "tema": se reemplaza el contenido dentro de la plantilla del propio tema.
add_filter( 'the_content', function ( $contenido ) {
	if ( ! is_singular( nce_tipos_activos() ) || ! in_the_loop() || ! is_main_query() ) {
		return $contenido;
	}
	if ( doing_filter( 'get_the_excerpt' ) ) {
		return $contenido;
	}
	$o = nce_opt();
	if ( 'tema' !== $o['plantilla'] ) {
		return $contenido;
	}
	$p = get_post();
	return $p ? nce_render_pagina( $p, $contenido ) : $contenido;
}, 99 );

// Modo "plugin": plantilla propia.
add_filter( 'template_include', function ( $template ) {
	$o = nce_opt();
	if ( 'plugin' === $o['plantilla'] && is_singular( nce_tipos_activos() ) ) {
		$theme_tpl = locate_template( 'single-nota.php' ); // Si el tema trae el suyo, se respeta.
		return $theme_tpl ? $theme_tpl : NCE_PATH . 'templates/single-nota.php';
	}
	return $template;
}, 99 );

add_filter( 'body_class', function ( $clases ) {
	if ( is_singular( nce_tipos_activos() ) ) {
		$o        = nce_opt();
		$clases[] = 'nce-pagina-nota';
		if ( 'tema' === $o['plantilla'] && ! empty( $o['ocultar_tema'] ) ) {
			$clases[] = 'nce-oculta-tema';
		}
	}
	return $clases;
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( is_singular( nce_tipos_activos() ) ) {
		wp_enqueue_style( 'nce-front', NCE_URL . 'assets/front.css', array(), NCE_VERSION );
	}
} );

/* -------------------------------------------------------------------------
 * 5. Estilos globales de Elementor en las páginas de nota
 *    El menú y el pie hechos con Elementor usan las tipografías y colores
 *    globales del sitio ("kit"). En páginas que no están hechas con Elementor
 *    ese CSS a veces no se carga y el menú se ve distinto.
 * ---------------------------------------------------------------------- */
function nce_elementor_kit_id() {
	return defined( 'ELEMENTOR_VERSION' ) ? (int) get_option( 'elementor_active_kit' ) : 0;
}

add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( nce_tipos_activos() ) || ! class_exists( '\\Elementor\\Plugin' ) ) {
		return;
	}
	$o = nce_opt();
	if ( empty( $o['elementor_estilos'] ) ) {
		return;
	}
	try {
		wp_enqueue_style( 'elementor-frontend' );
		$kit = nce_elementor_kit_id();
		if ( $kit && class_exists( '\\Elementor\\Core\\Files\\CSS\\Post' ) ) {
			\Elementor\Core\Files\CSS\Post::create( $kit )->enqueue();
		}
	} catch ( \Throwable $e ) {
		return; // Si Elementor cambia su interior, no se rompe la página.
	}
}, 30 );

add_filter( 'body_class', function ( $clases ) {
	if ( is_singular( nce_tipos_activos() ) ) {
		$o   = nce_opt();
		$kit = nce_elementor_kit_id();
		if ( $kit && ! empty( $o['elementor_estilos'] ) && ! in_array( 'elementor-kit-' . $kit, $clases, true ) ) {
			$clases[] = 'elementor-kit-' . $kit;
		}
	}
	return $clases;
}, 20 );

/* -------------------------------------------------------------------------
 * 6. Listado de notas: [nce_notas]
 * ---------------------------------------------------------------------- */
// Texto resumen de una nota: bajada, extracto o primeras palabras del texto.
function nce_extracto_nota( $r, $palabras = 30 ) {
	$base = nce_campo_activo( 'bajada' ) ? (string) get_post_meta( $r->ID, 'nce_bajada', true ) : '';
	if ( '' === $base ) {
		$base = (string) $r->post_excerpt;
	}
	if ( '' === $base ) {
		$base = wp_strip_all_tags( strip_shortcodes( $r->post_content ) );
	}
	return wp_trim_words( $base, $palabras, '…' );
}

// Minutos de lectura (unas 200 palabras por minuto). 0 si no se puede calcular.
function nce_minutos_lectura( $r ) {
	$texto = trim( wp_strip_all_tags( strip_shortcodes( $r->post_content ) ) );
	if ( '' === $texto ) {
		return 0;
	}
	$palabras = preg_split( '/\s+/u', $texto, -1, PREG_SPLIT_NO_EMPTY );
	return max( 1, (int) ceil( count( $palabras ) / 200 ) );
}

// Nota destacada: foto grande a la izquierda, título, resumen, fecha, minutos de lectura y botón.
function nce_html_destacada( $r ) {
	$img     = has_post_thumbnail( $r ) ? get_the_post_thumbnail( $r, 'large' ) : '';
	$minutos = nce_minutos_lectura( $r );
	$texto   = nce_extracto_nota( $r, 32 );

	return '<article class="nce-dest"><a class="nce-dest__enlace" href="' . esc_url( get_permalink( $r ) ) . '">'
		. '<span class="nce-dest__img">' . $img . '</span>'
		. '<span class="nce-dest__cuerpo">'
		. '<span class="nce-dest__titulo">' . esc_html( get_the_title( $r ) ) . '</span>'
		. ( '' !== $texto ? '<span class="nce-dest__texto">' . esc_html( $texto ) . '</span>' : '' )
		. '<span class="nce-dest__meta"><span class="nce-dest__fecha">' . esc_html( get_the_date( 'd/m/Y', $r ) ) . '</span>'
		. ( $minutos ? '<span class="nce-dest__lectura">' . (int) $minutos . ' min de lectura</span>' : '' )
		. '</span>'
		. '<span class="nce-dest__boton">Leer más</span>'
		. '</span></a></article>';
}

function nce_shortcode_notas( $atts ) {
	$a = shortcode_atts( array(
		'de'         => 'notas',
		'cantidad'   => 9,
		'columnas'   => 3,
		'tipo'       => '',
		'orden'      => 'recientes',
		'paginacion' => 'si',
		'destacada'  => 'no',
		'ancho'      => 1200,
	), $atts, 'nce_notas' );

	$pt = ( 'entradas' === $a['de'] ) ? 'post' : 'nota';
	if ( ! post_type_exists( $pt ) ) {
		return '';
	}

	$cantidad = max( 1, min( 48, (int) $a['cantidad'] ) );
	$cols     = max( 1, min( 5, (int) $a['columnas'] ) );
	$paginar  = ( 'no' !== strtolower( (string) $a['paginacion'] ) );
	$pag      = ( $paginar && isset( $_GET['npag'] ) ) ? max( 1, absint( wp_unslash( $_GET['npag'] ) ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification

	$qa = array(
		'post_type'           => $pt,
		'post_status'         => 'publish',
		'posts_per_page'      => $cantidad,
		'paged'               => $pag,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => ! $paginar,
		'orderby'             => 'date',
		'order'               => 'DESC',
	);
	if ( 'antiguas' === $a['orden'] ) {
		$qa['order'] = 'ASC';
	} elseif ( 'titulo' === $a['orden'] ) {
		$qa['orderby'] = 'title';
		$qa['order']   = 'ASC';
	}

	$tax = ( 'post' === $pt ) ? 'category' : ( taxonomy_exists( 'tipo_nota' ) ? 'tipo_nota' : 'category' );
	if ( '' !== trim( (string) $a['tipo'] ) ) {
		$slugs = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', $a['tipo'] ) ) ) );
		if ( $slugs ) {
			$qa['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => $tax,
					'field'    => 'slug',
					'terms'    => array_values( $slugs ),
				),
			);
		}
	}

	// La primera nota (según el orden elegido) se muestra grande solo en la página 1.
	$dest = null;
	if ( 'si' === strtolower( (string) $a['destacada'] ) ) {
		$qd                   = $qa;
		$qd['posts_per_page'] = 1;
		$qd['paged']          = 1;
		$qd['no_found_rows']  = true;
		$rd                   = new WP_Query( $qd );
		if ( $rd->posts ) {
			$dest               = $rd->posts[0];
			$qa['post__not_in'] = array( $dest->ID );
		}
	}

	$q = new WP_Query( $qa );
	wp_enqueue_style( 'nce-front', NCE_URL . 'assets/front.css', array(), NCE_VERSION );

	$ancho = max( 400, min( 2400, (int) $a['ancho'] ) );
	$html  = '<div class="nce-listado" style="--nce-cols:' . (int) $cols . ';--nce-ancho:' . $ancho . 'px">';

	if ( $dest && 1 === $pag ) {
		$html .= nce_html_destacada( $dest );
	}

	if ( $q->have_posts() ) {
		$html .= '<div class="nce-cards">';
		foreach ( $q->posts as $r ) {
			$html .= nce_html_card( $r );
		}
		$html .= '</div>';

		if ( $paginar && $q->max_num_pages > 1 ) {
			$flecha  = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
			$base    = str_replace( '999999999', '%#%', add_query_arg( 'npag', 999999999 ) );
			$enlaces = paginate_links( array(
				'base'      => $base,
				'format'    => '',
				'current'   => $pag,
				'total'     => $q->max_num_pages,
				'type'      => 'list',
				'prev_text' => $flecha . '<span class="screen-reader-text">Anterior</span>',
				'next_text' => $flecha . '<span class="screen-reader-text">Siguiente</span>',
			) );
			$html   .= '<nav class="nce-paginacion" aria-label="Paginación">' . $enlaces . '</nav>';
		}
	} elseif ( ! $dest ) {
		$html .= '<p class="nce-vacio">Aún no hay notas para mostrar.</p>';
	}
	$html .= '</div>';

	return $html;
}
add_shortcode( 'nce_notas', 'nce_shortcode_notas' );

// [nce_listado]: igual que [nce_notas] pero con la primera nota en grande.
add_shortcode( 'nce_listado', function ( $atts ) {
	$atts = is_array( $atts ) ? $atts : array();
	if ( ! isset( $atts['destacada'] ) ) {
		$atts['destacada'] = 'si';
	}
	return nce_shortcode_notas( $atts );
} );

/* -------------------------------------------------------------------------
 * 7. Cabecera justo debajo del menú (modo "tema")
 *    La cabecera se dibuja dentro del contenido (siempre visible) y un pequeño
 *    script la mueve justo después del encabezado del sitio. Si el script no
 *    encuentra el encabezado, la cabecera se queda donde está.
 * ---------------------------------------------------------------------- */
function nce_script_mover() {
	static $impreso = false;
	if ( $impreso ) {
		return '';
	}
	$impreso = true;
	return '<script>(function(){var b=document.querySelector("[data-nce-mover]");if(!b){return;}'
		. 'var sel=[".elementor-location-header","[data-elementor-type=\'header\']","#masthead","header.site-header","#site-header",".site-header","header#header","#header","body > header","header[role=\'banner\']","header.header"];'
		. 'var h=null,i,c;for(i=0;i<sel.length&&!h;i++){c=document.querySelector(sel[i]);if(c&&!c.contains(b)){h=c;}}'
		. 'if(h&&h.parentNode){h.parentNode.insertBefore(b,h.nextSibling);}b.removeAttribute("data-nce-mover");})();</script>';
}

function nce_html_hero_bloque( $p ) {
	if ( ! empty( $GLOBALS['nce_hero_impreso'] ) ) {
		return ''; // Ya se dibujó con [nce_banner] en la plantilla de cabecera.
	}
	$o    = nce_opt();
	$hero = nce_html_hero( $p );
	if ( '' === $hero ) {
		return '';
	}
	if ( 'tema' === $o['plantilla'] && 'auto' === $o['hero_posicion'] ) {
		return '<div class="nce-hero-bloque" data-nce-mover="1">' . $hero . '</div>' . nce_script_mover();
	}
	return $hero;
}

/* -------------------------------------------------------------------------
 * 8. Banner como shortcode: [nce_banner]
 *    Para ponerlo exactamente donde se quiera (por ejemplo, en la plantilla de
 *    cabecera de Elementor, debajo del menú). Por defecto solo se muestra en
 *    las páginas de nota; con en="siempre" se muestra en cualquier página.
 * ---------------------------------------------------------------------- */
function nce_shortcode_banner( $atts ) {
	$a = shortcode_atts( array(
		'en'     => 'notas',
		'texto'  => '',
		'imagen' => 0,
	), $atts, 'nce_banner' );

	$p = null;
	if ( is_singular( nce_tipos_activos() ) ) {
		$obj = get_queried_object();
		$p   = ( $obj instanceof WP_Post ) ? $obj : null;
	}
	if ( 'siempre' !== $a['en'] && ! $p ) {
		return '';
	}

	wp_enqueue_style( 'nce-front', NCE_URL . 'assets/front.css', array(), NCE_VERSION );
	$html = nce_html_hero( $p, array(
		'texto'  => $a['texto'],
		'imagen' => (int) $a['imagen'],
	) );
	if ( $p && '' !== $html ) {
		$GLOBALS['nce_hero_impreso'] = true;
	}
	return $html;
}
add_shortcode( 'nce_banner', 'nce_shortcode_banner' );

/* -------------------------------------------------------------------------
 * 9. Carrusel de notas ("Últimas noticias"): shortcode + widget de Elementor
 * ---------------------------------------------------------------------- */
add_action( 'wp_enqueue_scripts', function () {
	wp_register_style( 'nce-front', NCE_URL . 'assets/front.css', array(), NCE_VERSION );
	wp_register_script( 'nce-carrusel', NCE_URL . 'assets/carrusel.js', array(), NCE_VERSION, true );
}, 5 );

// "Últimas noticias": todas las palabras en celeste y la última en azul oscuro.
function nce_titulo_dos_colores( $texto ) {
	$palabras = preg_split( '/\s+/', trim( (string) $texto ) );
	if ( ! $palabras || '' === $palabras[0] ) {
		return '';
	}
	$ultima = array_pop( $palabras );
	$html   = $palabras ? '<span class="nce-t-a">' . esc_html( implode( ' ', $palabras ) ) . '</span> ' : '';
	return $html . '<span class="nce-t-b">' . esc_html( $ultima ) . '</span>';
}

function nce_html_carrusel( $args = array() ) {
	$a = wp_parse_args( $args, array(
		'titulo'   => '',
		'ancho'    => 1200,
		'cantidad' => 8,
		'de'       => 'notas',
		'tipo'     => '',
		'extracto' => 'no',
		'fecha'    => 'si',
	) );

	$pt = ( 'entradas' === $a['de'] ) ? 'post' : 'nota';
	if ( ! post_type_exists( $pt ) ) {
		return '';
	}

	$qa = array(
		'post_type'           => $pt,
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, min( 24, (int) $a['cantidad'] ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( is_singular( $pt ) ) {
		$qa['post__not_in'] = array( get_queried_object_id() );
	}
	$tax = ( 'post' === $pt ) ? 'category' : ( taxonomy_exists( 'tipo_nota' ) ? 'tipo_nota' : 'category' );
	if ( '' !== trim( (string) $a['tipo'] ) ) {
		$slugs = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', $a['tipo'] ) ) ) );
		if ( $slugs ) {
			$qa['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array(
					'taxonomy' => $tax,
					'field'    => 'slug',
					'terms'    => array_values( $slugs ),
				),
			);
		}
	}

	wp_enqueue_style( 'nce-front', NCE_URL . 'assets/front.css', array(), NCE_VERSION );
	wp_enqueue_script( 'nce-carrusel', NCE_URL . 'assets/carrusel.js', array(), NCE_VERSION, true );

	$q = new WP_Query( $qa );
	if ( ! $q->have_posts() ) {
		return '<p class="nce-vacio">Aún no hay notas para mostrar.</p>';
	}

	$con_extracto = ( 'no' !== strtolower( (string) $a['extracto'] ) );
	$con_fecha    = ( 'no' !== strtolower( (string) $a['fecha'] ) );
	$flecha       = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

	$ancho = max( 400, min( 2400, (int) $a['ancho'] ) );
	$html  = '<section class="nce-carrusel" data-nce-carrusel style="--nce-ancho:' . $ancho . 'px">';
	$titulo = nce_titulo_dos_colores( $a['titulo'] );
	if ( '' !== $titulo ) {
		$html .= '<h2 class="nce-carrusel__titulo">' . $titulo . '</h2>';
	}
	$html .= '<div class="nce-carrusel__marco">';
	$html .= '<button type="button" class="nce-carrusel__btn nce-carrusel__btn--prev" aria-label="Notas anteriores">' . $flecha . '</button>';
	$html .= '<div class="nce-carrusel__pista" tabindex="0" role="region" aria-label="' . esc_attr( wp_strip_all_tags( $a['titulo'] ) ) . '">';

	foreach ( $q->posts as $r ) {
		$img = has_post_thumbnail( $r ) ? get_the_post_thumbnail( $r, 'medium_large' ) : '';

		$txt = '';
		if ( $con_extracto ) {
			$base = nce_campo_activo( 'bajada' ) ? (string) get_post_meta( $r->ID, 'nce_bajada', true ) : '';
			if ( '' === $base ) {
				$base = (string) $r->post_excerpt;
			}
			if ( '' === $base ) {
				$base = wp_strip_all_tags( strip_shortcodes( $r->post_content ) );
			}
			$txt = wp_trim_words( $base, 24, '…' );
		}

		$html .= '<article class="nce-ccard"><a class="nce-ccard__enlace" href="' . esc_url( get_permalink( $r ) ) . '">'
			. '<span class="nce-ccard__img">' . $img . '</span>'
			. '<span class="nce-ccard__cuerpo">'
			. ( $con_fecha ? '<span class="nce-ccard__fecha">' . esc_html( get_the_date( 'd/m/Y', $r ) ) . '</span>' : '' )
			. '<span class="nce-ccard__titulo">' . esc_html( get_the_title( $r ) ) . '</span>'
			. ( '' !== $txt ? '<span class="nce-ccard__texto">' . esc_html( $txt ) . '</span>' : '' )
			. '<span class="nce-ccard__mas">Leer más <span aria-hidden="true">&rarr;</span></span>'
			. '</span></a></article>';
	}

	$html .= '</div>';
	$html .= '<button type="button" class="nce-carrusel__btn nce-carrusel__btn--next" aria-label="Notas siguientes">' . $flecha . '</button>';
	$html .= '</div></section>';

	return $html;
}

add_shortcode( 'nce_carrusel', function ( $atts ) {
	$a = shortcode_atts( array(
		'titulo'   => '',
		'ancho'    => 1200,
		'cantidad' => 8,
		'de'       => 'notas',
		'tipo'     => '',
		'extracto' => 'no',
		'fecha'    => 'si',
	), $atts, 'nce_carrusel' );
	return nce_html_carrusel( $a );
} );

// Widget de Elementor (requiere Elementor 3.5 o superior).
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	require_once NCE_PATH . 'includes/elementor-carrusel.php';
	require_once NCE_PATH . 'includes/elementor-listado.php';
	$widgets_manager->register( new NCE_Elementor_Carrusel() );
	$widgets_manager->register( new NCE_Elementor_Listado() );
} );
