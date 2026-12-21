/**
 * Loaded only while ads are live (Settings → Ads). Starts each ad unit on the page and makes
 * the footer "Cookie settings" button reopen Google's consent message.
 */
(function () {
	var units = document.querySelectorAll('ins.adsbygoogle:not([data-adsbygoogle-status])');
	window.adsbygoogle = window.adsbygoogle || [];
	for (var i = 0; i < units.length; i++) {
		try {
			window.adsbygoogle.push({});
		} catch (e) {
			// An ad that fails to start leaves its slot empty; the page keeps working.
		}
	}
	var button = document.querySelector('[data-cookie-settings]');
	if (button) {
		button.addEventListener('click', function () {
			window.googlefc = window.googlefc || {};
			window.googlefc.callbackQueue = window.googlefc.callbackQueue || [];
			window.googlefc.callbackQueue.push(function () {
				if (typeof window.googlefc.showRevocationMessage === 'function') window.googlefc.showRevocationMessage();
			});
		});
	}
})();
