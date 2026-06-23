(function ($) {
	'use strict';

	$(document).on('click', '.flcw-copy-inline', function () {
		var target = $($(this).data('target'));
		if (!target.length) {
			return;
		}
		target[0].select();
		if (navigator.clipboard) {
			navigator.clipboard.writeText(target.val());
		} else {
			document.execCommand('copy');
		}
	});

	$(document).on('submit', '.flcw-payment-profiles-form', function () {
		var names = [];
		var i18n = window.flcwAdmin && window.flcwAdmin.i18n ? window.flcwAdmin.i18n : {};

		$(this).find('.flcw-profile-delete-checkbox:checked').each(function () {
			names.push($(this).data('profile-name') || i18n.unnamedProfile || 'Unnamed profile');
		});

		if (!names.length) {
			return true;
		}

		return window.confirm(
			(i18n.deleteProfilesIntro || 'The selected payment profiles will be deleted after saving:') +
			'\n\n' +
			names.join('\n') +
			'\n\n' +
			(i18n.continueConfirm || 'Continue?')
		);
	});
})(jQuery);
