/*
 * Static site: booking requests and forms without a server.
 *
 * Settings live in /nk-config.js (window.NK_CONFIG):
 *   whatsapp      international number, digits only (447722115258)
 *   email         where email enquiries go
 *   formEndpoint  optional: a form service URL (Formspree, Web3Forms…). When set,
 *                 "Send by email" posts there instead of opening the mail app.
 *   formExtra     optional: extra fields the service needs, e.g. { access_key: '…' }
 *   payLinks      optional: { 'SKU': 'https://buy.stripe.com/…' } shows a "Pay online"
 *                 button on that service's booking panel.
 */
(function () {
	'use strict';
	var C = window.NK_CONFIG || {};

	var LABELS = {
		option: 'Option', reg: 'Registration', postcode: 'Postcode', notes: 'Notes',
		name: 'Name', phone: 'Phone', email: 'Email', vin: 'VIN', message: 'Message',
		company: 'Business'
	};

	function fields(form) {
		var out = [];
		Array.prototype.forEach.call(form.elements, function (el) {
			if (!el.name || el.name === 'website' || el.type === 'submit' || !el.value.trim()) { return; }
			out.push([el.name, el.value.trim()]);
		});
		return out;
	}

	function compose(title, list) {
		var lines = [title, ''];
		list.forEach(function (f) {
			var v = /^(reg|postcode|vin)$/.test(f[0]) ? f[1].toUpperCase() : f[1];
			lines.push((LABELS[f[0]] || f[0]) + ': ' + v);
		});
		lines.push('', 'Sent from ' + window.location.href.split('#')[0]);
		return lines.join('\n');
	}

	function status(form, msg) {
		var el = form.querySelector('[data-nk-form-status]');
		if (el) { el.textContent = msg; el.hidden = !msg; }
	}

	function send(form, via, subject, body, list) {
		if (form.website && form.website.value) { return; } // spam trap
		if (via === 'email' && C.formEndpoint) {
			var data = { subject: subject, message: body };
			list.forEach(function (f) { data[f[0]] = f[1]; });
			Object.keys(C.formExtra || {}).forEach(function (k) { data[k] = C.formExtra[k]; });
			status(form, 'Sending…');
			fetch(C.formEndpoint, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
				body: JSON.stringify(data)
			}).then(function (r) {
				if (!r.ok) { throw new Error(r.status); }
				form.reset();
				status(form, 'Thanks, got it. We\'ll reply by phone, WhatsApp or email, usually the same working day.');
			}).catch(function () {
				status(form, 'Sorry, that didn\'t send. Please WhatsApp or call us instead.');
			});
			return;
		}
		if (via === 'email') {
			window.location.href = 'mailto:' + (C.email || '') + '?subject=' + encodeURIComponent(subject) + '&body=' + encodeURIComponent(body);
			status(form, 'Your email app should open with the details filled in. Just press send.');
			return;
		}
		window.open('https://wa.me/' + String(C.whatsapp || '').replace(/\D/g, '') + '?text=' + encodeURIComponent(body), '_blank', 'noopener');
		status(form, 'WhatsApp should open with your message ready. Just press send.');
	}

	function viaOf(e) {
		var b = e.submitter || document.activeElement;
		return b && b.value === 'email' ? 'email' : 'whatsapp';
	}

	// Booking panel on each service page.
	Array.prototype.forEach.call(document.querySelectorAll('[data-nk-book]'), function (form) {
		var service = form.getAttribute('data-service');
		var sku = form.getAttribute('data-sku');
		var pay = form.querySelector('[data-nk-pay]');
		if (pay && sku && C.payLinks && C.payLinks[sku]) {
			pay.href = C.payLinks[sku];
			pay.target = '_blank';
			pay.rel = 'noopener';
			pay.hidden = false;
		}
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var list = fields(form);
			send(form, viaOf(e), 'Booking request: ' + service, compose('Booking request: ' + service, list), list);
		});
	});

	// Contact and trade forms.
	Array.prototype.forEach.call(document.querySelectorAll('[data-nk-static-form]'), function (form) {
		var trade = form.getAttribute('data-nk-static-form') === 'trade';
		var title = trade ? 'Trade account enquiry' : 'Enquiry';
		if (C.formEndpoint) {
			var b = form.querySelector('[data-nk-send-email]');
			if (b) { b.textContent = 'Send message'; }
		}
		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var list = fields(form);
			var reg = list.filter(function (f) { return f[0] === 'reg'; })[0];
			var subject = title + (reg ? ' — ' + reg[1].toUpperCase() : '');
			send(form, viaOf(e), subject, compose(title, list), list);
		});
	});

	if (C.formEndpoint) {
		Array.prototype.forEach.call(document.querySelectorAll('[data-nk-book] [data-nk-send-email]'), function (b) { b.textContent = 'Send booking request'; });
	}
})();
