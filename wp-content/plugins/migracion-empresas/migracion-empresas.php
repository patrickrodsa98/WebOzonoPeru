<?php
/**
 * Plugin Name: Migración de Empresas
 * Description: Carrusel responsive de empresas. Cada tarjeta empieza con la imagen vertical y una franja azul con el texto; al pasar el mouse (o tocarla en el celular) se abre y muestra un texto y el botón "Ver más". Incluye shortcode [migracion_empresas] y widget de Elementor.
 * Version: 1.1.0
 * Requires at least: 5.8
 * Requires PHP: 7.2
 * Text Domain: migracion-empresas
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MGE_VERSION', '1.1.0' );
define( 'MGE_PATH', plugin_dir_path( __FILE__ ) );
define( 'MGE_URL', plugin_dir_url( __FILE__ ) );

/* ------------------------------------------------------------------
 * Tipo de contenido: Migración de empresas
 * ---------------------------------------------------------------- */
function mge_registrar_cpt() {
	register_post_type( 'migracion_empresa', array(
		'labels'       => array(
			'name'                  => 'Migración de empresas',
			'singular_name'         => 'Empresa',
			'menu_name'             => 'Migración de empresas',
			'all_items'             => 'Todas las empresas',
			'add_new'               => 'Añadir nuevo',
			'add_new_item'          => 'Añadir empresa',
			'edit_item'             => 'Editar empresa',
			'new_item'              => 'Nuevo empresa',
						'search_items'          => 'Buscar empresas',
			'not_found'             => 'No hay empresas todavía',
			'not_found_in_trash'    => 'No hay empresas en la papelera',
			'featured_image'        => 'Imagen de la empresa',
			'set_featured_image'    => 'Elegir imagen de la empresa',
			'remove_featured_image' => 'Quitar imagen de la empresa',
			'use_featured_image'    => 'Usar como imagen de la empresa',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'show_in_rest' => false,
		'menu_icon'    => 'dashicons-building',
		'menu_position'=> 22,
		'supports'     => array( 'title', 'thumbnail', 'page-attributes' ),
	) );
}
add_action( 'init', 'mge_registrar_cpt' );

register_activation_hook( __FILE__, function () {
	mge_registrar_cpt();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/* ------------------------------------------------------------------
 * Campos de la empresa (caja debajo del título)
 * ---------------------------------------------------------------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'mge_datos', 'Datos de la tarjeta', 'mge_metabox', 'migracion_empresa', 'normal', 'high' );
} );

function mge_metabox( $post ) {
	wp_nonce_field( 'mge_guardar', 'mge_nonce' );
	$desc   = get_post_meta( $post->ID, 'mge_desc', true );
	$enlace = get_post_meta( $post->ID, 'mge_enlace', true );
	?>
	<style>
		.mge-campo { margin: 0 0 16px; }
		.mge-campo label { display: block; margin-bottom: 4px; font-weight: 600; }
		.mge-campo input[type=url], .mge-campo textarea { width: 100%; }
		.mge-campo .description { margin: 4px 0 0; }
	</style>
	<div class="mge-campo">
		<label for="mge_desc">Descripción</label>
		<textarea id="mge_desc" name="mge_desc" rows="3" maxlength="220"><?php echo esc_textarea( $desc ); ?></textarea>
		<p class="description">Texto que aparece al pasar el mouse sobre la tarjeta (hasta 220 caracteres).</p>
	</div>
	<div class="mge-campo">
		<label for="mge_enlace">Enlace de «Ver más»</label>
		<input type="url" id="mge_enlace" name="mge_enlace" value="<?php echo esc_attr( $enlace ); ?>" placeholder="https://…">
		<p class="description">Dirección a la que lleva el botón «Ver más».</p>
	</div>
	<p class="description">El orden de las tarjetas se cambia con el campo <strong>Orden</strong> (caja "Atributos") de la columna derecha: 0 primero, luego 1, 2, 3…</p>
	<?php
}

add_action( 'save_post_migracion_empresa', function ( $id ) {
	if ( ! isset( $_POST['mge_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mge_nonce'] ) ), 'mge_guardar' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	update_post_meta( $id, 'mge_desc', isset( $_POST['mge_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['mge_desc'] ) ) : '' );
	update_post_meta( $id, 'mge_enlace', isset( $_POST['mge_enlace'] ) ? esc_url_raw( wp_unslash( $_POST['mge_enlace'] ) ) : '' );
} );

/* ------------------------------------------------------------------
 * Lista de empresas en el administrador: imagen, texto y orden
 * ---------------------------------------------------------------- */
add_filter( 'enter_title_here', function ( $t, $post ) {
	return ( $post && 'migracion_empresa' === $post->post_type ) ? 'Nombre de la empresa' : $t;
}, 10, 2 );

add_filter( 'manage_migracion_empresa_posts_columns', function ( $cols ) {
	$nuevo = array();
	foreach ( $cols as $k => $v ) {
		if ( 'title' === $k ) {
			$nuevo['mge_img'] = 'Imagen';
		}
		$nuevo[ $k ] = $v;
		if ( 'title' === $k ) {
			$nuevo['mge_desc']  = 'Descripción';
			$nuevo['mge_orden'] = 'Orden';
		}
	}
	return $nuevo;
} );

add_action( 'manage_migracion_empresa_posts_custom_column', function ( $col, $id ) {
	if ( 'mge_img' === $col ) {
		echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, array( 70, 70 ) ) : '—'; // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( 'mge_desc' === $col ) {
		echo esc_html( wp_trim_words( (string) get_post_meta( $id, 'mge_desc', true ), 14, '…' ) );
	} elseif ( 'mge_orden' === $col ) {
		echo (int) get_post_field( 'menu_order', $id );
	}
}, 10, 2 );

add_filter( 'manage_edit-migracion_empresa_sortable_columns', function ( $cols ) {
	$cols['mge_orden'] = 'menu_order';
	return $cols;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'migracion_empresa' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'menu_order title' );
		$q->set( 'order', 'ASC' );
	}
} );

