<?php
/**
 * Plugin Name: Casos de Éxito
 * Description: Carrusel responsive de casos de éxito. Cada tarjeta empieza con la imagen vertical y una franja azul con el texto; al pasar el mouse (o tocarla en el celular) se abre y muestra un texto y el botón "Ver más". Incluye shortcode [casos_exito] y widget de Elementor.
 * Version: 1.1.0
 * Requires at least: 5.8
 * Requires PHP: 7.2
 * Text Domain: casos-de-exito
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CEX_VERSION', '1.1.0' );
define( 'CEX_PATH', plugin_dir_path( __FILE__ ) );
define( 'CEX_URL', plugin_dir_url( __FILE__ ) );

/* ------------------------------------------------------------------
 * Tipo de contenido: Casos de éxito
 * ---------------------------------------------------------------- */
function cex_registrar_cpt() {
	register_post_type( 'caso_exito', array(
		'labels'       => array(
			'name'                  => 'Casos de éxito',
			'singular_name'         => 'Caso de éxito',
			'menu_name'             => 'Casos de éxito',
			'all_items'             => 'Todos los casos',
			'add_new'               => 'Añadir nuevo',
			'add_new_item'          => 'Añadir caso de éxito',
			'edit_item'             => 'Editar caso de éxito',
			'new_item'              => 'Nuevo caso de éxito',
						'search_items'          => 'Buscar casos',
			'not_found'             => 'No hay casos de éxito todavía',
			'not_found_in_trash'    => 'No hay casos en la papelera',
			'featured_image'        => 'Imagen del caso',
			'set_featured_image'    => 'Elegir imagen del caso',
			'remove_featured_image' => 'Quitar imagen del caso',
			'use_featured_image'    => 'Usar como imagen del caso',
		),
		'public'       => false,
		'show_ui'      => true,
		'show_in_menu' => true,
		'show_in_rest' => false,
		'menu_icon'    => 'dashicons-awards',
		'menu_position'=> 21,
		'supports'     => array( 'title', 'thumbnail', 'page-attributes' ),
	) );
}
add_action( 'init', 'cex_registrar_cpt' );

register_activation_hook( __FILE__, function () {
	cex_registrar_cpt();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

/* ------------------------------------------------------------------
 * Campos del caso (caja debajo del título)
 * ---------------------------------------------------------------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'cex_datos', 'Datos de la tarjeta', 'cex_metabox', 'caso_exito', 'normal', 'high' );
} );

function cex_metabox( $post ) {
	wp_nonce_field( 'cex_guardar', 'cex_nonce' );
	$desc   = get_post_meta( $post->ID, 'cex_desc', true );
	$enlace = get_post_meta( $post->ID, 'cex_enlace', true );
	?>
	<style>
		.cex-campo { margin: 0 0 16px; }
		.cex-campo label { display: block; margin-bottom: 4px; font-weight: 600; }
		.cex-campo input[type=url], .cex-campo textarea { width: 100%; }
		.cex-campo .description { margin: 4px 0 0; }
	</style>
	<div class="cex-campo">
		<label for="cex_desc">Descripción</label>
		<textarea id="cex_desc" name="cex_desc" rows="3" maxlength="220"><?php echo esc_textarea( $desc ); ?></textarea>
		<p class="description">Texto que aparece al pasar el mouse sobre la tarjeta (hasta 220 caracteres).</p>
	</div>
	<div class="cex-campo">
		<label for="cex_enlace">Enlace de «Ver más»</label>
		<input type="url" id="cex_enlace" name="cex_enlace" value="<?php echo esc_attr( $enlace ); ?>" placeholder="https://…">
		<p class="description">Dirección a la que lleva el botón «Ver más».</p>
	</div>
	<p class="description">El orden de las tarjetas se cambia con el campo <strong>Orden</strong> (caja "Atributos") de la columna derecha: 0 primero, luego 1, 2, 3…</p>
	<?php
}

add_action( 'save_post_caso_exito', function ( $id ) {
	if ( ! isset( $_POST['cex_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cex_nonce'] ) ), 'cex_guardar' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	update_post_meta( $id, 'cex_desc', isset( $_POST['cex_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cex_desc'] ) ) : '' );
	update_post_meta( $id, 'cex_enlace', isset( $_POST['cex_enlace'] ) ? esc_url_raw( wp_unslash( $_POST['cex_enlace'] ) ) : '' );
} );

/* ------------------------------------------------------------------
 * Lista de casos en el administrador: imagen, texto y orden
 * ---------------------------------------------------------------- */
add_filter( 'enter_title_here', function ( $t, $post ) {
	return ( $post && 'caso_exito' === $post->post_type ) ? 'Texto de la franja azul' : $t;
}, 10, 2 );

add_filter( 'manage_caso_exito_posts_columns', function ( $cols ) {
	$nuevo = array();
	foreach ( $cols as $k => $v ) {
		if ( 'title' === $k ) {
			$nuevo['cex_img'] = 'Imagen';
		}
		$nuevo[ $k ] = $v;
		if ( 'title' === $k ) {
			$nuevo['cex_desc']  = 'Descripción';
			$nuevo['cex_orden'] = 'Orden';
		}
	}
	return $nuevo;
} );

add_action( 'manage_caso_exito_posts_custom_column', function ( $col, $id ) {
	if ( 'cex_img' === $col ) {
		echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, array( 70, 70 ) ) : '—'; // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( 'cex_desc' === $col ) {
		echo esc_html( wp_trim_words( (string) get_post_meta( $id, 'cex_desc', true ), 14, '…' ) );
	} elseif ( 'cex_orden' === $col ) {
		echo (int) get_post_field( 'menu_order', $id );
	}
}, 10, 2 );

add_filter( 'manage_edit-caso_exito_sortable_columns', function ( $cols ) {
	$cols['cex_orden'] = 'menu_order';
	return $cols;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'caso_exito' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'menu_order title' );
		$q->set( 'order', 'ASC' );
	}
} );

