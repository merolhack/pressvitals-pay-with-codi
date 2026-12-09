(function () {
	'use strict';
	var POLL_MS = 3000;

	function api(path, opts) {
		opts = opts || {};
		opts.headers = Object.assign({ 'X-WP-Nonce': PVC.nonce, 'Content-Type': 'application/json' }, opts.headers || {});
		return fetch(PVC.restUrl + path, opts).then(function (r) { return r.json().then(function (d) { return { ok: r.ok, data: d }; }); });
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
		var panel = box.querySelector('.pvc-panel');
		panel.textContent = '';
		if (charge.qr_image) {
			var img = document.createElement('img');
			img.className = 'pvc-qr';
			img.alt = 'QR CoDi';
			img.src = 'data:image/png;base64,' + charge.qr_image;
			panel.appendChild(img);
		}
		var info = document.createElement('p');
		info.textContent = charge.mode === 'push' ? PVC.i18n.push : PVC.i18n.scan;
		panel.appendChild(info);
		var timer = document.createElement('p');
		timer.className = 'pvc-timer';
		panel.appendChild(timer);
		var expires = charge.expires_at ? Number(charge.expires_at) * 1000 : 0;
		var tick = null;
		var lastLeft = null;
		function updateTimer() {
			var left = Math.max(0, Math.ceil((expires - Date.now()) / 1000));
			if (left !== lastLeft) {
				lastLeft = left;
				timer.textContent = (PVC.i18n.remaining || 'Tiempo restante: ') + formatRemaining(left);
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
			api('/status/' + encodeURIComponent(charge.charge_id)).then(function (res) {
				var st = res.data && res.data.status;
				if (st === 'PAID') {
					stopAll();
					msg(panel, '✔ ' + PVC.i18n.paid, 'pvc-paid');
					if (box.dataset.redirect) { window.location.href = box.dataset.redirect; }
				} else if (st === 'EXPIRED') {
					stopAll();
					msg(panel, PVC.i18n.expired, 'pvc-error');
				}
			});
		}, POLL_MS);
	}

	function start(box, phone) {
		var panel = box.querySelector('.pvc-panel');
		var body = { amount: box.dataset.amount, concept: box.dataset.concept, reference: box.dataset.reference, token: box.dataset.token };
		if (phone) { body.phone = phone; }
		api('/create', { method: 'POST', body: JSON.stringify(body) }).then(function (res) {
			if (!res.ok || !res.data.charge_id) { msg(panel, PVC.i18n.error, 'pvc-error'); return; }
			show(box, res.data);
		}).catch(function () { msg(panel, PVC.i18n.error, 'pvc-error'); });
	}

	document.querySelectorAll('.pvc-box').forEach(function (box) {
		if (box.dataset.chargeId) {
			show(box, {
				charge_id: box.dataset.chargeId,
				mode: box.dataset.mode,
				qr_image: box.dataset.qrImage,
				expires_at: box.dataset.expiresAt ? Number(box.dataset.expiresAt) : 0
			});
			return;
		}
		var btn = box.querySelector('.pvc-btn');
		if (!btn) { return; }
		btn.addEventListener('click', function () {
			btn.disabled = true;
			var phone = '';
			if (PVC.push) {
				phone = window.prompt(PVC.i18n.phone) || '';
			}
			start(box, phone.replace(/\D/g, ''));
		});
	});
})();
