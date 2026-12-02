<?php
/**
 * Plugin Name: Capacitaciones y Eventos (Google Sheets)
 * Description: Muestra la lista de eventos desde Google Sheets con el shortcode [capacitaciones_eventos] (el título va en un widget de Elementor). Ordena por año, mes, día y hora; 3 por vista con flechas y contador de páginas.
 * Version: 1.2.2
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CYE_VERSION', '1.2.2' );

/* ---------- Estilos y script (registro) ---------- */
add_action( 'wp_enqueue_scripts', function () {
	wp_register_style(
		'cye-font',
		'https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap',
		array(),
		null
	);

	wp_register_style( 'cye-eventos', false, array( 'cye-font' ), CYE_VERSION );
	wp_add_inline_style( 'cye-eventos', cye_get_css() );

	wp_register_script( 'cye-eventos', false, array(), CYE_VERSION, true );
	wp_add_inline_script( 'cye-eventos', cye_get_js() );
} );

/* ---------- Shortcode ---------- */
/**
 * [capacitaciones_eventos id="ID_DE_LA_HOJA" hoja="Eventos" por_pagina="3" ocultar_pasados="no" navegacion="flechas" ancho_texto="520"]
 *
 * navegacion: flechas | dots | ambos
 * ancho_texto: ancho máximo (px) del texto de cada evento; si el título es más largo, salta de línea.
 */
add_shortcode( 'capacitaciones_eventos', function ( $atts ) {
	$a = shortcode_atts(
		array(
			'id'              => '',
			'hoja'            => 'Eventos',
			'por_pagina'      => 3,
			'ocultar_pasados' => 'no',
			'navegacion'      => 'flechas',
			'ancho_texto'     => 520,
		),
		$atts,
		'capacitaciones_eventos'
	);

	wp_enqueue_style( 'cye-eventos' );
	wp_enqueue_script( 'cye-eventos' );

	$sheet_id = preg_replace( '/[^A-Za-z0-9_-]/', '', $a['id'] );
	$hide     = in_array( strtolower( $a['ocultar_pasados'] ), array( 'si', 'sí', 'yes', 'true', '1' ), true ) ? 'true' : 'false';
	$per_page = max( 1, (int) $a['por_pagina'] );
	$nav      = in_array( $a['navegacion'], array( 'flechas', 'dots', 'ambos' ), true ) ? $a['navegacion'] : 'flechas';
	$max_text = max( 200, (int) $a['ancho_texto'] );

	ob_start();
	?>
	<div class="cye-wrap"
		style="--cye-text-max:<?php echo esc_attr( $max_text ); ?>px"
		data-sheet-id="<?php echo esc_attr( $sheet_id ); ?>"
		data-sheet-name="<?php echo esc_attr( $a['hoja'] ); ?>"
		data-per-page="<?php echo esc_attr( $per_page ); ?>"
		data-hide-past="<?php echo esc_attr( $hide ); ?>"
		data-nav="<?php echo esc_attr( $nav ); ?>">
		<div class="cye-body">
			<div class="cye-list"><p class="cye-state">Cargando eventos…</p></div>
			<div class="cye-nav" aria-label="Paginación de eventos">
				<button type="button" class="cye-arrow cye-prev" aria-label="Eventos anteriores">
					<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 15l6-6 6 6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</button>
				<span class="cye-count" aria-live="polite"></span>
				<div class="cye-dots" role="tablist" aria-label="Páginas de eventos"></div>
				<button type="button" class="cye-arrow cye-next" aria-label="Eventos siguientes">
					<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
				</button>
			</div>
		</div>
	</div>
	<?php
	return ob_get_clean();
} );

