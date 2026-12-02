<?php
/**
 * Plugin Name: Ozono Perú – Listados desde Google Sheets
 * Description: Muestra listas de documentos (Normativa, Normas Técnicas Peruanas, etc.) leyendo una hoja de Google Sheets. Uso: [ozono_hoja id="ID_DE_LA_HOJA" hoja="normativa"]
 * Version:     1.0.0
 * Author:      Equipo Web Ozono Perú
 *
 * Instalación: copiar este archivo en wp-content/mu-plugins/ (crear la carpeta si no existe).
 * Los plugins de esa carpeta se cargan solos, no hay que activarlos.
 *
 * La hoja debe tener en la fila 1 los encabezados: Titulo, Descripción, URL
 * y estar compartida como "Cualquier persona con el enlace: Lector".
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ------------------------------------------------------------------
 * Lectura y análisis de la hoja
 * ------------------------------------------------------------------ */

/** Pasa a minúsculas y sin tildes, para reconocer "Título", "titulo", "TITULO"… */
function ozono_hoja_norm( $s ) {
	return strtolower( trim( remove_accents( (string) $s ) ) );
}

/** Convierte el CSV de Google en una lista de elementos. */
function ozono_hoja_parse_csv( $body ) {
	$body = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $body );
	$fh   = fopen( 'php://temp', 'r+' );
	if ( ! $fh ) {
		return array();
	}
	fwrite( $fh, $body );
	rewind( $fh );

	$rows = array();
	while ( false !== ( $r = fgetcsv( $fh, 0, ',', '"', '' ) ) ) {
		if ( array( null ) === $r ) {
			continue; // línea en blanco
		}
		$rows[] = $r;
	}
	fclose( $fh );

	if ( count( $rows ) < 2 ) {
		return array();
	}

	// Busca las columnas por su encabezado; si no aparecen, usa las posiciones 1, 2 y 3.
	$head = array_map( 'ozono_hoja_norm', $rows[0] );
	$col  = array();
	foreach ( array( 'titulo' => 0, 'descripcion' => 1, 'url' => 2 ) as $name => $default ) {
		$pos          = array_search( $name, $head, true );
		$col[ $name ] = ( false === $pos ) ? $default : (int) $pos;
	}

	$items = array();
	foreach ( array_slice( $rows, 1 ) as $r ) {
		$title = isset( $r[ $col['titulo'] ] ) ? trim( (string) $r[ $col['titulo'] ] ) : '';
		if ( '' === $title ) {
			continue;
		}
		$desc = isset( $r[ $col['descripcion'] ] ) ? trim( (string) $r[ $col['descripcion'] ] ) : '';
		$url  = isset( $r[ $col['url'] ] ) ? trim( (string) $r[ $col['url'] ] ) : '';
		$url  = esc_url_raw( $url, array( 'http', 'https' ) );

		$items[] = array(
			'titulo'      => $title,
			'descripcion' => $desc,
			'url'         => $url,
		);
	}

	return $items;
}

/**
 * Devuelve los datos de una pestaña de la hoja, con caché.
 * Si Google falla, usa la última copia buena para que la web no se quede vacía.
 */
