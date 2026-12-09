(function () {
	'use strict';
	if (!window.wc || !window.wc.wcBlocksRegistry || !window.wc.wcSettings || !window.wp || !window.wp.element) {
		return;
	}
	var registerPaymentMethod = window.wc.wcBlocksRegistry.registerPaymentMethod;
	var getSetting = window.wc.wcSettings.getSetting;
	var createElement = window.wp.element.createElement;
	var decodeEntities = window.wp.htmlEntities ? window.wp.htmlEntities.decodeEntities : function (s) { return s || ''; };
	var settings = getSetting('pvc_codi_data', {});
	var label = decodeEntities(settings.title || 'Pagar con CoDi®');
	var description = decodeEntities(settings.description || '');

	function Content() {
		return createElement('p', null, description);
	}

	registerPaymentMethod({
		name: 'pvc_codi',
		label: createElement('span', null, label),
		content: createElement(Content, null),
		edit: createElement(Content, null),
		canMakePayment: function () { return true; },
		ariaLabel: label,
		supports: { features: settings.supports || ['products'] }
	});
})();