/* ------------------------------------------------------------------
 * Estilos y script
 * ---------------------------------------------------------------- */
add_action( 'init', function () {
	wp_register_style( 'mge-front', MGE_URL . 'assets/front.css', array(), MGE_VERSION );
	wp_register_script( 'mge-front', MGE_URL . 'assets/front.js', array(), MGE_VERSION, true );
} );

/* ------------------------------------------------------------------
 * Carrusel
 * ---------------------------------------------------------------- */
function mge_num( $n ) {
	return rtrim( rtrim( number_format( (float) $n, 2, '.', '' ), '0' ), '.' );
}

// Devuelve array( tarjetas visibles (con un pedacito de la siguiente), cantidad de espacios ).
function mge_vista( $cols, $asomar, $min, $max ) {
	$cols = max( $min, min( $max, (int) $cols ) );
	$frac = $asomar ? ( 1 === $cols ? 0.12 : 0.2 ) : 0;
	return array( $cols + $frac, $asomar ? $cols : $cols - 1 );
}

// Computadora: ventana exacta de N tarjetas (con su espacio) y la siguiente comienza justo al borde.
function mge_vista_pc( $cols, $min, $max ) {
	$cols = max( $min, min( $max, (int) $cols ) );
	return array( $cols, $cols );
}

function mge_html( $args = array() ) {
	$a = wp_parse_args( $args, array(
		'cantidad'          => 8,
		'orden'             => 'manual',
		'columnas'          => 3,
		'columnas_tablet'   => 2,
		'columnas_movil'    => 1,
		'asomar'            => 'si',
		'titulo_abierto'    => 'no',
		'ancho'             => 1200,
		'espacio'           => 46,
		'ancho_tarjeta'     => 227,
		'color_panel'       => '',
		'color_boton'       => '',
		'color_boton_texto' => '',
		'tam_titulo'        => 15,
		'tam_desc'          => 13,
	) );

	$qa = array(
		'post_type'           => 'migracion_empresa',
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, min( 50, (int) $a['cantidad'] ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	switch ( $a['orden'] ) {
		case 'recientes':
			$qa['orderby'] = 'date';
			$qa['order']   = 'DESC';
			break;
		case 'antiguas':
			$qa['orderby'] = 'date';
			$qa['order']   = 'ASC';
			break;
		case 'alfabetico':
			$qa['orderby'] = 'title';
			$qa['order']   = 'ASC';
			break;
		default:
			$qa['orderby'] = array( 'menu_order' => 'ASC', 'date' => 'DESC' );
	}

	wp_enqueue_style( 'mge-front' );
	wp_enqueue_script( 'mge-front' );

	$q = new WP_Query( $qa );
	if ( ! $q->have_posts() ) {
		return current_user_can( 'edit_posts' ) ? '<p class="mge-vacio">Aún no hay empresas publicados. Créalos en el menú "Migración de empresas".</p>' : '';
	}

	$asomar = ( 'no' !== strtolower( (string) $a['asomar'] ) );
	$t_open = in_array( strtolower( (string) $a['titulo_abierto'] ), array( 'si', 'sí', 'yes', '1', 'true' ), true );

	list( $n_d, $g_d ) = mge_vista_pc( $a['columnas'], 1, 6 );
	list( $n_t, $g_t ) = mge_vista( $a['columnas_tablet'], false, 1, 4 );
	list( $n_m, $g_m ) = mge_vista( $a['columnas_movil'], false, 1, 2 );

	$st  = '--mge-ancho:' . max( 400, min( 2400, (int) $a['ancho'] ) ) . 'px;';
	$st .= '--mge-card-w:' . max( 160, min( 600, (int) $a['ancho_tarjeta'] ) ) . 'px;';
	$st .= '--mge-gap-d:' . max( 0, min( 120, (int) $a['espacio'] ) ) . 'px;';
	$st .= '--mge-n-d:' . mge_num( $n_d ) . ';--mge-g-d:' . (int) $g_d . ';';
	$st .= '--mge-n-t:' . mge_num( $n_t ) . ';--mge-g-t:' . (int) $g_t . ';';
	$st .= '--mge-n-m:' . mge_num( $n_m ) . ';--mge-g-m:' . (int) $g_m . ';';
	$st .= '--mge-fs-titulo:' . max( 12, min( 40, (int) $a['tam_titulo'] ) ) . 'px;';
	$st .= '--mge-fs-desc:' . max( 10, min( 28, (int) $a['tam_desc'] ) ) . 'px;';
	$vars = array(
		'--mge-azul'        => $a['color_panel'],
		'--mge-boton'       => $a['color_boton'],
		'--mge-boton-texto' => $a['color_boton_texto'],
	);
	foreach ( $vars as $nombre => $valor ) {
		$hex = sanitize_hex_color( (string) $valor );
		if ( $hex ) {
			$st .= $nombre . ':' . $hex . ';';
		}
	}

	$flecha = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

	$html  = '<section class="mge' . ( $t_open ? ' mge--titulo-abierto' : '' ) . '" data-mge style="' . esc_attr( $st ) . '">';
	$html .= '<div class="mge__marco">';
	$html .= '<button type="button" class="mge__btn mge__btn--prev" aria-label="Empresas anteriores">' . $flecha . '</button>';
	$html .= '<div class="mge__pista" tabindex="0" role="region" aria-label="Migración de empresas">';

	foreach ( $q->posts as $r ) {
		$titulo = get_the_title( $r );
		$desc   = trim( (string) get_post_meta( $r->ID, 'mge_desc', true ) );
		$url    = trim( (string) get_post_meta( $r->ID, 'mge_enlace', true ) );
		$img   = has_post_thumbnail( $r ) ? get_the_post_thumbnail( $r, 'large', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => $titulo ) ) : '';

		$clases = 'mge-card' . ( '' === $desc ? ' mge-card--sin-desc' : '' );

		$html .= '<article class="' . esc_attr( $clases ) . '" tabindex="0">';
		$html .= '<div class="mge-card__img">' . $img . '</div>';
		$html .= '<div class="mge-card__panel">';
		$html .= '<div class="mge-card__fila mge-card__fila--titulo"><div><h3 class="mge-card__titulo">' . esc_html( $titulo ) . '</h3></div></div>';
		$html .= '<div class="mge-card__fila mge-card__fila--extra"><div>';
		if ( '' !== $desc ) {
			$html .= '<p class="mge-card__desc">' . esc_html( $desc ) . '</p>';
		}
		if ( '' !== $url ) {
			$html .= '<a class="mge-card__boton" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">Ver más</a>';
		}
		$html .= '</div></div>';
		$html .= '</div></article>';
	}

	$html .= '</div>';
	$html .= '<button type="button" class="mge__btn mge__btn--next" aria-label="Empresas siguientes">' . $flecha . '</button>';
	$html .= '</div></section>';

	return $html;
}

add_shortcode( 'migracion_empresas', function ( $atts ) {
	$a = shortcode_atts( array(
		'cantidad'          => 8,
		'orden'             => 'manual',
		'columnas'          => 3,
		'columnas_tablet'   => 2,
		'columnas_movil'    => 1,
		'asomar'            => 'si',
		'titulo_abierto'    => 'no',
		'ancho'             => 1200,
		'espacio'           => 46,
		'ancho_tarjeta'     => 227,
		'color_panel'       => '',
		'color_boton'       => '',
		'color_boton_texto' => '',
		'tam_titulo'        => 15,
		'tam_desc'          => 13,
	), $atts, 'migracion_empresas' );
	return mge_html( $a );
} );

/* ------------------------------------------------------------------
 * Widget de Elementor (requiere Elementor 3.5 o superior)
 * ---------------------------------------------------------------- */
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	require_once MGE_PATH . 'includes/elementor-widget.php';
	$widgets_manager->register( new MGE_Elementor_Widget() );
} );