function ozono_hoja_get( $sheet_id, $tab, $gid, $ttl, $force ) {
	$key = 'ozono_hoja_' . md5( $sheet_id . '|' . $tab . '|' . $gid );

	if ( ! $force ) {
		$cached = get_transient( $key );
		if ( is_array( $cached ) ) {
			return array( 'items' => $cached, 'error' => '', 'stale' => false );
		}
		if ( get_transient( $key . '_fail' ) ) {
			$last = get_transient( $key . '_ok' );
			return array(
				'items' => is_array( $last ) ? $last : array(),
				'error' => 'Google Sheets no respondió hace un momento; se reintentará en un minuto.',
				'stale' => is_array( $last ),
			);
		}
	}

	// Si hay gid se usa ese número (no cambia aunque renombren la pestaña); si no, el nombre.
	$origen = ( '' !== $gid ) ? 'gid=' . rawurlencode( $gid ) : 'sheet=' . rawurlencode( $tab );
	$url    = 'https://docs.google.com/spreadsheets/d/' . rawurlencode( $sheet_id )
		. '/gviz/tq?tqx=out:csv&headers=1&' . $origen;

	$res = wp_remote_get(
		$url,
		array(
			'timeout'     => 12,
			'redirection' => 5,
			'user-agent'  => 'OzonoWeb/1.0 (WordPress)',
		)
	);

	$error = '';
	$items = null;

	if ( is_wp_error( $res ) ) {
		$error = 'No se pudo conectar con Google Sheets: ' . $res->get_error_message();
	} elseif ( 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
		$error = 'Google respondió con el código ' . (int) wp_remote_retrieve_response_code( $res )
			. '. Revisa que la hoja esté compartida como "Cualquier persona con el enlace: Lector" y que el ID sea correcto.';
	} else {
		$body = wp_remote_retrieve_body( $res );
		if ( '<' === substr( ltrim( $body ), 0, 1 ) ) {
			$error = 'La hoja no es pública (Google devolvió una página de acceso). Compártela como "Cualquier persona con el enlace: Lector".';
		} else {
			$items = ozono_hoja_parse_csv( $body );
		}
	}

	if ( null !== $items ) {
		set_transient( $key, $items, max( 1, (int) $ttl ) );
		set_transient( $key . '_ok', $items, 30 * DAY_IN_SECONDS );
		delete_transient( $key . '_fail' );
		return array( 'items' => $items, 'error' => '', 'stale' => false );
	}

	set_transient( $key . '_fail', 1, 60 );
	$last = get_transient( $key . '_ok' );

	return array(
		'items' => is_array( $last ) ? $last : array(),
		'error' => $error,
		'stale' => is_array( $last ),
	);
}

/* ------------------------------------------------------------------
 * Estilos y script (se imprimen una sola vez por página)
 * ------------------------------------------------------------------ */
