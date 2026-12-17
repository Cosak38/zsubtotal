# ChangeLog zSubTotal

## 1.2

- Refonte complète : 3 types de lignes sur 9 types de documents
  - **Titre** (special_code 82) : libellé 100 % libre, affiché en gras
  - **Texte** (special_code 83) : texte libre en italique
  - **Sous-total** (special_code 84) : ajout en 1 clic, montant HT calculé automatiquement
- Documents couverts (activables séparément dans la configuration) : devis clients, devis fournisseurs, commandes clients, commandes fournisseurs, factures clients, factures fournisseurs, contrats/abonnements, projets, interventions
- Page de configuration modernisée : statut de chaque module natif Dolibarr (badge « Activé » / « Module non activé »), cases désactivées si le module natif correspondant n'est pas activé, bascule PDF/ODT, modèles PDF/ODT compatibles listés par document
- Boutons « Ajouter un titre / un sous-total / un texte » dans la barre d'actions native Dolibarr, avec modales propres (Entrée pour valider, Échap pour annuler)
- Nouveau fichier `js/zsubtotal.js` : modales, recalcul dynamique des sous-totaux à l'écran (y compris après déplacement de lignes) et **alignement automatique des lignes de section sur les colonnes réelles du tableau** (corrige le débordement à droite causé par les colspan figés en PHP — corrige aussi l'affichage avec options marges, P.U. HT+TTC, réductions)
- Nouvelle classe métier `class/zsubtotal.class.php` : calcul des sous-totaux (dernier Titre/Sous-total précédent), resynchronisation en base des montants
- PDF et ODT : titres en gras avec fond, sous-totaux avec montant, textes en italique ; masquage des cellules numériques (qté, P.U., TVA, total) sur les lignes de section (hooks `pdf_writelinedesc`, `pdf_getlineqty`, `pdf_getlinevatrate`, `pdf_getlinetotalexcltax`, `ODTSubstitutionLine`)
- Compatibilité élargie : Dolibarr 18.0 à 24.0+, PHP 8.0+
- Ajout du fichier COPYING (GNU GPL v3)

## 1.0 (première version)

- Sections sur devis et factures (activables séparément dans la configuration)
- Bouton « Ajouter une section » : titre 100 % texte libre
- Titre affiché en gras à l'écran, modifiable (crayon) et supprimable
- Sous-total de section calculé et affiché automatiquement à l'écran
- Lignes marquées par special_code = 82 (aucun conflit avec le module natif Subtotals qui utilise 81)
- Aucune table ni colonne ajoutée : installation/désinstallation propres
- Page de configuration : activation devis / factures, avertissement si module natif actif
- Langues : français, anglais