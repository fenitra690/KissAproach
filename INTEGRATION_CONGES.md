# Documentation d'Intégration - Module de Gestion des Congés

## 📋 Fichiers créés

### Base de données
- `base-Donnes/conges_tables.sql` : Fichier SQL unique à exécuter dans votre base de données

### Modèles
- `app/models/CongesModel.php` : Modèle de gestion des congés avec toutes les méthodes métier

### Contrôleurs
- `app/controllers/CongesController.php` : Contrôleur avec tous les endpoints

### Vues
- `app/views/conges/dashboard.php` : Dashboard employé avec solde et demandes récentes
- `app/views/conges/formulaire_demande.php` : Formulaire de demande de congé
- `app/views/conges/historique.php` : Historique complet des demandes
- `app/views/conges/detail_demande.php` : Détails d'une demande spécifique
- `app/views/conges/liste_validation.php` : Liste des demandes en attente (managers/admin)
- `app/views/conges/planning.php` : Planning des absences (managers/admin)

### Routes
- Les routes ont été ajoutées dans `app/config/routes.php`

---

## 🔧 Étapes d'installation

### 1. Exécuter le fichier SQL
```sql
-- Exécutez le fichier suivant dans votre base de données MySQL :
base-Donnes/conges_tables.sql
```

### 2. Créer le dossier d'upload
```bash
mkdir -p public/uploads/conges
chmod 755 public/uploads/conges
```

---

## 🔗 Liens à ajouter dans les menus

### Pour les employés (tous utilisateurs ayant un compte employé)

Dans le fichier `app/views/layout.php` ou dans les vues de dashboard employé, ajoutez ces liens dans le menu de navigation :

```php
<!-- Section Congés pour les employés -->
<li class="nav-small-cap">
    <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
    <span class="hide-menu">Congés</span>
</li>

<li class="sidebar-item <?= $current_page == 'conges' ? 'active' : '' ?>">
    <a class="sidebar-link" href="/conges/dashboard" aria-expanded="false">
        <i class="ti ti-calendar-check"></i>
        <span class="hide-menu">Mes Congés</span>
    </a>
</li>

<li class="sidebar-item <?= $current_page == 'conges' ? 'active' : '' ?>">
    <a class="sidebar-link" href="/conges/demande" aria-expanded="false">
        <i class="ti ti-calendar-plus"></i>
        <span class="hide-menu">Demander un Congé</span>
    </a>
</li>

<li class="sidebar-item <?= $current_page == 'conges' ? 'active' : '' ?>">
    <a class="sidebar-link" href="/conges/historique" aria-expanded="false">
        <i class="ti ti-calendar-time"></i>
        <span class="hide-menu">Historique</span>
    </a>
</li>
```

### Pour les Managers/Admin

Dans le fichier `app/views/admin/dashboard.php` ou dans le menu admin, ajoutez ces liens :

```php
<!-- Section Validation des Congés pour Admin/Managers -->
<li class="nav-small-cap">
    <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
    <span class="hide-menu">Gestion Congés</span>
</li>

<li class="sidebar-item <?= $current_page == 'conges_validation' ? 'active' : '' ?>">
    <a class="sidebar-link" href="/conges/validation" aria-expanded="false">
        <i class="ti ti-calendar-check"></i>
        <span class="hide-menu">Validation Demandes</span>
    </a>
</li>

<li class="sidebar-item <?= $current_page == 'conges_planning' ? 'active' : '' ?>">
    <a class="sidebar-link" href="/conges/planning" aria-expanded="false">
        <i class="ti ti-calendar-stats"></i>
        <span class="hide-menu">Planning Absences</span>
    </a>
</li>
```

---

## 📍 Emplacement des liens dans le menu

### Option 1 : Dans `app/views/layout.php`

Ajoutez les liens des congés dans la section de navigation, après la section "Compte" et avant la déconnexion :

```php
<!-- Avant cette section : -->
<li class="nav-small-cap">
    <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
    <span class="hide-menu">Compte</span>
</li>

<!-- Ajoutez ici les liens Congés pour employés -->

<li class="sidebar-item">
    <a class="sidebar-link" href="/logout" aria-expanded="false">
        <i class="ti ti-logout"></i>
        <span class="hide-menu">Déconnexion</span>
    </a>
</li>
```

### Option 2 : Conditionnel selon le rôle

Vous pouvez ajouter les liens conditionnellement selon le type d'utilisateur :

```php
<?php 
$typeUtilisateur = $_SESSION['type_utilisateur_id'] ?? null;
$isEmploye = true; // Vérifier si l'utilisateur a un compte employé
$isAdmin = in_array($typeUtilisateur, [1]); // 1 = Admin
?>

<?php if ($isEmploye): ?>
    <!-- Liens Congés pour employés -->
    <li class="sidebar-item">
        <a class="sidebar-link" href="/conges/dashboard">
            <i class="ti ti-calendar-check"></i>
            <span class="hide-menu">Mes Congés</span>
        </a>
    </li>
<?php endif; ?>

<?php if ($isAdmin): ?>
    <!-- Liens Congés pour admin -->
    <li class="sidebar-item">
        <a class="sidebar-link" href="/conges/validation">
            <i class="ti ti-calendar-check"></i>
            <span class="hide-menu">Validation Demandes</span>
        </a>
    </li>
<?php endif; ?>
```

