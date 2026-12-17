<?php
/* Copyright (C) 2026 DIPPO <contact@dippo.fr>
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Module zSubtotal : Page de configuration moderne avec statut des modules connectés et sélection par document. */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME']; $tmp2 = realpath(__FILE__); $i = strlen($tmp) - 1; $j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';

$langs->loadLangs(array('admin', 'errors', 'zsubtotal@zsubtotal'));
if (!$user->admin) accessforbidden();

$action = GETPOST('action', 'aZ09');

// Liste des modules Dolibarr supportés : [Constante, Module Dolibarr, Libellé, Modèles PDF/ODT associés]
$supportedModules = array(
	array('ZSUBTOTAL_ENABLE_PROPAL',            'propal',            'Devis clients',          'Cyan, Azur, ODT'),
	array('ZSUBTOTAL_ENABLE_SUPPLIER_PROPOSAL', 'supplier_proposal', 'Devis fournisseurs',     'Aurore, ODT'),
	array('ZSUBTOTAL_ENABLE_ORDER',             'commande',          'Commandes clients',      'Einstein, ODT'),
	array('ZSUBTOTAL_ENABLE_SUPPLIER_ORDER',    'fournisseur',       'Commandes fournisseurs', 'Muscadet, ODT'),
	array('ZSUBTOTAL_ENABLE_FACTURE',           'facture',           'Factures clients',       'Sponge, Crabe, ODT'),
	array('ZSUBTOTAL_ENABLE_SUPPLIER_INVOICE',  'fournisseur',       'Factures fournisseurs',  'Canelle, ODT'),
	array('ZSUBTOTAL_ENABLE_CONTRAT',           'contrat',           'Contrats & Abonnements', 'Strato, ODT'),
	array('ZSUBTOTAL_ENABLE_PROJECT',           'projet',            'Projets (Tâches)',       'Baleine, ODT'),
	array('ZSUBTOTAL_ENABLE_FICHINTER',         'ficheinter',        'Interventions',          'Soleil, ODT'),
);

/**
 * Active automatiquement un module natif Dolibarr (utilisé quand on coche un
 * document dont le module n'est pas encore activé).
 */
function zsubtotalActivateNativeModule($db, $conf, $moduleKey)
{
	$modNames = array(
		'propal' => 'modPropal',
		'supplier_proposal' => 'modSupplierProposal',
		'commande' => 'modCommande',
		'fournisseur' => 'modFournisseur',
		'facture' => 'modFacture',
		'contrat' => 'modContrat',
		'projet' => 'modProjet',
		'ficheinter' => 'modFicheinter',
	);
	if (empty($modNames[$moduleKey])) return false;

	$modName = $modNames[$moduleKey];
	$file = DOL_DOCUMENT_ROOT . '/core/modules/' . $modName . '.class.php';
	if (!file_exists($file)) return false;

	dol_include_once('/core/modules/' . $modName . '.class.php');
	if (!class_exists($modName)) return false;

	$objMod = new $modName($db);

	// Ne pas activer un module dont les dépendances manquent
	if (!empty($objMod->depends)) {
		foreach ($objMod->depends as $dep) {
			if (!isModEnabled($dep)) return false;
		}
	}

	$result = $objMod->init();
	if ($result <= 0) return false;

	dolibarr_set_const($db, $objMod->const_name, 1, 'chaine', 0, '', $conf->entity);
	return true;
}

// Enregistrement des constantes
if ($action === 'update') {
	foreach ($supportedModules as $modInfo) {
		$constName = $modInfo[0];
		$dolModule = $modInfo[1];
		$checked = GETPOST($constName, 'alpha') ? 1 : 0;

		dolibarr_set_const($db, $constName, $checked, 'yesno', 0, '', $conf->entity);

		// Activation automatique du module natif si le document est coché
		if ($checked && !isModEnabled($dolModule)) {
			if (zsubtotalActivateNativeModule($db, $conf, $dolModule)) {
				setEventMessages('Module Dolibarr « ' . $modInfo[2] . ' » activé automatiquement.', null, 'mesgs');
			} else {
				setEventMessages('Impossible d\'activer automatiquement le module « ' . $modInfo[2] . ' » (dépendances manquantes ?). Activez-le manuellement puis ré-enregistrez.', null, 'warnings');
			}
		}
	}
	dolibarr_set_const($db, 'ZSUBTOTAL_PDF_ENABLED', GETPOST('ZSUBTOTAL_PDF_ENABLED', 'alpha') ? 1 : 0, 'yesno', 0, '', $conf->entity);
	setEventMessages($langs->trans('SetupSaved'), null, 'mesgs');
	header('Location: ' . $_SERVER['PHP_SELF']);
	exit;
}

