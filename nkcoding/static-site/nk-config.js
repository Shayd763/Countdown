/*
 * NKCoding site settings, edit and re-upload this file only.
 *
 * whatsapp      WhatsApp number in international format, digits only.
 * email         Where "Send by email" enquiries go.
 * formEndpoint  Optional. A form service URL (e.g. Formspree "https://formspree.io/f/xxxx"
 *               or Web3Forms "https://api.web3forms.com/submit"). When set, the email button
 *               sends the form straight to your inbox instead of opening the visitor's mail app.
 * formExtra     Optional extra fields the form service needs, e.g. { access_key: 'your-key' }.
 * payLinks      Optional payment links per service SKU, e.g. Stripe Payment Links:
 *               { 'NK-DSH': 'https://buy.stripe.com/xxxx' }. A "Pay online" button then
 *               appears on that service's booking panel. SKUs are listed in data/woocommerce-products.csv.
 */
window.NK_CONFIG = {
	whatsapp: '447722115258',
	email: 'shailendavdra@gmail.com',
	formEndpoint: '',
	formExtra: {},
	payLinks: {}
};
