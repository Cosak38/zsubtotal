<?php
/* Copyright (C) 2026 DIPPO <contact@dippo.fr>
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Module zSubtotal : Classe métier de gestion des titres (82), textes (83) et sous-totaux (84). */

if (!defined('DOL_DOCUMENT_ROOT')) {
	http_response_code(403);
	exit('Access forbidden');
}

class ZSubtotal
{
	public DoliDB $db;

	const CODE_TITLE    = 82;
	const CODE_TEXT     = 83;
	const CODE_SUBTITLE = 84;

	public function __construct(DoliDB $db)
	{
		$this->db = $db;
	}

	/**
	 * Calcule le total HT cumulé depuis le dernier Titre (82) ou Sous-total (84) jusqu'à l'index $beforeIndex.
	 */
	public function computeSubtotalBeforeIndex($object, int $beforeIndex): float
	{
		$sumht = 0.0;
		if (!is_object($object) || !is_array($object->lines)) {
			return $sumht;
		}

		for ($j = $beforeIndex - 1; $j >= 0; $j--) {
			$l = $object->lines[$j] ?? null;
			if (!is_object($l)) continue;

			$sc = (int) ($l->special_code ?? 0);
			if ($sc === self::CODE_TITLE || $sc === self::CODE_SUBTITLE) {
				break;
			}
			if ($sc === self::CODE_TEXT) {
				continue;
			}
			$sumht += (float) ($l->total_ht ?? 0);
		}

		return $sumht;
	}

	/**
	 * Recalcule et synchronise les montants de tous les sous-totaux (84) d'un document en base.
	 */
	public function refreshAllSubtotals($object, array $cfg): void
	{
		if (empty($cfg['has_amount']) || !is_array($object->lines)) return;

		$changed = false;
		foreach ($object->lines as $idx => $line) {
			if (is_object($line) && (int) ($line->special_code ?? 0) === self::CODE_SUBTITLE) {
				$sum = round($this->computeSubtotalBeforeIndex($object, (int) $idx), 6);
				if (abs((float) ($line->total_ht ?? 0) - $sum) > 0.0001) {
					$sql = "UPDATE " . $cfg['table'] . " SET total_ht = " . $sum . ", subprice = 0, qty = 0 WHERE rowid = " . ((int) $line->id);
					$this->db->query($sql);
					$changed = true;
				}
			}
		}
		if ($changed && method_exists($object, 'fetch_lines')) {
			$object->fetch_lines();
		}
	}

	/**
	 * Ajoute une ligne Titre (82), Sous-total (84) ou Texte (83) sur le document.
	 */
	public function addLine($object, array $cfg, string $label, int $code, User $user): int
	{
		$lineid = 0;
		$el = $object->element;

		if ($el === 'facture') {
			$lineid = $object->addline($label, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0);
		} elseif (in_array($el, array('propal', 'supplier_proposal', 'commande', 'order_supplier', 'invoice_supplier', 'contrat'), true)) {
			$lineid = $object->addline($label, 0, 0, 0, 0, 0, 0, 0);
		} elseif ($el === 'fichinter') {
			$lineid = $object->addline($user, $object->id, $label, dol_now(), 0);
		} elseif ($el === 'project') {
			require_once DOL_DOCUMENT_ROOT . '/projet/class/task.class.php';
			$task = new Task($this->db);
			$task->fk_project = (int) $object->id;
			$prefix = ($code === self::CODE_TITLE) ? 'ZSEC-' : (($code === self::CODE_SUBTITLE) ? 'ZSUB-' : 'ZTXT-');
			$task->ref = $prefix . dol_print_date(dol_now(), '%Y%m%d%H%M%S');
			$task->label = $label;
			$lineid = $task->create($user);
		}

		if (is_int($lineid) && $lineid > 0) {
			if ($el !== 'project') {
				$sql = "UPDATE " . $cfg['table'] . " SET special_code = " . $code . " WHERE rowid = " . $lineid;
				$this->db->query($sql);
			}
			if (method_exists($object, 'fetch_lines')) {
				$object->fetch_lines();
			}
			$this->refreshAllSubtotals($object, $cfg);
		}

		return (int) $lineid;
	}
}
