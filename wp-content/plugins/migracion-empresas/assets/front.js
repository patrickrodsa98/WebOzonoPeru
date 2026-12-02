/* Migración de Empresas - carrusel responsive */
(function () {
	'use strict';

	// Muestra u oculta las flechas según el desplazamiento
	function estado(c) {
		if (!c) { return; }
		var pista = c.querySelector('.mge__pista');
		var prev = c.querySelector('.mge__btn--prev');
		var next = c.querySelector('.mge__btn--next');
		if (!pista) { return; }
		var max = pista.scrollWidth - pista.clientWidth;
		var sinMovimiento = max <= 2;
		if (prev) { prev.hidden = sinMovimiento; prev.disabled = pista.scrollLeft <= 2; }
		if (next) { next.hidden = sinMovimiento; next.disabled = pista.scrollLeft >= max - 2; }
	}

	function iniciar() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-mge]'), estado);
	}

	// Abre una tarjeta y cierra las demás del mismo carrusel
	function activar(card) {
		var c = card.closest('[data-mge]');
		if (!c || card.classList.contains('is-active')) { return; }
		Array.prototype.forEach.call(c.querySelectorAll('.mge-card.is-active'), function (x) {
			x.classList.remove('is-active');
		});
		card.classList.add('is-active');
	}

	function tarjeta(el) {
		return el && el.closest ? el.closest('.mge-card') : null;
	}

	// Flechas
	document.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('.mge__btn') : null;
		if (b) {
			var c = b.closest('[data-mge]');
			var pista = c && c.querySelector('.mge__pista');
			if (!pista) { return; }
			// De una tarjeta en una: ancho de la tarjeta + espacio
			var t1 = pista.querySelector('.mge-card');
			var gap = parseFloat(window.getComputedStyle(pista).columnGap) || 0;
			var paso = t1 ? t1.getBoundingClientRect().width + gap : Math.max(pista.clientWidth * 0.85, 220);
			pista.scrollBy({ left: b.classList.contains('mge__btn--prev') ? -paso : paso, behavior: 'smooth' });
			return;
		}
		// Toque en una tarjeta (tablet y celular)
		var card = tarjeta(e.target);
		if (card) { activar(card); }
	});

	// Mouse: la tarjeta se abre al pasar por encima
	document.addEventListener('mouseover', function (e) {
		if (!window.matchMedia || !window.matchMedia('(hover: hover)').matches) { return; }
		var card = tarjeta(e.target);
		if (card) { activar(card); }
	});

	// Mouse: al sacar el cursor, la tarjeta vuelve a su forma original (solo imagen y franja)
	document.addEventListener('mouseout', function (e) {
		if (!window.matchMedia || !window.matchMedia('(hover: hover)').matches) { return; }
		var card = tarjeta(e.target);
		if (!card) { return; }
		var hacia = e.relatedTarget;
		if (hacia && card.contains(hacia)) { return; }
		card.classList.remove('is-active');
		if (card.contains(document.activeElement) && document.activeElement.blur) { document.activeElement.blur(); }
	});

	// Teclado: al enfocar la tarjeta o su botón
	document.addEventListener('focusin', function (e) {
		var card = tarjeta(e.target);
		if (card) { activar(card); }
	});

	// El evento scroll no sube por el DOM: se captura
	document.addEventListener('scroll', function (e) {
		var t = e.target;
		if (t && t.classList && t.classList.contains('mge__pista')) {
			estado(t.closest('[data-mge]'));
		}
	}, true);

	var tmr;
	window.addEventListener('resize', function () {
		clearTimeout(tmr);
		tmr = setTimeout(iniciar, 120);
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', iniciar);
	} else {
		iniciar();
	}
	window.addEventListener('load', iniciar);

	// Editor de Elementor
	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/mge_empresas.default', function () {
				setTimeout(iniciar, 60);
			});
		}
	});
})();
