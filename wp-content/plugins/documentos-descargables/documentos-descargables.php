<?php
/**
 * Plugin Name: Documentos descargables
 * Description: Lista de documentos descargables (icono, título, descripción, tipo, peso, fecha y botón «Descargar») con paginación y 3 categorías: Normativa, Norma Técnica Peruana y Guías e instructivos. Incluye shortcode [documentos_descargables] y widget de Elementor con filtro por categoría.
 * Version: 1.1.0
 * Requires at least: 5.8
 * Requires PHP: 7.2
 * Text Domain: documentos-descargables
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DDC_VERSION', '1.1.0' );
define( 'DDC_PATH', plugin_dir_path( __FILE__ ) );
define( 'DDC_URL', plugin_dir_url( __FILE__ ) );

/* ------------------------------------------------------------------
 * Categorías
 * ---------------------------------------------------------------- */
function ddc_categorias_base() {
	return array(
		'normativa'            => 'Normativa',
		'norma-tecnica-peruana' => 'Norma Técnica Peruana',
		'guias-e-instructivos' => 'Guías e instructivos',
	);
}

/* ------------------------------------------------------------------
 * Tipo de contenido y taxonomía
 * ---------------------------------------------------------------- */
function ddc_registrar() {
	register_post_type( 'ddc_documento', array(
		'labels'        => array(
			'name'               => 'Documentos descargables',
			'singular_name'      => 'Documento',
			'menu_name'          => 'Documentos descargables',
			'all_items'          => 'Todos los documentos',
			'add_new'            => 'Añadir nuevo',
			'add_new_item'       => 'Añadir documento',
			'edit_item'          => 'Editar documento',
			'new_item'           => 'Nuevo documento',
			'search_items'       => 'Buscar documentos',
			'not_found'          => 'Aún no hay documentos',
			'not_found_in_trash' => 'No hay documentos en la papelera',
		),
		'public'        => false,
		'show_ui'       => true,
		'show_in_menu'  => true,
		'show_in_rest'  => false,
		'menu_icon'     => 'dashicons-media-document',
		'menu_position' => 24,
		'supports'      => array( 'title', 'page-attributes' ),
	) );

	register_taxonomy( 'ddc_categoria', 'ddc_documento', array(
		'labels'            => array(
			'name'          => 'Categorías',
			'singular_name' => 'Categoría',
			'menu_name'     => 'Categorías',
			'all_items'     => 'Todas las categorías',
			'edit_item'     => 'Editar categoría',
			'add_new_item'  => 'Añadir categoría',
			'search_items'  => 'Buscar categorías',
		),
		'public'            => false,
		'show_ui'           => true,
		'show_admin_column' => true,
		'show_in_rest'      => false,
		'hierarchical'      => true,
		'meta_box_cb'       => false,
		'rewrite'           => false,
	) );
}
add_action( 'init', 'ddc_registrar' );

// Crea las 3 categorías la primera vez (y si alguien las borra por error, no se vuelven a crear solas).
add_action( 'init', function () {
	if ( get_option( 'ddc_categorias_creadas' ) ) {
		return;
	}
	foreach ( ddc_categorias_base() as $slug => $nombre ) {
		if ( ! term_exists( $slug, 'ddc_categoria' ) ) {
			wp_insert_term( $nombre, 'ddc_categoria', array( 'slug' => $slug ) );
		}
	}
	update_option( 'ddc_categorias_creadas', 1 );
}, 20 );

register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );

add_filter( 'enter_title_here', function ( $t, $post ) {
	return ( $post && 'ddc_documento' === $post->post_type ) ? 'Título del documento' : $t;
}, 10, 2 );

/* ------------------------------------------------------------------
 * Datos del documento
 * ---------------------------------------------------------------- */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ddc_datos', 'Datos del documento', 'ddc_metabox', 'ddc_documento', 'normal', 'high' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( $s && 'ddc_documento' === $s->post_type && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
	}
} );