/* ------------------------------------------------------------------
 * Estilos y script
 * ---------------------------------------------------------------- */
add_action( 'init', function () {
	wp_register_style( 'cex-front', CEX_URL . 'assets/front.css', array(), CEX_VERSION );
	wp_register_script( 'cex-front', CEX_URL . 'assets/front.js', array(), CEX_VERSION, true );
} );

/* ------------------------------------------------------------------
 * Carrusel
 * ---------------------------------------------------------------- */
function cex_num( $n ) {
	return rtrim( rtrim( number_format( (float) $n, 2, '.', '' ), '0' ), '.' );
}

// Devuelve array( tarjetas visibles (con un pedacito de la siguiente), cantidad de espacios ).
function cex_vista( $cols, $asomar, $min, $max ) {
	$cols = max( $min, min( $max, (int) $cols ) );
	$frac = $asomar ? ( 1 === $cols ? 0.12 : 0.2 ) : 0;
	return array( $cols + $frac, $asomar ? $cols : $cols - 1 );
}

// Computadora: ventana exacta de N tarjetas (con su espacio) y la siguiente comienza justo al borde.
function cex_vista_pc( $cols, $min, $max ) {
	$cols = max( $min, min( $max, (int) $cols ) );
	return array( $cols, $cols );
}

function cex_html( $args = array() ) {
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
		'post_type'           => 'caso_exito',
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
		case 'antiguos':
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

	wp_enqueue_style( 'cex-front' );
	wp_enqueue_script( 'cex-front' );

	$q = new WP_Query( $qa );
	if ( ! $q->have_posts() ) {
		return current_user_can( 'edit_posts' ) ? '<p class="cex-vacio">Aún no hay casos de éxito publicados. Créalos en el menú "Casos de éxito".</p>' : '';
	}

	$asomar = ( 'no' !== strtolower( (string) $a['asomar'] ) );
	$t_open = in_array( strtolower( (string) $a['titulo_abierto'] ), array( 'si', 'sí', 'yes', '1', 'true' ), true );

	list( $n_d, $g_d ) = cex_vista_pc( $a['columnas'], 1, 6 );
	list( $n_t, $g_t ) = cex_vista( $a['columnas_tablet'], false, 1, 4 );
	list( $n_m, $g_m ) = cex_vista( $a['columnas_movil'], false, 1, 2 );

	$st  = '--cex-ancho:' . max( 400, min( 2400, (int) $a['ancho'] ) ) . 'px;';
	$st .= '--cex-card-w:' . max( 160, min( 600, (int) $a['ancho_tarjeta'] ) ) . 'px;';
	$st .= '--cex-gap-d:' . max( 0, min( 120, (int) $a['espacio'] ) ) . 'px;';
	$st .= '--cex-n-d:' . cex_num( $n_d ) . ';--cex-g-d:' . (int) $g_d . ';';
	$st .= '--cex-n-t:' . cex_num( $n_t ) . ';--cex-g-t:' . (int) $g_t . ';';
	$st .= '--cex-n-m:' . cex_num( $n_m ) . ';--cex-g-m:' . (int) $g_m . ';';
	$st .= '--cex-fs-titulo:' . max( 12, min( 40, (int) $a['tam_titulo'] ) ) . 'px;';
	$st .= '--cex-fs-desc:' . max( 10, min( 28, (int) $a['tam_desc'] ) ) . 'px;';
	$vars = array(
		'--cex-azul'        => $a['color_panel'],
		'--cex-boton'       => $a['color_boton'],
		'--cex-boton-texto' => $a['color_boton_texto'],
	);
	foreach ( $vars as $nombre => $valor ) {
		$hex = sanitize_hex_color( (string) $valor );
		if ( $hex ) {
			$st .= $nombre . ':' . $hex . ';';
		}
	}

	$flecha = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

	$html  = '<section class="cex' . ( $t_open ? ' cex--titulo-abierto' : '' ) . '" data-cex style="' . esc_attr( $st ) . '">';
	$html .= '<div class="cex__marco">';
	$html .= '<button type="button" class="cex__btn cex__btn--prev" aria-label="Casos anteriores">' . $flecha . '</button>';
	$html .= '<div class="cex__pista" tabindex="0" role="region" aria-label="Casos de éxito">';

	foreach ( $q->posts as $r ) {
		$titulo = get_the_title( $r );
		$desc   = trim( (string) get_post_meta( $r->ID, 'cex_desc', true ) );
		$url    = trim( (string) get_post_meta( $r->ID, 'cex_enlace', true ) );
		$img   = has_post_thumbnail( $r ) ? get_the_post_thumbnail( $r, 'large', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => $titulo ) ) : '';

		$clases = 'cex-card' . ( '' === $desc ? ' cex-card--sin-desc' : '' );

		$html .= '<article class="' . esc_attr( $clases ) . '" tabindex="0">';
		$html .= '<div class="cex-card__img">' . $img . '</div>';
		$html .= '<div class="cex-card__panel">';
		$html .= '<div class="cex-card__fila cex-card__fila--titulo"><div><h3 class="cex-card__titulo">' . esc_html( $titulo ) . '</h3></div></div>';
		$html .= '<div class="cex-card__fila cex-card__fila--extra"><div>';
		if ( '' !== $desc ) {
			$html .= '<p class="cex-card__desc">' . esc_html( $desc ) . '</p>';
		}
		if ( '' !== $url ) {
			$html .= '<a class="cex-card__boton" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">Ver más</a>';
		}
		$html .= '</div></div>';
		$html .= '</div></article>';
	}

	$html .= '</div>';
	$html .= '<button type="button" class="cex__btn cex__btn--next" aria-label="Casos siguientes">' . $flecha . '</button>';
	$html .= '</div></section>';

	return $html;
}

