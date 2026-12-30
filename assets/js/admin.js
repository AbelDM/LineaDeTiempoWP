/**
 * LineaDeTiempoWP — Admin JS (Zero-jQuery Vanilla ES6+)
 * Maneja: Pestañas de Ajustes, Metaboxes, Galería wp.media, Drag & Drop en listado,
 * Generador Visual de Shortcodes con Vista Previa en Vivo, Actualizaciones y Datos de Ejemplo.
 */
(() => {
	'use strict';

	const cfg = window.ldtwpAdmin || { ajaxUrl: '', nonce: '', i18n: {} };

	const postAjax = async (action, data = {}) => {
		const params = new URLSearchParams();
		params.append('action', action);
		params.append('nonce', cfg.nonce);
		Object.entries(data).forEach(([k, v]) => {
			if (Array.isArray(v)) {
				v.forEach((item) => params.append(`${k}[]`, String(item)));
			} else {
				params.append(k, String(v));
			}
		});

		const res = await fetch(cfg.ajaxUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: params.toString(),
		});
		return res.json();
	};

	/**
	 * 1. Pestañas del panel de ajustes SaaS.
	 */
	function initSettingsTabs() {
		const shell = document.querySelector('[data-ldtwp-admin-tabs]');
		if (!shell) return;

		const tabs = Array.from(shell.querySelectorAll('[data-admin-tab]'));
		const panels = Array.from(shell.querySelectorAll('[data-admin-panel]'));
		const hiddenTab = document.getElementById('ldtwp_active_tab');
		const saveBar = shell.querySelector('.ldtwp-save-bar');

		tabs.forEach((tab) => {
			tab.addEventListener('click', () => {
				const target = tab.getAttribute('data-admin-tab');
				tabs.forEach((t) => {
					const active = t === tab;
					t.classList.toggle('is-active', active);
					t.setAttribute('aria-selected', String(active));
				});
				panels.forEach((p) => {
					p.classList.toggle('is-active', p.getAttribute('data-admin-panel') === target);
				});
				if (hiddenTab && target) hiddenTab.value = target;
				if (saveBar) saveBar.style.display = target === 'import-export' ? 'none' : 'flex';
			});
		});

		const initialActive = shell.querySelector('.ldtwp-saas-tab.is-active');
		if (initialActive && saveBar) {
			saveBar.style.display = initialActive.getAttribute('data-admin-tab') === 'import-export' ? 'none' : 'flex';
		}
	}

	/**
	 * 2. Sincronización de selectores de color HEX/RGBA y gestor de Badges.
	 */
	function initColorSync() {
		document.querySelectorAll('input[type="color"][data-sync-input]').forEach((picker) => {
			const target = document.querySelector(picker.getAttribute('data-sync-input'));
			if (!target) return;
			picker.addEventListener('input', () => {
				target.value = picker.value;
			});
			target.addEventListener('input', () => {
				if (/^#[0-9a-fA-F]{6}$/.test(target.value.trim())) {
					picker.value = target.value.trim();
				}
			});
		});

		const bindSiblingColor = (scope) => {
			scope.querySelectorAll('input[type="color"][data-sync-sibling]').forEach((picker) => {
				const textInput = picker.parentElement?.querySelector('input[type="text"]');
				if (!textInput) return;
				picker.addEventListener('input', () => {
					textInput.value = picker.value;
				});
				textInput.addEventListener('input', () => {
					if (/^#[0-9a-fA-F]{6}$/.test(textInput.value.trim())) {
						picker.value = textInput.value.trim();
					}
				});
			});
		};

		const badgesEditor = document.getElementById('ldtwp_badges_editor');
		const addBadgeBtn = document.getElementById('ldtwp_add_badge_btn');
		if (badgesEditor) {
			bindSiblingColor(badgesEditor);

			badgesEditor.addEventListener('click', (e) => {
				const rem = e.target.closest('.ldtwp-remove-badge');
				if (!rem) return;
				rem.closest('[data-badge-row]')?.remove();
			});

			addBadgeBtn?.addEventListener('click', () => {
				const idx = Date.now();
				const row = document.createElement('div');
				row.className = 'ldtwp-badge-row';
				row.setAttribute('data-badge-row', '');
				row.innerHTML = `
					<div class="ldtwp-badge-col-label">
						<label>Texto del badge</label>
						<input type="text" name="ldtwp[badges][${idx}][label]" value="NUEVO BADGE" class="ldtwp-input" required />
					</div>
					<div class="ldtwp-badge-col-color">
						<label>Color fondo</label>
						<div class="ldtwp-color-row">
							<input type="color" value="#6366f1" data-sync-sibling />
							<input type="text" name="ldtwp[badges][${idx}][color]" value="#6366f1" class="ldtwp-input" />
						</div>
					</div>
					<div class="ldtwp-badge-col-color">
						<label>Color texto</label>
						<div class="ldtwp-color-row">
							<input type="color" value="#ffffff" data-sync-sibling />
							<input type="text" name="ldtwp[badges][${idx}][text_color]" value="#ffffff" class="ldtwp-input" />
						</div>
					</div>
					<div class="ldtwp-badge-col-actions">
						<button type="button" class="ldtwp-btn ldtwp-btn-danger ldtwp-remove-badge" title="Eliminar badge">&times;</button>
					</div>
					<div class="ldtwp-badge-col-desc">
						<label>Explicación en popup (al hacer clic en este badge)</label>
						<input type="text" name="ldtwp[badges][${idx}][description]" value="" class="ldtwp-input" placeholder="Ej: Qué significa esta etiqueta para el visitante..." />
					</div>
				`;
				badgesEditor.appendChild(row);
				bindSiblingColor(row);
			});
		}
	}

	/**
	 * 3. Metaboxes con pestañas, modos Fecha/Paso, Multimedia, Íconos y Galería wp.media.
	 */
	function initMetaboxes() {
		const box = document.querySelector('[data-ldtwp-tabs]');
		if (!box) return;

		const tabs = Array.from(box.querySelectorAll('.ldtwp-metabox-tab'));
		const panels = Array.from(box.querySelectorAll('.ldtwp-metabox-panel'));

		tabs.forEach((tab) => {
			tab.addEventListener('click', () => {
				const target = tab.getAttribute('data-tab');
				tabs.forEach((t) => {
					const active = t === tab;
					t.classList.toggle('is-active', active);
					t.setAttribute('aria-selected', String(active));
				});
				panels.forEach((p) => p.classList.toggle('is-active', p.getAttribute('data-panel') === target));
			});
		});

		const dateModeSelect = box.querySelector('[data-ldtwp-date-mode]');
		if (dateModeSelect) {
			const toggleMode = () => {
				const val = dateModeSelect.value;
				box.querySelectorAll('[data-mode-group]').forEach((g) => {
					g.hidden = g.getAttribute('data-mode-group') !== val;
				});
			};
			dateModeSelect.addEventListener('change', toggleMode);
			toggleMode();
		}

		const mediaSelect = box.querySelector('[data-ldtwp-media-type]');
		if (mediaSelect) {
			const toggleMedia = () => {
				const val = mediaSelect.value;
				box.querySelectorAll('[data-media-group]').forEach((g) => {
					g.hidden = g.getAttribute('data-media-group') !== val;
				});
			};
			mediaSelect.addEventListener('change', toggleMedia);
			toggleMedia();
		}

		box.querySelectorAll('.ldtwp-icon-option input[type="radio"]').forEach((radio) => {
			radio.addEventListener('change', () => {
				box.querySelectorAll('.ldtwp-icon-option').forEach((opt) => opt.classList.remove('is-selected'));
				radio.closest('.ldtwp-icon-option')?.classList.add('is-selected');
			});
		});

		// Enlazar automáticamente el color de acento individual al Badge seleccionado.
		const badgeSelect = box.querySelector('[data-ldtwp-badge-select]');
		const accentInput = document.getElementById('ldtwp_accent_color');
		const accentPicker = document.getElementById('ldtwp_accent_color_picker');
		if (badgeSelect && accentInput) {
			const syncFromBadge = () => {
				const selected = badgeSelect.options[badgeSelect.selectedIndex];
				const badgeColor = selected?.getAttribute('data-badge-color') || '';
				if (badgeColor) {
					accentInput.value = badgeColor;
					if (accentPicker && /^#[0-9a-fA-F]{6}$/.test(badgeColor)) {
						accentPicker.value = badgeColor;
					}
				}
			};
			badgeSelect.addEventListener('change', syncFromBadge);
		}

		// Botones de media individual.
		box.querySelectorAll('[data-ldtwp-media-target]').forEach((btn) => {
			btn.addEventListener('click', () => {
				if (!window.wp || !window.wp.media) return;
				const targetInput = document.querySelector(btn.getAttribute('data-ldtwp-media-target'));
				if (!targetInput) return;
				const frame = window.wp.media({
					title: cfg.i18n.selectImage || 'Seleccionar imagen',
					button: { text: cfg.i18n.useSelected || 'Usar' },
					multiple: false,
				});
				frame.on('select', () => {
					const att = frame.state().get('selection').first().toJSON();
					if (att && att.url) targetInput.value = att.url;
				});
				frame.open();
			});
		});

		// Galería múltiple.
		const addGalBtn = document.getElementById('ldtwp_add_gallery_btn');
		const galInput = document.getElementById('ldtwp_gallery_ids');
		const galPreview = document.getElementById('ldtwp_gallery_preview');

		const syncGalleryIds = () => {
			if (!galInput || !galPreview) return;
			const ids = Array.from(galPreview.querySelectorAll('.ldtwp-gallery-item')).map((el) => el.getAttribute('data-id'));
			galInput.value = ids.filter(Boolean).join(',');
		};

		galPreview?.addEventListener('click', (e) => {
			const rem = e.target.closest('.ldtwp-gallery-remove');
			if (!rem) return;
			rem.closest('.ldtwp-gallery-item')?.remove();
			syncGalleryIds();
		});

		addGalBtn?.addEventListener('click', () => {
			if (!window.wp || !window.wp.media || !galPreview) return;
			const frame = window.wp.media({
				title: cfg.i18n.selectImages || 'Seleccionar imágenes',
				button: { text: cfg.i18n.useSelected || 'Usar selección' },
				multiple: true,
			});
			frame.on('select', () => {
				frame.state().get('selection').each((attachment) => {
					const json = attachment.toJSON();
					const thumb = json.sizes?.thumbnail?.url || json.url;
					const item = document.createElement('div');
					item.className = 'ldtwp-gallery-item';
					item.setAttribute('data-id', String(json.id));
					item.innerHTML = `<img src="${thumb}" alt="" /><button type="button" class="ldtwp-gallery-remove" aria-label="Quitar">&times;</button>`;
					galPreview.appendChild(item);
				});
				syncGalleryIds();
			});
			frame.open();
		});
	}

	/**
	 * 4. Drag & Drop nativo HTML5 para reordenar historias en la tabla del admin.
	 */
	function initDragDropTable() {
		const tbody = document.querySelector('.post-type-ldtwp_story #the-list');
		if (!tbody) return;

		let draggedRow = null;

		const rows = Array.from(tbody.querySelectorAll('tr'));
		rows.forEach((row) => {
			if (!row.querySelector('.ldtwp-drag-handle')) return;
			row.draggable = true;

			row.addEventListener('dragstart', () => {
				draggedRow = row;
				row.classList.add('ldtwp-dragging');
			});

			row.addEventListener('dragover', (e) => {
				e.preventDefault();
				if (!draggedRow || draggedRow === row) return;
				const rect = row.getBoundingClientRect();
				const after = e.clientY > rect.top + rect.height / 2;
				tbody.insertBefore(draggedRow, after ? row.nextSibling : row);
			});

			row.addEventListener('dragend', async () => {
				row.classList.remove('ldtwp-dragging');
				const orderedIds = Array.from(tbody.querySelectorAll('.ldtwp-drag-handle')).map((h) =>
					parseInt(h.getAttribute('data-post-id') || '0', 10)
				);
				const res = await postAjax('ldtwp_save_story_order', { order: orderedIds });
				if (res.success) {
					tbody.querySelectorAll('.ldtwp-order-badge').forEach((badge, idx) => {
						badge.textContent = String(idx + 1);
					});
				}
			});
		});
	}

	/**
	 * 5. Generador Visual de Shortcodes con Vista Previa en Tiempo Real y 1-Click Copy.
	 */
	function initGenerator() {
		const root = document.getElementById('ldtwp_generator_root');
		if (!root) return;

		const controls = Array.from(root.querySelectorAll('[data-gen-attr]'));
		const output = document.getElementById('ldtwp_generated_shortcode');
		const copyBtn = document.getElementById('ldtwp_copy_shortcode_btn');
		const canvas = document.getElementById('ldtwp_preview_canvas');
		const status = document.getElementById('ldtwp_preview_status');

		let timer = null;

		const collectAtts = () => {
			const atts = {};
			controls.forEach((ctrl) => {
				const key = ctrl.getAttribute('data-gen-attr');
				if (!key) return;
				if (ctrl.type === 'checkbox') {
					atts[key] = ctrl.checked ? '1' : '0';
				} else if (ctrl.value !== '') {
					atts[key] = ctrl.value;
				}
			});
			return atts;
		};

		const buildShortcode = (atts) => {
			const parts = ['[linea_tiempo'];
			Object.entries(atts).forEach(([k, v]) => {
				parts.push(`${k}="${String(v).replace(/"/g, '')}"`);
			});
			return `${parts.join(' ')}]`;
		};

		const refreshPreview = async () => {
			const atts = collectAtts();
			if (output) output.value = buildShortcode(atts);
			if (status) status.textContent = 'Actualizando vista previa...';

			try {
				const res = await postAjax('ldtwp_live_preview', { atts: JSON.stringify(atts) });
				if (res.success && res.data && canvas) {
					canvas.innerHTML = res.data.html;
					if (window.LineaDeTiempoWP) {
						window.LineaDeTiempoWP.initAll();
					}
					if (status) status.textContent = 'Vista previa actualizada';
				}
			} catch {
				if (status) status.textContent = 'Error al cargar vista previa';
			}
		};

		controls.forEach((ctrl) => {
			ctrl.addEventListener('change', () => {
				clearTimeout(timer);
				timer = setTimeout(refreshPreview, 250);
			});
		});

		if (output) output.value = buildShortcode(collectAtts());

		copyBtn?.addEventListener('click', async () => {
			if (!output) return;
			try {
				await navigator.clipboard.writeText(output.value);
			} catch {
				output.select();
				document.execCommand('copy');
			}
			const original = copyBtn.textContent;
			copyBtn.textContent = cfg.i18n.copied || '¡Copiado!';
			setTimeout(() => {
				copyBtn.textContent = original;
			}, 1800);
		});
	}

	/**
	 * 6. Botones AJAX: Buscar actualizaciones, Cargar datos de ejemplo y Restablecer ajustes.
	 */
	function initActionButtons() {
		const updateBtn = document.getElementById('ldtwp_check_updates_btn');
		const updateStatus = document.getElementById('ldtwp_update_status');
		updateBtn?.addEventListener('click', async () => {
			updateBtn.disabled = true;
			if (updateStatus) updateStatus.textContent = cfg.i18n.checkingUpdates || 'Comprobando...';
			try {
				const res = await postAjax('ldtwp_check_updates');
				if (updateStatus) {
					updateStatus.textContent = res.data?.message || 'Comprobación completada.';
				}
			} catch {
				if (updateStatus) updateStatus.textContent = 'Error de red al comprobar actualizaciones.';
			} finally {
				updateBtn.disabled = false;
			}
		});

		const sampleBtn = document.getElementById('ldtwp_load_sample_btn');
		sampleBtn?.addEventListener('click', async () => {
			if (!window.confirm(cfg.i18n.confirmSample || '¿Crear historias de ejemplo?')) return;
			sampleBtn.disabled = true;
			try {
				const res = await postAjax('ldtwp_load_sample_data');
				window.alert(res.data?.message || 'Listo.');
			} finally {
				sampleBtn.disabled = false;
			}
		});

		const resetBtn = document.getElementById('ldtwp_reset_settings_btn');
		resetBtn?.addEventListener('click', async () => {
			if (!window.confirm(cfg.i18n.confirmReset || '¿Restablecer ajustes?')) return;
			resetBtn.disabled = true;
			try {
				const res = await postAjax('ldtwp_reset_settings');
				if (res.success) {
					window.location.reload();
				}
			} finally {
				resetBtn.disabled = false;
			}
		});
	}

	document.addEventListener('DOMContentLoaded', () => {
		initSettingsTabs();
		initColorSync();
		initMetaboxes();
		initDragDropTable();
		initGenerator();
		initActionButtons();
	});
})();