function ozono_hoja_css() {
	static $done = false;
	if ( $done ) {
		return '';
	}
	$done = true;

	$css = <<<'CSS'
.ozono-normas{display:flex;flex-direction:column;gap:24px;margin:0;padding:0;list-style:none;font-family:'Montserrat',sans-serif}
.ozono-norma{display:grid;grid-template-columns:auto minmax(0,1fr) auto;align-items:center;gap:24px;margin:0;padding:26px 28px;background:#fff;border:1px solid #E6E6E6;border-radius:2px}
.ozono-norma[hidden],.ozono-normas-nav[hidden]{display:none!important}
.ozono-norma__icon{display:flex;align-items:center;justify-content:center;width:64px;height:72px;background:#C4E8FF}
.ozono-norma__icon svg{width:30px;height:30px}
.ozono-norma__title{margin:0 0 8px;font-size:18px;font-weight:700;line-height:1.3;color:#111}
.ozono-norma__desc{margin:0;font-size:14px;font-weight:300;line-height:1.5;color:#666}
.ozono-norma__btn{display:inline-block;padding:11px 26px;background:#FFEB7F;border-radius:3px;color:#1F2E9A!important;font-size:15px;font-weight:700;line-height:1.2;text-decoration:none!important;white-space:nowrap;transition:background-color .2s ease}
.ozono-norma__btn:hover,.ozono-norma__btn:focus-visible{background:#FFE25A}
.ozono-normas-vacio{font-family:'Montserrat',sans-serif}
.ozono-hoja-aviso{margin:0 0 16px;padding:12px 16px;background:#FFF3CD;border:1px solid #FFE08A;color:#5C4400;font:14px/1.4 sans-serif}
.ozono-normas-nav{display:flex;flex-wrap:wrap;justify-content:center;gap:12px;margin-top:36px;font-family:'Montserrat',sans-serif}
.ozono-normas-nav .page-numbers{display:inline-flex;align-items:center;justify-content:center;min-width:40px;height:40px;padding:0 10px;border:1px solid #29B6FF;border-radius:4px;background:#fff;color:#29B6FF;font-family:inherit;font-size:15px;font-weight:700;line-height:1;text-decoration:none;cursor:pointer}
.ozono-normas-nav .page-numbers.current{background:#29B6FF;color:#fff;cursor:default}
.ozono-normas-nav .page-numbers.dots{border-color:transparent;background:transparent;cursor:default}
.ozono-normas-nav button.page-numbers:hover:not(.current){background:#EAF7FF}
@media (max-width:767px){
.ozono-norma{grid-template-columns:auto minmax(0,1fr);padding:20px 18px;gap:16px}
.ozono-norma__icon{width:48px;height:56px}
.ozono-norma__icon svg{width:24px;height:24px}
.ozono-norma__btn{grid-column:1 / -1;text-align:center}
.ozono-norma__title{font-size:16px}
}
CSS;

	$js = <<<'JS'
(function(){
function build(wrap){
var list=wrap.querySelector('.ozono-normas');
var nav=wrap.querySelector('.ozono-normas-nav');
if(!list||!nav){return;}
var items=[].slice.call(list.children);
var per=parseInt(wrap.getAttribute('data-per-page'),10)||5;
var pages=Math.ceil(items.length/per);
if(pages<=1){nav.hidden=true;return;}
var cur=1;
function btn(label,page,current,aria){
var b=document.createElement('button');
b.type='button';
b.className='page-numbers'+(current?' current':'');
b.textContent=label;
b.setAttribute('aria-label',aria);
if(current){b.setAttribute('aria-current','page');}
b.addEventListener('click',function(){show(page,true);});
return b;
}
function renderNav(){
nav.innerHTML='';
nav.hidden=false;
if(cur>1){nav.appendChild(btn('‹',cur-1,false,'Página anterior'));}
var last=0;
for(var p=1;p<=pages;p++){
if(p===1||p===pages||Math.abs(p-cur)<=1){
if(last&&p-last>1){
var s=document.createElement('span');
s.className='page-numbers dots';
s.textContent='…';
nav.appendChild(s);
}
nav.appendChild(btn(String(p),p,p===cur,'Página '+p));
last=p;
}
}
if(cur<pages){nav.appendChild(btn('›',cur+1,false,'Página siguiente'));}
}
function show(p,scroll){
cur=p;
items.forEach(function(li,i){li.hidden=!(i>=(p-1)*per&&i<p*per);});
renderNav();
if(scroll){wrap.scrollIntoView({behavior:'smooth',block:'start'});}
}
show(1,false);
}
function init(){[].slice.call(document.querySelectorAll('.ozono-hoja')).forEach(build);}
if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',init);}else{init();}
})();
JS;

	return '<style id="ozono-hoja-css">' . $css . '</style><script id="ozono-hoja-js">' . $js . '</script>';
}

function ozono_hoja_aviso( $texto ) {
	return '<p class="ozono-hoja-aviso"><strong>Aviso para editores:</strong> ' . esc_html( $texto ) . '</p>';
}

/* ------------------------------------------------------------------
 * Shortcode [ozono_hoja]
 *
 *   id        ID de la hoja de cálculo (lo que está entre /d/ y /edit en su dirección).
 *             También puedes definirlo una vez en wp-config.php: define('OZONO_SHEET_ID', '...');
 *   hoja      Nombre exacto de la pestaña, con mayúsculas y espacios: Normativa, Normas Tecnicas Peruanas, …
 *   gid       (opcional) Número de la pestaña: es lo que aparece tras #gid= en la dirección al abrirla.
 *             Si lo pones, se usa en lugar de "hoja" y sigue funcionando aunque renombren la pestaña.
 *   cantidad  Elementos por página (por defecto 5).
 *   cache     Segundos que se guarda la copia (por defecto 300 = 5 minutos).
 *   boton     Texto del botón (por defecto "Descargar").
 *
 * Los administradores pueden forzar la actualización agregando ?ozono_refrescar=1 a la dirección.
 * ------------------------------------------------------------------ */
add_shortcode( 'ozono_hoja', 'ozono_hoja_shortcode' );

function ozono_hoja_shortcode( $atts ) {
	$atts = shortcode_atts(
		array(
			'id'       => defined( 'OZONO_SHEET_ID' ) ? OZONO_SHEET_ID : '',
			'hoja'     => '',
			'gid'      => '',
			'cantidad' => 5,
			'cache'    => 300,
			'boton'    => 'Descargar',
		),
		$atts,
		'ozono_hoja'
	);

	$is_editor = current_user_can( 'edit_posts' );
	$id        = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $atts['id'] );
	$tab       = trim( (string) $atts['hoja'] );
	$gid       = preg_replace( '/[^0-9]/', '', (string) $atts['gid'] );

	if ( '' === $id || 'PEGA_AQUI_EL_ID' === $id || ( '' === $tab && '' === $gid ) ) {
		return $is_editor
			? ozono_hoja_css() . ozono_hoja_aviso( 'falta configurar el listado. Usa [ozono_hoja id="ID_DE_LA_HOJA" hoja="NOMBRE_DE_LA_PESTAÑA"].' )
			: '';
	}

	$force = current_user_can( 'manage_options' ) && isset( $_GET['ozono_refrescar'] ); // phpcs:ignore WordPress.Security.NonceVerification
	$data  = ozono_hoja_get( $id, $tab, $gid, absint( $atts['cache'] ), $force );

	$html = ozono_hoja_css();

	if ( '' !== $data['error'] && $is_editor ) {
		$html .= ozono_hoja_aviso( $data['error'] . ( $data['stale'] ? ' Se muestra la última copia guardada.' : '' ) );
	}

	if ( empty( $data['items'] ) ) {
		if ( '' !== $data['error'] ) {
			return $html . ( $is_editor ? '' : '<p class="ozono-normas-vacio">No se pudo cargar el listado en este momento.</p>' );
		}
		return $html . '<p class="ozono-normas-vacio">Aún no hay documentos publicados.</p>';
	}

	$per_page = max( 1, absint( $atts['cantidad'] ) );
	$boton    = '' !== trim( (string) $atts['boton'] ) ? trim( (string) $atts['boton'] ) : 'Descargar';
	$host     = wp_parse_url( home_url(), PHP_URL_HOST );

	$icon = '<svg viewBox="0 0 24 24" fill="none" stroke="#1A1A1A" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2.5h8.5L19 7v14.5H6z"/><path d="M14.5 2.5V7H19"/><path d="M9 11h7M9 14.5h7M9 18h5"/></svg>';

	$html .= '<div class="ozono-hoja" data-per-page="' . esc_attr( $per_page ) . '"><ul class="ozono-normas">';

	foreach ( $data['items'] as $item ) {
		$html .= '<li class="ozono-norma">';
		$html .= '<span class="ozono-norma__icon">' . $icon . '</span>';
		$html .= '<div class="ozono-norma__text"><h3 class="ozono-norma__title">' . esc_html( $item['titulo'] ) . '</h3>';
		if ( '' !== $item['descripcion'] ) {
			$html .= '<p class="ozono-norma__desc">' . esc_html( $item['descripcion'] ) . '</p>';
		}
		$html .= '</div>';

		if ( '' !== $item['url'] ) {
			$same  = ( wp_parse_url( $item['url'], PHP_URL_HOST ) === $host );
			$html .= '<a class="ozono-norma__btn" href="' . esc_url( $item['url'] ) . '"' . ( $same ? ' download' : '' )
				. ' target="_blank" rel="noopener" aria-label="' . esc_attr( $boton . ': ' . $item['titulo'] ) . '">'
				. esc_html( $boton ) . '</a>';
		}
		$html .= '</li>';
	}

	$html .= '</ul><nav class="ozono-normas-nav" aria-label="Paginación del listado" hidden></nav></div>';

	return $html;
}