function ddc_metabox( $post ) {
	wp_nonce_field( 'ddc_guardar', 'ddc_nonce' );
	$archivo = get_post_meta( $post->ID, 'ddc_archivo', true );
	$peso    = get_post_meta( $post->ID, 'ddc_peso', true );
	$fecha   = get_post_meta( $post->ID, 'ddc_fecha', true );
	$desc    = get_post_meta( $post->ID, 'ddc_descripcion', true );
	$terms   = get_terms( array( 'taxonomy' => 'ddc_categoria', 'hide_empty' => false ) );
	$actual  = wp_get_object_terms( $post->ID, 'ddc_categoria', array( 'fields' => 'ids' ) );
	$actual  = ( ! is_wp_error( $actual ) && $actual ) ? (int) $actual[0] : 0;
	?>
	<style>
		.ddc-campo { margin: 0 0 18px; }
		.ddc-campo > label, .ddc-campo > .ddc-etq { display: block; margin-bottom: 4px; font-weight: 600; }
		.ddc-campo input[type=url], .ddc-campo input[type=text], .ddc-campo textarea { width: 100%; }
		.ddc-fila { display: flex; gap: 8px; align-items: center; }
		.ddc-fila input { flex: 1; }
		.ddc-campo .description { margin: 4px 0 0; }
		.ddc-radios label { display: inline-block; margin: 0 18px 0 0; }
	</style>
	<div class="ddc-campo">
		<span class="ddc-etq">Categoría</span>
		<div class="ddc-radios">
			<?php if ( ! is_wp_error( $terms ) ) : foreach ( $terms as $t ) : ?>
				<label><input type="radio" name="ddc_categoria" value="<?php echo (int) $t->term_id; ?>" <?php checked( $actual, (int) $t->term_id ); ?>> <?php echo esc_html( $t->name ); ?></label>
			<?php endforeach; endif; ?>
		</div>
		<p class="description">Elige en cuál de las listas aparecerá este documento.</p>
	</div>
	<div class="ddc-campo">
		<label for="ddc_descripcion">Descripción (opcional)</label>
		<textarea id="ddc_descripcion" name="ddc_descripcion" rows="3" placeholder="Ej.: Estableció las disposiciones para la aplicación del Protocolo de Montreal…"><?php echo esc_textarea( $desc ); ?></textarea>
		<p class="description">Texto corto que aparece debajo del título (útil en Normativa y Norma Técnica Peruana). Si lo dejas vacío, no se muestra nada.</p>
	</div>
	<div class="ddc-campo">
		<label for="ddc_archivo">Archivo de «Descargar»</label>
		<div class="ddc-fila">
			<input type="url" id="ddc_archivo" name="ddc_archivo" value="<?php echo esc_attr( $archivo ); ?>" placeholder="https://…">
			<button type="button" class="button" id="ddc_elegir">Elegir archivo</button>
		</div>
		<p class="description">Archivo de la biblioteca de medios o dirección directa. Si lo dejas vacío, no se muestra el botón.</p>
	</div>
	<div class="ddc-campo">
		<label for="ddc_peso">Peso del archivo (opcional)</label>
		<input type="text" id="ddc_peso" name="ddc_peso" value="<?php echo esc_attr( $peso ); ?>" placeholder="Ej.: 3,2 MB">
		<p class="description">Si lo dejas vacío, el peso se calcula solo cuando el archivo está en tu biblioteca de medios. Se muestra únicamente si el widget tiene activada la opción «Mostrar peso».</p>
	</div>
	<div class="ddc-campo">
		<label for="ddc_fecha">Fecha de actualización (opcional)</label>
		<input type="date" id="ddc_fecha" name="ddc_fecha" value="<?php echo esc_attr( $fecha ); ?>">
		<p class="description">Si la dejas vacía, se usa la fecha de la última edición de este documento.</p>
	</div>
	<script>
	(function () {
		var b = document.getElementById('ddc_elegir');
		if (!b || !window.wp || !wp.media) { return; }
		var marco;
		b.addEventListener('click', function (e) {
			e.preventDefault();
			if (!marco) {
				marco = wp.media({ title: 'Elegir archivo', button: { text: 'Usar este archivo' }, multiple: false });
				marco.on('select', function () {
					var a = marco.state().get('selection').first().toJSON();
					document.getElementById('ddc_archivo').value = a.url;
				});
			}
			marco.open();
		});
	})();
	</script>
	<?php
}

