/* NK Coding — instant directory filtering. No dependencies. */
(function () {
	'use strict';

	var KEYS = ['category', 'symptom', 'marque', 'audience'];

	function norm(s) {
		return (s || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9 ]+/g, ' ').trim();
	}

	// Common ways people type the same fault.
	var SYNONYMS = {
		'ad blue': 'adblue', 'scr': 'adblue', 'def': 'adblue', 'nox': 'adblue', 'urea': 'adblue',
		'particulate': 'dpf', 'regen': 'dpf', 'fap': 'dpf',
		'handbrake': 'brake', 'parking brake': 'brake', 'epb': 'brake',
		'apple': 'carplay', 'android': 'android', 'mirror link': 'carplay',
		'ecall': 'sos', 'emergency call': 'sos',
		'service book': 'service history', 'dsh': 'service history', 'stamp': 'service history',
		'airmatic': 'air suspension', 'abc': 'air suspension'
	};

	function expand(q) {
		q = norm(q);
		Object.keys(SYNONYMS).forEach(function (k) {
			if (q.indexOf(k) !== -1) { q += ' ' + SYNONYMS[k]; }
		});
		return q;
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
			var terms = expand(s.q).split(/\s+/).filter(Boolean);
			var shown = 0;
			cards.forEach(function (card) {
				var ok = KEYS.every(function (k) {
					return !s[k] || (' ' + card.getAttribute('data-' + k) + ' ').indexOf(' ' + s[k] + ' ') !== -1;
				});
				if (ok && terms.length) {
					var hay = card.getAttribute('data-search');
					// Match if the original words all match, or any expanded synonym matches.
					var words = norm(s.q).split(/\s+/).filter(Boolean);
					ok = words.every(function (w) { return hay.indexOf(w) !== -1; }) ||
						terms.slice(words.length).some(function (w) { return hay.indexOf(w) !== -1; });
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
