/* Recursos (carrusel) */
(function () {
	'use strict';

	function estado(c) {
		if (!c) { return; }
		var pista = c.querySelector('.rcs__pista');
		var prev = c.querySelector('.rcs__btn--prev');
		var next = c.querySelector('.rcs__btn--next');
		if (!pista) { return; }
		var max = pista.scrollWidth - pista.clientWidth;
		var sin = max <= 2;
		if (prev) { prev.hidden = sin; prev.disabled = pista.scrollLeft <= 2; }
		if (next) { next.hidden = sin; next.disabled = pista.scrollLeft >= max - 2; }
	}

	function iniciar() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-rcs]'), estado);
	}

	// Flechas: avanzan de una tarjeta en una
	document.addEventListener('click', function (e) {
		var b = e.target.closest ? e.target.closest('.rcs__btn') : null;
		if (!b) { return; }
		var c = b.closest('[data-rcs]');
		var pista = c && c.querySelector('.rcs__pista');
		if (!pista) { return; }
		var t1 = pista.querySelector('.rcs-card');
		var gap = parseFloat(window.getComputedStyle(pista).columnGap) || 0;
		var paso = t1 ? t1.getBoundingClientRect().width + gap : Math.max(pista.clientWidth * 0.85, 220);
		pista.scrollBy({ left: b.classList.contains('rcs__btn--prev') ? -paso : paso, behavior: 'smooth' });
	});

	document.addEventListener('scroll', function (e) {
		var t = e.target;
		if (t && t.classList && t.classList.contains('rcs__pista')) {
			estado(t.closest('[data-rcs]'));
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

	window.addEventListener('elementor/frontend/init', function () {
		if (window.elementorFrontend && window.elementorFrontend.hooks) {
			window.elementorFrontend.hooks.addAction('frontend/element_ready/rcs_recursos.default', function () {
				setTimeout(iniciar, 60);
			});
		}
	});
})();