add_shortcode( 'casos_exito', function ( $atts ) {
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
	), $atts, 'casos_exito' );
	return cex_html( $a );
} );

/* ------------------------------------------------------------------
 * Widget de Elementor (requiere Elementor 3.5 o superior)
 * ---------------------------------------------------------------- */
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	require_once CEX_PATH . 'includes/elementor-widget.php';
	$widgets_manager->register( new CEX_Elementor_Widget() );
} );

/* ------------------------------------------------------------------
 * Página de ayuda: Casos de éxito → Cómo usar
 * ---------------------------------------------------------------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=caso_exito', 'Cómo usar', 'Cómo usar', 'edit_posts', 'cex-ayuda', 'cex_pagina_ayuda' );
} );

function cex_pagina_ayuda() {
	?>
	<div class="wrap">
		<h1>Casos de éxito — Cómo usar</h1>
		<h2>1. Crea los casos</h2>
		<p>En <strong>Casos de éxito → Añadir nuevo</strong> escribe el título (el texto de la franja azul), elige la <em>imagen del caso</em> (columna derecha), y completa el texto que aparece al abrir la tarjeta y el enlace del botón "Ver más". Con el campo <em>Orden</em> defines la posición (0 primero, luego 1, 2, 3…).</p>
		<h2>2. Muéstralos en tu web</h2>
		<p><strong>Con Elementor:</strong> busca el widget <strong>"Casos de éxito"</strong> y arrástralo a la página. Allí cambias columnas, colores y tamaños.</p>
		<p><strong>Con shortcode:</strong> pega esto en cualquier página o bloque:</p>
		<p><code>[casos_exito]</code></p>
		<p>Opciones (todas opcionales):</p>
		<ul style="list-style:disc;margin-left:22px">
			<li><code>cantidad="8"</code> — cuántos casos se cargan.</li>
			<li><code>orden="manual"</code> — también <code>recientes</code>, <code>antiguos</code> o <code>alfabetico</code>.</li>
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