/** Peso del archivo si está en esta instalación; si no, cadena vacía. */
function ddc_peso_de_url( $url ) {
	if ( '' === $url ) {
		return '';
	}
	$u = wp_get_upload_dir();
	if ( ! empty( $u['baseurl'] ) && 0 === strpos( $url, $u['baseurl'] ) ) {
		$ruta = $u['basedir'] . substr( $url, strlen( $u['baseurl'] ) );
		if ( is_readable( $ruta ) ) {
			$b = filesize( $ruta );
			if ( $b ) {
				return (string) size_format( $b, 1 );
			}
		}
	}
	return '';
}

add_action( 'save_post_ddc_documento', function ( $id ) {
	if ( ! isset( $_POST['ddc_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ddc_nonce'] ) ), 'ddc_guardar' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $id ) ) {
		return;
	}
	$archivo = isset( $_POST['ddc_archivo'] ) ? esc_url_raw( wp_unslash( $_POST['ddc_archivo'] ) ) : '';
	update_post_meta( $id, 'ddc_archivo', $archivo );
	update_post_meta( $id, 'ddc_peso', isset( $_POST['ddc_peso'] ) ? sanitize_text_field( wp_unslash( $_POST['ddc_peso'] ) ) : '' );
	update_post_meta( $id, 'ddc_peso_auto', ddc_peso_de_url( $archivo ) );

	update_post_meta( $id, 'ddc_descripcion', isset( $_POST['ddc_descripcion'] ) ? sanitize_textarea_field( wp_unslash( $_POST['ddc_descripcion'] ) ) : '' );

	$f = isset( $_POST['ddc_fecha'] ) ? sanitize_text_field( wp_unslash( $_POST['ddc_fecha'] ) ) : '';
	update_post_meta( $id, 'ddc_fecha', preg_match( '/^\d{4}-\d{2}-\d{2}$/', $f ) ? $f : '' );

	if ( isset( $_POST['ddc_categoria'] ) ) {
		$tid = (int) $_POST['ddc_categoria'];
		wp_set_object_terms( $id, $tid > 0 ? array( $tid ) : array(), 'ddc_categoria' );
	}
} );

/* ------------------------------------------------------------------
 * Lista en el administrador
 * ---------------------------------------------------------------- */
add_filter( 'manage_ddc_documento_posts_columns', function ( $cols ) {
	$cols['ddc_archivo'] = 'Archivo';
	$cols['ddc_orden']   = 'Orden';
	return $cols;
} );

add_action( 'manage_ddc_documento_posts_custom_column', function ( $col, $id ) {
	if ( 'ddc_archivo' === $col ) {
		$a = get_post_meta( $id, 'ddc_archivo', true );
		echo $a ? esc_html( wp_basename( wp_parse_url( $a, PHP_URL_PATH ) ) ) : '—';
	} elseif ( 'ddc_orden' === $col ) {
		echo (int) get_post_field( 'menu_order', $id );
	}
}, 10, 2 );

add_filter( 'manage_edit-ddc_documento_sortable_columns', function ( $cols ) {
	$cols['ddc_orden'] = 'menu_order';
	return $cols;
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() && $q->is_main_query() && 'ddc_documento' === $q->get( 'post_type' ) && ! $q->get( 'orderby' ) ) {
		$q->set( 'orderby', 'menu_order title' );
		$q->set( 'order', 'ASC' );
	}
} );

/* ------------------------------------------------------------------
 * Estilos
 * ---------------------------------------------------------------- */
