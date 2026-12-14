<?php
/**
 * Plugin Name: Infografías descargables
 * Description: Carrusel responsive de infografías descargables. Cada tarjeta muestra una imagen, el título y dos botones: "Ver" (abre la imagen en una ventana emergente) y "Descargar" (baja un archivo). Incluye shortcode [recursos_carrusel] y widget de Elementor.
 * Version: 1.1.0
 * Requires at least: 5.8
 * Requires PHP: 7.2
 * Text Domain: recursos-carrusel
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'RCS_VERSION', '1.1.0' );
define( 'RCS_PATH', plugin_dir_path( __FILE__ ) );
define( 'RCS_URL', plugin_dir_url( __FILE__ ) );

/* ------------------------------------------------------------------
 * Tipo de contenido: Recursos
 * ---------------------------------------------------------------- */
function rcs_registrar_cpt() {
	register_post_type( 'rcs_recurso', array(
		'labels'        => array(
			'name'                  => 'Infografías descargables',
			'singular_name'         => 'Infografía',
			'menu_name'             => 'Infografías descargables',
			'all_items'             => 'Todas las infografías',
			'add_new'               => 'Añadir nuevo',
			'add_new_item'          => 'Añadir infografía',
			'edit_item'             => 'Editar infografía',
			'new_item'              => 'Nueva infografía',
			'search_items'          => 'Buscar infografías',
			'not_found'             => 'Aún no hay infografías',
			'not_found_in_trash'    => 'No hay infografías en la papelera',
			'featured_image'        => 'Imagen de la infografía',
			'set_featured_image'    => 'Elegir imagen de la infografía',
			'remove_featured_image' => 'Quitar imagen de la infografía',
			'use_featured_image'    => 'Usar como imagen de la infografía',
		),
		'public'        => false,
		'show_ui'       => true,
		'show_in_menu'  => true,
		'show_in_rest'  => false,
		'menu_icon'     => 'dashicons-download',
		'menu_position' => 23,
		'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
	) );
}
add_action( 'init', 'rcs_registrar_cpt' );

register_activation_hook( __FILE__, function () {
	rcs_registrar_cpt();
	flush_rewrite_rules();
} );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_filter( 'enter_title_here', function ( $t, $post ) {
	return ( $post && 'rcs_recurso' === $post->post_type ) ? 'Título de la infografía' : $t;
}, 10, 2 );

/* ------------------------------------------------------------------
 * Campos del recurso
 * ---------------------------------------------------------------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'rcs_datos', 'Datos de la infografía', 'rcs_metabox', 'rcs_recurso', 'normal', 'high' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $s && 'rcs_recurso' === $s->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
	}
} );

function rcs_metabox( $post ) {
	wp_nonce_field( 'rcs_guardar', 'rcs_nonce' );
	$ver     = get_post_meta( $post->ID, 'rcs_ver', true );
	$archivo = get_post_meta( $post->ID, 'rcs_archivo', true );
	?>
	<style>
		.rcs-campo { margin: 0 0 16px; }
		.rcs-campo label { display: block; margin-bottom: 4px; font-weight: 600; }
		.rcs-campo input[type=url] { width: 100%; }
		.rcs-fila { display: flex; gap: 8px; align-items: center; }
		.rcs-fila input { flex: 1; }
		.rcs-campo .description { margin: 4px 0 0; }
	</style>
	<div class="rcs-campo">
		<label for="rcs_ver">Enlace de «Ver»</label>
		<input type="url" id="rcs_ver" name="rcs_ver" value="<?php echo esc_attr( $ver ); ?>" placeholder="https://…">
		<p class="description">Opcional. Si lo dejas vacío, «Ver» abre la imagen de la infografía en una ventana emergente. Si pones el enlace de una imagen, se abre esa imagen en la ventana; si es una página o un PDF, se abre en una pestaña nueva.</p>
	</div>
	<div class="rcs-campo">
		<label for="rcs_archivo">Archivo de «Descargar»</label>
		<div class="rcs-fila">
			<input type="url" id="rcs_archivo" name="rcs_archivo" value="<?php echo esc_attr( $archivo ); ?>" placeholder="https://…">
			<button type="button" class="button" id="rcs_elegir">Elegir archivo</button>
		</div>
		<p class="description">Archivo de la biblioteca de medios o dirección directa. Si lo dejas vacío, no se muestra el botón «Descargar».</p>
	</div>
	<script>
	(function () {
		var b = document.getElementById('rcs_elegir');
		if (!b || !window.wp || !wp.media) { return; }
		var marco;
		b.addEventListener('click', function (e) {
			e.preventDefault();
			if (!marco) {
				marco = wp.media({ title: 'Elegir archivo', button: { text: 'Usar este archivo' }, multiple: false });
				marco.on('select', function () {
					var a = marco.state().get('selection').first().toJSON();
					document.getElementById('rcs_archivo').value = a.url;
				});
			}
			marco.open();
		});
	})();
	</script>
	<?php
}

add_action( 'save_post_rcs_recurso', function ( $id ) {
	if ( ! isset( $_POST['rcs_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['rcs_nonce'] ) ), 'rcs_guardar' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	update_post_meta( $id, 'rcs_ver', isset( $_POST['rcs_ver'] ) ? esc_url_raw( wp_unslash( $_POST['rcs_ver'] ) ) : '' );
	update_post_meta( $id, 'rcs_archivo', isset( $_POST['rcs_archivo'] ) ? esc_url_raw( wp_unslash( $_POST['rcs_archivo'] ) ) : '' );
} );

/* ------------------------------------------------------------------
 * Lista de recursos en el administrador
 * ---------------------------------------------------------------- */
