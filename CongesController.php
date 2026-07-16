<?php
namespace app\controllers;

use Flight;
use app\models\CongesModel;
use app\models\EmployeModel;

class CongesController {
    protected $congesModel;
    protected $employeModel;

    public function __construct() {
        $this->congesModel = new CongesModel(Flight::db());
        $this->employeModel = new EmployeModel(Flight::db());
    }

    /**
     * Récupérer l'ID de l'employé connecté depuis la session
     */
    private function getEmployeIdFromSession() {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            Flight::redirect('/login');
            return null;
        }

        // Récupérer l'employé correspondant à l'utilisateur
        $query = "SELECT id FROM employes WHERE utilisateur_id = ?";
        $stmt = Flight::db()->prepare($query);
        $stmt->execute([$userId]);
        $employe = $stmt->fetch(\PDO::FETCH_ASSOC);

        return $employe ? $employe['id'] : null;
    }

    /**
     * Vérifier si l'utilisateur est admin ou manager
     */
    private function isAdminOrManager() {
        $userType = $_SESSION['type_utilisateur_id'] ?? null;
        return in_array($userType, [1, 2]); // 1 = Admin, 2 = Manager/Recruteur
    }

    /**
     * Dashboard des congés pour un employé
     * Affiche le solde, les demandes récentes, etc.
     */
    public function dashboard() {
        $employeId = $this->getEmployeIdFromSession();
        if (!$employeId) {
            Flight::redirect('/login');
            return;
        }

        $annee = Flight::request()->query->annee ?? date('Y');
        $solde = $this->congesModel->getSoldeConges($employeId, $annee);
        $soldeConsolide = $this->congesModel->getSoldeConsolide($employeId);
        $demandes = $this->congesModel->getDemandesByEmploye($employeId);
        $typesConges = $this->congesModel->getAllTypesConges();

        Flight::render('conges/dashboard', [
            'solde' => $solde,
            'soldeConsolide' => $soldeConsolide,
            'demandes' => $demandes,
            'typesConges' => $typesConges,
            'annee' => $annee,
            'current_page' => 'conges'
        ]);
    }

    /**
     * Afficher le formulaire de demande de congé
     */
    public function showDemande() {
        $employeId = $this->getEmployeIdFromSession();
        if (!$employeId) {
            Flight::redirect('/login');
            return;
        }

        $annee = date('Y');
        $solde = $this->congesModel->getSoldeConges($employeId, $annee);
        $typesConges = $this->congesModel->getAllTypesConges();
        $demandeId = Flight::request()->query->id ?? null;
        $demande = null;

        if ($demandeId) {
            $demande = $this->congesModel->getDemandeById($demandeId);
            // Vérifier que la demande appartient à l'employé
            if ($demande && $demande['employe_id'] != $employeId) {
                Flight::redirect('/conges/dashboard');
                return;
            }
        }

        Flight::render('conges/formulaire_demande', [
            'solde' => $solde,
            'typesConges' => $typesConges,
            'demande' => $demande,
            'current_page' => 'conges'
        ]);
    }

    /**
     * Soumettre une demande de congé
     */
    public function soumettreDemande() {
        $employeId = $this->getEmployeIdFromSession();
        if (!$employeId) {
            Flight::json(['success' => false, 'message' => 'Non authentifié'], 401);
            return;
        }

        $data = Flight::request()->data;

        // Validation
        if (empty($data->type_conge_id) || empty($data->date_debut) || empty($data->date_fin)) {
            Flight::json(['success' => false, 'message' => 'Tous les champs sont requis'], 400);
            return;
        }

        // Vérifier les dates
        $dateDebut = new \DateTime($data->date_debut);
        $dateFin = new \DateTime($data->date_fin);

        if ($dateFin < $dateDebut) {
            Flight::json(['success' => false, 'message' => 'La date de fin doit être après la date de début'], 400);
            return;
        }

        // Vérifier les conflits
        $conflit = $this->congesModel->verifierConflit($employeId, $data->date_debut, $data->date_fin);
        if ($conflit) {
            Flight::json(['success' => false, 'message' => 'Conflit avec une autre demande de congé'], 400);
            return;
        }

        // Vérifier le solde pour les congés payés
        $typeConge = $this->congesModel->getTypeCongeById($data->type_conge_id);
        if ($typeConge && $typeConge['code'] == 'CP') {
            $nombreJours = $this->congesModel->calculerJoursOuvres($data->date_debut, $data->date_fin);
            $solde = $this->congesModel->getSoldeConges($employeId);
            if ($solde['solde_actuel'] < $nombreJours) {
                Flight::json(['success' => false, 'message' => 'Solde de congés insuffisant'], 400);
                return;
            }
        }

        // Gérer l'upload du justificatif si nécessaire
        $justificatif = null;
        if ($typeConge && $typeConge['necessite_justificatif'] && isset($_FILES['justificatif'])) {
            $justificatif = $this->uploadJustificatif($employeId, $_FILES['justificatif']);
            if (!$justificatif) {
                Flight::json(['success' => false, 'message' => 'Erreur lors de l\'upload du justificatif'], 400);
                return;
            }
        }

        // Créer la demande
        $demandeData = [
            'employe_id' => $employeId,
            'type_conge_id' => $data->type_conge_id,
            'date_debut' => $data->date_debut,
            'date_fin' => $data->date_fin,
            'motif' => $data->motif ?? null,
            'justificatif' => $justificatif
        ];

        $demandeId = $this->congesModel->creerDemande($demandeData);

        if ($demandeId) {
            Flight::json(['success' => true, 'message' => 'Demande de congé soumise avec succès', 'id' => $demandeId], 201);
        } else {
            Flight::json(['success' => false, 'message' => 'Erreur lors de la création de la demande'], 500);
        }
    }

    /**
     * Upload d'un justificatif
     */
    private function uploadJustificatif($employeId, $file) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return null;
        }

        $uploadDir = __DIR__ . '/../../public/uploads/conges/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'justificatif_' . $employeId . '_' . time() . '.' . $extension;
        $filepath = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return 'uploads/conges/' . $filename;
        }

        return null;
    }

    /**
     * Afficher l'historique des demandes d'un employé
     */
    public function historique() {
        $employeId = $this->getEmployeIdFromSession();
        if (!$employeId) {
            Flight::redirect('/login');
            return;
        }

        $statut = Flight::request()->query->statut ?? null;
        $demandes = $this->congesModel->getDemandesByEmploye($employeId, $statut);
        $statuts = $this->congesModel->getAllStatutsDemande();

        Flight::render('conges/historique', [
            'demandes' => $demandes,
            'statuts' => $statuts,
            'statutFiltre' => $statut,
            'current_page' => 'conges'
        ]);
    }

    /**
     * Afficher les détails d'une demande
     */
    public function showDemandeDetail() {
        $employeId = $this->getEmployeIdFromSession();
        $demandeId = Flight::request()->query->id ?? null;

        if (!$demandeId) {
            Flight::redirect('/conges/historique');
            return;
        }

        $demande = $this->congesModel->getDemandeById($demandeId);
        if (!$demande) {
            Flight::redirect('/conges/historique');
            return;
        }

        // Vérifier les droits : l'employé peut voir sa demande, ou admin/manager
        if ($demande['employe_id'] != $employeId && !$this->isAdminOrManager()) {
            Flight::redirect('/conges/dashboard');
            return;
        }

        $historique = $this->congesModel->getHistoriqueDemande($demandeId);
        $isAdmin = $this->isAdminOrManager();

        Flight::render('conges/detail_demande', [
            'demande' => $demande,
            'historique' => $historique,
            'isAdmin' => $isAdmin,
            'current_page' => 'conges'
        ]);
    }

    /**
     * Annuler une demande de congé
     */
    public function annulerDemande() {
        $employeId = $this->getEmployeIdFromSession();
        $demandeId = Flight::request()->data->id ?? null;

        if (!$demandeId) {
            Flight::json(['success' => false, 'message' => 'ID de demande manquant'], 400);
            return;
        }

        $result = $this->congesModel->annulerDemande($demandeId, $employeId);

        if ($result) {
            Flight::json(['success' => true, 'message' => 'Demande annulée avec succès'], 200);
        } else {
            Flight::json(['success' => false, 'message' => 'Erreur lors de l\'annulation'], 500);
        }
    }

    // ============================================
    // GESTION POUR MANAGERS/ADMIN
    // ============================================

    /**
     * Afficher la liste des demandes en attente de validation
     */
    public function listeValidation() {
        if (!$this->isAdminOrManager()) {
            Flight::redirect('/conges/dashboard');
            return;
        }

        $departementId = Flight::request()->query->departement_id ?? null;
        $demandes = $this->congesModel->getDemandesEnAttente($departementId);

        // Récupérer les départements pour le filtre
        $query = "SELECT * FROM departements ORDER BY nom";
        $stmt = Flight::db()->prepare($query);
        $stmt->execute();
        $departements = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        Flight::render('conges/liste_validation', [
            'demandes' => $demandes,
            'departements' => $departements,
            'departementFiltre' => $departementId,
            'current_page' => 'conges_validation'
        ]);
    }

    /**
     * Approuver une demande de congé
     */
    public function approuverDemande() {
        if (!$this->isAdminOrManager()) {
            Flight::json(['success' => false, 'message' => 'Accès non autorisé'], 403);
            return;
        }

        $approuvePar = $this->getEmployeIdFromSession();
        $data = Flight::request()->data;
        $demandeId = $data->id ?? null;
        $commentaire = $data->commentaire ?? null;

        if (!$demandeId) {
            Flight::json(['success' => false, 'message' => 'ID de demande manquant'], 400);
            return;
        }

        $result = $this->congesModel->approuverDemande($demandeId, $approuvePar, $commentaire);

        if ($result['success']) {
            Flight::json(['success' => true, 'message' => 'Demande approuvée avec succès'], 200);
        } else {
            Flight::json(['success' => false, 'message' => $result['message'] ?? 'Erreur lors de l\'approbation'], 400);
        }
    }

    /**
     * Refuser une demande de congé
     */
    public function refuserDemande() {
        if (!$this->isAdminOrManager()) {
            Flight::json(['success' => false, 'message' => 'Accès non autorisé'], 403);
            return;
        }

        $refusePar = $this->getEmployeIdFromSession();
        $data = Flight::request()->data;
        $demandeId = $data->id ?? null;
        $commentaire = $data->commentaire ?? null;

        if (!$demandeId || !$commentaire) {
            Flight::json(['success' => false, 'message' => 'ID de demande et commentaire requis'], 400);
            return;
        }

        $result = $this->congesModel->refuserDemande($demandeId, $refusePar, $commentaire);

        if ($result) {
            Flight::json(['success' => true, 'message' => 'Demande refusée'], 200);
        } else {
            Flight::json(['success' => false, 'message' => 'Erreur lors du refus'], 500);
        }
    }

    /**
     * Afficher le planning des absences
     */
    public function planning() {
        if (!$this->isAdminOrManager()) {
            Flight::redirect('/conges/dashboard');
            return;
        }

        $dateDebut = Flight::request()->query->date_debut ?? date('Y-m-01');
        $dateFin = Flight::request()->query->date_fin ?? date('Y-m-t');
        $departementId = Flight::request()->query->departement_id ?? null;

        $absences = $this->congesModel->getPlanningAbsences($dateDebut, $dateFin, $departementId);

        // Récupérer les départements pour le filtre
        $query = "SELECT * FROM departements ORDER BY nom";
        $stmt = Flight::db()->prepare($query);
        $stmt->execute();
        $departements = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        Flight::render('conges/planning', [
            'absences' => $absences,
            'departements' => $departements,
            'dateDebut' => $dateDebut,
            'dateFin' => $dateFin,
            'departementFiltre' => $departementId,
            'current_page' => 'conges_planning'
        ]);
    }

    /**
     * API : Récupérer le solde d'un employé (pour AJAX)
     */
    public function getSolde() {
        $employeId = Flight::request()->query->employe_id ?? $this->getEmployeIdFromSession();
        $annee = Flight::request()->query->annee ?? date('Y');

        if (!$employeId) {
            Flight::json(['success' => false, 'message' => 'ID employé manquant'], 400);
            return;
        }

        $solde = $this->congesModel->getSoldeConges($employeId, $annee);
        Flight::json(['success' => true, 'solde' => $solde], 200);
    }

    /**
     * API : Calculer le nombre de jours entre deux dates (pour AJAX)
     */
    public function calculerJours() {
        $dateDebut = Flight::request()->query->date_debut ?? null;
        $dateFin = Flight::request()->query->date_fin ?? null;

        if (!$dateDebut || !$dateFin) {
            Flight::json(['success' => false, 'message' => 'Dates manquantes'], 400);
            return;
        }

        $nombreJours = $this->congesModel->calculerJoursOuvres($dateDebut, $dateFin);
        Flight::json(['success' => true, 'nombre_jours' => $nombreJours], 200);
    }

    /**
     * API : Vérifier les conflits (pour AJAX)
     */
    public function verifierConflit() {
        $employeId = Flight::request()->query->employe_id ?? $this->getEmployeIdFromSession();
        $dateDebut = Flight::request()->query->date_debut ?? null;
        $dateFin = Flight::request()->query->date_fin ?? null;
        $excludeId = Flight::request()->query->exclude_id ?? null;

        if (!$employeId || !$dateDebut || !$dateFin) {
            Flight::json(['success' => false, 'message' => 'Paramètres manquants'], 400);
            return;
        }

        $conflit = $this->congesModel->verifierConflit($employeId, $dateDebut, $dateFin, $excludeId);
        Flight::json(['success' => true, 'conflit' => $conflit], 200);
    }
}

