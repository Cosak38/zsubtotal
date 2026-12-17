<?php
/* Copyright (C) 2026 DIPPO <contact@dippo.fr>
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Module zSubtotal : Hooks d'affichage des boutons natifs Dolibarr, rendu des Titres (82), Textes (83) et Sous-totaux (84) à l'écran, en PDF et en ODT. */

dol_include_once('/zsubtotal/class/zsubtotal.class.php');

class ActionsZSubtotal
{
	private DoliDB $db;

	/**
	 * Constructeur de la classe de hooks zSubtotal.
	 *
	 * @param DoliDB $db Gestionnaire de base de données Dolibarr
	 */
	public function __construct(DoliDB $db)
	{
		$this->db = $db;
	}

	/**
	 * Retourne la configuration technique selon le type de document Dolibarr actif.
	 *
	 * @param CommonObject $object Document Dolibarr courant
	 * @return array|null Configuration du document ou null si non géré/désactivé
	 */
	private function getDocumentConfig($object): ?array
	{
		global $user;

		if (!is_object($object) || empty($object->element)) return null;

		$map = array(
			'propal'            => array('module' => 'propal', 'const' => 'ZSUBTOTAL_ENABLE_PROPAL', 'table' => MAIN_DB_PREFIX . 'propaldet', 'fk' => 'fk_propal', 'desc_field' => 'description', 'can_edit' => $user->hasRight('propal', 'creer') && ((int) ($object->statut ?? $object->status ?? 0) === 0), 'has_amount' => true),
			'supplier_proposal' => array('module' => 'supplier_proposal', 'const' => 'ZSUBTOTAL_ENABLE_SUPPLIER_PROPOSAL', 'table' => MAIN_DB_PREFIX . 'supplier_proposaldet', 'fk' => 'fk_supplier_proposal', 'desc_field' => 'description', 'can_edit' => $user->hasRight('supplier_proposal', 'creer') && ((int) ($object->statut ?? $object->status ?? 0) === 0), 'has_amount' => true),
			'commande'          => array('module' => 'commande', 'const' => 'ZSUBTOTAL_ENABLE_ORDER', 'table' => MAIN_DB_PREFIX . 'commandedet', 'fk' => 'fk_commande', 'desc_field' => 'description', 'can_edit' => $user->hasRight('commande', 'creer') && ((int) ($object->statut ?? $object->status ?? 0) === 0), 'has_amount' => true),
			'order_supplier'    => array('module' => 'fournisseur', 'const' => 'ZSUBTOTAL_ENABLE_SUPPLIER_ORDER', 'table' => MAIN_DB_PREFIX . 'commande_fournisseurdet', 'fk' => 'fk_commande', 'desc_field' => 'description', 'can_edit' => ($user->hasRight('fournisseur', 'commande', 'creer') || $user->hasRight('supplier_order', 'creer')) && ((int) ($object->statut ?? $object->status ?? 0) === 0), 'has_amount' => true),
			'facture'           => array('module' => 'facture', 'const' => 'ZSUBTOTAL_ENABLE_FACTURE', 'table' => MAIN_DB_PREFIX . 'facturedet', 'fk' => 'fk_facture', 'desc_field' => 'description', 'can_edit' => $user->hasRight('facture', 'creer') && ((int) ($object->statut ?? $object->status ?? 0) === 0), 'has_amount' => true),
			'invoice_supplier'  => array('module' => 'fournisseur', 'const' => 'ZSUBTOTAL_ENABLE_SUPPLIER_INVOICE', 'table' => MAIN_DB_PREFIX . 'facture_fourn_det', 'fk' => 'fk_facture_fourn', 'desc_field' => 'description', 'can_edit' => ($user->hasRight('fournisseur', 'facture', 'creer') || $user->hasRight('supplier_invoice', 'creer')) && ((int) ($object->statut ?? $object->status ?? 0) === 0), 'has_amount' => true),
			'contrat'           => array('module' => 'contrat', 'const' => 'ZSUBTOTAL_ENABLE_CONTRAT', 'table' => MAIN_DB_PREFIX . 'contratdet', 'fk' => 'fk_contrat', 'desc_field' => 'description', 'can_edit' => $user->hasRight('contrat', 'creer'), 'has_amount' => true),
			'project'           => array('module' => 'projet', 'const' => 'ZSUBTOTAL_ENABLE_PROJECT', 'table' => MAIN_DB_PREFIX . 'projet_task', 'fk' => 'fk_projet', 'desc_field' => 'label', 'can_edit' => $user->hasRight('projet', 'creer'), 'has_amount' => false),
			'fichinter'         => array('module' => 'ficheinter', 'const' => 'ZSUBTOTAL_ENABLE_FICHINTER', 'table' => MAIN_DB_PREFIX . 'fichinterdet', 'fk' => 'fk_fichinter', 'desc_field' => 'description', 'can_edit' => $user->hasRight('ficheinter', 'creer') && ((int) ($object->statut ?? $object->status ?? 0) === 0), 'has_amount' => false),
		);

		$el = $object->element;
		if (!isset($map[$el])) return null;
		$cfg = $map[$el];
		return (isModEnabled($cfg['module']) && getDolGlobalInt($cfg['const'])) ? $cfg : null;
	}

