(function ($) {
	'use strict';

	var suggestedPrices = {};
	var variationTimer = null;

	function number(value) {
		var parsed = Number(value || 0);
		return isFinite(parsed) ? parsed : 0;
	}

	function percent(value) {
		return Math.max(0, Math.min(100, number(value)));
	}

	function parseAmount(value) {
		var parsed = Number(String(value || '').replace(/,/g, ''));
		return isFinite(parsed) && parsed > 0 ? parsed : 0;
	}

	function priceDecimals() {
		var decimals = parseInt(flcwProductCalculator.priceDecimals, 10);
		return isFinite(decimals) && decimals >= 0 ? decimals : 2;
	}

	function trimZeros(value) {
		return String(value).replace(/\.00$/, '').replace(/(\.\d)0$/, '$1');
	}

	function formatCompactNumber(value) {
		return trimZeros(number(value).toFixed(2));
	}

	function trimRateZeros(value) {
		return String(value)
			.replace(/(\.\d*?[1-9])0+$/, '$1')
			.replace(/\.0+$/, '');
	}

	function formatRate(value) {
		var rate = number(value);
		var abs = Math.abs(rate);
		var decimals;

		if (!rate) {
			return '0.00';
		}

		if (abs >= 1) {
			decimals = 2;
		} else if (abs >= 0.01) {
			decimals = 4;
		} else if (abs >= 0.0001) {
			decimals = 6;
		} else {
			decimals = 8;
		}

		return abs >= 1 ? rate.toFixed(decimals) : trimRateZeros(rate.toFixed(decimals));
	}

	function formatPrice(value) {
		return number(value).toFixed(priceDecimals());
	}

	function isReady() {
		return Boolean(
			flcwProductCalculator.ready &&
			flcwProductCalculator.profile &&
			number(flcwProductCalculator.rateToTarget) > 0
		);
	}

	function estimatePayout(grossStore) {
		var profile = flcwProductCalculator.profile;
		var rate = number(flcwProductCalculator.rateToTarget);

		if (!isReady()) {
			return null;
		}

		var gatewayFee = grossStore * percent(profile.gateway_fee_percent) / 100 + Math.max(0, number(profile.gateway_fee_fixed));
		var afterGateway = Math.max(0, grossStore - gatewayFee);
		var withdrawFee = afterGateway * percent(profile.withdraw_fee_percent) / 100 + Math.max(0, number(profile.withdraw_fee_fixed));
		var afterWithdraw = Math.max(0, afterGateway - withdrawFee);
		var referenceTarget = afterWithdraw * rate;
		var afterFx = referenceTarget * (1 - percent(profile.fx_spread_percent) / 100);
		var finalTarget = afterFx * (1 - percent(profile.other_loss_percent) / 100);

		return {
			finalTarget: Math.max(0, finalTarget),
			referenceTarget: Math.max(0, referenceTarget)
		};
	}

	function buildPayoutDetails(amount) {
		var rate = number(flcwProductCalculator.rateToTarget);
		var estimate = estimatePayout(amount);
		if (!estimate || !rate) {
			return null;
		}

		var grossTarget = amount * rate;
		var payoutTarget = Math.max(0, estimate.finalTarget);
		return {
			amount: amount,
			rate: rate,
			grossTarget: grossTarget,
			lossTarget: Math.max(0, grossTarget - payoutTarget),
			payoutTarget: payoutTarget
		};
	}

	function buildForwardTooltip(details) {
		return [
			flcwProductCalculator.i18n.productPrice + ': ' + formatCompactNumber(details.amount) + ' ' + flcwProductCalculator.storeCurrency,
			flcwProductCalculator.i18n.rate + ': 1 ' + flcwProductCalculator.storeCurrency + ' ≈ ' + formatRate(details.rate) + ' ' + flcwProductCalculator.targetCurrency,
			flcwProductCalculator.i18n.gross + ': ' + formatCompactNumber(details.amount) + ' × ' + formatRate(details.rate) + ' = ' + formatCompactNumber(details.grossTarget) + ' ' + flcwProductCalculator.targetCurrency,
			flcwProductCalculator.i18n.loss + ': ' + formatCompactNumber(details.lossTarget) + ' ' + flcwProductCalculator.targetCurrency,
			flcwProductCalculator.i18n.payout + ': ' + formatCompactNumber(details.grossTarget) + ' - ' + formatCompactNumber(details.lossTarget) + ' = ' + formatCompactNumber(details.payoutTarget) + ' ' + flcwProductCalculator.targetCurrency
		].join('\n');
	}

	function renderForwardResult($display, details) {
		$display.removeClass('is-muted').empty().append(
			$('<strong>', {
				'class': 'flcw-forward-amount',
				text: formatCompactNumber(details.payoutTarget)
			}),
			$('<span>', {
				'class': 'flcw-forward-currency',
				text: flcwProductCalculator.targetCurrency
			})
		);

		if (details.lossTarget > 0) {
			$display.append(
				$('<span>', {
					'class': 'flcw-inline-loss',
					text: ' · ' + flcwProductCalculator.i18n.loss + ': ' + formatCompactNumber(details.lossTarget) + ' ' + flcwProductCalculator.targetCurrency
				}),
				$('<span>', {
					'class': 'dashicons dashicons-info flcw-info-tip',
					title: buildForwardTooltip(details),
					'aria-label': buildForwardTooltip(details)
				})
			);
		}
	}

	function buildReverseDetails(targetAmount) {
		var profile = flcwProductCalculator.profile;
		var rate = number(flcwProductCalculator.rateToTarget);

		if (!isReady()) {
			return null;
		}

		var fxDenominator = (1 - percent(profile.fx_spread_percent) / 100) * (1 - percent(profile.other_loss_percent) / 100);
		var withdrawDenominator = 1 - percent(profile.withdraw_fee_percent) / 100;
		var gatewayDenominator = 1 - percent(profile.gateway_fee_percent) / 100;

		if (fxDenominator <= 0 || withdrawDenominator <= 0 || gatewayDenominator <= 0) {
			return false;
		}

		var requiredReferenceTarget = targetAmount / fxDenominator;
		var requiredAfterWithdrawStore = requiredReferenceTarget / rate;
		var requiredAfterGatewayStore = (requiredAfterWithdrawStore + Math.max(0, number(profile.withdraw_fee_fixed))) / withdrawDenominator;
		var requiredGrossStore = (requiredAfterGatewayStore + Math.max(0, number(profile.gateway_fee_fixed))) / gatewayDenominator;

		return {
			targetAmount: targetAmount,
			requiredReferenceTarget: requiredReferenceTarget,
			lossTarget: Math.max(0, requiredReferenceTarget - targetAmount),
			rate: rate,
			suggestedPrice: Math.max(0, requiredGrossStore)
		};
	}

	function buildReverseTooltip(details) {
		return [
			flcwProductCalculator.i18n.targetPayout + ': ' + formatCompactNumber(details.targetAmount) + ' ' + flcwProductCalculator.targetCurrency,
			flcwProductCalculator.i18n.requiredPreLoss + ': ' + formatCompactNumber(details.requiredReferenceTarget) + ' ' + flcwProductCalculator.targetCurrency,
			flcwProductCalculator.i18n.loss + ': ' + formatCompactNumber(details.lossTarget) + ' ' + flcwProductCalculator.targetCurrency,
			flcwProductCalculator.i18n.rate + ': 1 ' + flcwProductCalculator.storeCurrency + ' ≈ ' + formatRate(details.rate) + ' ' + flcwProductCalculator.targetCurrency,
			flcwProductCalculator.i18n.suggestedPrice + ': ' + formatPrice(details.suggestedPrice) + ' ' + flcwProductCalculator.storeCurrency
		].join('\n');
	}

	function renderReverseResult($result, details) {
		var tooltip = buildReverseTooltip(details);
		var $inline = $('<span>', {
			'class': 'flcw-reverse-price-inline'
		}).append(
			$('<strong>', {
				'class': 'flcw-reverse-amount',
				text: formatPrice(details.suggestedPrice)
			}),
			$('<span>', {
				'class': 'flcw-reverse-currency',
				text: flcwProductCalculator.storeCurrencyLabel || flcwProductCalculator.storeCurrency
			}),
			$('<span>', {
				'class': 'dashicons dashicons-info flcw-info-tip',
				title: tooltip,
				'aria-label': tooltip
			})
		);

		$result.removeClass('is-muted').empty().append($inline);
	}

	function sanitizeKey(value) {
		return String(value || '')
			.replace(/[^a-zA-Z0-9_-]+/g, '-')
			.replace(/^-+|-+$/g, '');
	}

	function getFieldKey($field, contextPrefix) {
		var existing = $field.attr('data-flcw-price-key');
		if (existing) {
			return existing;
		}

		var raw = $field.attr('id') || $field.attr('name') || ('field-' + Math.random().toString(36).slice(2));
		var key = sanitizeKey((contextPrefix || 'price') + '-' + raw);
		$field.attr('data-flcw-price-key', key).addClass('flcw-assisted-price-input');
		return key;
	}

	function getFieldByKey(key) {
		return $('.flcw-assisted-price-input[data-flcw-price-key="' + key + '"]').first();
	}

	function forwardForKey(key) {
		return $('.flcw-forward-result[data-flcw-price-key="' + key + '"]').first();
	}

	function reverseForKey(key) {
		return $('.flcw-reverse-col[data-flcw-price-key="' + key + '"]').first();
	}

	function createForwardResult(key, extraClass) {
		return $('<span>', {
			'class': 'flcw-forward-result is-muted ' + (extraClass || ''),
			'data-flcw-price-key': key
		});
	}

	function createReverseColumn(key, extraClass) {
		var $reverse = $('<span>', {
			'class': 'flcw-reverse-col ' + (extraClass || ''),
			'data-flcw-price-key': key
		});
		var $inputLine = $('<span>', { 'class': 'flcw-reverse-input-line' });
		var $result = $('<span>', {
			'class': 'flcw-reverse-result is-muted',
			'data-flcw-price-key': key
		});

		$inputLine.append(
			$('<span>', {
				'class': 'flcw-inline-label',
				text: flcwProductCalculator.i18n.iWantToSell
			}),
			$('<input>', {
				type: 'number',
				min: '0',
				step: '0.01',
				'class': 'flcw-target-cny',
				'data-flcw-price-key': key
			}),
			$('<span>', {
				'class': 'flcw-target-currency-label',
				text: flcwProductCalculator.targetCurrencyLabel
			}),
			$('<button>', {
				type: 'button',
				'class': 'button flcw-fill-inline-price',
				'data-flcw-price-key': key,
				disabled: true,
				title: flcwProductCalculator.i18n.fillTitle,
				text: flcwProductCalculator.i18n.fill
			}),
			$('<span>', {
				'class': 'flcw-reverse-status',
				'aria-live': 'polite'
			})
		);

		return $reverse.append($inputLine, $result);
	}

	function createVariationReverseColumn(key) {
		var $reverse = $('<span>', {
			'class': 'flcw-reverse-col flcw-variation-reverse-col',
			'data-flcw-price-key': key
		});
		var $targetRow = $('<span>', { 'class': 'flcw-variation-target-row' });
		var $result = $('<span>', {
			'class': 'flcw-reverse-result flcw-variation-reverse-result is-muted',
			'data-flcw-price-key': key
		});

		$targetRow.append(
			$('<input>', {
				type: 'number',
				min: '0',
				step: '0.01',
				'class': 'flcw-target-cny',
				'data-flcw-price-key': key
			}),
			$result
		);

		return $reverse.append(
			$('<span>', {
				'class': 'flcw-inline-label flcw-variation-sell-label',
				text: flcwProductCalculator.i18n.iWantToSell
			}),
			$targetRow,
			$('<span>', {
				'class': 'flcw-target-currency-label flcw-variation-target-currency-label',
				text: flcwProductCalculator.targetCurrencyLabel
			}),
			$('<button>', {
				type: 'button',
				'class': 'button flcw-fill-inline-price flcw-variation-fill-button',
				'data-flcw-price-key': key,
				disabled: true,
				title: flcwProductCalculator.i18n.fillTitle,
				text: flcwProductCalculator.i18n.fill
			}),
			$('<span>', {
				'class': 'flcw-reverse-status',
				'aria-live': 'polite'
			})
		);
	}

	function updateForwardDisplayByKey(key) {
		var $field = getFieldByKey(key);
		var $display = forwardForKey(key);

		if (!isReady() || !$field.length) {
			$display.addClass('is-muted').empty();
			return;
		}

		var amount = parseAmount($field.val());
		if (!amount) {
			$display.addClass('is-muted').empty();
			return;
		}

		var details = buildPayoutDetails(amount);
		if (!details) {
			$display.addClass('is-muted').empty();
			return;
		}
		renderForwardResult($display, details);
	}

	function updateReverseDisplayByKey(key, targetValue) {
		var $reverse = reverseForKey(key);
		var $result = $reverse.find('.flcw-reverse-result');
		var $fill = $reverse.find('.flcw-fill-inline-price');
		var targetAmount = parseAmount(targetValue);

		suggestedPrices[key] = '';
		$result.addClass('is-muted').empty();
		$fill.prop('disabled', true);

		if (!isReady() || !targetAmount) {
			return;
		}

		var details = buildReverseDetails(targetAmount);
		if (details === false || details === null) {
			return;
		}

		suggestedPrices[key] = formatPrice(details.suggestedPrice);
		renderReverseResult($result, details);
		$fill.prop('disabled', false);
	}

	function fillPriceByKey(key) {
		var price = suggestedPrices[key];
		var $field = getFieldByKey(key);
		if (!price || !$field.length) {
			return;
		}
		$field.val(price).trigger('input').trigger('change');
	}

	function buildSimpleAssistant($field, key) {
		var $row = $field.closest('.form-field');
		$row.addClass('flcw-assisted-price-field flcw-simple-assisted-price-field');

		if (!$field.parent().hasClass('flcw-price-main-col')) {
			$field.wrap($('<span>', { 'class': 'flcw-price-main-col' }));
		}

		var $mainCol = $field.closest('.flcw-price-main-col');
		var $forward = createForwardResult(key, 'flcw-simple-assistant');
		var $reverse = createReverseColumn(key, 'flcw-simple-assistant');

		$mainCol.append($forward);
		$mainCol.append($row.children('.sale_schedule'));
		$mainCol.after($reverse);
	}

	function buildVariationAssistant($field, key) {
		var $assistant = $('<span>', {
			'class': 'flcw-variation-price-assistant',
			'data-flcw-price-key': key
		});
		$assistant.append(
			createForwardResult(key),
			createVariationReverseColumn(key)
		);
		$field.after($assistant);
	}

	function attachPriceAssistant($field, options) {
		options = options || {};
		if (!$field || !$field.length || $field.attr('data-flcw-assisted') === '1') {
			return;
		}

		var context = options.context || 'simple';
		var fieldType = options.fieldType || 'regular';
		var key = getFieldKey($field, context + '-' + fieldType);
		$field.attr('data-flcw-assisted', '1');
		suggestedPrices[key] = suggestedPrices[key] || '';

		if (options.layout === 'variation') {
			buildVariationAssistant($field, key);
		} else {
			buildSimpleAssistant($field, key);
		}

		updateForwardDisplayByKey(key);
	}

	function initSimpleAssistants() {
		attachPriceAssistant($('#_regular_price'), {
			context: 'simple',
			layout: 'simple',
			fieldType: 'regular'
		});
		attachPriceAssistant($('#_sale_price'), {
			context: 'simple',
			layout: 'simple',
			fieldType: 'sale'
		});
	}

	function initVariationAssistants() {
		$('.woocommerce_variation').each(function () {
			var $variation = $(this);
			var $regular = $variation.find('input[name^="variable_regular_price["]').first();
			var $sale = $variation.find('input[name^="variable_sale_price["]').first();

			attachPriceAssistant($regular, {
				context: 'variation',
				layout: 'variation',
				fieldType: 'regular'
			});
			attachPriceAssistant($sale, {
				context: 'variation',
				layout: 'variation',
				fieldType: 'sale'
			});
		});
	}

	function updateAllDisplays() {
		$('.flcw-assisted-price-input').each(function () {
			updateForwardDisplayByKey($(this).attr('data-flcw-price-key'));
		});
		$('.flcw-target-cny').each(function () {
			updateReverseDisplayByKey(
				$(this).attr('data-flcw-price-key'),
				$(this).val()
			);
		});
	}

	function ensureVariationNote() {
		if ($('.flcw-variation-price-assistant-note').length) {
			return;
		}

		var $panel = $('#variable_product_options').first();
		if (!$panel.length) {
			return;
		}

		$('<p>', {
			'class': 'form-field flcw-price-assistant-note flcw-variation-price-assistant-note'
		}).append(
			$('<span>', {
				'class': 'description',
				text: flcwProductCalculator.i18n.notReady
			})
		).appendTo($panel);
	}

	function updateBottomNote() {
		var $note = $('.flcw-price-assistant-note .description');
		var rate = number(flcwProductCalculator.rateToTarget);

		if (!$note.length) {
			return;
		}

		if (!isReady() || !rate) {
			$note.text(flcwProductCalculator.i18n.notReady);
			return;
		}

		$note.text(
			flcwProductCalculator.rateServiceLabel + ' ' +
			flcwProductCalculator.i18n.liveRate + ': 1 ' + flcwProductCalculator.storeCurrency + ' = ' +
			formatRate(rate) + ' ' + flcwProductCalculator.targetCurrency +
			'. ' + flcwProductCalculator.i18n.updatedTime + ': ' +
			(flcwProductCalculator.rateUpdatedAtDisplay || flcwProductCalculator.rateUpdatedAt || '-') +
			'. ' + flcwProductCalculator.i18n.fillNotice
		);
	}

	function currentProductType() {
		return $('#product-type').val() || 'simple';
	}

	function scheduleVariationAssistants() {
		window.clearTimeout(variationTimer);
		variationTimer = window.setTimeout(function () {
			initVariationAssistants();
			updateAllDisplays();
			$('.flcw-variation-price-assistant').toggle(currentProductType() === 'variable');
			updateBottomNote();
		}, 80);
	}

	function toggleInlineAssistant() {
		var type = currentProductType();
		$('.flcw-simple-assistant').toggle(type === 'simple');
		$('.flcw-variation-price-assistant').toggle(type === 'variable');
		$('.flcw-price-assistant-note:not(.flcw-variation-price-assistant-note)').toggle(type === 'simple');
		$('.flcw-variation-price-assistant-note').toggle(type === 'variable');

		if (type === 'variable') {
			ensureVariationNote();
			scheduleVariationAssistants();
		}
		updateBottomNote();
	}

	function observeVariations() {
		var target = document.querySelector('#variable_product_options');
		if (!target || !window.MutationObserver) {
			return;
		}

		var observer = new MutationObserver(function (mutations) {
			var shouldRun = false;

			mutations.forEach(function (mutation) {
				$(mutation.addedNodes).each(function () {
					if (this.nodeType !== 1) {
						return;
					}

					var $node = $(this);
					if (
						$node.hasClass('flcw-variation-price-assistant') ||
						$node.closest('.flcw-variation-price-assistant').length ||
						$node.hasClass('flcw-reverse-col') ||
						$node.closest('.flcw-reverse-col').length
					) {
						return;
					}

					if (
						$node.hasClass('woocommerce_variation') ||
						$node.find('.woocommerce_variation').length ||
						$node.find('input[name^="variable_regular_price["], input[name^="variable_sale_price["]').length
					) {
						shouldRun = true;
					}
				});
			});

			if (shouldRun) {
				scheduleVariationAssistants();
			}
		});
		observer.observe(target, {
			childList: true,
			subtree: true
		});
	}

	function initProductAssistants() {
		initSimpleAssistants();
		initVariationAssistants();
		ensureVariationNote();
		observeVariations();
		updateAllDisplays();
		toggleInlineAssistant();
	}

	$(document).on('input change keyup', '.flcw-assisted-price-input', function () {
		updateForwardDisplayByKey($(this).attr('data-flcw-price-key'));
	});

	$(document).on('input change keyup', '.flcw-target-cny', function () {
		updateReverseDisplayByKey($(this).attr('data-flcw-price-key'), $(this).val());
	});

	$(document).on('click', '.flcw-fill-inline-price', function () {
		fillPriceByKey($(this).attr('data-flcw-price-key'));
	});

	$(document.body).on(
		'woocommerce_variations_loaded woocommerce_variations_added woocommerce_variation_added',
		scheduleVariationAssistants
	);
	$(document).on(
		'click',
		'.woocommerce_variation h3, .woocommerce_variation .handlediv, .woocommerce_variation .wc-metabox-title',
		scheduleVariationAssistants
	);
	$(document).on('change', '#product-type', toggleInlineAssistant);
	$(initProductAssistants);
})(jQuery);
