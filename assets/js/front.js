(function () {
	'use strict';

	function $(sel, root) { return (root || document).querySelector(sel); }
	function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

	function escapeHtml(s) {
		return String(s == null ? '' : s)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#39;');
	}

	function addMessage(container, role, content) {
		var div = document.createElement('div');
		div.className = 'aihub-msg aihub-msg--' + role;
		div.textContent = content;
		container.appendChild(div);
		container.scrollTop = container.scrollHeight;
		return div;
	}

	function init(root) {
		var config;
		try {
			config = JSON.parse(root.getAttribute('data-config') || '{}');
		} catch (e) {
			config = {};
		}

		var messagesEl = $('.aihub-chat__messages', root);
		var form = $('.aihub-chat__form', root);
		var input = $('.aihub-chat__input', root);
		var errorBox = $('.aihub-chat__error', root);
		var history = [];

		form.addEventListener('submit', function (e) {
			e.preventDefault();
			var text = (input.value || '').trim();
			if (!text) return;

			errorBox.hidden = true;
			addMessage(messagesEl, 'user', text);
			history.push({ role: 'user', content: text });

			input.value = '';
			input.disabled = true;

			var loading = addMessage(messagesEl, 'loading', 'Думаю...');

			fetch(AI_Hub_Config.rest_url + 'chat', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': AI_Hub_Config.rest_nonce
				},
				body: JSON.stringify({
					provider: config.provider || '',
					model: config.model || '',
					messages: history.slice(-10)
				})
			})
			.then(function (r) {
				return r.json().then(function (body) {
					return { ok: r.ok, status: r.status, body: body };
				});
			})
			.then(function (res) {
				loading.remove();
				input.disabled = false;
				input.focus();

				if (!res.ok) {
					var msg = (res.body && res.body.message) || ('Ошибка ' + res.status);
					addMessage(messagesEl, 'error', msg);
					return;
				}
				var content = (res.body && res.body.content) || '';
				addMessage(messagesEl, 'assistant', content);
				history.push({ role: 'assistant', content: content });
			})
			.catch(function (err) {
				loading.remove();
				input.disabled = false;
				addMessage(messagesEl, 'error', 'Сетевая ошибка: ' + (err && err.message ? err.message : err));
			});
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		$all('.aihub-chat').forEach(init);
	});
})();
