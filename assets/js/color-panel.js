(function () {
	'use strict';

	var cfg = window.atacColorPanel;
	if (!cfg) {
		return;
	}

	var state = Object.assign({}, cfg.colors);
	var panelOpen = false;
	var styleEl = null;

	function $(sel, root) {
		return (root || document).querySelector(sel);
	}

	function ensureStyleEl() {
		styleEl = document.getElementById('atac-brand-vars');
		if (!styleEl) {
			styleEl = document.createElement('style');
			styleEl.id = 'atac-brand-vars';
			document.head.appendChild(styleEl);
		}
		return styleEl;
	}

	function clampByte(value) {
		value = Math.round(value * 1e8) / 1e8;
		return Math.max(0, Math.min(255, Math.round(value)));
	}

	function hexToRgb(hex) {
		hex = String(hex || '')
			.replace('#', '')
			.toLowerCase();
		if (hex.length === 3) {
			hex = hex[0] + hex[0] + hex[1] + hex[1] + hex[2] + hex[2];
		}
		return [parseInt(hex.slice(0, 2), 16), parseInt(hex.slice(2, 4), 16), parseInt(hex.slice(4, 6), 16)];
	}

	function rgbToHex(r, g, b) {
		return (
			'#' +
			[clampByte(r), clampByte(g), clampByte(b)]
				.map(function (channel) {
					return channel.toString(16).padStart(2, '0');
				})
				.join('')
		);
	}

	function hexToRgbList(hex) {
		var rgb = hexToRgb(hex);
		return rgb[0] + ', ' + rgb[1] + ', ' + rgb[2];
	}

	function rgbToHsl(r, g, b) {
		r /= 255;
		g /= 255;
		b /= 255;
		var max = Math.max(r, g, b);
		var min = Math.min(r, g, b);
		var l = (max + min) / 2;
		if (max === min) {
			return [0, 0, l];
		}
		var d = max - min;
		var s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
		var h;
		if (max === r) {
			h = (g - b) / d + (g < b ? 6 : 0);
		} else if (max === g) {
			h = (b - r) / d + 2;
		} else {
			h = (r - g) / d + 4;
		}
		return [h / 6, s, l];
	}

	function hueToRgb(p, q, t) {
		if (t < 0) {
			t += 1;
		}
		if (t > 1) {
			t -= 1;
		}
		if (t < 1 / 6) {
			return p + (q - p) * 6 * t;
		}
		if (t < 1 / 2) {
			return q;
		}
		if (t < 2 / 3) {
			return p + (q - p) * (2 / 3 - t) * 6;
		}
		return p;
	}

	function hslToRgb(h, s, l) {
		if (s === 0) {
			var v = clampByte(l * 255);
			return [v, v, v];
		}
		var q = l < 0.5 ? l * (1 + s) : l + s - l * s;
		var p = 2 * l - q;
		return [
			clampByte(hueToRgb(p, q, h + 1 / 3) * 255),
			clampByte(hueToRgb(p, q, h) * 255),
			clampByte(hueToRgb(p, q, h - 1 / 3) * 255),
		];
	}

	function adjustLightness(hex, delta) {
		var rgb = hexToRgb(hex);
		var hsl = rgbToHsl(rgb[0], rgb[1], rgb[2]);
		hsl[2] = Math.max(0, Math.min(1, hsl[2] + delta / 100));
		var out = hslToRgb(hsl[0], hsl[1], hsl[2]);
		return rgbToHex(out[0], out[1], out[2]);
	}

	function submenuHoverColor(hex) {
		var rgb = hexToRgb(hex);
		var hsl = rgbToHsl(rgb[0], rgb[1], rgb[2]);
		if (hsl[1] >= 0.12) {
			hsl[1] = Math.max(hsl[1], 0.35);
		}
		hsl[2] = Math.min(0.82, Math.max(hsl[2] + 0.28, 0.62));
		var out = hslToRgb(hsl[0], hsl[1], hsl[2]);
		return rgbToHex(out[0], out[1], out[2]);
	}

	function deriveTokens(colors) {
		var dark10 = adjustLightness(colors.primary_button, -10);
		var dark20 = adjustLightness(colors.primary_button, -20);
		return {
			submenuBg: adjustLightness(colors.menu_bg, -7),
			adminbarSubmenuBg: adjustLightness(colors.admin_bar, -7),
			submenuHover: submenuHoverColor(colors.menu_highlight),
			primaryRgb: hexToRgbList(colors.primary_button),
			primaryDark10: dark10,
			primaryDark10Rgb: hexToRgbList(dark10),
			primaryDark20: dark20,
			primaryDark20Rgb: hexToRgbList(dark20),
		};
	}

	function buildCss(colors, apply) {
		var tokens = deriveTokens(colors);
		var vars =
			':root{--atac-menu-bg:' +
			colors.menu_bg +
			';--atac-menu-text:' +
			colors.menu_text +
			';--atac-menu-highlight:' +
			colors.menu_highlight +
			';--atac-admin-bar:' +
			colors.admin_bar +
			';--atac-primary:' +
			colors.primary_button +
			';--atac-link:' +
			colors.link +
			';--atac-submenu-bg:' +
			tokens.submenuBg +
			';--atac-adminbar-submenu-bg:' +
			tokens.adminbarSubmenuBg +
			';--atac-submenu-hover:' +
			tokens.submenuHover +
			';--atac-primary-rgb:' +
			tokens.primaryRgb +
			';--atac-primary-dark-10:' +
			tokens.primaryDark10 +
			';--atac-primary-dark-10-rgb:' +
			tokens.primaryDark10Rgb +
			';--atac-primary-dark-20:' +
			tokens.primaryDark20 +
			';--atac-primary-dark-20-rgb:' +
			tokens.primaryDark20Rgb +
			';}';

		if (!apply) {
			return vars;
		}

		// Keep this rule block identical to ATAC_Brand_Colors::build_css().
		return (
			vars +
			':root,body,body[class*="admin-color-"]{--wp-admin-theme-color:var(--atac-primary);--wp-admin-theme-color--rgb:var(--atac-primary-rgb);--wp-admin-theme-color-darker-10:var(--atac-primary-dark-10);--wp-admin-theme-color-darker-10--rgb:var(--atac-primary-dark-10-rgb);--wp-admin-theme-color-darker-20:var(--atac-primary-dark-20);--wp-admin-theme-color-darker-20--rgb:var(--atac-primary-dark-20-rgb)}' +
			'#wpadminbar{background:var(--atac-admin-bar)!important}' +
			'#wpadminbar .ab-item,#wpadminbar a.ab-item,#wpadminbar>#wp-toolbar span.ab-label,#wpadminbar>#wp-toolbar span.noticon{color:#fff!important}' +
			'#wpadminbar .menupop .ab-sub-wrapper,#wpadminbar .quicklinks .menupop ul.ab-sub-secondary,#wpadminbar .quicklinks .menupop ul.ab-sub-secondary .ab-submenu,#wpadminbar:not(.mobile) .ab-top-menu>li:hover,#wpadminbar.nojs .ab-top-menu>li.menupop:hover,#wpadminbar .ab-top-menu>li.menupop.hover{background:var(--atac-adminbar-submenu-bg)!important}' +
			'#wpadminbar:not(.mobile) .ab-top-menu>li:hover>.ab-item,#wpadminbar .quicklinks .menupop ul li a:hover,#wpadminbar .quicklinks .menupop ul li a:focus{color:var(--atac-submenu-hover)!important}' +
			'#adminmenuback,#adminmenuwrap,#adminmenu{background:var(--atac-menu-bg)!important}' +
			'#adminmenu a{color:var(--atac-menu-text)!important}' +
			'#adminmenu div.wp-menu-image:before{color:var(--atac-menu-text)!important}' +
			'#adminmenu li.menu-top:hover,#adminmenu li.opensub>a.menu-top,#adminmenu li>a.menu-top:focus{background:var(--atac-menu-highlight)!important;color:#fff!important}' +
			'#adminmenu li.wp-has-current-submenu a.wp-has-current-submenu,#adminmenu li.current a.menu-top,#adminmenu .wp-menu-arrow,#adminmenu .wp-has-current-submenu .wp-submenu .wp-submenu-head{background:var(--atac-menu-highlight)!important}' +
			'#adminmenu .wp-submenu,#adminmenu .wp-has-current-submenu .wp-submenu,#adminmenu .wp-has-current-submenu.opensub .wp-submenu,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu{background:var(--atac-submenu-bg)!important}' +
			'#adminmenu li.wp-has-submenu.wp-not-current-submenu.opensub:hover:after,#adminmenu li.wp-has-submenu.wp-not-current-submenu:focus-within:after{border-right-color:var(--atac-submenu-bg)!important}' +
			'#adminmenu .wp-submenu a,#adminmenu .wp-has-current-submenu .wp-submenu a,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu a,#adminmenu .wp-submenu .wp-submenu-head{color:var(--atac-menu-text)!important}' +
			'#adminmenu .wp-submenu a:hover,#adminmenu .wp-submenu a:focus,#adminmenu .wp-has-current-submenu .wp-submenu a:hover,#adminmenu .wp-has-current-submenu .wp-submenu a:focus,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu a:hover,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu a:focus{color:var(--atac-submenu-hover)!important}' +
			'#adminmenu .wp-submenu li.current a,#adminmenu a.wp-has-current-submenu:focus+.wp-submenu li.current a,#adminmenu .wp-has-current-submenu.opensub .wp-submenu li.current a{color:#fff!important}' +
			'#adminmenu .wp-submenu li.current a:hover,#adminmenu .wp-submenu li.current a:focus{color:var(--atac-submenu-hover)!important}' +
			'body.wp-core-ui .button-primary{background:var(--atac-primary)!important;border-color:var(--atac-primary)!important;color:#fff!important}' +
			'body.wp-core-ui .button-primary:hover,body.wp-core-ui .button-primary:focus{background:var(--atac-primary-dark-10)!important;border-color:var(--atac-primary-dark-10)!important;color:#fff!important}' +
			'body.wp-core-ui .button-primary:active{background:var(--atac-primary-dark-20)!important;border-color:var(--atac-primary-dark-20)!important}' +
			'body.wp-core-ui .button:not(.button-primary):not(.button-link):not(:disabled):not(.disabled),body.wp-core-ui .button-secondary:not(:disabled):not(.disabled),.wrap .page-title-action{color:var(--atac-primary)!important;border-color:var(--atac-primary)!important}' +
			'body.wp-core-ui .button:not(.button-primary):not(.button-link):not(:disabled):not(.disabled):hover,body.wp-core-ui .button-secondary:not(:disabled):not(.disabled):hover,.wrap .page-title-action:hover,body.wp-core-ui .button:not(.button-primary):not(.button-link):not(:disabled):not(.disabled):active,body.wp-core-ui .button-secondary:not(:disabled):not(.disabled):active,.wrap .page-title-action:active{color:var(--atac-primary-dark-20)!important;border-color:var(--atac-primary-dark-20)!important}' +
			'.wp-core-ui .button-link,.wp-core-ui .button.button-link{color:var(--atac-link)!important}' +
			'.wp-core-ui .button-link:hover,.wp-core-ui .button.button-link:hover,.wp-core-ui .button-link:active,.wp-core-ui .button.button-link:active{color:var(--atac-primary-dark-20)!important}' +
			'a,body a{color:var(--atac-link)}' +
			'div.notice a,div.error a,div.updated a,.notice a{color:var(--atac-link)!important}' +
			'div.notice a:hover,div.error a:hover,div.updated a:hover,.notice a:hover{color:var(--atac-primary-dark-10)!important}' +
			'.notice.notice-info,.notice-info{border-left-color:var(--atac-primary)!important}' +
			'.row-actions span.delete a,.row-actions span.trash a,.row-actions span.spam a,.plugins a.delete,#all-plugins-table .plugins a.delete,#search-plugins-table .plugins a.delete,.submitbox .submitdelete,#media-items a.delete,#media-items a.delete-permanently,#nav-menu-footer .menu-delete,#delete-link a.delete,a#remove-post-thumbnail,.wp-core-ui .button-link.button-link-delete,.wp-core-ui .delete-link,.media-modal .delete-attachment,.media-modal .trash-attachment{color:#b32d2e!important}' +
			'#adminmenu .awaiting-mod,#adminmenu .update-plugins{background:var(--atac-primary)!important}' +
			'input[type="checkbox"]:checked,input[type="radio"]:checked{background-color:var(--atac-primary);border-color:var(--atac-primary)}'
		);
	}

	function isDefault(colors) {
		var d = cfg.defaults;
		return (
			colors.menu_bg === d.menu_bg &&
			colors.menu_text === d.menu_text &&
			colors.menu_highlight === d.menu_highlight &&
			colors.admin_bar === d.admin_bar &&
			colors.primary_button === d.primary_button &&
			colors.link === d.link
		);
	}

	function applyPreview(colors) {
		ensureStyleEl().textContent = buildCss(colors, !isDefault(colors));
		updateFab(colors);
		syncInputs(colors);
		markActivePreset(colors);
	}

	function updateFab(colors) {
		var fab = $('#atac-color-fab');
		if (!fab) {
			return;
		}
		fab.style.background = colors.menu_highlight || colors.primary_button || '#1d2327';
	}

	function syncInputs(colors) {
		Object.keys(cfg.labels).forEach(function (key) {
			var colorInput = document.getElementById('atac-color-' + key);
			var textInput = document.getElementById('atac-hex-' + key);
			if (colorInput) {
				colorInput.value = normalizeHex(colors[key]);
			}
			if (textInput) {
				textInput.value = normalizeHex(colors[key]);
			}
		});
	}

	function normalizeHex(value) {
		if (!value) {
			return '#000000';
		}
		value = String(value).trim();
		if (/^#[0-9a-fA-F]{3}$/.test(value)) {
			return (
				'#' +
				value[1] +
				value[1] +
				value[2] +
				value[2] +
				value[3] +
				value[3]
			).toLowerCase();
		}
		if (/^#[0-9a-fA-F]{6}$/.test(value)) {
			return value.toLowerCase();
		}
		return '#000000';
	}

	function markActivePreset(colors) {
		var buttons = document.querySelectorAll('.atac-preset');
		buttons.forEach(function (btn) {
			var id = btn.getAttribute('data-preset');
			var preset = cfg.presets[id];
			var match = preset && JSON.stringify(preset.colors) === JSON.stringify(colors);
			btn.classList.toggle('is-active', !!match);
		});
	}

	function setStatus(message, isError) {
		var el = $('.atac-panel-status');
		if (!el) {
			return;
		}
		el.textContent = message || '';
		el.classList.toggle('is-error', !!isError);
	}

	function buildPanel() {
		var root = document.getElementById('atac-color-root');
		if (!root || root.dataset.ready) {
			return;
		}
		root.hidden = false;
		root.dataset.ready = '1';

		var fab = document.createElement('button');
		fab.type = 'button';
		fab.id = 'atac-color-fab';
		fab.setAttribute('aria-label', cfg.i18n.openAria);
		fab.innerHTML =
			'<svg viewBox="0 0 24 24" aria-hidden="true"><path fill="#fff" d="M12 3a9 9 0 0 0 0 18c.7 0 1.2-.5 1.2-1.2 0-.3-.1-.6-.3-.8-.2-.2-.3-.5-.3-.8 0-.7.5-1.2 1.2-1.2H16a5 5 0 0 0 0-10h-.5A9 9 0 0 0 12 3zm-5.5 9a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm3-4a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm5 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3zm3 4a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z"/></svg>';
		fab.addEventListener('click', togglePanel);

		var panel = document.createElement('div');
		panel.id = 'atac-color-panel';
		panel.hidden = true;
		panel.setAttribute('role', 'dialog');
		panel.setAttribute('aria-modal', 'false');
		panel.setAttribute('aria-label', cfg.i18n.title);

		var presetHtml = Object.keys(cfg.presets)
			.map(function (id) {
				var p = cfg.presets[id];
				var swatches = ['menu_bg', 'menu_highlight', 'primary_button', 'link']
					.map(function (k) {
						return '<span style="background:' + p.colors[k] + '"></span>';
					})
					.join('');
				return (
					'<button type="button" class="atac-preset" data-preset="' +
					id +
					'">' +
					'<span class="atac-preset-label">' +
					escapeHtml(p.label) +
					'</span>' +
					'<span class="atac-preset-swatches">' +
					swatches +
					'</span>' +
					'</button>'
				);
			})
			.join('');

		var fieldsHtml = Object.keys(cfg.labels)
			.map(function (key) {
				return (
					'<div class="atac-field">' +
					'<label for="atac-color-' +
					key +
					'">' +
					escapeHtml(cfg.labels[key]) +
					'</label>' +
					'<div class="atac-field-controls">' +
					'<input type="color" id="atac-color-' +
					key +
					'" data-key="' +
					key +
					'" value="' +
					normalizeHex(state[key]) +
					'" />' +
					'<input type="text" id="atac-hex-' +
					key +
					'" data-key="' +
					key +
					'" maxlength="7" value="' +
					normalizeHex(state[key]) +
					'" />' +
					'</div></div>'
				);
			})
			.join('');

		panel.innerHTML =
			'<div class="atac-panel-header">' +
			'<div><h2>' +
			escapeHtml(cfg.i18n.title) +
			'</h2><p>' +
			escapeHtml(cfg.i18n.subtitle) +
			'</p></div>' +
			'<button type="button" class="atac-panel-close" aria-label="' +
			escapeHtml(cfg.i18n.close) +
			'">×</button>' +
			'</div>' +
			'<div class="atac-panel-body">' +
			'<div class="atac-panel-section-title">' +
			escapeHtml(cfg.i18n.starters) +
			'</div>' +
			'<div class="atac-presets">' +
			presetHtml +
			'</div>' +
			'<div class="atac-panel-section-title">' +
			escapeHtml(cfg.i18n.yourColors) +
			'</div>' +
			'<div class="atac-fields">' +
			fieldsHtml +
			'</div>' +
			'<div class="atac-panel-actions">' +
			'<button type="button" class="button button-primary" id="atac-save-colors">' +
			escapeHtml(cfg.i18n.save) +
			'</button>' +
			'<button type="button" class="button" id="atac-reset-colors">' +
			escapeHtml(cfg.i18n.reset) +
			'</button>' +
			'</div>' +
			'<div class="atac-panel-status" aria-live="polite"></div>' +
			'</div>';

		root.appendChild(fab);
		root.appendChild(panel);

		panel.querySelector('.atac-panel-close').addEventListener('click', closePanel);

		panel.querySelectorAll('.atac-preset').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var id = btn.getAttribute('data-preset');
				state = Object.assign({}, cfg.presets[id].colors);
				applyPreview(state);
				setStatus('');
			});
		});

		panel.querySelectorAll('input[type="color"]').forEach(function (input) {
			input.addEventListener('input', function () {
				var key = input.getAttribute('data-key');
				state[key] = normalizeHex(input.value);
				applyPreview(state);
				setStatus('');
			});
		});

		panel.querySelectorAll('input[type="text"]').forEach(function (input) {
			input.addEventListener('change', function () {
				var key = input.getAttribute('data-key');
				var hex = normalizeHex(input.value);
				state[key] = hex;
				applyPreview(state);
				setStatus('');
			});
		});

		$('#atac-save-colors').addEventListener('click', saveColors);
		$('#atac-reset-colors').addEventListener('click', resetColors);

		document.addEventListener('keydown', function (event) {
			if (event.key === 'Escape' && panelOpen) {
				closePanel();
			}
		});

		var settingsBtn = document.getElementById('atac-open-color-panel');
		if (settingsBtn) {
			settingsBtn.addEventListener('click', openPanel);
		}

		applyPreview(state);
	}

	function escapeHtml(str) {
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function openPanel() {
		var panel = $('#atac-color-panel');
		if (!panel) {
			return;
		}
		panel.hidden = false;
		panelOpen = true;
		setStatus('');
	}

	function closePanel() {
		var panel = $('#atac-color-panel');
		if (!panel) {
			return;
		}
		panel.hidden = true;
		panelOpen = false;
	}

	function togglePanel() {
		if (panelOpen) {
			closePanel();
		} else {
			openPanel();
		}
	}

	function post(action, extra) {
		var body = new FormData();
		body.append('action', action);
		body.append('nonce', cfg.nonce);
		if (extra) {
			Object.keys(extra).forEach(function (k) {
				body.append(k, extra[k]);
			});
		}
		return fetch(cfg.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body,
		}).then(function (res) {
			return res.json();
		});
	}

	function saveColors() {
		var btn = $('#atac-save-colors');
		btn.disabled = true;
		btn.textContent = cfg.i18n.saving;
		post('atac_save_brand_colors', { colors: JSON.stringify(state) })
			.then(function (json) {
				if (!json || !json.success) {
					throw new Error('save failed');
				}
				state = Object.assign({}, json.data.colors);
				cfg.colors = state;
				ensureStyleEl().textContent = json.data.css;
				applyPreview(state);
				setStatus(cfg.i18n.saved, false);
			})
			.catch(function () {
				setStatus(cfg.i18n.error, true);
			})
			.finally(function () {
				btn.disabled = false;
				btn.textContent = cfg.i18n.save;
			});
	}

	function resetColors() {
		post('atac_reset_brand_colors')
			.then(function (json) {
				if (!json || !json.success) {
					throw new Error('reset failed');
				}
				state = Object.assign({}, json.data.colors);
				cfg.colors = state;
				ensureStyleEl().textContent = json.data.css;
				applyPreview(state);
				setStatus(cfg.i18n.resetDone, false);
			})
			.catch(function () {
				setStatus(cfg.i18n.error, true);
			});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', buildPanel);
	} else {
		buildPanel();
	}
})();
