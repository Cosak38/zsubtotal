<?php
/* Copyright (C) 2026 DIPPO <contact@dippo.fr>
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Module zSubtotal : Page Apparence (couleurs de la modale et des lignes écran/PDF). */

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

// Sections réglables : [Constante, Libellé, Défaut, type]
$appearanceSections = array(
	'Modales' => array(
		array('ZSUBTOTAL_MODAL_HEADER_BG',   'Fond de la barre de titre',   '#0f4c81', 'color'),
		array('ZSUBTOTAL_MODAL_HEADER_TEXT', 'Texte de la barre de titre',  '#ffffff', 'color'),
		array('ZSUBTOTAL_MODAL_BODY_BG',     'Fond du corps de la modale',  '#ffffff', 'color'),
		array('ZSUBTOTAL_MODAL_BORDER',      'Bordure de la modale',        '#e2e8f0', 'color'),
		array('ZSUBTOTAL_MODAL_BACKDROP',    'Fond derrière la modale',     'rgba(0,0,0,0.4)', 'text'),
	),
	'PDF' => array(
		array('ZSUBTOTAL_PDF_TITLE_BG',    'Fond des lignes Titre',         '#EFF6FF', 'color'),
		array('ZSUBTOTAL_PDF_SUBTOTAL_BG', 'Fond des lignes Sous-total',    '#F1F5F9', 'color'),
		array('ZSUBTOTAL_PDF_TEXT_BG',     'Fond des lignes Texte',         '#FFFFFF', 'color'),
		array('ZSUBTOTAL_PDF_ROW_RIGHT',   'Largeur du fond PDF (mm)',      '200',     'number'),
	),
);

if ($action === 'update') {
	foreach ($appearanceSections as $settings) {
		foreach ($settings as $setting) {
			$value = trim(GETPOST($setting[0], 'alpha'));
			if ($value === '') continue;
			$valid = ($setting[3] === 'color') ? preg_match('/^#[0-9a-f]{6}$/i', $value) : true;
			if ($setting[3] === 'number') {
				$valid = preg_match('/^[0-9]+([.][0-9]+)?$/', $value);
			}
			if ($valid) {
				dolibarr_set_const($db, $setting[0], $value, 'chaine', 0, '', $conf->entity);
			}
		}
	}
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
print dol_get_fiche_head($head, 'appearance', $langs->trans('Module499315Name'), -1, 'fa-list-alt');

print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '">';
print '<input type="hidden" name="token" value="' . newToken() . '">';
print '<input type="hidden" name="action" value="update">';

foreach ($appearanceSections as $sectionTitle => $settings) {
	print '<table class="noborder centpercent">';
	print '<tr class="liste_titre"><td>' . dol_escape_htmltag($sectionTitle) . '</td><td>Aperçu</td><td class="center">Valeur</td></tr>';

	foreach ($settings as $setting) {
		$current = getDolGlobalString($setting[0], $setting[2]);
		print '<tr class="oddeven">';
		print '<td><strong>' . dol_escape_htmltag($setting[1]) . '</strong> <span class="opacitymedium">(<code>' . dol_escape_htmltag($setting[0]) . '</code>)</span></td>';
		print '<td><span style="display:inline-block;width:80px;height:22px;border:1px solid #999;background:' . dol_escape_htmltag($current) . ';"></span></td>';
		print '<td class="center">';
		if ($setting[3] === 'color') {
			print '<input type="color" name="' . $setting[0] . '" value="' . dol_escape_htmltag($current) . '">';
		} elseif ($setting[3] === 'number') {
			print '<input type="text" class="flat width75 right" name="' . $setting[0] . '" value="' . dol_escape_htmltag($current) . '">';
		} else {
			print '<input type="text" class="flat width150" name="' . $setting[0] . '" value="' . dol_escape_htmltag($current) . '">';
		}
		print '</td>';
		print '</tr>';
	}

	print '</table>';
}

print '<div class="info">';
print 'Les couleurs « Modales » s\'appliquent aux fenêtres « Ajouter un titre » et « Ajouter un texte ».<br>';
print 'Les couleurs « PDF » colorent le fond des lignes Titre, Sous-total et Texte dans les documents générés : ';
print 'le fond couvre la ligne entière du tableau, de la marge gauche jusqu\'à la « Largeur du fond PDF » (en mm, depuis la marge gauche). ';
print 'Laissez 200 pour la plupart des modèles A4 paysage de Dolibarr ; ajustez si le fond dépasse ou s\'arrête avant la dernière colonne.';
print '</div>';

print '<div class="tabsAction">';
print '<input type="submit" class="button button-save" value="' . $langs->trans('Save') . '">';
print '</div>';
print '</form>';

print dol_get_fiche_end();
llxFooter();
$db->close();
