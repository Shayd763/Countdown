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
		window.matchMedia('(min-width: 1080px)').addEventListener('change', function () { setOpen(false); });
	}

	// Header shadow once scrolled.
	var header = document.querySelector('[data-nk-header]');
	if (header) {
		var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
		window.addEventListener('scroll', onScroll, { passive: true });
		onScroll();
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

	// Hero countdown: ticks down slowly while the hero is visible (respects reduced motion).
	var cd = document.querySelector('[data-nk-countdown]');
	if (cd && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
		var n = 500;
		var timer = setInterval(function () {
			n = n <= 50 ? 500 : n - 10;
			cd.textContent = n;
		}, 900);
		document.addEventListener('visibilitychange', function () {
			if (document.hidden) { clearInterval(timer); }
		});
	}
})();