add_action( 'init', function () {
	wp_register_style( 'ddc-front', DDC_URL . 'assets/front.css', array(), DDC_VERSION );
	wp_register_script( 'ddc-front', DDC_URL . 'assets/front.js', array(), DDC_VERSION, true );
} );

/* ------------------------------------------------------------------
 * Lista
 * ---------------------------------------------------------------- */
function ddc_defaults() {
	return array(
		'categoria'   => '',
		'cantidad'    => 20,
		'orden'       => 'manual',
		'por_pagina'  => 10,
		'descripcion' => 'si',
		'tipo'        => 'si',
		'peso'        => 'si',
		'fecha'       => 'si',
		'boton'       => 'Descargar',
		'nueva'       => 'si',
		'ancho'       => 0,
		'color_boton' => '',
		'color_texto' => '',
		'color_icono' => '',
		'color_pag'   => '',
		'tam_titulo'  => 18,
		'tam_desc'    => 16,
		'tam_meta'    => 16,
		'tam_boton'   => 16,
	);
}

function ddc_si( $v ) {
	return in_array( strtolower( (string) $v ), array( 'si', 'sí', 'yes', 'true', '1', 'on' ), true );
}

function ddc_fecha_corta( $ts ) {
	$m = array( 'ene.', 'feb.', 'mar.', 'abr.', 'may.', 'jun.', 'jul.', 'ago.', 'sep.', 'oct.', 'nov.', 'dic.' );
	return $m[ (int) wp_date( 'n', $ts ) - 1 ] . ' ' . wp_date( 'Y', $ts );
}