	/**
	 * Vérifie qu'une ligne appartient bien au document courant et correspond à un élément zSubtotal.
	 */
	private function isOwnLine($object, array $cfg, int $lineid): bool
	{
		if ($object->element === 'project') {
			$sql = "SELECT rowid FROM " . $cfg['table'] . " WHERE rowid = " . $lineid . " AND fk_projet = " . ((int) $object->id) . " AND (ref LIKE 'ZSEC-%' OR ref LIKE 'ZSUB-%' OR ref LIKE 'ZTXT-%')";
		} else {
			$sql = "SELECT rowid FROM " . $cfg['table'] . " WHERE rowid = " . $lineid . " AND " . $cfg['fk'] . " = " . ((int) $object->id) . " AND special_code IN (" . ZSubtotal::CODE_TITLE . ", " . ZSubtotal::CODE_SUBTITLE . ", " . ZSubtotal::CODE_TEXT . ")";
		}
		$resql = $this->db->query($sql);
		if ($resql) {
			$ok = ($this->db->num_rows($resql) > 0);
			$this->db->free($resql);
			return $ok;
		}
		return false;
	}

	/**
	 * Hook doActions : gère l'ajout (Titre, Sous-total en 1 clic, Texte), la modification et la suppression.
	 */
	public function doActions($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $user;

		$cfg = $this->getDocumentConfig($object);
		if (!$cfg) return 0;

		$langs->load('zsubtotal@zsubtotal');
		$requested = GETPOST('action', 'aZ09');
		$helper = new ZSubtotal($this->db);

		if ($cfg['has_amount'] && is_array($object->lines)) {
			$helper->refreshAllSubtotals($object, $cfg);
		}

		if (in_array($requested, array('addztitle', 'addzsubtitle', 'addztext'), true)) {
			if (!$cfg['can_edit']) accessforbidden();
			$content = trim(GETPOST('zst_content', 'restricthtml'));
			if ($content === '' && $requested === 'addzsubtitle') {
				$content = $langs->transnoentities('ZSubtotalDefaultSubtotal');
			}
			if ($content === '') {
				setEventMessages($langs->trans('ZSubtotalErrorContent'), null, 'errors');
			} else {
				$code = ($requested === 'addztitle') ? ZSubtotal::CODE_TITLE : (($requested === 'addzsubtitle') ? ZSubtotal::CODE_SUBTITLE : ZSubtotal::CODE_TEXT);
				if ($helper->addLine($object, $cfg, $content, $code, $user) > 0) {
					$msg = ($code === ZSubtotal::CODE_TITLE) ? 'ZSubtotalTitleAdded' : (($code === ZSubtotal::CODE_SUBTITLE) ? 'ZSubtotalSubtotalAdded' : 'ZSubtotalTextAdded');
					setEventMessages($langs->trans($msg), null, 'mesgs');
				}
			}
			header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '&zstrefresh=' . dol_now());
			exit;
		}