/* ---------- CSS ---------- */
function cye_get_css() {
	return <<<'CSS'
.cye-wrap{--cye-dark:#1F2FA0;--cye-light:#ffffff;--cye-accent:#FFE873;font-family:'Montserrat',sans-serif;color:var(--cye-light);width:100%;max-width:1100px;box-sizing:border-box}
.cye-wrap *{box-sizing:border-box}
.cye-wrap,.cye-wrap *{font-family:'Montserrat',sans-serif !important}
.cye-body{display:flex;align-items:stretch;justify-content:space-between;gap:28px}
.cye-list{flex:1;min-width:0}
.cye-month{margin:0 0 20px;font-size:20px;font-weight:700;color:var(--cye-light)}
.cye-group{margin-bottom:34px}
.cye-group:last-child{margin-bottom:0}
.cye-item{display:flex;align-items:flex-start;gap:18px;margin-bottom:34px}
.cye-item:last-child{margin-bottom:0}
.cye-date{flex:0 0 69px;height:61px;display:flex;align-items:center;justify-content:center;background:var(--cye-accent);color:var(--cye-dark);font-size:30px;font-weight:700}
.cye-info{min-width:0;max-width:var(--cye-text-max,520px);min-height:61px;display:flex;flex-direction:column;justify-content:space-between;gap:6px}
.cye-name{margin:0 !important;padding:0 !important;font-size:18px;font-weight:400;color:var(--cye-light);line-height:1.2;overflow-wrap:anywhere;text-wrap:balance}
.cye-meta{margin:0 !important;padding:0 !important;font-size:15px;font-weight:600;color:var(--cye-light);line-height:1.2;overflow-wrap:anywhere}
.cye-state{font-size:16px;font-weight:500;color:var(--cye-light);opacity:.9}

/* Navegación */
.cye-nav{display:none;flex-direction:column;align-items:center;justify-content:center;align-self:center;gap:14px;flex:0 0 auto;margin-right:40px}
.cye-wrap.has-pages .cye-nav{display:flex}
.cye-arrow{width:42px;height:42px;min-width:0;padding:0 !important;margin:0;border-radius:50% !important;border:2px solid var(--cye-light) !important;background:transparent !important;color:var(--cye-light) !important;display:flex;align-items:center;justify-content:center;line-height:1;box-shadow:none !important;cursor:pointer;transition:background .2s,color .2s,border-color .2s,opacity .2s}
.cye-arrow:hover:not(:disabled),.cye-arrow:focus-visible:not(:disabled){background:var(--cye-accent) !important;border-color:var(--cye-accent) !important;color:var(--cye-dark) !important}
.cye-arrow:focus-visible{outline:2px solid var(--cye-accent);outline-offset:3px}
.cye-arrow:disabled{opacity:.35;cursor:default}
.cye-count{font-size:14px;font-weight:700;letter-spacing:.5px;color:var(--cye-light);white-space:nowrap}
.cye-dots{display:none;flex-direction:row;gap:8px}
.cye-dot{width:10px;height:10px;padding:0 !important;border-radius:50% !important;border:2px solid var(--cye-light) !important;background:transparent !important;cursor:pointer;box-shadow:none !important;transition:all .25s}
.cye-dot.is-active{background:var(--cye-accent) !important;border-color:var(--cye-accent) !important;transform:scale(1.25)}
.cye-dot:focus-visible{outline:2px solid var(--cye-accent);outline-offset:3px}
.cye-wrap[data-nav="dots"] .cye-arrow,.cye-wrap[data-nav="dots"] .cye-count{display:none}
.cye-wrap[data-nav="dots"] .cye-dots,.cye-wrap[data-nav="ambos"] .cye-dots{display:flex}
.cye-wrap[data-nav="dots"] .cye-dots{flex-direction:column;gap:12px}

.cye-fade{animation:cyeFade .35s ease}
@keyframes cyeFade{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
@media (min-width:768px){.cye-wrap.has-pages .cye-list{min-height:290px}}
@media (max-width:1024px){.cye-nav{margin-right:0}}
@media (max-width:767px){
.cye-body{flex-direction:column;gap:20px}
.cye-month{font-size:18px;margin-bottom:16px}
.cye-item,.cye-group{margin-bottom:24px}
.cye-item{gap:14px}
.cye-date{flex-basis:56px;height:52px;font-size:24px}
.cye-info{max-width:none;min-height:52px}
.cye-name{font-size:16px}
.cye-meta{font-size:13px}
.cye-nav{flex-direction:row;align-self:center;justify-content:center;width:100%;gap:14px;margin-right:0}
.cye-arrow{width:36px;height:36px}
.cye-arrow svg{width:16px;height:16px;transform:rotate(-90deg)}
.cye-count{font-size:13px}
.cye-wrap[data-nav="dots"] .cye-dots{flex-direction:row;gap:10px}
}
CSS;
}

/* ---------- JavaScript ---------- */
function cye_get_js() {
	return <<<'JS'
(function () {
  var MONTHS = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
  var ABBR = {ene:1,feb:2,mar:3,abr:4,may:5,jun:6,jul:7,ago:8,sep:9,set:9,oct:10,nov:11,dic:12};

  function esc(s){ return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];}); }

  function parseMonth(v){
    if(v==null||v==='') return NaN;
    if(typeof v==='number') return v>=1&&v<=12?v:NaN;
    var s=String(v).trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
    if(/^\d+$/.test(s)){var n=parseInt(s,10);return n>=1&&n<=12?n:NaN;}
    return ABBR[s.substring(0,3)]||NaN;
  }

  function parseTime(str){
    if(!str) return 0;
    var m=String(str).match(/(\d{1,2})\s*[:.h]\s*(\d{2})?\s*(a\.?m\.?|p\.?m\.?)?/i);
    if(!m) return 0;
    var h=parseInt(m[1],10),min=parseInt(m[2]||'0',10),ap=(m[3]||'').toLowerCase().replace(/\./g,'');
    if(ap==='pm'&&h<12)h+=12;
    if(ap==='am'&&h===12)h=0;
    return h*60+min;
  }

  function textOf(c){ if(!c) return ''; if(c.f!=null&&c.f!=='') return String(c.f); return c.v==null?'':String(c.v); }

  function init(app){
    if(!app || app.getAttribute('data-cye-init')) return;
    app.setAttribute('data-cye-init','1');

    var SHEET_ID=app.getAttribute('data-sheet-id');
    var SHEET_NAME=app.getAttribute('data-sheet-name')||'Eventos';
    var PER_PAGE=parseInt(app.getAttribute('data-per-page'),10)||3;
    var HIDE_PAST=app.getAttribute('data-hide-past')==='true';
    var listEl=app.querySelector('.cye-list');
    var dotsEl=app.querySelector('.cye-dots');
    var prevEl=app.querySelector('.cye-prev');
    var nextEl=app.querySelector('.cye-next');
    var countEl=app.querySelector('.cye-count');
    var events=[],page=0,pages=0;

    function go(n){
      if(n<0||n>=pages||n===page) return;
      page=n; render();
    }

    prevEl.addEventListener('click',function(){go(page-1);});
    nextEl.addEventListener('click',function(){go(page+1);});

    // Deslizar con el dedo (izquierda = siguiente, derecha = anterior)
    var sx=0,sy=0;
    listEl.addEventListener('touchstart',function(e){var t=e.changedTouches[0];sx=t.clientX;sy=t.clientY;},{passive:true});
    listEl.addEventListener('touchend',function(e){
      var t=e.changedTouches[0],dx=t.clientX-sx,dy=t.clientY-sy;
      if(Math.abs(dx)>50&&Math.abs(dx)>Math.abs(dy)*1.5){ go(dx<0?page+1:page-1); }
    },{passive:true});

    function render(){
      pages=Math.ceil(events.length/PER_PAGE);
      app.classList.toggle('has-pages',pages>1);
      if(!events.length){
        listEl.innerHTML='<p class="cye-state">Próximamente nuevos eventos.</p>';
        dotsEl.innerHTML='';return;
      }
      if(page>=pages) page=0;
      var slice=events.slice(page*PER_PAGE,page*PER_PAGE+PER_PAGE);
      var nowYear=new Date().getFullYear();
      var html='<div class="cye-fade">',lastKey='',open=false;
      slice.forEach(function(e){
        var key=e.year+'-'+e.month;
        if(key!==lastKey){
          if(open) html+='</div>';
          var label=MONTHS[e.month-1]+(e.year!==nowYear?' '+e.year:'');
          html+='<div class="cye-group"><h3 class="cye-month">'+esc(label)+'</h3>';
          open=true;lastKey=key;
        }
        var meta=[e.hora,e.ciudad,e.lugar].filter(function(x){return x;}).join(' - ');
        html+='<div class="cye-item"><div class="cye-date">'+e.day+'</div>'+
              '<div class="cye-info"><p class="cye-name">'+esc(e.title)+'</p>'+
              (meta?'<p class="cye-meta">'+esc(meta)+'</p>':'')+'</div></div>';
      });
      if(open) html+='</div>';
      html+='</div>';
      listEl.innerHTML=html;

      // Paginación: contador, flechas y dots
      countEl.textContent=(page+1)+' / '+pages;
      prevEl.disabled=(page===0);
      nextEl.disabled=(page===pages-1);
      dotsEl.innerHTML='';
      if(pages>1){
        for(var i=0;i<pages;i++){
          (function(i){
            var b=document.createElement('button');
            b.type='button';
            b.className='cye-dot'+(i===page?' is-active':'');
            b.setAttribute('role','tab');
            b.setAttribute('aria-label','Ver eventos, página '+(i+1)+' de '+pages);
            b.setAttribute('aria-selected',i===page?'true':'false');
            b.addEventListener('click',function(){go(i);});
            dotsEl.appendChild(b);
          })(i);
        }
      }
    }

    if(!SHEET_ID){
      listEl.innerHTML='<p class="cye-state">Configura el ID de la hoja de cálculo en el shortcode.</p>';
      return;
    }

    var url='https://docs.google.com/spreadsheets/d/'+encodeURIComponent(SHEET_ID)+
            '/gviz/tq?tqx=out:json&headers=1&sheet='+encodeURIComponent(SHEET_NAME);

    fetch(url).then(function(r){if(!r.ok)throw new Error('HTTP '+r.status);return r.text();})
    .then(function(t){
      var json=JSON.parse(t.substring(t.indexOf('{'),t.lastIndexOf('}')+1));
      var rows=(json.table&&json.table.rows)||[];
      var today=new Date();today.setHours(0,0,0,0);
      var out=[];
      rows.forEach(function(r){
        var c=r.c||[];
        var title=textOf(c[0]).trim();
        var day=c[1]&&c[1].v!=null?parseInt(c[1].v,10):NaN;
        var month=parseMonth(c[2]&&c[2].v);
        var year=c[3]&&c[3].v!=null?parseInt(c[3].v,10):NaN;
        if(!title||isNaN(day)||isNaN(month)||isNaN(year)) return;
        var hora=textOf(c[4]).trim();
        if(/^Date\(/.test(hora)&&c[4]&&c[4].f) hora=c[4].f;
        var ciudad=textOf(c[5]).trim();
        var lugar=textOf(c[6]).trim();
        var mins=parseTime(hora);
        if(HIDE_PAST&&new Date(year,month-1,day)<today) return;
        var d=new Date(year,month-1,day,Math.floor(mins/60),mins%60);
        out.push({title:title,day:day,month:month,year:year,hora:hora,ciudad:ciudad,lugar:lugar,ts:d.getTime()});
      });
      out.sort(function(a,b){return a.ts-b.ts;});
      events=out;
      render();
    })
    .catch(function(){
      listEl.innerHTML='<p class="cye-state">No pudimos cargar los eventos. Intenta nuevamente más tarde.</p>';
    });
  }

  function initAll(){ document.querySelectorAll('.cye-wrap').forEach(init); }

  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',initAll);
  else initAll();

  // Funciona también cuando Elementor inserta o vuelve a renderizar el shortcode
  new MutationObserver(function(){ initAll(); }).observe(document.documentElement,{childList:true,subtree:true});
})();
JS;
}