function ddc_html( $args = array() ) {
	$a = wp_parse_args( $args, ddc_defaults() );

	$qa = array(
		'post_type'           => 'ddc_documento',
		'post_status'         => 'publish',
		'posts_per_page'      => max( 1, min( 100, (int) $a['cantidad'] ) ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);

	$slugs = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', (string) $a['categoria'] ) ) ) );
	$slugs = array_values( array_diff( $slugs, array( 'todas', 'todos', 'all' ) ) );
	if ( $slugs ) {
		$qa['tax_query'] = array( array(
			'taxonomy' => 'ddc_categoria',
			'field'    => 'slug',
			'terms'    => $slugs,
		) );
	}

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

	wp_enqueue_style( 'ddc-front' );
	wp_enqueue_script( 'ddc-front' );

	$q = new WP_Query( $qa );
	if ( ! $q->have_posts() ) {
		return current_user_can( 'edit_posts' ) ? '<p class="ddc-vacio">No hay documentos en esta categoría todavía. Créalos en el menú «Documentos descargables».</p>' : '';
	}

	$st  = '--ddc-tam-titulo:' . max( 11, min( 40, (float) $a['tam_titulo'] ) ) . 'px;';
	$st .= '--ddc-tam-desc:' . max( 9, min( 30, (float) $a['tam_desc'] ) ) . 'px;';
	$st .= '--ddc-tam-meta:' . max( 9, min( 30, (float) $a['tam_meta'] ) ) . 'px;';
	$st .= '--ddc-tam-boton:' . max( 9, min( 30, (float) $a['tam_boton'] ) ) . 'px;';
	if ( (int) $a['ancho'] > 0 ) {
		$st .= '--ddc-ancho:' . max( 280, min( 2400, (int) $a['ancho'] ) ) . 'px;';
	}
	$vars = array(
		'--ddc-boton'       => $a['color_boton'],
		'--ddc-boton-texto' => $a['color_texto'],
		'--ddc-icono'       => $a['color_icono'],
		'--ddc-pag'         => $a['color_pag'],
	);
	foreach ( $vars as $nombre => $valor ) {
		$hex = sanitize_hex_color( (string) $valor );
		if ( $hex ) {
			$st .= $nombre . ':' . $hex . ';';
		}
	}

	$icono = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 16.5h6M9 9.5h2"/></svg>';

	$mostrar_desc  = ddc_si( $a['descripcion'] );
	$mostrar_tipo  = ddc_si( $a['tipo'] );
	$mostrar_peso  = ddc_si( $a['peso'] );
	$por_pagina    = max( 0, min( 100, (int) $a['por_pagina'] ) );
	$paginar       = $por_pagina > 0 && count( $q->posts ) > $por_pagina;
	$mostrar_fecha = ddc_si( $a['fecha'] );
	$nueva         = ddc_si( $a['nueva'] );
	$texto_boton   = '' !== trim( (string) $a['boton'] ) ? $a['boton'] : 'Descargar';

	$html = '<section class="ddc' . ( $paginar ? ' ddc--pag' : '' ) . '" style="' . esc_attr( $st ) . '"' . ( $paginar ? ' data-por-pagina="' . (int) $por_pagina . '"' : '' ) . '>';
	foreach ( $q->posts as $i => $d ) {
		$titulo  = get_the_title( $d );
		$archivo = trim( (string) get_post_meta( $d->ID, 'ddc_archivo', true ) );

		$meta = array();
		if ( '' !== $archivo ) {
			$tipo = array();
			if ( $mostrar_tipo ) {
				$ext = strtoupper( pathinfo( (string) wp_parse_url( $archivo, PHP_URL_PATH ), PATHINFO_EXTENSION ) );
				if ( '' !== $ext ) {
					$tipo[] = $ext;
				}
			}
			if ( $mostrar_peso ) {
				$peso = trim( (string) get_post_meta( $d->ID, 'ddc_peso', true ) );
				if ( '' === $peso ) {
					$peso = trim( (string) get_post_meta( $d->ID, 'ddc_peso_auto', true ) );
				}
				if ( '' !== $peso ) {
					$tipo[] = $peso;
				}
			}
			if ( $tipo ) {
				$meta[] = '<span>' . esc_html( implode( ' ', $tipo ) ) . '</span>';
			}
		}
		if ( $mostrar_fecha ) {
			$f  = trim( (string) get_post_meta( $d->ID, 'ddc_fecha', true ) );
			$ts = $f ? strtotime( $f . ' 12:00:00' ) : (int) get_post_modified_time( 'U', true, $d );
			if ( $ts ) {
				$meta[] = '<span>Actualizado ' . esc_html( ddc_fecha_corta( $ts ) ) . '</span>';
			}
		}
		$desc = $mostrar_desc ? trim( (string) get_post_meta( $d->ID, 'ddc_descripcion', true ) ) : '';

		$oculto = ( $paginar && $i >= $por_pagina ) ? ' hidden' : '';
		$html .= '<article class="ddc-item"' . $oculto . '>';
		$html .= '<div class="ddc-item__icono">' . $icono . '</div>';
		$html .= '<div class="ddc-item__texto"><h3 class="ddc-item__titulo">' . esc_html( $titulo ) . '</h3>';
		if ( '' !== $desc ) {
			$html .= '<p class="ddc-item__desc">' . esc_html( $desc ) . '</p>';
		}
		if ( $meta ) {
			$html .= '<p class="ddc-item__meta">' . implode( '', $meta ) . '</p>';
		}
		$html .= '</div>';
		if ( '' !== $archivo ) {
			$html .= '<a class="ddc-item__boton" href="' . esc_url( $archivo ) . '" download' . ( $nueva ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . esc_html( $texto_boton ) . '</a>';
		}
		$html .= '</article>';
	}
	if ( $paginar ) {
		$html .= '<noscript><style>.ddc .ddc-item[hidden]{display:flex!important}</style></noscript>';
	}
	$html .= '</section>';

	return $html;
}

function ddc_shortcode( $atts, $content = '', $tag = 'documentos_descargables' ) {
	$a = shortcode_atts( ddc_defaults(), $atts, $tag );
	return ddc_html( $a );
}
add_shortcode( 'documentos_descargables', 'ddc_shortcode' );

/* ------------------------------------------------------------------
 * Widget de Elementor (requiere Elementor 3.5 o superior)
 * ---------------------------------------------------------------- */
add_action( 'elementor/widgets/register', function ( $widgets_manager ) {
	require_once DDC_PATH . 'includes/elementor-widget.php';
	$widgets_manager->register( new DDC_Elementor_Widget() );
} );

/* ------------------------------------------------------------------
 * Ayuda: Documentos descargables → Cómo usar
 * ---------------------------------------------------------------- */
add_action( 'admin_menu', function () {
	add_submenu_page( 'edit.php?post_type=ddc_documento', 'Cómo usar', 'Cómo usar', 'edit_posts', 'ddc-ayuda', 'ddc_pagina_ayuda' );
} );

function ddc_pagina_ayuda() {
	?>
	<div class="wrap">
		<h1>Documentos descargables — Cómo usar</h1>
		<h2>1. Crea los documentos</h2>
		<p>En <strong>Documentos descargables → Añadir nuevo</strong> escribe el título, elige la <em>categoría</em> (Normativa, Norma Técnica Peruana o Guías e instructivos) y el archivo. El peso se calcula solo si el archivo está en tu biblioteca de medios; también puedes escribirlo a mano. Con el campo <em>Orden</em> defines la posición (0 primero, luego 1, 2, 3…).</p>
		<h2>2. Muéstralos en tu web</h2>
		<p><strong>Con Elementor:</strong> arrastra el widget <strong>«Documentos descargables»</strong> y en <em>Categoría</em> elige cuál mostrar. Pon un widget en cada sección.</p>
		<p><strong>Con shortcode:</strong></p>
		<ul style="list-style:disc;margin-left:22px">
			<li><code>[documentos_descargables categoria="normativa"]</code></li>
			<li><code>[documentos_descargables categoria="norma-tecnica-peruana"]</code></li>
			<li><code>[documentos_descargables categoria="guias-e-instructivos"]</code></li>
		</ul>
		<p>Opciones (todas opcionales):</p>
		<ul style="list-style:disc;margin-left:22px">
			<li><code>categoria=""</code> — vacío muestra todas; se pueden separar varias con coma.</li>
			<li><code>cantidad="20"</code> · <code>orden="manual"</code> (también <code>recientes</code>, <code>antiguos</code>, <code>alfabetico</code>).</li>
			<li><code>por_pagina="10"</code> — documentos por página (0 = sin paginación). Los números y la flecha aparecen solos si hay más documentos.</li>
			<li><code>descripcion="si"</code> / <code>"no"</code> — texto debajo del título (campo «Descripción» de cada documento).</li>
			<li><code>tipo="si"</code> / <code>"no"</code> — mostrar u ocultar «PDF».</li>
			<li><code>peso="si"</code> / <code>peso="no"</code> — mostrar u ocultar el peso del archivo.</li>
			<li><code>fecha="si"</code> / <code>fecha="no"</code> — mostrar u ocultar «Actualizado …».</li>
			<li><code>boton="Descargar"</code> — texto del botón · <code>nueva="si"</code> — abrir en pestaña nueva.</li>
			<li><code>ancho="900"</code> — ancho máximo en px (0 = todo el ancho disponible).</li>
			<li><code>color_boton="#FFE97A"</code> · <code>color_texto="#1F2E9A"</code> · <code>color_icono="#C9EBFF"</code> · <code>color_pag="#29B6FF"</code></li>
			<li>Tamaños de letra en px (fuente Montserrat): <code>tam_titulo="18"</code> · <code>tam_desc="16"</code> · <code>tam_meta="16"</code> · <code>tam_boton="16"</code></li>
		</ul>
		<p><strong>Ejemplo para Normativa y Norma Técnica Peruana</strong> (con descripción, sin tipo/peso/fecha):</p>
		<ul style="list-style:disc;margin-left:22px">
			<li><code>[documentos_descargables categoria="normativa" tipo="no" peso="no" fecha="no" por_pagina="3"]</code></li>
		</ul>
	</div>
	<?php
}
