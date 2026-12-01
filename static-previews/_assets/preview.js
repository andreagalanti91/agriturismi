/* Fattoria Nerbona: comportamenti del tema, senza librerie. */
(function () {
	'use strict';

	var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	var $ = function (sel, root) { return (root || document).querySelector(sel); };
	var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };
	var pad = function (n) { return (n < 10 ? '0' : '') + n; };

	/* --- Header: sfondo dopo lo scorrimento, menu mobile ------------------ */
	var header = $('[data-header]');
	var burger = $('[data-burger]');
	/* Si nasconde scendendo e ricompare salendo, ma solo dopo un tratto deciso
	   (soglie e somma degli spostamenti): niente sfarfallio con i trackpad o lo
	   scorrimento lento. Resta visibile in cima, con il menu aperto o col focus dentro. */
	var lastY = window.scrollY, travel = 0, ticking = false, hidden = false;
	function setHidden(v) {
		if (v === hidden || !header) return;
		hidden = v;
		header.classList.toggle('is-hidden', v);
	}
	function updateHeader() {
		ticking = false;
		if (!header) return;
		var y = Math.max(0, window.scrollY);
		var dy = y - lastY;
		lastY = y;
		header.classList.toggle('is-scrolled', y > 24);
		/* Solo il focus da tastiera lo tiene aperto (dopo un clic il link resta "focused"). */
		var kbFocus = false;
		try { kbFocus = !!header.querySelector(':focus-visible'); } catch (err) { kbFocus = false; }
		if (header.classList.contains('menu-open') || kbFocus) {
			setHidden(false); travel = 0; return;
		}
		if (y < 160) { setHidden(false); travel = 0; return; }
		/* Cambio di direzione: si ricomincia a contare. */
		if ((dy > 0 && travel < 0) || (dy < 0 && travel > 0)) travel = 0;
		travel += dy;
		if (travel > 90) setHidden(true);
		else if (travel < -60) setHidden(false);
	}
	window.addEventListener('scroll', function () {
		if (!ticking) { ticking = true; requestAnimationFrame(updateHeader); }
	}, { passive: true });
	updateHeader();

	function closeMenu() {
		if (!header) return;
		header.classList.remove('menu-open');
		document.body.classList.remove('nb-lock');
		if (burger) burger.setAttribute('aria-expanded', 'false');
	}
	if (burger && header) {
		burger.addEventListener('click', function () {
			var open = !header.classList.contains('menu-open');
			header.classList.toggle('menu-open', open);
			document.body.classList.toggle('nb-lock', open);
			burger.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
		$$('.nb-nav a').forEach(function (a) {
			a.addEventListener('click', function (e) {
				/* "Nerbona" e "Casina" aprono solo il sottomenu (a fisarmonica su telefono). */
				if (a.getAttribute('href') === '#') {
					e.preventDefault();
					var li = a.parentNode;
					var open = !li.classList.contains('is-open');
					$$('.nb-nav__list > .is-open').forEach(function (o) { if (o !== li) { o.classList.remove('is-open'); o.firstElementChild.setAttribute('aria-expanded', 'false'); } });
					li.classList.toggle('is-open', open);
					a.setAttribute('aria-expanded', open ? 'true' : 'false');
					return;
				}
				closeMenu();
			});
		});
		$$('.nb-nav__list .menu-item-has-children > a').forEach(function (a) { a.setAttribute('aria-expanded', 'false'); });
		document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
	}

	/* --- Hero: video muto, versione verticale su telefono ----------------- */
	$$('.nb-hero__video').forEach(function (video) {
		var pause = video.closest('.nb-hero').querySelector('.nb-hero__pause');
		var mobile = window.matchMedia('(max-width: 700px) and (orientation: portrait)').matches;
		var src = mobile ? video.dataset.srcMobile : video.dataset.srcDesktop;
		if (!src) return;
		video.muted = true;
		video.defaultMuted = true;
		video.setAttribute('muted', '');
		video.addEventListener('playing', function () { video.classList.add('is-playing'); });

		function setPaused(paused) {
			if (!pause) return;
			pause.classList.toggle('is-paused', paused);
			pause.setAttribute('aria-label', paused ? pause.dataset.labelPlay : pause.dataset.labelPause);
		}
		function start() {
			if (!video.src) video.src = src;
			var p = video.play();
			if (p && p.catch) p.catch(function () { setPaused(true); /* autoplay bloccato: resta la copertina */ });
		}

		/* Parte sempre da solo (è muto, quindi i browser lo consentono); il pulsante lo ferma. */
		start();

		if (pause) {
			pause.addEventListener('click', function () {
				var paused = !video.paused;
				if (paused) { video.pause(); } else { start(); }
				setPaused(paused);
			});
		}
		/* Fuori schermo il video si ferma: meno batteria e meno dati. */
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				entries.forEach(function (en) {
					if (pause && pause.classList.contains('is-paused')) return;
					if (en.isIntersecting) { video.play().catch(function () {}); } else { video.pause(); }
				});
			}).observe(video);
		}
	});

	/* --- Schede (alloggi) ------------------------------------------------- */
	$$('[data-tabs]').forEach(function (root) {
		var tabs = $$('[role="tab"]', root);
		function select(tab, focus) {
			tabs.forEach(function (t) {
				var on = t === tab;
				t.setAttribute('aria-selected', on ? 'true' : 'false');
				t.tabIndex = on ? 0 : -1;
				var panel = document.getElementById(t.getAttribute('aria-controls'));
				if (panel) panel.hidden = !on;
			});
			if (focus) tab.focus();
		}
		tabs.forEach(function (tab, i) {
			tab.addEventListener('click', function () { select(tab); });
			tab.addEventListener('keydown', function (e) {
				var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
				if (d) { e.preventDefault(); select(tabs[(i + d + tabs.length) % tabs.length], true); }
			});
		});
	});

	/* --- Carosello (servizi) ---------------------------------------------- */
	$$('[data-carousel]').forEach(function (root) {
		var track = $('.nb-carousel__track', root);
		var slides = $$('.nb-slide', root);
		var prev = $('[data-prev]', root);
		var next = $('[data-next]', root);
		var current = $('[data-current]', root);
		var bar = $('[data-progress]', root);
		var index = 0;

		function setActive(i) {
			index = i;
			slides.forEach(function (s, k) { s.classList.toggle('is-active', k === i); });
			if (current) current.textContent = pad(i + 1);
			if (bar) bar.style.width = ((i + 1) / slides.length * 100) + '%';
			if (prev) prev.disabled = i === 0;
			if (next) next.disabled = i === slides.length - 1;
		}
		function go(i) {
			i = Math.max(0, Math.min(slides.length - 1, i));
			var s = slides[i];
			track.scrollTo({ left: s.offsetLeft - (track.clientWidth - s.clientWidth) / 2, behavior: reduced ? 'auto' : 'smooth' });
			setActive(i);
		}
		if (prev) prev.addEventListener('click', function () { go(index - 1); });
		if (next) next.addEventListener('click', function () { go(index + 1); });
		track.addEventListener('keydown', function (e) {
			if (e.key === 'ArrowRight') { e.preventDefault(); go(index + 1); }
			if (e.key === 'ArrowLeft') { e.preventDefault(); go(index - 1); }
		});
		slides.forEach(function (s, k) {
			s.addEventListener('click', function () { if (k !== index) go(k); });
		});

		var raf;
		track.addEventListener('scroll', function () {
			cancelAnimationFrame(raf);
			raf = requestAnimationFrame(function () {
				var mid = track.scrollLeft + track.clientWidth / 2;
				var best = 0, dist = Infinity;
				slides.forEach(function (s, k) {
					var d = Math.abs(s.offsetLeft + s.clientWidth / 2 - mid);
					if (d < dist) { dist = d; best = k; }
				});
				if (best !== index) setActive(best);
			});
		}, { passive: true });

		setActive(0);
		root.classList.add('is-ready');
	});

	/* --- Dintorni: elenco, mappa e schede sincronizzati ------------------- */
	$$('[data-around]').forEach(function (root) {
		var buttons = $$('[data-go]', root);
		var stops = $$('[data-stop]', root);
		var places = $$('[data-place]', root);
		var photos = $$('[data-photo]', root);

		function show(i, focus) {
			buttons.forEach(function (b) {
				var on = +b.dataset.go === i;
				b.setAttribute('aria-selected', on ? 'true' : 'false');
				b.tabIndex = on ? 0 : -1;
				if (on && focus) b.focus();
				if (on && b.scrollIntoView && window.innerWidth < 760) {
					var list = b.closest('ol');
					if (list) list.scrollTo({ left: b.parentNode.offsetLeft - 18, behavior: reduced ? 'auto' : 'smooth' });
				}
			});
			stops.forEach(function (s) { s.hidden = +s.dataset.stop !== i; });
			places.forEach(function (p) { p.classList.toggle('is-active', +p.dataset.place === i); });
			photos.forEach(function (p) { p.classList.toggle('is-active', +p.dataset.photo === i); });
		}
		buttons.forEach(function (b, k) {
			b.addEventListener('click', function () { show(+b.dataset.go); });
			b.addEventListener('keydown', function (e) {
				var d = (e.key === 'ArrowDown' || e.key === 'ArrowRight') ? 1 : (e.key === 'ArrowUp' || e.key === 'ArrowLeft') ? -1 : 0;
				if (d) { e.preventDefault(); show(+buttons[(k + d + buttons.length) % buttons.length].dataset.go, true); }
			});
		});
		places.forEach(function (p) {
			p.addEventListener('click', function () { show(+p.dataset.place); });
		});
		show(0);
	});

	/* --- Prenotazione Beddy ----------------------------------------------- */
	/* Stesso collegamento della barra ufficiale Beddy (beddybar-wc.js):
	   https://<struttura>.beddy.io/?search=<JSON in base64>&lang=xx. Vedi inc/booking.php. */
	function iso(d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); }
	function beddyUrl(base, code, lang, from, to, adults, children) {
		var url = base.split('#')[0].split('?')[0];
		if (!from || !to || !code) return url + '?lang=' + lang;
		var kids = [];
		for (var i = 0; i < children; i++) kids.push(8);
		var data = {
			date_from: from, date_to: to,
			rooms: [{ adults: adults, children: kids }],
			lang: lang, currency: 'EUR', booking_widget_code: code,
			coupon_code: '', unlock_key: [], searchOrigin: 'mask'
		};
		return url + '?search=' + encodeURIComponent(btoa(JSON.stringify(data))) + '&lang=' + lang;
	}
	$$('[data-booking]').forEach(function (form) {
		var fin = $('[data-in]', form), fout = $('[data-out]', form);
		fin.addEventListener('change', function () {
			if (!fin.value) return;
			var d = new Date(fin.value + 'T12:00:00');
			d.setDate(d.getDate() + 2); /* soggiorno minimo: due notti */
			fout.min = fin.value;
			if (!fout.value || fout.value <= fin.value) fout.value = iso(d);
		});
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var from = fin.value, to = fout.value;
			if ((from && !to) || (to && !from) || (from && to && to <= from)) {
				form.classList.add('is-invalid');
				(from ? fout : fin).focus();
				return;
			}
			form.classList.remove('is-invalid');
			var url = beddyUrl(form.dataset.base, form.dataset.code, form.dataset.lang, from, to,
				+$('[data-adults]', form).value, +$('[data-children]', form).value);
			window.open(url, '_blank', 'noopener');
		});
	});

	/* --- Galleria degli appartamenti -------------------------------------- */
	$$('[data-unit-gallery]').forEach(function (root) {
		var track = $('.nb-unit__slides', root), count = $('[data-count]', root);
		var total = track.children.length;
		function current() { return Math.round(track.scrollLeft / track.clientWidth); }
		function go(i) {
			i = (i + total) % total;
			track.scrollTo({ left: i * track.clientWidth, behavior: reduced ? 'auto' : 'smooth' });
		}
		var p = $('[data-prev]', root), n = $('[data-next]', root);
		if (p) p.addEventListener('click', function () { go(current() - 1); });
		if (n) n.addEventListener('click', function () { go(current() + 1); });
		if (count) track.addEventListener('scroll', function () { count.textContent = (current() + 1) + ' / ' + total; }, { passive: true });
	});

	/* --- Ingrandimento foto (gallerie e appartamenti) --------------------- */
	$$('[data-lightbox]').forEach(function (group) {
		var links = $$('[data-lightbox-item]', group);
		links.forEach(function (link, index) {
			link.addEventListener('click', function (e) {
				e.preventDefault();
				var i = index;
				var box = document.createElement('div');
				box.className = 'nb-lightbox';
				box.setAttribute('role', 'dialog');
				box.setAttribute('aria-modal', 'true');
				box.innerHTML = '<img alt=""><button type="button" data-lb-close aria-label="Chiudi">✕</button>' +
					(links.length > 1 ? '<button type="button" data-lb-prev aria-label="Precedente">←</button><button type="button" data-lb-next aria-label="Successiva">→</button>' : '') + '<p></p>';
				var img = $('img', box), label = $('p', box);
				function show(k) {
					i = (k + links.length) % links.length;
					var thumb = $('img', links[i]);
					img.src = links[i].href;
					img.alt = thumb ? thumb.alt : '';
					label.textContent = links.length > 1 ? (i + 1) + ' / ' + links.length : '';
				}
				function close() { box.remove(); document.removeEventListener('keydown', key); link.focus(); }
				function key(ev) {
					if (ev.key === 'Escape') close();
					if (ev.key === 'ArrowRight') show(i + 1);
					if (ev.key === 'ArrowLeft') show(i - 1);
				}
				box.addEventListener('click', function (ev) {
					if (ev.target === box || ev.target.hasAttribute('data-lb-close')) close();
					if (ev.target.hasAttribute('data-lb-prev')) show(i - 1);
					if (ev.target.hasAttribute('data-lb-next')) show(i + 1);
				});
				document.addEventListener('keydown', key);
				document.body.appendChild(box);
				show(i);
				requestAnimationFrame(function () { box.classList.add('is-open'); });
				$('[data-lb-close]', box).focus();
			});
		});
	});

	/* --- Pulsante contatti ------------------------------------------------ */
	var dock = $('[data-dock]');
	if (dock) {
		var toggle = $('[data-dock-toggle]', dock);
		var panel = $('#nb-dock-panel');
		toggle.addEventListener('click', function () {
			var open = panel.hidden;
			panel.hidden = !open;
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
		});
		document.addEventListener('click', function (e) {
			if (!panel.hidden && !dock.contains(e.target)) { panel.hidden = true; toggle.setAttribute('aria-expanded', 'false'); }
		});
		/* Nascosto sopra la hero e quando la sezione contatti è visibile. */
		var hero = $('.nb-hero');
		var contact = $('.nb-contact');
		var hide = { hero: !!hero, contact: false };
		var apply = function () { dock.classList.toggle('is-hidden', hide.hero || hide.contact); };
		if ('IntersectionObserver' in window) {
			if (hero) new IntersectionObserver(function (e) { hide.hero = e[0].intersectionRatio > 0.6; apply(); }, { threshold: [0, 0.6, 1] }).observe(hero);
			if (contact) new IntersectionObserver(function (e) { hide.contact = e[0].isIntersecting; apply(); }).observe(contact);
		}
		apply();
	}

	/* --- Barra d'azione su telefono --------------------------------------- */
	/* Compare dopo l'apertura; si toglie quando sullo schermo c'è già una barra di prenotazione o il menu è aperto. */
	var mbar = $('[data-mbar]');
	if (mbar && 'IntersectionObserver' in window) {
		var visibleBars = 0, pastTop = false;
		var applyBar = function () {
			var menuOpen = header && header.classList.contains('menu-open');
			mbar.classList.toggle('is-visible', pastTop && visibleBars === 0 && !menuOpen);
		};
		var barIo = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) { visibleBars += en.isIntersecting ? 1 : -1; });
			visibleBars = Math.max(0, visibleBars);
			applyBar();
		});
		$$('[data-booking]').forEach(function (f) { barIo.observe(f); });
		window.addEventListener('scroll', function () {
			var p = window.scrollY > window.innerHeight * 0.5;
			if (p !== pastTop) { pastTop = p; applyBar(); }
		}, { passive: true });
		if (burger) burger.addEventListener('click', function () { setTimeout(applyBar, 0); });
	} else if (mbar) {
		mbar.classList.add('is-visible');
	}

	/* --- Comparsa delle sezioni ------------------------------------------- */
	var reveals = $$('.nb-reveal');
	if (!reduced && 'IntersectionObserver' in window) {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
			});
		}, { rootMargin: '0px 0px -8% 0px' });
		reveals.forEach(function (el) { io.observe(el); });
	} else {
		reveals.forEach(function (el) { el.classList.add('is-in'); });
	}
})();
