/**
 * Palm Beach Realty — lead dashboard script.
 * Progressive enhancement for the private lead-management tools page:
 * confirmations before destructive actions, quick follow-up entry, and
 * CSV export. Core functionality works without JS.
 *
 * @package PalmBeach
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		/* Confirm destructive / irreversible actions. */
		document.querySelectorAll('[data-pbr-confirm]').forEach(function (el) {
			el.addEventListener('click', function (e) {
				if (!window.confirm(el.getAttribute('data-pbr-confirm'))) {
					e.preventDefault();
				}
			});
		});

		/* Quick add follow-up: prefill the datetime-local field. */
		var quick = document.querySelector('[data-pbr-quick-followup]');
		if (quick) {
			quick.addEventListener('click', function () {
				var field = document.querySelector('[name="pbr_followup[datetime]"]');
				if (!field) return;
				var now = new Date();
				now.setSeconds(0, 0);
				var pad = function (n) { return String(n).padStart(2, '0'); };
				field.value =
					now.getFullYear() + '-' +
					pad(now.getMonth() + 1) + '-' +
					pad(now.getDate()) + 'T' +
					pad(now.getHours()) + ':' +
					pad(now.getMinutes());
				field.focus();
			});
		}

		/* Status quick-select: jump to the lead's status field. */
		var statusJump = document.querySelector('[data-pbr-status-jump]');
		if (statusJump) {
			statusJump.addEventListener('click', function () {
				var target = document.querySelector('select[name="pbr_status"]');
				if (target) {
					target.scrollIntoView({ behavior: 'smooth', block: 'center' });
					target.focus();
				}
			});
		}
	});
})();