/* ------------------------------------------------------------------
 * Página de ayuda: Migración de empresas → Cómo usar
 * ---------------------------------------------------------------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=migracion_empresa', 'Cómo usar', 'Cómo usar', 'edit_posts', 'mge-ayuda', 'mge_pagina_ayuda' );
} );

function mge_pagina_ayuda() {
	?>
	<div class="wrap">
		<h1>Migración de empresas — Cómo usar</h1>
		<h2>1. Crea las empresas</h2>
		<p>En <strong>Migración de empresas → Añadir nuevo</strong> escribe el nombre de la empresa (es el texto de la franja azul), elige la <em>imagen de la empresa</em> (columna derecha), y completa el texto que aparece al abrir la tarjeta y el enlace del botón "Ver más". Con el campo <em>Orden</em> defines la posición (0 primero, luego 1, 2, 3…).</p>
		<h2>2. Muéstralas en tu web</h2>
		<p><strong>Con Elementor:</strong> busca el widget <strong>"Migración de empresas"</strong> y arrástralo a la página. Allí cambias columnas, colores y tamaños.</p>
		<p><strong>Con shortcode:</strong> pega esto en cualquier página o bloque:</p>
		<p><code>[migracion_empresas]</code></p>
		<p>Opciones (todas opcionales):</p>
		<ul style="list-style:disc;margin-left:22px">
			<li><code>cantidad="8"</code> — cuántas empresas se cargan.</li>
			<li><code>orden="manual"</code> — también <code>recientes</code>, <code>antiguas</code> o <code>alfabetico</code>.</li>
			<li><code>columnas="3"</code> · <code>columnas_tablet="2"</code> · <code>columnas_movil="1"</code> — tarjetas visibles según el dispositivo.</li>
						<li><code>titulo_abierto="si"</code> — mantiene el título visible cuando la tarjeta se abre.</li>
			<li><code>ancho="1200"</code> · <code>espacio="46"</code> · <code>ancho_tarjeta="227"</code> — ancho máximo de la caja, espacio entre tarjetas y ancho de cada tarjeta en computadora (px).</li>
			<li><code>color_panel="#29B6FF"</code> · <code>color_boton="#FFE45C"</code> · <code>color_boton_texto="#1E2B9B"</code></li>
			<li><code>tam_titulo="15"</code> · <code>tam_desc="13"</code> — tamaño de letra (px).</li>
		</ul>
		<h2>3. Cómo se comporta</h2>
		<p>Todas las tarjetas empiezan cerradas: imagen vertical con la franja azul. En computadora, la tarjeta se abre al pasar el mouse. En tablet y celular se abre al tocarla, y se desliza con el dedo.</p>
	</div>
	<?php
}