add_filter( 'manage_rcs_recurso_posts_columns', function ( $cols ) {
	$nuevo = array();
	foreach ( $cols as $k => $v ) {
		if ( 'title' === $k ) {
			$nuevo['rcs_img'] = 'Imagen';
		}
		$nuevo[ $k ] = $v;
		if ( 'title' === $k ) {
			$nuevo['rcs_botones'] = 'Botones';
			$nuevo['rcs_orden']   = 'Orden';
		}
	}
	return $nuevo;
} );

add_action( 'manage_rcs_recurso_posts_custom_column', function ( $col, $id ) {
	if ( 'rcs_img' === $col ) {
		echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, array( 70, 70 ) ) : '—'; // phpcs:ignore WordPress.Security.EscapeOutput
	} elseif ( 'rcs_botones' === $col ) {
		$b = array();
		if ( get_post_meta( $id, 'rcs_ver', true ) ) {
			$b[] = 'Ver';
		}
		if ( get_post_meta( $id, 'rcs_archivo', true ) ) {
			$b[] = 'Descargar';
		}
		echo $b ? esc_html( implode( ' · ', $b ) ) : '—';
	} elseif ( 'rcs_orden' === $col ) {
		echo (int) get_post_field( 'menu_order', $id );
	}
}, 10, 2 );

add_filter( 'manage_edit-rcs_recurso_sortable_columns', function ( $cols ) {
	$cols['rcs_orden'] = 'menu_order';
	return $cols;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'rcs_recurso' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'menu_order title' );
		$q->set( 'order', 'ASC' );
	}
} );

/* ------------------------------------------------------------------
 * Estilos y script
 * ---------------------------------------------------------------- */
add_action( 'init', function () {
	wp_register_style( 'rcs-front', RCS_URL . 'assets/front.css', array(), RCS_VERSION );
	wp_register_script( 'rcs-front', RCS_URL . 'assets/front.js', array(), RCS_VERSION, true );
} );

/* ------------------------------------------------------------------
 * Carrusel
 * ---------------------------------------------------------------- */
function rcs_defaults() {
	return array(
		'cantidad'          => 12,
		'orden'             => 'manual',
		'columnas'          => 3,
		'columnas_tablet'   => 2,
		'columnas_movil'    => 1,
		'ancho'             => 1200,
		'espacio'           => 18,
		'ancho_tarjeta'     => 235,
		'color_ver'         => '',
		'color_ver_texto'   => '',
		'color_desc'        => '',
		'color_desc_texto'  => '',
		'tam_titulo'        => 15,
		'ver_popup'         => 'si',
	);
}

