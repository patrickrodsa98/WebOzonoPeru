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

	// Ventana emergente con la imagen («Ver»)
	var pop, popImg, popTit, popCerrar, ultimo;

	function crearPop() {
		if (pop) { return; }
		pop = document.createElement('div');
		pop.className = 'rcs-pop';
		pop.hidden = true;
		pop.setAttribute('role', 'dialog');
		pop.setAttribute('aria-modal', 'true');
		pop.setAttribute('aria-label', 'Infografía');
		pop.innerHTML = '<figure class="rcs-pop__caja">' +
			'<button type="button" class="rcs-pop__cerrar" aria-label="Cerrar"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>' +
			'<img class="rcs-pop__img" alt="">' +
			'<figcaption class="rcs-pop__titulo"></figcaption></figure>';
		document.body.appendChild(pop);
		popImg = pop.querySelector('.rcs-pop__img');
		popTit = pop.querySelector('.rcs-pop__titulo');
		popCerrar = pop.querySelector('.rcs-pop__cerrar');
		popCerrar.addEventListener('click', cerrarPop);
		pop.addEventListener('click', function (e) {
			if (e.target === pop || e.target.closest('.rcs-pop__cerrar')) { return cerrarPop(); }
			if (!e.target.closest('.rcs-pop__img') && !e.target.closest('.rcs-pop__titulo')) { cerrarPop(); }
		});
	}

	function abrirPop(src, titulo, origen) {
		crearPop();
		ultimo = origen;
		popImg.src = src;
		popImg.alt = titulo || '';
		popTit.textContent = titulo || '';
		pop.hidden = false;
		document.body.classList.add('rcs-pop-abierto');
		popCerrar.focus();
	}

	function cerrarPop() {
		if (!pop || pop.hidden) { return; }
		pop.hidden = true;
		popImg.removeAttribute('src');
		document.body.classList.remove('rcs-pop-abierto');
		if (ultimo && ultimo.focus) { ultimo.focus(); }
	}

	document.addEventListener('click', function (e) {
		var a = e.target.closest ? e.target.closest('a[data-rcs-ver]') : null;
		if (!a) { return; }
		e.preventDefault();
		abrirPop(a.getAttribute('data-rcs-ver'), a.getAttribute('data-rcs-titulo'), a);
	});

	document.addEventListener('keydown', function (e) {
		if (!pop || pop.hidden) { return; }
		if (e.key === 'Escape') { cerrarPop(); }
		if (e.key === 'Tab') { e.preventDefault(); popCerrar.focus(); }
	});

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
