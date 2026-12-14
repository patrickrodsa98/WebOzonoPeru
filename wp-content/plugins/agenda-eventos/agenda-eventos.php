<?php
/**
 * Plugin Name: Agenda de eventos
 * Description: Lista de próximos eventos (fecha, nombre, hora, ciudad y lugar) pensada para ponerse sobre un fondo propio. Muestra 3 por vista y, si hay más, puntos (dots) para pasar al siguiente grupo. Incluye shortcode [agenda_eventos] y widget de Elementor.
 * Version: 1.0.0
 * Requires at least: 5.8
 * Requires PHP: 7.2
 * Text Domain: agenda-eventos
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AGE_VERSION', '1.0.0' );
define( 'AGE_PATH', plugin_dir_path( __FILE__ ) );
define( 'AGE_URL', plugin_dir_url( __FILE__ ) );

/* ------------------------------------------------------------------
 * Tipo de contenido: Eventos
 * ---------------------------------------------------------------- */
add_action( 'init', function () {
	register_post_type( 'age_evento', array(
		'labels'        => array(
			'name'               => 'Agenda de eventos',
			'singular_name'      => 'Evento',
			'menu_name'          => 'Agenda de eventos',
			'all_items'          => 'Todos los eventos',
			'add_new'            => 'Añadir nuevo',
			'add_new_item'       => 'Añadir evento',
			'edit_item'          => 'Editar evento',
			'new_item'           => 'Nuevo evento',
			'search_items'       => 'Buscar eventos',
			'not_found'          => 'Aún no hay eventos',
			'not_found_in_trash' => 'No hay eventos en la papelera',
		),
		'public'        => false,
		'show_ui'       => true,
		'show_in_menu'  => true,
		'show_in_rest'  => false,
		'menu_icon'     => 'dashicons-calendar-alt',
		'menu_position' => 25,
		'supports'      => array( 'title' ),
	) );

	wp_register_style( 'age-front', AGE_URL . 'assets/front.css', array(), AGE_VERSION );
	wp_register_script( 'age-front', AGE_URL . 'assets/front.js', array(), AGE_VERSION, true );
} );

add_filter( 'enter_title_here', function ( $t, $post ) {
	return ( $post && 'age_evento' === $post->post_type ) ? 'Nombre del evento' : $t;
}, 10, 2 );

/* ------------------------------------------------------------------
 * Datos del evento
 * ---------------------------------------------------------------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'age_datos', 'Datos del evento', 'age_metabox', 'age_evento', 'normal', 'high' );
} );

function age_metabox( $post ) {
	wp_nonce_field( 'age_guardar', 'age_nonce' );
	$v = array();
	foreach ( array( 'fecha', 'hora', 'ciudad', 'lugar', 'enlace' ) as $k ) {
		$v[ $k ] = get_post_meta( $post->ID, 'age_' . $k, true );
	}
	?>
	<style>
		.age-campo { margin: 0 0 16px; }
		.age-campo label { display: block; margin-bottom: 4px; font-weight: 600; }
		.age-campo input[type=text], .age-campo input[type=url] { width: 100%; }
		.age-dos { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
		.age-campo .description { margin: 4px 0 0; }
	</style>
	<div class="age-dos">
		<div class="age-campo">
			<label for="age_fecha">Fecha del evento *</label>
			<input type="date" id="age_fecha" name="age_fecha" value="<?php echo esc_attr( $v['fecha'] ); ?>" required>
			<p class="description">Obligatoria: define el mes, el día y el orden en la lista.</p>
		</div>
		<div class="age-campo">
			<label for="age_hora">Hora (opcional)</label>
			<input type="time" id="age_hora" name="age_hora" value="<?php echo esc_attr( $v['hora'] ); ?>">
		</div>
	</div>
	<div class="age-dos">
		<div class="age-campo">
			<label for="age_ciudad">Ciudad (opcional)</label>
			<input type="text" id="age_ciudad" name="age_ciudad" value="<?php echo esc_attr( $v['ciudad'] ); ?>" placeholder="Ej.: Lima">
		</div>
		<div class="age-campo">
			<label for="age_lugar">Lugar (opcional)</label>
			<input type="text" id="age_lugar" name="age_lugar" value="<?php echo esc_attr( $v['lugar'] ); ?>" placeholder="Ej.: Auditorio del Ministerio">
		</div>
	</div>
	<div class="age-campo">
		<label for="age_enlace">Enlace del evento (opcional)</label>
		<input type="url" id="age_enlace" name="age_enlace" value="<?php echo esc_attr( $v['enlace'] ); ?>" placeholder="https://…">
		<p class="description">Si lo completas, el nombre del evento se vuelve un enlace (se abre en una pestaña nueva).</p>
	</div>
	<p class="description">En la web se muestra así: <strong>16</strong> · Nombre del evento · <em>Hora - Ciudad - Lugar</em>. Lo que dejes vacío no se muestra.</p>
	<?php
}

add_action( 'save_post_age_evento', function ( $id ) {
	if ( ! isset( $_POST['age_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['age_nonce'] ) ), 'age_guardar' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$f = isset( $_POST['age_fecha'] ) ? sanitize_text_field( wp_unslash( $_POST['age_fecha'] ) ) : '';
	update_post_meta( $id, 'age_fecha', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f ) ? $f : '' );
	$h = isset( $_POST['age_hora'] ) ? sanitize_text_field( wp_unslash( $_POST['age_hora'] ) ) : '';
	update_post_meta( $id, 'age_hora', preg_match( '/^\d{2}:\d{2}$/', $h ) ? $h : '' );
	update_post_meta( $id, 'age_ciudad', isset( $_POST['age_ciudad'] ) ? sanitize_text_field( wp_unslash( $_POST['age_ciudad'] ) ) : '' );
	update_post_meta( $id, 'age_lugar', isset( $_POST['age_lugar'] ) ? sanitize_text_field( wp_unslash( $_POST['age_lugar'] ) ) : '' );
	update_post_meta( $id, 'age_enlace', isset( $_POST['age_enlace'] ) ? esc_url_raw( wp_unslash( $_POST['age_enlace'] ) ) : '' );
} );

/* ------------------------------------------------------------------
 * Lista en el administrador
 * ---------------------------------------------------------------- */
