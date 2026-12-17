<?php
/* Copyright (C) 2026 DIPPO <contact@dippo.fr>
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Module zSubtotal : Titres, sous-titres (sous-total automatique) et textes libres pour Dolibarr 18-24+ (PHP 8+). */

include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 * Classe de description et d'activation du module zSubtotal
 */
class modZSubtotal extends DolibarrModules
{
	/**
	 * Codes spéciaux réservés à zSubtotal (81 est utilisé par le module natif Subtotals).
	 */
	const SPECIAL_CODE_TITLE    = 82;
	const SPECIAL_CODE_TEXT     = 83;
	const SPECIAL_CODE_SUBTITLE = 84;

	/**
	 * Constructeur
	 *
	 * @param DoliDB $db Gestionnaire de base de données
	 */
	public function __construct($db)
	{
		global $conf;

		$this->db = $db;
		$this->numero = 499315;

		$this->rights_class = 'zsubtotal';
		$this->family = "DIPPO";
		$this->module_position = '90';
		$this->name = preg_replace('/^mod/i', '', get_class($this));
		$this->description = "ZSubtotalModuleDesc";
		$this->descriptionlong = "ZSubtotalModuleDescLong";
		$this->editor_name = 'DIPPO';
		$this->editor_url = 'https://dippo.fr';
		$this->version = '1.2.0';
		$this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);
		$this->picto = 'fa-list-alt';

		// Contextes de hooks sur tous les documents commerciaux, opérationnels, PDF et ODT
		$this->module_parts = array(
			'hooks' => array(
				'propalcard',
				'supplier_proposalcard',
				'ordercard',
				'ordersuppliercard',
				'invoicecard',
				'invoicesuppliercard',
				'contractcard',
				'projectcard',
				'interventioncard',
				'pdfgeneration',
				'odtgeneration',
			),
		);

		$this->dirs = array();
		$this->config_page_url = array('zsubtotal_setup.php@zsubtotal');
		$this->langfiles = array('zsubtotal@zsubtotal');

		$this->hidden = false;
		$this->depends = array();
		$this->requiredby = array();
		$this->conflictwith = array();

		// Constantes d'activation par module
		$this->const = array(
			0 => array('ZSUBTOTAL_ENABLE_PROPAL', 'yesno', '1', 'Activer sur les devis clients', 0, 'current'),
			1 => array('ZSUBTOTAL_ENABLE_SUPPLIER_PROPOSAL', 'yesno', '1', 'Activer sur les devis fournisseurs', 0, 'current'),
			2 => array('ZSUBTOTAL_ENABLE_ORDER', 'yesno', '1', 'Activer sur les commandes clients', 0, 'current'),
			3 => array('ZSUBTOTAL_ENABLE_SUPPLIER_ORDER', 'yesno', '1', 'Activer sur les commandes fournisseurs', 0, 'current'),
			4 => array('ZSUBTOTAL_ENABLE_FACTURE', 'yesno', '1', 'Activer sur les factures clients', 0, 'current'),
			5 => array('ZSUBTOTAL_ENABLE_SUPPLIER_INVOICE', 'yesno', '1', 'Activer sur les factures fournisseurs', 0, 'current'),
			6 => array('ZSUBTOTAL_ENABLE_CONTRAT', 'yesno', '1', 'Activer sur les contrats et abonnements', 0, 'current'),
			7 => array('ZSUBTOTAL_ENABLE_PROJECT', 'yesno', '1', 'Activer sur les projets', 0, 'current'),
			8 => array('ZSUBTOTAL_ENABLE_FICHINTER', 'yesno', '1', 'Activer sur les interventions', 0, 'current'),
			9 => array('ZSUBTOTAL_PDF_ENABLED', 'yesno', '1', 'Activer la mise en forme sur les PDF et ODT', 0, 'current'),
		);

		$this->tabs = array();
		$this->boxes = array();
		$this->rights = array();
		$this->menu = array();

		$this->phpmin = array(8, 0);
		$this->need_dolibarr_version = array(18, 0);
	}

	/**
	 * Fonction appelée lors de l'activation du module
	 *
	 * @param string $options Options d'activation
	 * @return int 1 si OK, 0 si KO
	 */
	public function init($options = '')
	{
		$sql = array();
		return $this->_init($sql, $options);
	}

	/**
	 * Fonction appelée lors de la désactivation du module
	 *
	 * @param string $options Options de désactivation
	 * @return int 1 si OK, 0 si KO
	 */
	public function remove($options = '')
	{
		$sql = array();
		return $this->_remove($sql, $options);
	}
}