		if ($requested === 'updatezsection') {
			if (!$cfg['can_edit']) accessforbidden();
			$lineid = GETPOSTINT('lineid');
			$content = trim(GETPOST('zst_content', 'restricthtml'));
			if ($content === '' || !$this->isOwnLine($object, $cfg, $lineid)) {
				setEventMessages($langs->trans('ZSubtotalErrorContent'), null, 'errors');
			} else {
				$sql = "UPDATE " . $cfg['table'] . " SET " . $cfg['desc_field'] . " = '" . $this->db->escape($content) . "' WHERE rowid = " . $lineid;
				if ($this->db->query($sql)) {
					if (method_exists($object, 'fetch_lines')) $object->fetch_lines();
					$helper->refreshAllSubtotals($object, $cfg);
					setEventMessages($langs->trans('ZSubtotalSectionUpdated'), null, 'mesgs');
				}
			}
			header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '&zstrefresh=' . dol_now());
			exit;
		}

		if ($requested === 'deletezsection') {
			if (!$cfg['can_edit']) accessforbidden();
			$lineid = GETPOSTINT('lineid');
			if ($this->isOwnLine($object, $cfg, $lineid)) {
				$sql = "DELETE FROM " . $cfg['table'] . " WHERE rowid = " . $lineid . " AND " . $cfg['fk'] . " = " . ((int) $object->id);
				if ($this->db->query($sql)) {
					if (method_exists($object, 'fetch_lines')) $object->fetch_lines();
					$helper->refreshAllSubtotals($object, $cfg);
					setEventMessages($langs->trans('ZSubtotalSectionDeleted'), null, 'mesgs');
				}
			}
			header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . ((int) $object->id) . '&zstrefresh=' . dol_now());
			exit;
		}

		return 0;
	}

	/**
	 * URL de tinyMCE embarqué par Dolibarr.
	 * Doli 24+ le place sous public/includes/ (includes/ étant protégé par .htaccess),
	 * les versions antérieures sous includes/ : on teste les deux emplacements.
	 */
	private function getTinyMceUrl(): string
	{
		if (file_exists(DOL_DOCUMENT_ROOT . '/public/includes/tinymce/tinymce/tinymce.min.js')) {
			return DOL_URL_ROOT . '/public/includes/tinymce/tinymce/tinymce.min.js';
		}
		if (file_exists(DOL_DOCUMENT_ROOT . '/includes/tinymce/tinymce/tinymce.min.js')) {
			return dol_buildpath('/includes/tinymce/tinymce/tinymce.min.js', 1);
		}
		return '';
	}

	/**
	 * Hook addMoreActionsButtons : boutons Titre / Sous-total / Texte + config JS.
	 */
	public function addMoreActionsButtons($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		$cfg = $this->getDocumentConfig($object);
		if (!$cfg || !$cfg['can_edit']) return 0;

		$langs->load('zsubtotal@zsubtotal');
		$selfUrl = htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '?id=' . ((int) $object->id);

		print '<link rel="stylesheet" href="' . dol_buildpath('/zsubtotal/css/zsubtotal.css', 1) . '?v=4">';
		print '<link rel="stylesheet" href="' . dol_buildpath('/zsubtotal/css/zsubtotal_modal.css', 1) . '?v=2">';
		print '<script>';
		print 'window.zsubtotalConfig = ' . json_encode(array(
			'postUrl'          => $selfUrl,
			'token'            => newToken(),
			'defaultSubtotal'  => $langs->transnoentities('ZSubtotalDefaultSubtotal'),
			'modalTitleHeader' => $langs->transnoentities('ZSubtotalModalTitleHeader'),
			'modalTextHeader'  => $langs->transnoentities('ZSubtotalModalTextHeader'),
			'promptTitle'      => $langs->transnoentities('ZSubtotalPromptTitle'),
			'promptText'       => $langs->transnoentities('ZSubtotalPromptText'),
			'labelSave'        => $langs->transnoentities('Add'),
			'labelCancel'      => $langs->transnoentities('Cancel'),
			'modalHeaderBg'    => getDolGlobalString('ZSUBTOTAL_MODAL_HEADER_BG', '#0f4c81'),
			'modalHeaderText'  => getDolGlobalString('ZSUBTOTAL_MODAL_HEADER_TEXT', '#ffffff'),
			'modalBodyBg'      => getDolGlobalString('ZSUBTOTAL_MODAL_BODY_BG', '#ffffff'),
			'modalBackdrop'    => getDolGlobalString('ZSUBTOTAL_MODAL_BACKDROP', 'rgba(0,0,0,0.4)'),
			'modalBorder'      => getDolGlobalString('ZSUBTOTAL_MODAL_BORDER', '#e2e8f0'),
			'tinymceUrl'       => $this->getTinyMceUrl(),
		)) . ';';
		print '</script>';
		print '<script src="' . dol_buildpath('/zsubtotal/js/zsubtotal.js', 1) . '?v=16"></script>';
		print '<script src="' . dol_buildpath('/zsubtotal/js/zsubtotal_modal.js', 1) . '?v=3"></script>';

		print '<a class="butAction" href="#" data-zsubtotal-btn="title">' . dol_escape_htmltag($langs->trans('ZSubtotalAddTitle')) . '</a>';
		if ($cfg['has_amount']) {
			print '<a class="butAction" href="#" data-zsubtotal-btn="subtotal">' . dol_escape_htmltag($langs->trans('ZSubtotalAddSubtotal')) . '</a>';
		}
		print '<a class="butAction" href="#" data-zsubtotal-btn="text">' . dol_escape_htmltag($langs->trans('ZSubtotalAddText')) . '</a>';

		return 0;
	}

	/**
	 * Hook printObjectLine : affiche les lignes Titre (82), Sous-total (84) et Texte (83)
	 * dans les colonnes natives Dolibarr : libelle en colonne Description, montant du
	 * sous-total en colonne Total HT, icones modifier/supprimer/deplacer dans les
	 * colonnes d'action a droite (alignees avec les autres lignes). Les largeurs de
	 * colonnes intermediaires sont recalees par js/zsubtotal.js sur l'en-tete reel du
	 * tableau (le nombre de colonnes varie selon les options et les documents) ; en
	 * secours sans JS, colspan=1 n'engloutit jamais la page.
	 */
	public function printObjectLine($parameters, &$object, &$action, $hookmanager)
	{
		global $langs, $conf;

		$cfg = $this->getDocumentConfig($object);
		if (!$cfg) return 0;

		$line = $parameters['line'] ?? null;
		if (!is_object($line)) return 0;

		$sc = (int) ($line->special_code ?? 0);
		if (!in_array($sc, array(ZSubtotal::CODE_TITLE, ZSubtotal::CODE_SUBTITLE, ZSubtotal::CODE_TEXT), true)) {
			return 0;
		}

		$langs->load('zsubtotal@zsubtotal');
		$i = isset($parameters['i']) ? (int) $parameters['i'] : 0;
		$desc = $line->desc ?: ($line->description ?? '');
		$editmode = ($action === 'editzsection' && GETPOSTINT('lineid') === (int) $line->id && $cfg['can_edit']);
		$selfurl = htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') . '?id=' . ((int) $object->id);

		if ($editmode) {
			print '<tr id="row-' . ((int) $line->id) . '" class="oddeven">';
			print '<td colspan="12">';
			print '<form method="POST" action="' . $selfurl . '" class="inline-block">';
			print '<input type="hidden" name="token" value="' . newToken() . '">';
			print '<input type="hidden" name="action" value="updatezsection">';
			print '<input type="hidden" name="lineid" value="' . ((int) $line->id) . '">';
			print '<input type="text" name="zst_content" class="flat minwidth300" value="' . dol_escape_htmltag($desc) . '"> ';
			print '<input type="submit" class="button button-save small" value="' . dol_escape_htmltag($langs->trans('Save')) . '"> ';
			print '<a class="button button-cancel small" href="' . $selfurl . '">' . dol_escape_htmltag($langs->trans('Cancel')) . '</a>';
			print '</form></td></tr>';
			return 1;
		}

		$actioncells = '';
		if ($cfg['can_edit']) {
			$editurl = $selfurl . '&action=editzsection&lineid=' . ((int) $line->id);
			$deleteurl = $selfurl . '&action=deletezsection&lineid=' . ((int) $line->id) . '&token=' . newToken();
			$actioncells .= '<td class="linecoledit center">';
			$actioncells .= '<a class="editfielda" href="' . $editurl . '" data-zst-edit="' . ((int) $line->id) . '">' . img_picto($langs->trans('Modify'), 'edit') . '</a>';
			$actioncells .= '</td>';
			$actioncells .= '<td class="linecoldelete center">';
			$actioncells .= '<a href="' . $deleteurl . '" onclick="return confirm(\'' . dol_escape_js($langs->trans('ZSubtotalConfirmDelete')) . '\');">' . img_picto($langs->trans('Delete'), 'delete') . '</a>';
			$actioncells .= '</td>';
			$actioncells .= '<td class="linecolmove tdlineupdown center">';
			if (is_array($object->lines) && count($object->lines) > 1) {
				$actioncells .= '<a class="lineupdown" href="' . $selfurl . '&action=up&rowid=' . ((int) $line->id) . '">' . img_up('default', 0, 'imgupforline') . '</a>';
				$actioncells .= '<a class="lineupdown" href="' . $selfurl . '&action=down&rowid=' . ((int) $line->id) . '">' . img_down('default', 0, 'imgdownforline') . '</a>';
			}
			$actioncells .= '</td>';
		}

		if ($sc === ZSubtotal::CODE_TITLE) {
			print '<tr id="row-' . ((int) $line->id) . '" class="oddeven drag drop" data-zsubtotal-type="title">';
			print '<td class="zst-desc" style="padding: 6px 2px;"><strong>' . dol_escape_htmltag($desc) . '</strong></td>';
			print '<td class="zst-span" colspan="1"></td>';
			print $actioncells;
			print '</tr>';
			return 1;
		}

		if ($sc === ZSubtotal::CODE_SUBTITLE) {
			$helper = new ZSubtotal($this->db);
			$sumht = $helper->computeSubtotalBeforeIndex($object, $i);
			$fulllabel = $desc;
			$titleBefore = $this->findTitleBefore($object, $i);
			if ($titleBefore !== '') {
				$fulllabel = $titleBefore . ' - ' . $desc;
			}
			print '<tr id="row-' . ((int) $line->id) . '" class="oddeven drag drop" data-zsubtotal-type="subtotal" data-zst-label="' . dol_escape_htmltag($desc) . '">';
			print '<td class="zst-desc" style="padding: 4px 2px; text-align: right;">';
			print '<strong>' . dol_escape_htmltag($fulllabel) . '</strong>';
			print '</td>';
			print '<td class="zst-span" colspan="1"></td>';
			print '<td class="linecolht right nowraponall"><strong><span class="zsubtotal-amount">' . price($sumht, 1, $langs, 1, -1, -1) . '</span></strong></td>';
			print $actioncells;
			print '</tr>';
			return 1;
		}

		print '<tr id="row-' . ((int) $line->id) . '" class="oddeven drag drop" data-zsubtotal-type="text">';
		print '<td class="zst-desc" style="padding: 4px 2px;">' . $desc . '</td>';
		print '<td class="zst-span" colspan="1"></td>';
		print $actioncells;
		print '</tr>';

		return 1;
	}

	/**
	 * Retourne le libelle du dernier Titre (82) place avant l'index donne, '' si aucun.
	 */
	private function findTitleBefore($object, int $beforeIndex): string
	{
		if (!is_object($object) || !is_array($object->lines)) return '';

		for ($j = $beforeIndex - 1; $j >= 0; $j--) {
			$l = $object->lines[$j] ?? null;
			if (!is_object($l)) continue;
			if ((int) ($l->special_code ?? 0) === ZSubtotal::CODE_TITLE) {
				return (string) ($l->desc ?: ($l->description ?? ''));
			}
		}
		return '';
	}

	/**
	 * Hook pdf_writelinedesc : met en forme les lignes Titre (82), Sous-total (84) et Texte (83) sur les PDF.
	 */
	public function pdf_writelinedesc($parameters, &$object, &$action, $hookmanager)
	{
		global $langs;

		if (getDolGlobalString('ZSUBTOTAL_PDF_ENABLED', '1') === '0') return 0;
		$cfg = $this->getDocumentConfig($object);
		if (!$cfg) return 0;

		$i = isset($parameters['i']) ? (int) $parameters['i'] : 0;
		$line = $object->lines[$i] ?? null;
		if (!is_object($line)) return 0;

		$sc = (int) ($line->special_code ?? 0);
		if (!in_array($sc, array(ZSubtotal::CODE_TITLE, ZSubtotal::CODE_SUBTITLE, ZSubtotal::CODE_TEXT), true)) {
			return 0;
		}

		$pdf = $parameters['pdf'];
		$posx = (float) ($parameters['posx'] ?? 10);
		$posy = (float) ($parameters['posy'] ?? 0);
		$w = (float) ($parameters['w'] ?? 100);
		$h = (float) ($parameters['h'] ?? 4);
		$outputlangs = $parameters['outputlangs'] ?? $langs;
		$desc = $line->desc ?: ($line->description ?? '');
		$rowright = (float) getDolGlobalString('ZSUBTOTAL_PDF_ROW_RIGHT', '200');

		if ($sc === ZSubtotal::CODE_TITLE) {
			$this->pdfDrawRowBackground($pdf, $posx, $posy, 6, $rowright, 'ZSUBTOTAL_PDF_TITLE_BG', '#EFF6FF');
			$pdf->SetFont('', 'B', 10);
			$pdf->SetXY($posx + 1, $posy);
			$pdf->MultiCell($rowright - $posx - 2, 6, $desc, 0, 'L', false);
		} elseif ($sc === ZSubtotal::CODE_SUBTITLE) {
			$titleBefore = $this->findTitleBefore($object, $i);
			$fulllabel = ($titleBefore !== '' ? $titleBefore . ' - ' : '') . $desc;
			$this->pdfDrawRowBackground($pdf, $posx, $posy, 5, $rowright, 'ZSUBTOTAL_PDF_SUBTOTAL_BG', '#F1F5F9');
			$pdf->SetFont('', 'B', 9);
			$pdf->SetXY($posx + 1, $posy);
			$pdf->MultiCell($rowright - $posx - 2, 5, $fulllabel, 0, 'L', false);
		} else {
			$this->pdfDrawRowBackground($pdf, $posx, $posy, $h, $rowright, 'ZSUBTOTAL_PDF_TEXT_BG', '#FFFFFF');
			$html = $this->pdfTextToHtml($desc);
			$pdf->SetFont('', 'I', 8.5);
			$pdf->SetXY($posx + 2, $posy);
			$pdf->writeHTMLCell($rowright - $posx - 4, $h, $posx + 2, $posy, $outputlangs->convToOutputCharset($html), 0, 1, false, true, 'L', true);
		}

		return 1;
	}

	/**
	 * Convertit le HTML de l'éditeur (tinyMCE) en HTML acceptable par writeHTMLCell de TCPDF :
	 * gras (strong/b), italique (em/i), souligné (u), couleurs (span style) et retours
	 * à la ligne sont conservés ; les blocs (p, div, listes...) deviennent des retours à la ligne.
	 */
	private function pdfTextToHtml(string $html): string
	{
		$html = preg_replace('/<br\s*\/?>/i', "\n", $html);
		$html = preg_replace('/<\/(p|div|h[1-6]|li|ul|ol|tr|table|blockquote)>/i', "\n", $html);
		$html = preg_replace('/<li[^>]*>/i', '&bull; ', $html);
		$html = strip_tags($html, '<strong><b><em><i><u><span><font>');
		$html = preg_replace('/(\r\n|\r|\n)/', '<br>', $html);
		return trim($html);
	}

	/**
	 * Dessine le fond d'une ligne de section sur toute la largeur du tableau PDF
	 * (couleur configurable dans l'onglet Apparence).
	 */
	private function pdfDrawRowBackground($pdf, $posx, $posy, $height, $rowright, $constName, $defaultColor)
	{
		$hex = getDolGlobalString($constName, $defaultColor);
		if (!preg_match('/^#?([0-9a-f]{6})$/i', $hex, $m)) return;
		$r = hexdec(substr($m[1], 0, 2));
		$g = hexdec(substr($m[1], 2, 2));
		$b = hexdec(substr($m[1], 4, 2));
		$pdf->SetFillColor($r, $g, $b);
		$pdf->Rect($posx, $posy, max(1, $rowright - $posx), $height, 'F');
	}

	/**
	 * Colonne Total HT du PDF : masquée sur Titre/Texte, et sur un Sous-total elle
	 * affiche son montant (le modèle le place et l'aligne dans la bonne colonne).
	 */
	public function pdf_getlinetotalexcltax($parameters, &$object, &$action, $hookmanager)
	{
		return $this->pdfCellForLine($parameters, $object, true);
	}

	/**
	 * Masque la quantité (0) sur nos lignes Titre, Sous-total et Texte dans les PDF.
	 */
	public function pdf_getlineqty($parameters, &$object, &$action, $hookmanager)
	{
		return $this->pdfCellForLine($parameters, $object);
	}

	/**
	 * Masque le taux de TVA (0%) sur nos lignes Titre, Sous-total et Texte dans les PDF.
	 */
	public function pdf_getlinevatrate($parameters, &$object, &$action, $hookmanager)
	{
		return $this->pdfCellForLine($parameters, $object);
	}

	/**
	 * Masque le prix unitaire (0,00) sur nos lignes Titre, Sous-total et Texte dans les PDF.
	 */
	public function pdf_getlineprice($parameters, &$object, &$action, $hookmanager)
	{
		return $this->pdfCellForLine($parameters, $object);
	}

	/**
	 * Variantes de nommage du hook prix unitaire selon les modèles PDF
	 * (P.U. HT et P.U. TTC).
	 */
	public function pdf_getlineunitprice($parameters, &$object, &$action, $hookmanager)
	{
		return $this->pdfCellForLine($parameters, $object);
	}

	public function pdf_getlineupexcltax($parameters, &$object, &$action, $hookmanager)
	{
		return $this->pdfCellForLine($parameters, $object);
	}

	public function pdf_getlineupwithtax($parameters, &$object, &$action, $hookmanager)
	{
		return $this->pdfCellForLine($parameters, $object);
	}

	public function pdf_getlineup($parameters, &$object, &$action, $hookmanager)
	{
		return $this->pdfCellForLine($parameters, $object);
	}

	/**
	 * Helper interne : cellule chiffrée PDF d'une ligne zSubtotal.
	 */
	private function pdfCellForLine($parameters, $object, $isTotalCell = false): int
	{
		global $langs;

		$i = isset($parameters['i']) ? (int) $parameters['i'] : 0;
		$line = $object->lines[$i] ?? null;
		if (!is_object($line) || !in_array((int) ($line->special_code ?? 0), array(ZSubtotal::CODE_TITLE, ZSubtotal::CODE_SUBTITLE, ZSubtotal::CODE_TEXT), true)) {
			return 0;
		}

		$sc = (int) $line->special_code;
		if ($isTotalCell && $sc === ZSubtotal::CODE_SUBTITLE) {
			$helper = new ZSubtotal($this->db);
			$sumht = $helper->computeSubtotalBeforeIndex($object, $i);
			$this->resprints = price($sumht, 1, $langs, 1, -1, -1);
			return 1;
		}

		$this->resprints = '';
		return 1;
	}

	/**
	 * Nettoie les variables chiffrées (quantité, PU, HT, TTC, TVA) dans les modèles ODT.
	 */
	public function ODTSubstitutionLine($parameters, &$object, &$action, $hookmanager)
	{
		$line = $parameters['line'] ?? null;
		$tmparray = &$parameters['tmparray'];
		if (!is_object($line) || !is_array($tmparray)) return 0;

		$sc = (int) ($line->special_code ?? 0);
		if (in_array($sc, array(ZSubtotal::CODE_TITLE, ZSubtotal::CODE_SUBTITLE, ZSubtotal::CODE_TEXT), true)) {
			$tmparray['line_qty'] = '';
			$tmparray['line_up'] = '';
			$tmparray['line_price_ht'] = '';
			$tmparray['line_price_ttc'] = '';
			$tmparray['line_vatrate'] = '';
		}
		return 0;
	}
}