add_filter( 'manage_age_evento_posts_columns', function ( $cols ) {
	$out = array();
	foreach ( $cols as $k => $v ) {
		if ( 'date' === $k ) {
			$out['age_fecha'] = 'Fecha del evento';
			$out['age_lugar'] = 'Hora · Ciudad · Lugar';
			continue;
		}
		$out[ $k ] = $v;
	}
	return $out;
} );

add_action( 'manage_age_evento_posts_custom_column', function ( $col, $id ) {
	if ( 'age_fecha' === $col ) {
		$f = get_post_meta( $id, 'age_fecha', true );
		$ts = $f ? strtotime( $f . ' 12:00:00' ) : 0;
		echo $ts ? esc_html( wp_date( 'd/m/Y', $ts ) ) : '— sin fecha —';
	} elseif ( 'age_lugar' === $col ) {
		$p = array_filter( array(
			get_post_meta( $id, 'age_hora', true ),
			get_post_meta( $id, 'age_ciudad', true ),
			get_post_meta( $id, 'age_lugar', true ),
		) );
		echo $p ? esc_html( implode( ' - ', $p ) ) : '—';
	}
}, 10, 2 );

add_filter( 'manage_edit-age_evento_sortable_columns', function ( $cols ) {
	$cols['age_fecha'] = 'age_fecha';
	return $cols;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() || 'age_evento' !== $q->get( 'post_type' ) ) {
		return;
	}
	if ( ! $q->get( 'orderby' ) || 'age_fecha' === $q->get( 'orderby' ) ) {
		$q->set( 'meta_key', 'age_fecha' );
		$q->set( 'orderby', 'meta_value' );
		if ( ! $q->get( 'order' ) ) {
			$q->set( 'order', 'DESC' );
		}
	}
} );

/* ------------------------------------------------------------------
 * Lista en la web
 * ---------------------------------------------------------------- */
function age_defaults() {
	return array(
		'mostrar'     => 'proximos',
		'cantidad'    => 12,
		'por_vista'   => 3,
		'mes'         => 'si',
		'autoplay'    => 0,
		'dots'        => 'derecha',
		'vacio'       => 'Próximamente publicaremos nuevos eventos.',
		'ancho'       => 0,
		'color_texto' => '',
		'color_caja'  => '',
		'color_dia'   => '',
		'tam_mes'     => 22,
		'tam_dia'     => 28,
		'tam_titulo'  => 18,
		'tam_meta'    => 15,
	);
}

function age_si( $v ) {
	return in_array( strtolower( (string) $v ), array( 'si', 'sí', 'yes', 'true', '1', 'on' ), true );
}