function rcs_html( $args = array() ) {
	$a = wp_parse_args( $args, rcs_defaults() );

	$qa = array(
		'post_type'           => 'rcs_recurso',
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

	wp_enqueue_style( 'rcs-front' );
	wp_enqueue_script( 'rcs-front' );

	$q = new WP_Query( $qa );
	if ( ! $q->have_posts() ) {
		return current_user_can( 'edit_posts' ) ? '<p class="rcs-vacio">Aún no hay infografías publicadas. Créalas en el menú "Infografías descargables".</p>' : '';
	}

	$n_d = max( 1, min( 6, (int) $a['columnas'] ) );
	$n_t = max( 1, min( 4, (int) $a['columnas_tablet'] ) );
	$n_m = max( 1, min( 2, (int) $a['columnas_movil'] ) );

	$st  = '--rcs-ancho:' . max( 400, min( 2400, (int) $a['ancho'] ) ) . 'px;';
	$st .= '--rcs-card-w-d:' . max( 160, min( 600, (int) $a['ancho_tarjeta'] ) ) . 'px;';
	$st .= '--rcs-gap-d:' . max( 0, min( 120, (int) $a['espacio'] ) ) . 'px;';
	$st .= '--rcs-n-d:' . $n_d . ';--rcs-g-d:' . ( $n_d - 1 ) . ';';
	$st .= '--rcs-n-t:' . $n_t . ';--rcs-g-t:' . ( $n_t - 1 ) . ';';
	$st .= '--rcs-n-m:' . $n_m . ';--rcs-g-m:' . ( $n_m - 1 ) . ';';
	$st .= '--rcs-fs-titulo:' . max( 12, min( 40, (int) $a['tam_titulo'] ) ) . 'px;';
	$vars = array(
		'--rcs-ver'        => $a['color_ver'],
		'--rcs-ver-texto'  => $a['color_ver_texto'],
		'--rcs-desc'       => $a['color_desc'],
		'--rcs-desc-texto' => $a['color_desc_texto'],
	);
	foreach ( $vars as $nombre => $valor ) {
		$hex = sanitize_hex_color( (string) $valor );
		if ( $hex ) {
			$st .= $nombre . ':' . $hex . ';';
		}
	}

	$popup = in_array( strtolower( (string) $a['ver_popup'] ), array( 'si', 'sí', 'yes', 'true', '1', 'on' ), true );

	$flecha = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';

	$html  = '<section class="rcs" data-rcs style="' . esc_attr( $st ) . '">';
	$html .= '<div class="rcs__marco">';
	$html .= '<button type="button" class="rcs__btn rcs__btn--prev" aria-label="Infografías anteriores">' . $flecha . '</button>';
	$html .= '<div class="rcs__pista" tabindex="0" role="region" aria-label="Infografías descargables">';

	foreach ( $q->posts as $r ) {
		$titulo  = get_the_title( $r );
		$ver     = trim( (string) get_post_meta( $r->ID, 'rcs_ver', true ) );
		$archivo = trim( (string) get_post_meta( $r->ID, 'rcs_archivo', true ) );
		$img     = has_post_thumbnail( $r ) ? get_the_post_thumbnail( $r, 'large', array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => $titulo ) ) : '';

		// Botón «Ver»: ventana con la imagen (o enlace normal si apunta a una página o PDF).
		$ver_img = '';
		if ( $popup ) {
			$ruta = '' !== $ver ? (string) wp_parse_url( $ver, PHP_URL_PATH ) : '';
			if ( '' === $ver ) {
				$ver_img = (string) get_the_post_thumbnail_url( $r, 'full' );
			} elseif ( preg_match( '/\.(jpe?g|png|gif|webp|avif|svg)$/i', $ruta ) ) {
				$ver_img = $ver;
			}
		}
		$ver_href = '' !== $ver_img ? $ver_img : $ver;

		$html .= '<article class="rcs-card">';
		$html .= '<div class="rcs-card__img">' . $img . '</div>';
		$html .= '<div class="rcs-card__cuerpo">';
		$html .= '<h3 class="rcs-card__titulo">' . esc_html( $titulo ) . '</h3>';
		if ( '' !== $ver_href || '' !== $archivo ) {
			$html .= '<div class="rcs-card__botones">';
			if ( '' !== $ver_href ) {
				$html .= '<a class="rcs-card__boton rcs-card__boton--ver" href="' . esc_url( $ver_href ) . '" target="_blank" rel="noopener noreferrer"' . ( '' !== $ver_img ? ' data-rcs-ver="' . esc_url( $ver_img ) . '" data-rcs-titulo="' . esc_attr( $titulo ) . '"' : '' ) . '>Ver</a>';
			}
			if ( '' !== $archivo ) {
				$html .= '<a class="rcs-card__boton rcs-card__boton--desc" href="' . esc_url( $archivo ) . '" download target="_blank" rel="noopener noreferrer">Descargar</a>';
			}
			$html .= '</div>';
		}
		$html .= '</div></article>';
	}

	$html .= '</div>';
	$html .= '<button type="button" class="rcs__btn rcs__btn--next" aria-label="Infografías siguientes">' . $flecha . '</button>';
	$html .= '</div></section>';

	return $html;
}

