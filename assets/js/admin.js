(function ($) {
	'use strict';

	$(document).on('click', '.ai-hub-test-btn', function (e) {
		e.preventDefault();
		var $btn = $(this);
		var id = $btn.data('id');
		var $row = $('.ai-hub-test-result[data-id="' + id + '"]');
		var $out = $row.find('.ai-hub-test-output');

		$btn.prop('disabled', true).text('Тестируем...');
		$row.removeClass('success error').show();
		$out.text('Отправляем запрос...');

		// Сохраняем текущие значения формы в prov-данные, чтобы тест шёл с актуальными полями.
		// Сначала сохраняем провайдеров через обычный submit формы (через AJAX не получится без доп. эндрointа).
		// Проще: тест используем уже сохранённые данные — пользователь должен нажать "Сохранить провайдеров" сначала.

		$.post(AI_Hub_Admin.ajax_url, {
			action: 'ai_hub_test_provider',
			nonce: AI_Hub_Admin.nonce,
			provider_id: id
		}, function (resp) {
			$btn.prop('disabled', false).text('Тест');
			if (resp && resp.success) {
				$row.addClass('success');
				$out.text(resp.data.message || 'OK');
			} else {
				$row.addClass('error');
				var msg = (resp && resp.data && resp.data.message) ? resp.data.message : 'Неизвестная ошибка';
				$out.text('Ошибка: ' + msg);
			}
		}).fail(function () {
			$btn.prop('disabled', false).text('Тест');
			$row.addClass('error');
			$out.text('Ошибка сети / сервера.');
		});
	});
})(jQuery);
