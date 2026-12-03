/* NK Coding — instant directory filtering. No dependencies. */
(function () {
	'use strict';

	var KEYS = ['category', 'symptom', 'marque', 'system', 'audience'];

	function norm(s) {
		return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9 ]+/g, ' ').trim();
	}

	// Common ways people type the same fault.
	var SYNONYMS = {
		'ad blue': 'adblue', 'scr': 'adblue', 'def': 'adblue', 'nox': 'adblue', 'urea': 'adblue',
		'particulate': 'dpf', 'regen': 'dpf', 'fap': 'dpf',
		'handbrake': 'brake', 'parking brake': 'brake', 'epb': 'brake',
		'apple': 'carplay', 'android': 'android', 'mirror link': 'carplay', 'split screen': 'full screen', 'widescreen': 'full screen', 'fullscreen': 'full screen', 'boxed': 'full screen',
		'amg menu': 'performance', 'race menu': 'performance', 'lap timer': 'performance', 'g meter': 'performance', 'boost gauge': 'performance', 'oil temp': 'performance',
		'start stop': 'start/stop', 'auto start': 'start/stop', 'vim': 'video in motion', 'dvd': 'video in motion',
		'jdm': 'import', 'japanese': 'import', 'grey import': 'import', 'us spec': 'import', 'mph': 'import', 'fm band': 'import',
		'osh': 'service history', 'dsb': 'service history', 'dsr': 'service history',
		'comand': 'ntg', 'mbux': 'ntg6', 'discover pro': 'mib', 'idrive': 'nbt', 'sync3': 'sync 3', 'pivi': 'pivi pro',
		'ecall': 'sos', 'emergency call': 'sos',
		'service book': 'service history', 'dsh': 'service history', 'stamp': 'service history',
		'airmatic': 'air suspension', 'abc': 'air suspension'
	};

	// Synonym phrases for a query (each matched as a whole phrase, not word by word).
	function synonyms(q) {
		q = norm(q);
		var out = [];
		Object.keys(SYNONYMS).forEach(function (k) {
			if ((' ' + q + ' ').indexOf(' ' + k + ' ') !== -1) { out.push(norm(SYNONYMS[k])); } // whole words only: "scr" must not match "screen"
		});
		return out;
	}

	function init(root) {
		var form = root.querySelector('[data-nk-filters]');
		if (!form) { return; }
		var cards = Array.prototype.slice.call(root.querySelectorAll('.nk-card'));
		var qInput = form.querySelector('[data-nk-q]');
		var status = form.querySelector('[data-nk-status]');
		var empty = root.querySelector('[data-nk-empty]');
		var total = cards.length;

		function state() {
			var s = { q: qInput ? qInput.value : '' };
			KEYS.forEach(function (k) {
				var el = form.querySelector('[data-nk-filter="' + k + '"]:checked') || form.querySelector('select[data-nk-filter="' + k + '"]');
				s[k] = el ? el.value : '';
			});
			return s;
		}

		function apply(push) {
			var s = state();
			var words = norm(s.q).split(/\s+/).filter(Boolean);
			var extra = synonyms(s.q);
			var shown = 0;
			cards.forEach(function (card) {
				var ok = KEYS.every(function (k) {
					return !s[k] || (' ' + card.getAttribute('data-' + k) + ' ').indexOf(' ' + s[k] + ' ') !== -1;
				});
				if (ok && words.length) {
					var hay = card._nkHay || (card._nkHay = norm(card.getAttribute('data-search')).replace(/\s+/g, ' '));
					// Every typed word matches, or one of the synonym phrases does.
					ok = words.every(function (w) { return hay.indexOf(w) !== -1; }) ||
						extra.some(function (p) { return hay.indexOf(p) !== -1; });
				}
				card.hidden = !ok;
				if (ok) { shown++; }
			});
			if (status) {
				status.textContent = shown === total ? total + ' fixes & services' : 'Showing ' + shown + ' of ' + total;
			}
			if (empty) { empty.hidden = shown !== 0; }

			if (push !== false && window.history && history.replaceState) {
				var params = new URLSearchParams(window.location.search);
				['q'].concat(KEYS).forEach(function (k) {
					if (s[k]) { params.set(k, s[k]); } else { params.delete(k); }
				});
				var qs = params.toString();
				history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
			}
		}

		var t;
		form.addEventListener('input', function (e) {
			if (e.target === qInput) {
				clearTimeout(t);
				t = setTimeout(apply, 120);
			} else {
				apply();
			}
		});
		form.addEventListener('change', function () { apply(); });
		form.addEventListener('submit', function (e) { e.preventDefault(); apply(); });

		var clear = root.querySelector('[data-nk-clear]');
		if (clear) {
			clear.addEventListener('click', function () {
				form.reset();
				if (qInput) { qInput.value = ''; }
				KEYS.forEach(function (k) {
					var all = form.querySelector('[data-nk-filter="' + k + '"][value=""]');
					if (all) { all.checked = true; }
					var sel = form.querySelector('select[data-nk-filter="' + k + '"]');
					if (sel) { sel.value = ''; }
				});
				apply();
				if (qInput) { qInput.focus(); }
			});
		}

		// Filters from the URL (?q=…&marque=…). WordPress pre-selects them server-side; a static host can't.
		if (window.URLSearchParams) {
			var params = new URLSearchParams(window.location.search);
			if (qInput && params.get('q') && !qInput.value) { qInput.value = params.get('q'); }
			KEYS.forEach(function (k) {
				var v = params.get(k);
				if (!v) { return; }
				Array.prototype.forEach.call(form.querySelectorAll('input[data-nk-filter="' + k + '"]'), function (r) {
					if (r.value === v) { r.checked = true; }
				});
				var sel = form.querySelector('select[data-nk-filter="' + k + '"]');
				if (sel && Array.prototype.some.call(sel.options, function (o) { return o.value === v; })) { sel.value = v; }
			});
		}

		apply(false);
	}

	function boot() {
		Array.prototype.forEach.call(document.querySelectorAll('[data-nk-directory]'), init);
	}
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', boot);
	} else {
		boot();
	}
})();
