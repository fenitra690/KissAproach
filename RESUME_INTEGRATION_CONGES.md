# 📋 Résumé d'Intégration - Module de Gestion des Congés

## ✅ Fichiers créés et emplacements

### 1. Base de données SQL
📁 **`base-Donnes/conges_tables.sql`**
- Contient toutes les tables nécessaires pour la gestion des congés
- À exécuter UNE SEULE FOIS dans votre base de données MySQL

### 2. Modèle (Model)
📁 **`app/models/CongesModel.php`**
- Toutes les méthodes de gestion des données (CRUD)
- Calculs automatiques des soldes (2.5 jours/mois, cumul 3 ans)
- Vérification des conflits et validations

### 3. Contrôleur (Controller)
📁 **`app/controllers/CongesController.php`**
- Tous les endpoints pour les employés et managers/admin
- Gestion des permissions et authentification

### 4. Vues (Views) - Dossier `app/views/conges/`
- **`dashboard.php`** : Dashboard employé avec solde et demandes récentes
- **`formulaire_demande.php`** : Formulaire pour créer une demande
- **`historique.php`** : Historique complet des demandes
- **`detail_demande.php`** : Détails d'une demande spécifique
- **`liste_validation.php`** : Liste des demandes en attente (pour managers/admin)
- **`planning.php`** : Planning des absences (pour managers/admin)

### 5. Routes
📁 **`app/config/routes.php`**
- Routes déjà ajoutées automatiquement
- Pas d'action supplémentaire nécessaire

---

## 🔧 Installation rapide

### Étape 1 : Exécuter le SQL
```bash
# Connectez-vous à votre base de données MySQL et exécutez :
mysql -u root -p gestion_entreprise2 < base-Donnes/conges_tables.sql

# OU via phpMyAdmin : Importez le fichier conges_tables.sql
```

### Étape 2 : Créer le dossier d'upload
```bash
mkdir -p public/uploads/conges
chmod 755 public/uploads/conges
```

### Étape 3 : Ajouter les liens dans les menus
Voir les instructions ci-dessous ⬇️

---

## 🔗 LIENS À AJOUTER DANS LES MENUS

### Option A : Pour TOUS les employés (dans `app/views/layout.php`)

Ajoutez cette section dans le menu de navigation, avant la section "Compte" :

```php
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

### Option B : Pour les ADMIN uniquement (dans `app/views/admin/dashboard.php`)

Ajoutez cette section dans le menu admin, après la section "Gestion" :

```php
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

### Option C : Conditionnel selon le rôle (recommandé)

Dans `app/views/layout.php`, ajoutez conditionnellement selon le type d'utilisateur :

```php
<?php 
$typeUtilisateur = $_SESSION['type_utilisateur_id'] ?? null;
$isEmploye = true; // À adapter selon votre logique
$isAdmin = ($typeUtilisateur == 1); // 1 = Admin
?>

<?php if ($isEmploye): ?>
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
<?php endif; ?>

<?php if ($isAdmin): ?>
    <!-- Section Validation pour Admin -->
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
<?php endif; ?>
```

---

## 📍 Où exactement ajouter les liens ?

### Dans `app/views/layout.php` :

Cherchez la section avec les liens du menu, généralement après :
```php
<li class="sidebar-item <?= $current_page == 'validation' ? 'active' : '' ?>">
    <a class="sidebar-link" href="/admin/validation/" aria-expanded="false">
        <i class="ti ti-user-plus"></i>
        <span class="hide-menu">Validation Recrutements</span>
    </a>
</li>
```

Et ajoutez juste avant :
```php
<li class="nav-small-cap">
    <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
    <span class="hide-menu">Compte</span>
</li>
```

---

## ✅ Checklist d'intégration

- [ ] Fichier SQL exécuté dans la base de données
- [ ] Dossier `public/uploads/conges` créé avec permissions d'écriture
- [ ] Liens ajoutés dans le menu pour les employés
- [ ] Liens ajoutés dans le menu pour les admin (si nécessaire)
- [ ] Tester la création d'une demande de congé
- [ ] Tester l'approbation/refus d'une demande (si admin)
- [ ] Vérifier que les calculs de solde fonctionnent correctement

---

## 🎯 Fonctionnalités disponibles

### Pour les employés :
- ✅ Voir son solde de congés
- ✅ Créer une demande de congé
- ✅ Voir l'historique de ses demandes
- ✅ Annuler une demande en attente
- ✅ Upload de justificatifs si nécessaire

### Pour les managers/admin :
- ✅ Voir toutes les demandes en attente
- ✅ Approuver ou refuser des demandes
- ✅ Voir le planning des absences
- ✅ Filtrer par département

---

## 📝 Calculs automatiques

- **Acquisition** : 2.5 jours/mois (30 jours/an)
- **Cumul** : 90 jours maximum sur 3 ans
- **Reports** : 30 jours maximum par an
- **Jours ouvrés** : Calcul automatique (excluant weekends)

---

## 🚀 Test rapide

1. Connectez-vous en tant qu'employé
2. Allez sur `/conges/dashboard`
3. Cliquez sur "Nouvelle Demande"
4. Remplissez le formulaire et soumettez
5. La demande apparaîtra dans l'historique avec le statut "En Attente"

---

**Module prêt à l'emploi !** 🎉

Pour plus de détails, consultez `INTEGRATION_CONGES.md`

