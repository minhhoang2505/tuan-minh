(function () {
	'use strict';

	document.addEventListener('submit', function (e) {
		const form = e.target;
		if (!form || form.name !== 'form-buy-now-course') {
			return;
		}

		e.preventDefault();

		const elThimLoginPopup = document.querySelector('.thim-login-popup .login');
		if (
			elThimLoginPopup &&
			typeof lpWoo !== 'undefined' &&
			'yes' !== lpWoo.woo_enable_signup_and_login_from_checkout &&
			'yes' !== lpWoo.woocommerce_enable_guest_checkout &&
			typeof lpData !== 'undefined' &&
			parseInt(lpData.user_id, 10) === 0
		) {
			elThimLoginPopup.click();
			return;
		}

		if (typeof lpWoo === 'undefined') {
			return;
		}

		const btn = form.querySelector('.custom-lp-btn-buy-now');
		if (btn) {
			btn.disabled = true;
			btn.classList.add('loading');
		}

		const wrapper = form.closest('.wrap-btn-add-course-to-cart');
		if (wrapper) {
			const oldError = wrapper.querySelector('.custom-lp-buy-now-error');
			if (oldError) {
				oldError.remove();
			}
		}

		const lang =
			typeof lpData !== 'undefined' && lpData.urlParams && lpData.urlParams.lang
				? '?lang=' + encodeURIComponent(lpData.urlParams.lang)
				: '';

		const formData = new FormData(form);
		formData.append('action', 'lpWooAddItemToCart');
		formData.append('nonce', lpWoo.nonce);
		formData.append('buy_now', '1');

		fetch(lpWoo.url_ajax + lang, {
			method: 'POST',
			body: formData,
		})
			.then(function (res) {
				return res.json();
			})
			.then(function (dataObj) {
				if (dataObj && dataObj.data && dataObj.data.redirect_to) {
					window.location.href = dataObj.data.redirect_to;
					return;
				}

				if (wrapper && dataObj && dataObj.message) {
					const errorEl = document.createElement('div');
					errorEl.className = 'custom-lp-buy-now-error';
					errorEl.innerHTML = dataObj.message;
					wrapper.appendChild(errorEl);
				}

				if (btn) {
					btn.disabled = false;
					btn.classList.remove('loading');
				}
			})
			.catch(function (err) {
				console.error(err);
				if (btn) {
					btn.disabled = false;
					btn.classList.remove('loading');
				}
			});
	});
})();
