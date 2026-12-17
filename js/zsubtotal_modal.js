/* Copyright (C) 2026 DIPPO <contact@dippo.fr> - Licence GNU GPL v3
 * Module zSubtotal : gestion des pop-ups (modale Titre/Texte, éditeur enrichi, boutons).
 * Fichier autonome : un bug de pop-up se corrige ici sans toucher au reste du module.
 * Structure en <div> + flex (pas de <table>) : les thèmes Dolibarr qui imposent
 * display:block aux <td> ne peuvent plus casser la mise en page.
 * Styles dans css/zsubtotal_modal.css ; couleurs depuis l'onglet Apparence (variables CSS). */
(function () {
	'use strict';

	function sendZSubtotalPost(actionName, contentValue, extraFields) {
		var cfg = window.zsubtotalConfig || {};
		var form = document.createElement('form');
		form.method = 'POST';
		form.action = cfg.postUrl || window.location.href;

		var fields = {
			token: cfg.token || '',
			action: actionName,
			zst_content: contentValue
		};
		Object.keys(extraFields || {}).forEach(function (k) {
			fields[k] = extraFields[k];
		});
		Object.keys(fields).forEach(function (k) {
			var inp = document.createElement('input');
			inp.type = 'hidden';
			inp.name = k;
			inp.value = fields[k];
			form.appendChild(inp);
		});

		document.body.appendChild(form);
		form.submit();
	}

	// Charge tinymce (copie de Dolibarr) une seule fois, puis appelle cb
	function loadTinyMCE(callback) {
		if (window.tinymce) { callback(); return; }
		var cfg = window.zsubtotalConfig || {};
		var existing = document.querySelector('script[data-zst-tinymce]');
		if (existing) {
			existing.addEventListener('load', function () { callback(); });
			existing.addEventListener('error', function () { callback(); });
			return;
		}
		var s = document.createElement('script');
		s.src = cfg.tinymceUrl || '';
		s.setAttribute('data-zst-tinymce', '1');
		s.onload = function () { callback(); };
		s.onerror = function () { callback(); };
		document.head.appendChild(s);
	}

	// Détruit l'éditeur courant en récupérant son contenu HTML
	function destroyEditor(editorId) {
		if (!window.tinymce) return null;
		var ed = window.tinymce.get(editorId);
		if (!ed) return null;
		var content = ed.getContent();
		ed.remove();
		return content;
	}

	function closeZSubtotalModal(overlay) {
		if (overlay._zstEditorId) { destroyEditor(overlay._zstEditorId); }
		document.removeEventListener('keydown', overlay._zstKeyHandler);
		overlay.remove();
	}

	// Modale zSubtotal, stylée par css/zsubtotal_modal.css (arrondis, marges, couleurs Apparence).
	// opts : { useEditor: bool, initialContent: html, lineid: int }
	function openZSubtotalModal(actionName, modalHeader, fieldLabel, isMultiline, opts) {
		var cfg = window.zsubtotalConfig || {};
		opts = opts || {};
		var old = document.getElementById('zsubtotal-modal-overlay');
		if (old) closeZSubtotalModal(old);

		// Variables CSS : les couleurs de l'onglet Apparence, consommées par le CSS
		var overlay = document.createElement('div');
		overlay.id = 'zsubtotal-modal-overlay';
		overlay.className = 'zst-modal-overlay';
		overlay.style.setProperty('--zst-modal-backdrop', cfg.modalBackdrop || 'rgba(0,0,0,0.4)');
		overlay.style.setProperty('--zst-modal-header-bg', cfg.modalHeaderBg || '#0f4c81');
		overlay.style.setProperty('--zst-modal-header-text', cfg.modalHeaderText || '#ffffff');
		overlay.style.setProperty('--zst-modal-body-bg', cfg.modalBodyBg || '#ffffff');
		overlay.style.setProperty('--zst-modal-border', cfg.modalBorder || '#e2e8f0');

		var box = document.createElement('div');
		box.className = 'zst-modal-box';

		var header = document.createElement('div');
		header.className = 'zst-modal-header';
		header.textContent = modalHeader || '';
		box.appendChild(header);

		var body = document.createElement('div');
		body.className = 'zst-modal-body';

		var lbl = document.createElement('label');
		lbl.className = 'zst-modal-label';
		lbl.textContent = fieldLabel || '';
		body.appendChild(lbl);

		var input = document.createElement(isMultiline ? 'textarea' : 'input');
		if (!isMultiline) input.type = 'text';
		else input.rows = 6;
		input.className = 'zst-modal-field';
		if (opts.initialContent && !opts.useEditor) input.value = opts.initialContent;
		if (!isMultiline) input.autocomplete = 'off';
		body.appendChild(input);
		box.appendChild(body);

		var footer = document.createElement('div');
		footer.className = 'zst-modal-actions';

		// Boutons en <input> avec les classes natves Dolibarr : les thèmes les stylent
		// (input.button), et le flex du CSS garantit qu'ils restent côte à côte.
		var btnCancel = document.createElement('input');
		btnCancel.type = 'button';
		btnCancel.className = 'button button-cancel';
		btnCancel.value = cfg.labelCancel || 'Annuler';

		var btnSave = document.createElement('input');
		btnSave.type = 'button';
		btnSave.className = 'button button-save';
		btnSave.value = cfg.labelSave || 'Ajouter';

		function currentValue() {
			if (opts.useEditor && window.tinymce) {
				var ed = window.tinymce.get(overlay._zstEditorId);
				if (ed) return ed.getContent();
			}
			return input.value;
		}

		function submit() {
			var val = currentValue().trim();
			if (!val) {
				input.focus();
				return;
			}
			var extra = {};
			if (opts.lineid) { extra.lineid = opts.lineid; }
			closeZSubtotalModal(overlay);
			sendZSubtotalPost(actionName, val, extra);
		}

		btnSave.onclick = submit;
		btnCancel.onclick = function () { closeZSubtotalModal(overlay); };

		overlay._zstKeyHandler = function (ev) {
			if (ev.key === 'Escape') {
				closeZSubtotalModal(overlay);
			} else if (ev.key === 'Enter' && !isMultiline) {
				ev.preventDefault();
				submit();
			}
		};
		document.addEventListener('keydown', overlay._zstKeyHandler);

		footer.appendChild(btnCancel);
		footer.appendChild(btnSave);
		box.appendChild(footer);

		overlay.appendChild(box);
		overlay.addEventListener('mousedown', function (ev) {
			if (ev.target === overlay) closeZSubtotalModal(overlay);
		});
		document.body.appendChild(overlay);

		if (opts.useEditor) {
			// Éditeur enrichi (tinyMCE livré avec Dolibarr) : repli sur la zone de
			// texte simple si l'éditeur n'est pas disponible.
			loadTinyMCE(function () {
				var value = opts.initialContent || '';
				if (!window.tinymce || !window.tinymce.init) {
					input.value = value;
					return;
				}

				// Config adaptée à la version de tinyMCE embarquée par Dolibarr
				// (v7 en Doli 24, v6 en Doli 19+, v4/v5 en plus anciens) : les noms
				// de plugins et de boutons ont changé, une mauvaise combinaison
				// fait échouer l'init et cache le champ.
				var v = parseInt(window.tinymce.majorVersion, 10) || 0;
				var conf = {
					target: input,
					height: 220,
					menubar: false,
					statusbar: false,
					branding: false,
					promotion: false,
					license_key: 'gpl',
					forced_root_block: false,
					convert_urls: false,
					entity_encoding: 'raw',
					init_instance_callback: function (ed) {
						overlay._zstEditorId = ed.id;
						overlay._zstEditorReady = true;
						ed.setContent(value);
						ed.focus();
					}
				};
				if (v >= 7) {
					conf.plugins = 'code lists table';
					conf.toolbar = 'blocks | fontsize | bold italic underline | forecolor backcolor | bullist numlist | table | code';
				} else if (v >= 6) {
					conf.plugins = 'code lists table';
					conf.toolbar = 'formatselect | fontsizeselect | bold italic underline | forecolor backcolor | bullist numlist | table | code';
				} else {
					conf.plugins = 'code lists textcolor table';
					conf.toolbar = 'formatselect | fontsizeselect | bold italic underline | forecolor backcolor | bullist numlist | table | code';
				}

				try {
					window.tinymce.init(conf);
				} catch (e) {
					input.value = value;
				}

				// Filet de sécurité : si l'éditeur n'a pas démarré en 3 s (plugin
				// manquant, licence, erreur de skin), on réaffiche la zone de
				// texte simple pour que le champ ne soit jamais vide/figé.
				setTimeout(function () {
					if (overlay._zstEditorReady || !overlay.isConnected) return;
					input.value = input.value || value;
					input.style.display = '';
					input.removeAttribute('aria-hidden');
					input.setAttribute('data-zst-fallback', '1');
				}, 3000);
			});
		}

		setTimeout(function () {
			if (window.tinymce && overlay._zstEditorId) {
				var ed = window.tinymce.get(overlay._zstEditorId);
				if (ed) { ed.focus(); return; }
			}
			input.focus();
		}, 60);
	}

	document.addEventListener('click', function (e) {
		var editBtn = e.target.closest('[data-zst-edit]');
		if (editBtn) {
			var row = editBtn.closest('tr[data-zsubtotal-type]');
			// Titre et Sous-total : on laisse le lien natif d'édition Dolibarr.
			// Seul le Texte ouvre la modale (preventDefault seulement ici).
			if (!row || row.getAttribute('data-zsubtotal-type') !== 'text') return;
			e.preventDefault();
			var descCell = row.querySelector('td.zst-desc');
			var lineid = editBtn.getAttribute('data-zst-edit');
			openZSubtotalModal('updatezsection', 'Modifier le texte libre', 'Contenu du texte libre :', true, {
				useEditor: true,
				initialContent: descCell ? descCell.innerHTML : '',
				lineid: lineid
			});
			return;
		}

		var btn = e.target.closest('[data-zsubtotal-btn]');
		if (!btn) return;
		e.preventDefault();

		var type = btn.getAttribute('data-zsubtotal-btn');
		var cfg = window.zsubtotalConfig || {};

		if (type === 'subtotal') {
			// Ajout direct en 1 clic sans popup
			sendZSubtotalPost('addzsubtitle', cfg.defaultSubtotal || 'Sous-total');
		} else if (type === 'title') {
			openZSubtotalModal('addztitle', cfg.modalTitleHeader || 'Ajouter un titre', cfg.promptTitle || 'Libellé du titre :', false);
		} else if (type === 'text') {
			openZSubtotalModal('addztext', cfg.modalTextHeader || 'Ajouter un texte', cfg.promptText || 'Contenu du texte :', true, {
				useEditor: true,
				initialContent: ''
			});
		}
	});
})();