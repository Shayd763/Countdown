/* NK Coding theme — small progressive enhancements. No dependencies. */
(function () {
	'use strict';

	// Mobile menu.
	var toggle = document.querySelector('[data-nk-menu-toggle]');
	var nav = document.querySelector('[data-nk-nav]');
	if (toggle && nav) {
		var setOpen = function (open) {
			toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
			nav.classList.toggle('is-open', open);
			document.body.classList.toggle('nk-nav-open', open);
		};
		toggle.addEventListener('click', function () {
			setOpen(toggle.getAttribute('aria-expanded') !== 'true');
		});
		document.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && nav.classList.contains('is-open')) { setOpen(false); toggle.focus(); }
		});
		nav.addEventListener('click', function (e) {
			if (e.target.closest('a')) { setOpen(false); }
		});
		window.matchMedia('(min-width: 1100px)').addEventListener('change', function () { setOpen(false); });
	}

	var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	// Header state, scroll progress bar and sticky mobile action bar.
	var header = document.querySelector('[data-nk-header]');
	var progress = document.querySelector('[data-nk-progress]');
	var bar = document.querySelector('.nk-bar');
	var ticking = false;
	var update = function () {
		ticking = false;
		var y = window.scrollY || 0;
		if (header) {
			header.classList.toggle('is-scrolled', y > 8);
			document.documentElement.style.setProperty('--nav-top', Math.max(0, header.getBoundingClientRect().bottom) + 'px');
		}
		if (progress) {
			var max = document.documentElement.scrollHeight - window.innerHeight;
			progress.style.transform = 'scaleX(' + (max > 0 ? Math.min(1, y / max) : 0) + ')';
		}
		if (bar) { bar.classList.toggle('is-visible', y > 320); }
	};
	var onScroll = function () { if (!ticking) { ticking = true; window.requestAnimationFrame(update); } };
	window.addEventListener('scroll', onScroll, { passive: true });
	window.addEventListener('resize', onScroll);
	update();

	// Reveal sections as they enter the viewport, staggering their list items.
	var reveals = document.querySelectorAll('[data-reveal]');
	Array.prototype.forEach.call(reveals, function (sec) {
		var items = sec.querySelectorAll('.nk-index li, .nk-unlocks li, .nk-steps li, .nk-marques li, .nk-cat, .nk-area-card, .nk-card');
		Array.prototype.forEach.call(items, function (el, i) { el.style.setProperty('--i', Math.min(i, 12)); });
	});
	if (reduce || !('IntersectionObserver' in window)) {
		Array.prototype.forEach.call(reveals, function (el) { el.classList.add('is-in'); });
	} else {
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (en) {
				if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
			});
		}, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
		Array.prototype.forEach.call(reveals, function (el) { io.observe(el); });
	}

	// Focus the booking card when jumping to #book (screen readers & keyboard users land in the form).
	document.addEventListener('click', function (e) {
		var a = e.target.closest('a[href="#book"]');
		if (!a) { return; }
		var book = document.getElementById('book');
		if (book) { setTimeout(function () { book.focus({ preventScroll: true }); }, 350); }
	});

	// Registration / VIN / postcode: uppercase as you type.
	document.addEventListener('input', function (e) {
		var el = e.target;
		if (el.matches && el.matches('#nk_reg, #nk_vin, #nk_postcode, #nkf-reg, #nkf-vin, #nkf-postcode')) {
			var pos = el.selectionStart;
			el.value = el.value.toUpperCase();
			try { el.setSelectionRange(pos, pos); } catch (err) { /* date/number inputs */ }
		}
	});

	// Postcode coverage hint (soft — never blocks booking).
	var pc = document.querySelector('[data-nk-coverage]');
	if (pc) {
		var prefixes = pc.getAttribute('data-nk-coverage').split(',').map(function (s) { return s.trim().toUpperCase(); }).filter(Boolean);
		var note = document.getElementById('nk_postcode_note');
		var check = function () {
			var v = pc.value.toUpperCase().replace(/\s+/g, '');
			if (!note) { return; }
			if (v.length < 2) { note.textContent = ''; note.className = 'nk-field__note'; return; }
			var area = (v.match(/^[A-Z]{1,2}/) || [''])[0];
			var ok = prefixes.indexOf(area) !== -1;
			note.textContent = ok ? '✓ In our coverage area' : 'Outside our usual area. Book anyway and we\'ll confirm travel before you\'re charged anything extra.';
			note.className = 'nk-field__note ' + (ok ? 'is-ok' : 'is-warn');
		};
		pc.addEventListener('input', check);
		check();
	}
})();