llxHeader('', $langs->trans('ZSubtotalSetup'));
$linkback = '<a href="' . DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1">' . $langs->trans('BackToModuleList') . '</a>';
print load_fiche_titre($langs->trans('ZSubtotalSetup'), $linkback, 'title_setup');

$head = array(
	array(dol_buildpath('/zsubtotal/admin/zsubtotal_setup.php', 1), $langs->trans('Settings'), 'settings'),
	array(dol_buildpath('/zsubtotal/admin/zsubtotal_appearance.php', 1), 'Apparence', 'appearance'),
	array(dol_buildpath('/zsubtotal/admin/about.php', 1), $langs->trans('About'), 'about'),
);
print dol_get_fiche_head($head, 'settings', $langs->trans('Module399315Name'), -1, 'fa-list-alt');

if (isModEnabled('subtotals')) {
	print '<div class="warning">' . img_warning() . ' ' . $langs->trans('ZSubtotalNativeWarning') . '</div>';
}

print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '">';
print '<input type="hidden" name="token" value="' . newToken() . '">';
print '<input type="hidden" name="action" value="update">';

// Bloc 1 : Options d'impression PDF & ODT
print '<table class="noborder centpercent">';
print '<tr class="liste_titre"><td colspan="2">Rendu documents (PDF Cyan, Sponge, standards &amp; ODT)</td></tr>';
print '<tr class="oddeven">';
print '<td><strong>Activer la mise en forme sur les PDF et modèles ODT</strong><br><span class="opacitymedium">Affiche les titres en gras encadrés, les sous-titres indentés, les textes libres sans prix/quantité (<code>0,00</code> masqué) et les lignes de sous-totaux HT.</span></td>';
print '<td class="center" style="width:140px;"><input type="checkbox" name="ZSUBTOTAL_PDF_ENABLED" value="1"' . (getDolGlobalString('ZSUBTOTAL_PDF_ENABLED', '1') !== '0' ? ' checked' : '') . '></td>';
print '</tr>';
print '</table><br>';

// Bloc 2 : Tableau des modules Dolibarr connectés
print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>Document / Module Dolibarr</td>';
print '<td class="center">Statut dans Dolibarr</td>';
print '<td>Modèles PDF / ODT compatibles</td>';
print '<td class="center">Activer zSubtotal</td>';
print '</tr>';

foreach ($supportedModules as $modInfo) {
	list($constName, $dolModule, $label, $templates) = $modInfo;
	$activeInDoli = isModEnabled($dolModule);
	$checked = getDolGlobalInt($constName) ? ' checked' : '';
	// La case reste cochable meme si le module natif est inactif : l'enregistrement
	// active alors automatiquement le module Dolibarr correspondant.
	$rowOpacity = $activeInDoli ? '' : ' style="opacity:0.8;"';

	$badge = $activeInDoli
		? '<span class="badge badge-status4 badge-status">Activé</span>'
		: '<span class="badge badge-status8 badge-status">Module non activé</span>';

	print '<tr class="oddeven"' . $rowOpacity . '>';
	print '<td><strong>' . dol_escape_htmltag($label) . '</strong> <span class="opacitymedium">(<code>' . dol_escape_htmltag($dolModule) . '</code>)</span></td>';
	print '<td class="center">' . $badge . '</td>';
	print '<td class="opacitymedium">' . dol_escape_htmltag($templates) . '</td>';
	print '<td class="center"><input type="checkbox" name="' . $constName . '" value="1"' . $checked . '></td>';
	print '</tr>';
}

print '</table>';

print '<div class="tabsAction">';
print '<input type="submit" class="button button-save" value="' . $langs->trans('Save') . '">';
print '</div>';
print '</form>';

print dol_get_fiche_end();
llxFooter();
$db->close();
