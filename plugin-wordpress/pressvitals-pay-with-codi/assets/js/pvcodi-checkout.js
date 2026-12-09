(function () {
	'use strict';
	var POLL_MS = 3000;

	function api(path, opts) {
		opts = opts || {};
		opts.headers = Object.assign({ 'X-WP-Nonce': pvcodiConfig.nonce, 'Content-Type': 'application/json' }, opts.headers || {});
		return fetch(pvcodiConfig.restUrl + path, opts).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); });
	}

	function msg(panel, text, cls) {
		panel.textContent = '';
		var p = document.createElement('p');
		p.className = cls || '';
		p.textContent = text;
		panel.appendChild(p);
	}

	function formatRemaining(sec) {
		var m = Math.floor(sec / 60);
		var s = sec % 60;
		return ('0' + m).slice(-2) + ':' + ('0' + s).slice(-2);
	}

	function show(box, charge) {
		var panel = box.querySelector('.pvcodi-panel');
		panel.textContent = '';
		if (charge.qr_image) {
			var img = document.createElement('img');
			img.className = 'pvcodi-qr';
			img.alt = 'QR CoDi';
			img.src = 'data:image/png;base64,' + charge.qr_image;
			panel.appendChild(img);
		}
		var info = document.createElement('p');
		info.textContent = charge.mode === 'push' ? pvcodiConfig.i18n.push : pvcodiConfig.i18n.scan;
		panel.appendChild(info);
		var timer = document.createElement('p');
		timer.className = 'pvcodi-timer';
		panel.appendChild(timer);
		var expires = charge.expires_at ? Number(charge.expires_at) * 1000 : 0;
		var tick = null;
		var lastLeft = null;
		function updateTimer() {
			var left = Math.max(0, Math.ceil((expires - Date.now()) / 1000));
			if (left !== lastLeft) {
				lastLeft = left;
				timer.textContent = (pvcodiConfig.i18n.remaining || 'Tiempo restante: ') + formatRemaining(left);
			}
			return left;
		}
		if (expires > 0) {
			updateTimer();
			tick = setInterval(function () {
				if (updateTimer() <= 0) {
					clearInterval(tick);
				}
			}, 250);
		}
		var poll = null;
		function stopAll() {
			if (poll) { clearInterval(poll); }
			if (tick) { clearInterval(tick); }
		}
		poll = setInterval(function () {
			var headers = {};
			if (charge.status_token) {
				headers['X-PressVitals-Token'] = charge.status_token;
			}
			if (charge.expires_at) {
				headers['X-PressVitals-Expires'] = String(charge.expires_at);
			}
			api('/status/' + encodeURIComponent(charge.charge_id), { headers: headers }).then(function (res) {
				var st = res.data && res.data.status;
				if (st === 'PAID') {
					stopAll();
					msg(panel, '✔ ' + pvcodiConfig.i18n.paid, 'pvcodi-paid');
					if (box.dataset.redirect) { window.location.href = box.dataset.redirect; }
				} else if (st === 'EXPIRED' || st === 'FAILED' || st === 'CANCELLED') {
					stopAll();
					msg(panel, pvcodiConfig.i18n.expired, 'pvcodi-error');
				}
			});
		}, POLL_MS);
	}

	function start(box, phone) {
		var panel = box.querySelector('.pvcodi-panel');
		var body = {
			amount: box.dataset.amount,
			currency: box.dataset.currency || 'MXN',
			concept: box.dataset.concept,
			reference: box.dataset.reference,
			expires: box.dataset.expires ? Number(box.dataset.expires) : 0,
			token: box.dataset.token
		};
		if (phone) { body.phone = phone; }
		api('/create', { method: 'POST', body: JSON.stringify(body) }).then(function (res) {
			if (!res.ok || !res.data.charge_id) { msg(panel, pvcodiConfig.i18n.error, 'pvcodi-error'); return; }
			show(box, res.data);
		}).catch(function () { msg(panel, pvcodiConfig.i18n.error, 'pvcodi-error'); });
	}

	document.querySelectorAll('.pvcodi-box').forEach(function (box) {
		if (box.dataset.chargeId) {
			show(box, {
				charge_id: box.dataset.chargeId,
				status_token: box.dataset.statusToken || '',
				mode: box.dataset.mode,
				qr_image: box.dataset.qrImage,
				expires_at: box.dataset.expiresAt ? Number(box.dataset.expiresAt) : 0
			});
			return;
		}
		var btn = box.querySelector('.pvcodi-btn');
		if (!btn) { return; }
		btn.addEventListener('click', function () {
			btn.disabled = true;
			var phone = '';
			if (pvcodiConfig.push) {
				phone = window.prompt(pvcodiConfig.i18n.phone) || '';
			}
			start(box, phone.replace(/\D/g, ''));
		});
	});
})();
