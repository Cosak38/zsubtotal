# zSubTotal — Titres, textes libres & sous-totaux pour Dolibarr

**Éditeur : DIPPO (https://dippo.fr)** — Auteur : David GLANTERNIK
**Version :** 1.2 — **Licence :** GNU GPL v3
**Compatibilité :** Dolibarr 18.0 à 24.0+ (PHP 8.0+)

## En deux mots

Ajoutez dans vos documents commerciaux :

- des **titres de section 100 % texte libre**, affichés **en gras**
- des **textes libres** en italique (notes, précisions, conditions...)
- des **sous-totaux calculés automatiquement**, ajoutés **en 1 clic**

Pensé pour les utilisateurs simples : vous cliquez, vous tapez un titre, le sous-total apparaît. Point.

## Documents couverts

Chaque type de document s'active séparément dans la configuration du module :

- Devis clients
- Devis fournisseurs (demandes de prix)
- Commandes clients
- Commandes fournisseurs
- Factures clients
- Factures fournisseurs
- Contrats / abonnements
- Projets
- Interventions

## Ce que fait le module

| Fonction | Détail |
|---|---|
| Bouton « Ajouter un titre » | Ouvre une modale : tapez le libellé, Entrée pour valider |
| Bouton « Ajouter un sous-total » | 1 seul clic, aucun formulaire : total HT depuis le titre précédent |
| Bouton « Ajouter un texte » | Modale avec zone multiligne pour le texte libre |
| Sous-total automatique | Recalculé en base à chaque changement **et** affiché en direct à l'écran, même après un déplacement de ligne |
| Édition / suppression | Crayon et corbeille sur chaque ligne de section, flèches de déplacement |
| PDF | Titres en gras avec fond, sous-totaux avec montant, textes en italique ; les cellules numériques (qté, P.U., TVA, total) sont masquées sur ces lignes |
| ODT | Même nettoyage des variables numériques dans les modèles ODT |
| Totaux intacts | Les lignes de section ne modifient jamais le total général, la TVA ni les marges |
| Rien en base de données | Aucune table créée, aucune colonne ajoutée : désinstallation propre |

## Installation

1. Téléchargez l'archive du module (bouton *Code → Download ZIP* sur GitHub)
2. Dans Dolibarr : **Accueil → Configuration → Modules/Applications → Déployer/installer une app externe** et importez le zip
3. Activez **zSubTotal**, puis ouvrez sa configuration (engrenage ⚙️)
4. La configuration affiche les **9 documents** avec le **statut du module natif Dolibarr correspondant** (badge « Activé » / « Module non activé ») : la case zSubtotal n'est cochable que si le module natif Dolibarr est activé. Après activation d'un nouveau module dans Dolibarr, reviens enregistrer la page de configuration
5. La mise en forme PDF/ODT se coupe via la case dédiée en haut de page si besoin

## ⚠️ À savoir

Dolibarr 22+ embarque son propre module « Sous-totaux » (codes 81). zSubTotal utilise les codes 82/83/84 : **pas de conflit de données**, mais n'activez pas les deux modules en même temps pour éviter les doublons de boutons et d'affichage.

## Technique (pour les intégrateurs)

- Les lignes de section sont stockées dans les lignes standard du document, marquées par `special_code` : **82** = titre, **83** = texte, **84** = sous-total
- Le calcul des sous-totaux est fait par `class/zsubtotal.class.php` : somme des `total_ht` depuis le dernier titre/sous-total précédent, resynchronisée en base (`refreshAllSubtotals`)
- `js/zsubtotal.js` gère les modales, le recalcul dynamique à l'écran et **l'alignement automatique des lignes de section sur les colonnes réelles du tableau** (le nombre de colonnes varie selon les options : marges, P.U. HT+TTC, réductions, cases à cocher)
- Hooks utilisés : `propalcard`, `supplier_proposalcard`, `ordercard`, `ordersuppliercard`, `invoicecard`, `invoicesuppliercard`, `contractcard`, `projectcard`, `interventioncard`, `pdfgeneration`, `odtgeneration`
- Aucune modification du cœur de Dolibarr

## Licence

GNU GPL v3 — voir le fichier [COPYING](COPYING). Module offert à la communauté Dolibarr.