function rcs_shortcode( $atts, $content = '', $tag = 'recursos_carrusel' ) {
	$a = shortcode_atts( rcs_defaults(), $atts, $tag );
	return rcs_html( $a );
}
add_shortcode( 'recursos_carrusel', 'rcs_shortcode' );
add_shortcode( 'infografias_descargables', 'rcs_shortcode' );

/* ------------------------------------------------------------------
 * Widget de Elementor (requiere Elementor 3.5 o superior)
 * ---------------------------------------------------------------- */
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	require_once RCS_PATH . 'includes/elementor-widget.php';
	$widgets_manager->register( new RCS_Elementor_Widget() );
} );

/* ------------------------------------------------------------------
 * Página de ayuda: Infografías descargables → Cómo usar
 * ---------------------------------------------------------------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=rcs_recurso', 'Cómo usar', 'Cómo usar', 'edit_posts', 'rcs-ayuda', 'rcs_pagina_ayuda' );
} );

function rcs_pagina_ayuda() {
	?>
	<div class="wrap">
		<h1>Infografías descargables — Cómo usar</h1>
		<h2>1. Crea las infografías</h2>
		<p>En <strong>Infografías descargables → Añadir nuevo</strong> escribe el título, elige la <em>imagen de la infografía</em> (columna derecha) y completa el enlace de «Ver» y el archivo de «Descargar». Con el campo <em>Orden</em> defines la posición (0 primero, luego 1, 2, 3…).</p>
		<h2>2. Muéstralas en tu web</h2>
		<p><strong>Con Elementor:</strong> busca el widget <strong>"Infografías descargables"</strong> y arrástralo a la página.</p>
		<p><strong>Con shortcode:</strong> <code>[infografias_descargables]</code> (también funciona <code>[recursos_carrusel]</code>)</p>
		<p>Opciones (todas opcionales):</p>
		<ul style="list-style:disc;margin-left:22px">
			<li><code>cantidad="12"</code> — cuántas infografías se cargan.</li>
			<li><code>orden="manual"</code> — también <code>recientes</code>, <code>antiguos</code> o <code>alfabetico</code>.</li>
			<li><code>columnas="3"</code> · <code>columnas_tablet="2"</code> · <code>columnas_movil="1"</code> — tarjetas visibles según el dispositivo.</li>
			<li><code>ancho="1200"</code> · <code>espacio="18"</code> · <code>ancho_tarjeta="235"</code> — ancho máximo de la caja, espacio entre tarjetas y ancho de cada tarjeta en computadora (px).</li>
			<li><code>color_ver="#FFEB7F"</code> · <code>color_ver_texto="#1F2E9A"</code> · <code>color_desc="#D9D9D9"</code> · <code>color_desc_texto="#1F2E9A"</code></li>
			<li><code>tam_titulo="15"</code> — tamaño de letra del título (px).</li>
			<li><code>ver_popup="si"</code> — «Ver» abre la imagen en una ventana emergente; con <code>"no"</code> solo abre el enlace de «Ver» en una pestaña nueva.</li>
		</ul>
	</div>
	<?php
}