function age_mes_nombre( $n ) {
	$m = array( 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre' );
	return $m[ ( (int) $n - 1 ) % 12 ];
}

function age_html( $args = array() ) {
	$a = wp_parse_args( $args, age_defaults() );

	$qa = array(
		'post_type'           => 'age_evento',
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, min( 60, (int) $a['cantidad'] ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'meta_key'            => 'age_fecha',
		'orderby'             => array( 'meta_value' => 'ASC', 'title' => 'ASC' ),
		'meta_type'           => 'DATE',
	);
	$hoy = wp_date( 'Y-m-d' );
	if ( 'todos' === $a['mostrar'] ) {
		$qa['meta_query'] = array( array( 'key' => 'age_fecha', 'value' => '', 'compare' => '!=' ) );
	} else {
		$qa['meta_query'] = array( array( 'key' => 'age_fecha', 'value' => $hoy, 'compare' => '>=', 'type' => 'DATE' ) );
	}

	wp_enqueue_style( 'age-front' );
	wp_enqueue_script( 'age-front' );

	$q = new WP_Query( $qa );

	$st = '';
	if ( (int) $a['ancho'] > 0 ) {
		$st .= '--age-ancho:' . max( 280, min( 2400, (int) $a['ancho'] ) ) . 'px;';
	}
	$st .= '--age-tam-mes:' . max( 12, min( 50, (float) $a['tam_mes'] ) ) . 'px;';
	$st .= '--age-tam-dia:' . max( 12, min( 60, (float) $a['tam_dia'] ) ) . 'px;';
	$st .= '--age-tam-titulo:' . max( 11, min( 40, (float) $a['tam_titulo'] ) ) . 'px;';
	$st .= '--age-tam-meta:' . max( 10, min( 30, (float) $a['tam_meta'] ) ) . 'px;';
	$vars = array(
		'--age-texto' => $a['color_texto'],
		'--age-caja'  => $a['color_caja'],
		'--age-dia'   => $a['color_dia'],
	);
	foreach ( $vars as $nombre => $valor ) {
		$hex = sanitize_hex_color( (string) $valor );
		if ( $hex ) {
			$st .= $nombre . ':' . $hex . ';';
		}
	}

	if ( ! $q->have_posts() ) {
		$msg = trim( (string) $a['vacio'] );
		if ( '' === $msg ) {
			return current_user_can( 'edit_posts' ) ? '<p class="age-vacio">No hay eventos próximos. Créalos en el menú «Agenda de eventos».</p>' : '';
		}
		return '<section class="age" style="' . esc_attr( $st ) . '"><p class="age-vacio">' . esc_html( $msg ) . '</p></section>';
	}

	$por_vista  = max( 1, min( 8, (int) $a['por_vista'] ) );
	$mostrar_mes = age_si( $a['mes'] );
	$autoplay   = max( 0, min( 30, (int) $a['autoplay'] ) );
	$anio_hoy   = (int) wp_date( 'Y' );

	$grupos = array_chunk( $q->posts, $por_vista );
	$varios = count( $grupos ) > 1;

	$pos   = ( 'abajo' === $a['dots'] ) ? 'aba' : 'der';
	$html  = '<section class="age' . ( $varios ? ' age--dots age--dots-' . $pos : '' ) . '" data-age' . ( $varios && $autoplay ? ' data-autoplay="' . $autoplay . '"' : '' ) . ' style="' . esc_attr( $st ) . '">';
	$html .= '<div class="age__pista" tabindex="0" role="region" aria-label="Agenda de eventos">';

	foreach ( $grupos as $g => $evs ) {
		$html .= '<div class="age__pag">';
		$mes_actual = '';
		foreach ( $evs as $e ) {
			$f  = trim( (string) get_post_meta( $e->ID, 'age_fecha', true ) );
			$ts = $f ? strtotime( $f . ' 12:00:00' ) : 0;
			if ( ! $ts ) {
				continue;
			}
			$clave = wp_date( 'Y-m', $ts );
			if ( $mostrar_mes && $clave !== $mes_actual ) {
				$mes_actual = $clave;
				$anio       = (int) wp_date( 'Y', $ts );
				$html .= '<h3 class="age__mes">' . esc_html( age_mes_nombre( wp_date( 'n', $ts ) ) . ( $anio !== $anio_hoy ? ' ' . $anio : '' ) ) . '</h3>';
			}

			$partes = array_filter( array(
				trim( (string) get_post_meta( $e->ID, 'age_hora', true ) ),
				trim( (string) get_post_meta( $e->ID, 'age_ciudad', true ) ),
				trim( (string) get_post_meta( $e->ID, 'age_lugar', true ) ),
			), 'strlen' );
			$enlace = trim( (string) get_post_meta( $e->ID, 'age_enlace', true ) );
			$titulo = esc_html( get_the_title( $e ) );
			if ( '' !== $enlace ) {
				$titulo = '<a href="' . esc_url( $enlace ) . '" target="_blank" rel="noopener noreferrer">' . $titulo . '</a>';
			}

			$html .= '<article class="age-item">';
			$html .= '<div class="age-item__dia" aria-label="' . esc_attr( wp_date( 'j \d\e F', $ts ) ) . '">' . esc_html( wp_date( 'j', $ts ) ) . '</div>';
			$html .= '<div class="age-item__texto"><p class="age-item__titulo">' . $titulo . '</p>';
			if ( $partes ) {
				$html .= '<p class="age-item__meta">' . esc_html( implode( ' - ', $partes ) ) . '</p>';
			}
			$html .= '</div></article>';
		}
		$html .= '</div>';
	}
	$html .= '</div>';

	if ( $varios ) {
		$html .= '<div class="age__dots">';
		foreach ( $grupos as $g => $evs ) {
			$html .= '<button type="button" class="age__dot"' . ( 0 === $g ? ' aria-current="true"' : '' ) . ' aria-label="Ver eventos, grupo ' . ( $g + 1 ) . ' de ' . count( $grupos ) . '"></button>';
		}
		$html .= '</div>';
	}
	$html .= '</section>';

	return $html;
}

function age_shortcode( $atts, $content = '', $tag = 'agenda_eventos' ) {
	$a = shortcode_atts( age_defaults(), $atts, $tag );
	return age_html( $a );
}
add_shortcode( 'agenda_eventos', 'age_shortcode' );

/* ------------------------------------------------------------------
 * Widget de Elementor (requiere Elementor 3.5 o superior)
 * ---------------------------------------------------------------- */
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	require_once AGE_PATH . 'includes/elementor-widget.php';
	$widgets_manager->register( new AGE_Elementor_Widget() );
} );

