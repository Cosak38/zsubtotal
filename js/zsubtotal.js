/* Copyright (C) 2026 DIPPO <contact@dippo.fr> - Licence GNU GPL v3
 * Module zSubtotal : recalcul dynamique des Sous-totaux et alignement des lignes
 * sur les colonnes réelles du tableau. Les pop-ups sont gérées dans
 * js/zsubtotal_modal.js et css/zsubtotal_modal.css (fichiers séparés). */
(function () {
	'use strict';

	// Recalcule dynamiquement chaque Sous-total HT jusqu'au Titre ou Sous-total précédent (y compris après déplacement),
	// et resynchronise le libellé « titre - Sous-total » sur le Titre réellement affiché au-dessus.
	function recalculateDomSubtotals() {
		var table = document.getElementById('tablelines');
		if (!table) return;

		var runningTotal = 0;
		var currentTitle = '';
		var rows = table.querySelectorAll('tr');

		rows.forEach(function (row) {
			var zType = row.getAttribute('data-zsubtotal-type');
			if (zType === 'title') {
				var titleCell = row.querySelector('td.zst-desc');
				currentTitle = titleCell ? titleCell.textContent.trim() : '';
				runningTotal = 0;
				return;
			}
			if (zType === 'subtotal') {
				var labelCell = row.querySelector('td.zst-desc');
				if (labelCell) {
					var strong = labelCell.querySelector('strong') || labelCell;
					// Partie propre du libellé posée en PHP (data-zst-label) : le préfixe
					// « titre - » est reconstruit depuis le Titre réellement affiché.
					var own = row.getAttribute('data-zst-label') || strong.textContent.trim();
					var expected = currentTitle ? currentTitle + ' - ' + own : own;
					if (strong.textContent !== expected) {
						// N'écrit que si la valeur change vraiment (anti-boucle observateur)
						strong.textContent = expected;
					}
				}
				var target = row.querySelector('.zsubtotal-amount');
				if (target) {
					// N'écrit que si la valeur change vraiment : réécrire le même
					// texte remplacerait le nœud et redéclencherait l'observateur
					var formatted = runningTotal.toLocaleString('fr-FR', {
						minimumFractionDigits: 2,
						maximumFractionDigits: 2
					});
					if (target.textContent !== formatted) {
						target.textContent = formatted;
					}
				}
				runningTotal = 0;
				return;
			}
			if (zType === 'text') return;

			var htCell = row.querySelector('td.linecolht');
			if (htCell) {
				var raw = htCell.textContent.replace(/\s/g, '').replace(/\u00a0/g, '').replace(/[^0-9,.-]/g, '').replace(',', '.');
				var num = parseFloat(raw);
				if (!isNaN(num)) runningTotal += num;
			}
		});
	}

	// Aligne automatiquement les lignes Titre/Sous-total/Texte sur les colonnes réelles du tableau :
	// le libellé reste en colonne Description, le montant en colonne Total HT et les icônes dans
	// les colonnes d'action à droite ; seule la cellule intermédiaire (td.zst-span) est élargie
	// pour combler l'écart entre le nombre de colonnes PHP et l'en-tête réel (marges, P.U. HT+TTC,
	// réductions, cases à cocher...).
	function normalizeColspans() {
		var table = document.getElementById('tablelines');
		if (!table) return;

		var headerRow = table.querySelector('tr.liste_titre');
		if (!headerRow) return;

		var headerCols = 0;
		headerRow.querySelectorAll('th, td').forEach(function (cell) {
			headerCols += parseInt(cell.getAttribute('colspan'), 10) || 1;
		});
		if (!headerCols) return;

		// Détecte si les lignes normales du tableau commencent par une case à cocher
		var hasCheckbox = false;
		var rows = table.querySelectorAll('tr');
		for (var r = 0; r < rows.length; r++) {
			var row = rows[r];
			if (row.getAttribute('data-zsubtotal-type')) continue;
			if (row.classList.contains('liste_titre')) continue;
			var tds = row.querySelectorAll('td');
			if (tds.length >= 3) {
				hasCheckbox = !!tds[0].querySelector('input[type="checkbox"]');
				break;
			}
		}

		rows.forEach(function (row) {
			if (!row.getAttribute('data-zsubtotal-type')) return;

			var cells = row.querySelectorAll('td');
			if (!cells.length) return;

			// Reproduit la colonne de case à cocher des autres lignes (si présente)
			if (hasCheckbox && !row.querySelector('td.zst-checkpad')) {
				var pad = document.createElement('td');
				pad.className = 'zst-checkpad';
				row.insertBefore(pad, cells[0]);
				cells = row.querySelectorAll('td');
			}

			// Seule la cellule intermédiaire marquée zst-span est ajustée
			var spanCell = row.querySelector('td.zst-span');
			if (!spanCell) return;

			var otherCols = 0;
			cells.forEach(function (cell) {
				if (cell === spanCell) return;
				otherCols += parseInt(cell.getAttribute('colspan'), 10) || 1;
			});

			var want = headerCols - otherCols;
			spanCell.setAttribute('colspan', want > 0 ? want : 1);
		});
	}

	// Recalcule et réaligne à l'ouverture et après chaque changement du tableau (déplacement natif Dolibarr inclus).
	// Pendant nos propres mutations l'observateur est débranché : c'est ce qui élimine
	// définitivement la boucle infinie (mutate -> observer -> mutate -> ...).
	function initObserver() {
		recalculateDomSubtotals();
		normalizeColspans();

		var tbody = document.querySelector('#tablelines tbody');
		if (!tbody) {
			var table = document.getElementById('tablelines');
			tbody = table ? (table.querySelector('tbody') || table) : null;
		}
		if (!tbody || !window.MutationObserver) return;

		var obs = new MutationObserver(function () {
			obs.disconnect();
			recalculateDomSubtotals();
			normalizeColspans();
			obs.observe(tbody, { childList: true, subtree: true });
		});
		obs.observe(tbody, { childList: true, subtree: true });
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initObserver);
	} else {
		initObserver();
	}
})();