(function ($) {
	'use strict';

	if (typeof TCP_CAMPAIGNS === 'undefined') {
		return;
	}

	var matchedIds = [];
	var running = false;

	function currentMode() {
		return $('input[name="tcp_campaign_mode"]:checked').val() || 'end';
	}

	function syncUI() {
		var mode = currentMode();
		if (mode === 'start') {
			$('#tcp-camp-source-wrap').show();
			$('#tcp-camp-start-opts').show();
			$('#tcp-camp-end-opts').hide();
			$('#tcp-camp-cat-label').text('دسته‌بندی مقصد کمپین (مثلاً شب یلدا)');
		} else {
			$('#tcp-camp-source-wrap').hide();
			$('#tcp-camp-start-opts').hide();
			$('#tcp-camp-end-opts').show();
			$('#tcp-camp-cat-label').text('دسته‌بندی کمپین (مثلاً بلک فرایدی)');
		}

		var skuMode = $('#tcp-camp-sku-mode').val();
		if (skuMode === 'none') {
			$('#tcp-camp-sku-prefix').hide();
		} else {
			$('#tcp-camp-sku-prefix').show();
		}

		matchedIds = [];
		$('#tcp-camp-run-btn').prop('disabled', true);
		$('#tcp-camp-preview-box').hide();
	}

	$(document).on('change', 'input[name="tcp_campaign_mode"]', syncUI);
	$(document).on('change', '#tcp-camp-sku-mode', syncUI);

	if ($.fn.selectWoo) {
		$('.wc-enhanced-select').selectWoo();
	} else if ($.fn.select2) {
		$('.wc-enhanced-select').select2();
	}

	$('#tcp-camp-preview-btn').on('click', function () {
		if (running) return;

		var $btn = $(this);
		$btn.prop('disabled', true).text('در حال بررسی...');
		$('#tcp-camp-run-btn').prop('disabled', true);
		$('#tcp-camp-preview-box').hide();

		$.post(TCP_CAMPAIGNS.ajaxUrl, {
			action: TCP_CAMPAIGNS.previewAction,
			nonce: TCP_CAMPAIGNS.nonce,
			mode: currentMode(),
			campaign_cat_id: $('#tcp-camp-cat').val() || 0,
			source_cat_ids: $('#tcp-camp-source-cats').val() || [],
			include_children: $('#tcp-camp-children').is(':checked') ? 1 : 0,
			sku_mode: $('#tcp-camp-sku-mode').val(),
			sku_prefix: $('#tcp-camp-sku-prefix').val()
		}).done(function (res) {
			if (!res || !res.success) {
				alert((res && res.data && res.data.message) ? res.data.message : 'خطا در پیش‌نمایش');
				return;
			}
			var d = res.data;
			matchedIds = d.product_ids || [];

			var msg = 'تعداد کل محصولات در دسته‌بندی: <strong>' + d.total_in_cats + '</strong> | ' +
				'تعداد محصولات مشمول عملیات: <strong>' + d.total_affected + '</strong> | ' +
				'مستثنی‌شده با فیلتر SKU: <strong>' + d.total_excluded + '</strong>';
			$('#tcp-camp-summary').html(msg);

			var $tbody = $('#tcp-camp-sample-body').empty();
			if (d.sample && d.sample.length) {
				d.sample.forEach(function (item) {
					$tbody.append(
						'<tr>' +
						'<td>' + item.id + '</td>' +
						'<td>' + $('<div>').text(item.name).html() + '</td>' +
						'<td><code>' + $('<div>').text(item.sku).html() + '</code></td>' +
						'<td>' + $('<div>').text(item.type).html() + '</td>' +
						'</tr>'
					);
				});
				$('#tcp-camp-sample-wrap').show();
			} else {
				$('#tcp-camp-sample-wrap').hide();
			}

			$('#tcp-camp-preview-box').show();
			$('#tcp-camp-run-btn').prop('disabled', matchedIds.length === 0);
		}).fail(function () {
			alert('خطای ارتباط با سرور.');
		}).always(function () {
			$btn.prop('disabled', false).text('بررسی و پیش‌نمایش');
		});
	});

	$('#tcp-camp-run-btn').on('click', function () {
		if (running || !matchedIds.length) return;
		if (!confirm('آیا از اجرای عملیات روی ' + matchedIds.length + ' محصول مطمئن هستی؟')) {
			return;
		}

		running = true;
		$('#tcp-camp-preview-btn, #tcp-camp-run-btn').prop('disabled', true);
		$('#tcp-camp-progress-wrap').show();
		$('#tcp-camp-progress-bar').css('width', '0%');
		$('#tcp-camp-progress-text').text('در حال شروع...');

		var batchSize = 20;
		var total = matchedIds.length;
		var index = 0;
		var doneCount = 0;

		function nextBatch() {
			if (index >= total) {
				running = false;
				$('#tcp-camp-progress-bar').css('width', '100%');
				$('#tcp-camp-progress-text').text('عملیات با موفقیت به پایان رسید! تعداد ' + doneCount + ' محصول پردازش شد.');
				$('#tcp-camp-preview-btn').prop('disabled', false);
				return;
			}

			var batch = matchedIds.slice(index, index + batchSize);
			index += batchSize;

			$.post(TCP_CAMPAIGNS.ajaxUrl, {
				action: TCP_CAMPAIGNS.runAction,
				nonce: TCP_CAMPAIGNS.nonce,
				mode: currentMode(),
				campaign_cat_id: $('#tcp-camp-cat').val() || 0,
				product_ids: batch,
				remove_cat: $('#tcp-camp-remove-cat').is(':checked') ? 1 : 0,
				clear_sale: $('#tcp-camp-clear-sale').is(':checked') ? 1 : 0,
				discount_type: $('#tcp-camp-discount-type').val(),
				discount_value: $('#tcp-camp-discount-val').val() || 0,
				round_price: $('#tcp-camp-round').is(':checked') ? 1 : 0
			}).done(function (res) {
				if (res && res.success && res.data) {
					doneCount += (res.data.processed || 0);
				}
				var pct = Math.min(100, Math.round((index / total) * 100));
				$('#tcp-camp-progress-bar').css('width', pct + '%');
				$('#tcp-camp-progress-text').text('پردازش‌شده: ' + Math.min(index, total) + ' از ' + total + ' (' + pct + '%)');
				nextBatch();
			}).fail(function () {
				running = false;
				$('#tcp-camp-progress-text').text('خطا در ارتباط با سرور. عملیات متوقف شد.');
				$('#tcp-camp-preview-btn, #tcp-camp-run-btn').prop('disabled', false);
			});
		}

		nextBatch();
	});

	syncUI();
})(jQuery);