/* ------------------------------------------------------------------
 * Ayuda: Agenda de eventos → Cómo usar
 * ---------------------------------------------------------------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=age_evento', 'Cómo usar', 'Cómo usar', 'edit_posts', 'age-ayuda', 'age_pagina_ayuda' );
} );

function age_pagina_ayuda() {
	?>
	<div class="wrap">
		<h1>Agenda de eventos — Cómo usar</h1>
		<h2>1. Crea los eventos</h2>
		<p>En <strong>Agenda de eventos → Añadir nuevo</strong> escribe el nombre, elige la <strong>fecha</strong> y, si quieres, la hora, la ciudad, el lugar y un enlace. Los eventos se ordenan solos por fecha, y los que ya pasaron se ocultan automáticamente.</p>
		<h2>2. Muéstralos en tu web</h2>
		<p><strong>Con Elementor:</strong> pon tu fondo en un contenedor y arrastra dentro el widget <strong>«Agenda de eventos»</strong>. El widget es transparente y de letra blanca.</p>
		<p><strong>Con shortcode:</strong> <code>[agenda_eventos]</code></p>
		<p>Opciones (todas opcionales):</p>
		<ul style="list-style:disc;margin-left:22px">
			<li><code>por_vista="3"</code> — eventos por grupo. Si hay más, aparecen los puntos (dots) para pasar al siguiente.</li>
			<li><code>mostrar="proximos"</code> — o <code>todos</code> para incluir también los que ya pasaron.</li>
			<li><code>cantidad="12"</code> — máximo de eventos que se cargan.</li>
			<li><code>dots="derecha"</code> — posición de los puntos: <code>derecha</code> (en vertical, al extremo derecho) o <code>abajo</code>.</li>
			<li><code>mes="si"</code> / <code>mes="no"</code> — mostrar u ocultar el título del mes («Junio»).</li>
			<li><code>autoplay="0"</code> — segundos para cambiar de grupo solo (0 = no cambia solo).</li>
			<li><code>vacio="Próximamente…"</code> — texto cuando no hay eventos.</li>
			<li><code>ancho="600"</code> — ancho máximo en px (0 = todo el ancho).</li>
			<li><code>color_texto="#FFFFFF"</code> · <code>color_caja="#FFE97A"</code> · <code>color_dia="#1F2E9A"</code></li>
			<li><code>tam_mes="22"</code> · <code>tam_dia="28"</code> · <code>tam_titulo="18"</code> · <code>tam_meta="15"</code> — tamaños de letra (px).</li>
		</ul>
	</div>
	<?php
}