---

## 🎯 Routes disponibles

### Pour les employés
- `GET /conges/dashboard` : Dashboard avec solde et demandes récentes
- `GET /conges/demande` : Formulaire de nouvelle demande
- `POST /conges/soumettre` : Soumettre une demande de congé
- `GET /conges/historique` : Historique complet des demandes
- `GET /conges/detail?id=X` : Détails d'une demande spécifique
- `POST /conges/annuler` : Annuler une demande en attente

### Pour les managers/admin
- `GET /conges/validation` : Liste des demandes en attente de validation
- `POST /conges/approuver` : Approuver une demande
- `POST /conges/refuser` : Refuser une demande
- `GET /conges/planning` : Planning des absences

### API AJAX
- `GET /conges/solde?employe_id=X&annee=Y` : Récupérer le solde d'un employé
- `GET /conges/calculer-jours?date_debut=X&date_fin=Y` : Calculer le nombre de jours ouvrés
- `GET /conges/verifier-conflit?employe_id=X&date_debut=Y&date_fin=Z` : Vérifier les conflits

---

## ✅ Fonctionnalités implémentées

### Pour les employés
- ✅ Visualisation du solde de congés (acquis, pris, reportés)
- ✅ Création de demandes de congés
- ✅ Gestion de différents types de congés (payés, sans solde, spéciaux, maladie, etc.)
- ✅ Upload de justificatifs (pour congés maladie, maternité, etc.)
- ✅ Calcul automatique des jours ouvrés
- ✅ Vérification des conflits de dates
- ✅ Vérification du solde disponible
- ✅ Historique complet des demandes
- ✅ Annulation de demandes en attente
- ✅ Visualisation des détails et historique d'une demande

### Pour les managers/admin
- ✅ Liste des demandes en attente de validation
- ✅ Filtrage par département
- ✅ Approbation/refus des demandes avec commentaires
- ✅ Vérification du solde avant approbation
- ✅ Planning des absences avec filtres
- ✅ Visualisation des détails d'une demande

### Calculs automatiques
- ✅ 2.5 jours/mois d'acquisition (30 jours/an)
- ✅ Cumul sur 3 ans maximum (90 jours)
- ✅ Reports de 30 jours maximum par an
- ✅ Calcul pro rata en cas d'embauche en cours d'année
- ✅ Calcul des jours ouvrés (excluant weekends)

---

## 🔐 Gestion des permissions

Le système vérifie automatiquement :
- Si l'utilisateur est connecté
- Si l'utilisateur est un employé
- Si l'utilisateur est admin/manager pour les fonctionnalités de validation

Les vérifications sont faites dans le contrôleur `CongesController`.

---

## 📝 Notes importantes

1. **Session** : Le système utilise `$_SESSION['user_id']` et `$_SESSION['type_utilisateur_id']` pour identifier l'utilisateur
2. **Dossier uploads** : Assurez-vous que le dossier `public/uploads/conges` existe et est accessible en écriture
3. **Base de données** : Les tables sont créées avec des contraintes de clés étrangères
4. **Calculs** : Les soldes sont mis à jour automatiquement lors de l'approbation d'une demande
5. **Historique** : Toutes les actions sont tracées dans la table `historiques_conges`

---

## 🎨 Personnalisation

Vous pouvez personnaliser :
- Les icônes dans les menus (utiliser les icônes Tabler Icons déjà présentes)
- Les couleurs des badges de statut
- Les messages d'alerte
- Le format des dates (actuellement DD/MM/YYYY)

---

## 🐛 Dépannage

### Les routes ne fonctionnent pas
- Vérifiez que les routes sont bien ajoutées dans `app/config/routes.php`
- Vérifiez que le contrôleur `CongesController` est bien importé

### Erreur lors de l'upload de justificatif
- Vérifiez que le dossier `public/uploads/conges` existe
- Vérifiez les permissions d'écriture (chmod 755)

### Erreur de calcul de solde
- Vérifiez que la date d'embauche est bien renseignée pour chaque employé
- Vérifiez que les soldes sont initialisés (se font automatiquement lors de la première demande)

### Les liens ne s'affichent pas dans le menu
- Vérifiez que vous avez bien ajouté les liens dans `layout.php` ou dans la vue appropriée
- Vérifiez que la variable `$current_page` est définie pour activer la classe CSS "active"

---

## 📞 Support

Pour toute question ou problème, vérifiez :
1. Les logs dans `app/log/`
2. Les erreurs PHP dans les logs du serveur
3. La console du navigateur pour les erreurs JavaScript

---

**Module créé le :** <?= date('d/m/Y') ?>
**Version :** 1.0

