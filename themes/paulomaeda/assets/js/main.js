/* Tema Paulo Maeda — interações (sem dependências) */
(function () {
	'use strict';

	var root = document.documentElement;
	var body = document.body;

	/* Menu mobile */
	var toggle = document.querySelector('.nav-toggle');
	var nav = document.getElementById('site-nav');

	function setNav(open) {
		body.classList.toggle('nav-open', open);
		if (toggle) {
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			toggle.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
		}
	}

	if (toggle && nav) {
		toggle.addEventListener('click', function () {
			setNav(!body.classList.contains('nav-open'));
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && body.classList.contains('nav-open')) {
				setNav(false);
				toggle.focus();
			}
		});
		nav.addEventListener('click', function (e) {
			if (e.target.closest('a')) { setNav(false); }
		});
		window.matchMedia('(min-width: 960px)').addEventListener('change', function (mq) {
			if (mq.matches) { setNav(false); }
		});
	}

	/* Tema claro/escuro */
	var themeBtn = document.querySelector('.theme-toggle');
	if (themeBtn) {
		themeBtn.addEventListener('click', function () {
			var current = root.getAttribute('data-theme');
			if (!current) {
				current = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
			}
			var next = current === 'dark' ? 'light' : 'dark';
			root.setAttribute('data-theme', next);
			try { localStorage.setItem('pm-theme', next); } catch (e) {}
		});
	}

	/* Barra de progresso de leitura */
	var bar = document.querySelector('.reading-progress span');
	var article = document.querySelector('.entry__content');
	if (bar && article) {
		var ticking = false;
		var update = function () {
			var rect = article.getBoundingClientRect();
			var total = rect.height - window.innerHeight;
			var progress = total > 0 ? Math.min(Math.max(-rect.top / total, 0), 1) : 1;
			bar.style.transform = 'scaleX(' + progress + ')';
			ticking = false;
		};
		window.addEventListener('scroll', function () {
			if (!ticking) { window.requestAnimationFrame(update); ticking = true; }
		}, { passive: true });
		update();
	}

	/* Copiar link do post */
	var copyBtn = document.querySelector('.copy-link');
	if (copyBtn) {
		copyBtn.addEventListener('click', function () {
			var url = copyBtn.getAttribute('data-url');
			var done = document.querySelector('.copy-link__done');
			var ok = function () { if (done) { done.textContent = 'Link copiado!'; setTimeout(function () { done.textContent = ''; }, 2500); } };
			if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
				navigator.share({ title: document.title, url: url }).catch(function () {});
			} else if (navigator.clipboard) {
				navigator.clipboard.writeText(url).then(ok);
			}
		});
	}
})();
