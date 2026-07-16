<?php

use app\controllers\AuthController;
use app\controllers\ProfilController;
use app\controllers\CandidatController;
use flight\Engine;
use flight\net\Router;

// use Flight;
use app\controllers\ScoringController;
use app\controllers\FinalProfilsController;
use app\controllers\AdminController;
use app\models\ScoringModel;
use app\controllers\DepartementController;
use app\controllers\EmployeController;
use app\controllers\PostesController;
use app\controllers\RecruteurController;
use app\controllers\EvaluateurController;
use app\controllers\CongesController;

$authController = new AuthController();

$router->get('/', [$authController, 'showProfileSelection']);

Flight::route('GET /login', [$authController, 'showLogin']);
Flight::route('GET /register', [$authController, 'showRegister']);
Flight::route('POST /register', [$authController, 'register']);
Flight::route('POST /login', [$authController, 'login']);
Flight::route('GET /logout', [$authController, 'logout']);

// Routes pour l'administration
$adminController = new AdminController();
$router->get('/admin/dashboard', [$adminController, 'dashboard']);

// Routes pour les profils
$profilController = new ProfilController();
Flight::route('GET /profils', [$profilController, 'showListProfil']);
Flight::route('GET /profil/@id', [$profilController, 'showProfilDetails']);

$departementController = new DepartementController();
$router->get('/admin/departements', [$departementController, 'index']);
$router->post('/admin/departements/create', [$departementController, 'create']);
$router->post('/admin/departements/update/@id:[0-9]+', [$departementController, 'update']);
$router->post('/admin/departements/delete/@id:[0-9]+', [$departementController, 'delete']);
$employeController = new EmployeController();
$router->get('/admin/employes', [$employeController, 'index2']);
$router->get('/admin/employes/show/@id:[0-9]+', [$employeController, 'show']);
$router->post('/admin/employes/embaucher', [$employeController, 'embaucher']);
$postesController = new PostesController();
$router->get('/admin/postes', [$postesController, 'index']);
$router->post('/admin/postes/create', [$postesController, 'create']);
$router->post('/admin/postes/update/@id:[0-9]+', [$postesController, 'update']);
$router->post('/admin/postes/delete/@id:[0-9]+', [$postesController, 'delete']);
$router->get('/postes', [$postesController, 'listAvailable']);
$router->get('/admin/candidats', [$postesController, 'index2']);

$recruteurController = new RecruteurController();
$router->get('/recruteur/dashboard', [$recruteurController, 'dashboard']);
$router->get('/recruteur/employees', [$recruteurController, 'employes']);
$router->get('/recruteur/annonces', [$recruteurController, 'annonces']);

$evaluateurController = new EvaluateurController();
$router->get('/evaluateur/dashboard', [$evaluateurController, 'dashboard']);

// Routes pour les candidatures
$candidatController = new CandidatController();
Flight::route('GET /deposer-dossier/@poste_id', [$candidatController, 'showChoixInscription']);
Flight::route('GET /deposer-dossier/@poste_id/inscription', [$candidatController, 'showFormulaireCandidat']);
Flight::route('GET /deposer-dossier/@poste_id/candidature', [$candidatController, 'showFormulaireCandidature']);
Flight::route('POST /deposer-dossier/@poste_id/traiter-inscription', [$candidatController, 'traiterFormulaireCandidat']);
Flight::route('POST /deposer-dossier/@poste_id/traiter-candidature', [$candidatController, 'traiterFormulaireCandidature']);

// Vérification des candidats pour un poste
Flight::route('GET /verifier-candidats/@poste_id', [$candidatController, 'verifierCandidatsPourPoste']);
Flight::route('GET /candidats-satisfaisants/@poste_id', [$candidatController, 'listeCandidatsSatisfaisants']);

// Filtrage des CV
Flight::route('GET /admin/filtres-cv/@poste_id', [$candidatController, 'showFiltresCV']);
Flight::route('POST /filtres-cv/@poste_id/appliquer', [$candidatController, 'appliquerFiltresCV']);
Flight::route('GET /filtres-cv/@poste_id/exporter', [$candidatController, 'exporterCVFiltres']);

Flight::route('GET /showTest ', [$candidatController, 'showTest']);

Flight::route('GET /candidat/dashboard', [$candidatController, 'dashboard']);

$Recrutement_Controller = new \app\controllers\RecrutementController();

$router->get('/recrutement', [$Recrutement_Controller, 'index']);
$router->get('/recrutement/form(/@id:[0-9]+)?', [$Recrutement_Controller, 'form']);
$router->post('/recrutement/form(/@id:[0-9]+)?', [$Recrutement_Controller, 'form']);
$router->post('/recrutement/save', [$Recrutement_Controller, 'save']);
$router->post('/recrutement/validate/@id:[0-9]+', [$Recrutement_Controller, 'validate']);
$router->get('/recrutement/clone/@id:[0-9]+', [$Recrutement_Controller, 'clone']);
$router->get('/recrutement/history', [$Recrutement_Controller, 'history']);
$router->get('/recrutement/expired', [$Recrutement_Controller, 'expired']);
$router->get('/recrutement/candidatures', [$Recrutement_Controller, 'candidatures']);
$router->get('/recrutement/toutes-candidatures', [$Recrutement_Controller, 'toutesCandidatures']);
$router->post('/recrutement/update-statut-candidature/@id:[0-9]+', [$Recrutement_Controller, 'updateStatutCandidature']);
$router->get('/recrutement/apply/@id:[0-9]+', [$Recrutement_Controller, 'apply']);

$Profil_Controller = new \app\controllers\ProfilController();

$router->get('/admin/profil', [$Profil_Controller, 'index']);
$router->get('/profil/create', [$Profil_Controller, 'create']);
$router->post('/profil/create', [$Profil_Controller, 'create']);
$router->get('/profil/edit/@id:[0-9]+', [$Profil_Controller, 'edit']);
$router->post('/profil/edit/@id:[0-9]+', [$Profil_Controller, 'edit']);
$router->post('/profil/save', [$Profil_Controller, 'save']);
$router->get('/profil/delete/@id:[0-9]+', [$Profil_Controller, 'delete']);
$router->post('/profil/filter', [$Profil_Controller, 'filter']);
$router->get('/profil/clean-duplicates', [$Profil_Controller, 'cleanDuplicates']);

$Employe_Controller = new \app\controllers\EmployeController();

$router->get('/employes', [$Employe_Controller, 'index']);
$router->get('/employes/show/@id:[0-9]+', [$Employe_Controller, 'show']);
$router->post('/employes/embaucher', [$Employe_Controller, 'embaucher']);
$router->post('/admin/employes/assigner-organismes/@id:[0-9]+', [$Employe_Controller, 'assignerOrganismes']);
// Routes pour générer le PDF du contrat d'essai
$ContratPdf_Controller = new \app\controllers\ContratPdfController();
$router->get('/employes/contrat-pdf/@id:[0-9]+', [$ContratPdf_Controller, 'generer']);
$router->get('/employes/contrat-pdf/@id:[0-9]+/afficher', [$ContratPdf_Controller, 'afficher']);
include 'QcmTest_routes.php';


$controller = new ScoringController();

// 📌 Liste des tests
Flight::route('/recruteur/tests', [$controller, 'index']);

// 📌 Liste des candidats d’un test (avec filtres possibles : qualifie, diplome, experience, competences)
Flight::route('/tests/@id/candidats', [$controller, 'candidats']);

// 📌 Profil complet d’un candidat
Flight::route('/candidats/@id', [$controller, 'profil']);

// ==========================================

// Affiche le formulaire
Flight::route('GET /candidatures/@id/evaluation', function ($id) {
    $controller = new ScoringController();
    $controller->showEvaluation($id);
});

// Enregistre le formulaire
Flight::route('POST /candidatures/evaluation/save', function () {
    $controller = new ScoringController();
    $controller->saveEvaluation();
});

Flight::route('/validateTestQCM/@profil', function ($profil) {
    $controller = new ScoringController();
    $controller->validate($profil);
});

Flight::route('POST /validateQCM', function () {
    $data = json_decode(file_get_contents('php://input'), true);
    $testId = $data['testId'] ?? null;
    error_log("ny tay");
    $controller = new ScoringController();
    $controller->validateQCM($testId);
});


$finalController = new FinalProfilsController();

// Liste des profils finals (avec page HTML)
Flight::route('GET /admin/validation', [$finalController, 'index']);

// API JSON (filtrage ajax)
Flight::route('GET /api/final-profils', [$finalController, 'json']);

Flight::route('GET /admin/entretiens', function () {
    $controller = new ScoringController();
    $controller->calendar();
});

Flight::route('GET /entretien/postes', function () {
    $controller = new ScoringController();
    $controller->getEntretienByDate(Flight::request()->query['date']);
});

Flight::route('GET /entretien/candidats', function () {
    $controller = new ScoringController();
    $controller->getEntretiensByPoste(Flight::request()->query['poste_id']);
});

Flight::route('GET /info/ajax', callback: function () {
    $controller = new ScoringController();
    $controller->getInfoCandidature(Flight::request()->query['candidature'], Flight::request()->query['poste']);
});

// =====================================================
// ROUTES POUR LA GESTION DES CONGÉS
// =====================================================
$congesController = new CongesController();

// Routes pour les employés
$router->get('/conges/dashboard', [$congesController, 'dashboard']);
$router->get('/conges/demande', [$congesController, 'showDemande']);
$router->post('/conges/soumettre', [$congesController, 'soumettreDemande']);
$router->get('/conges/historique', [$congesController, 'historique']);
$router->get('/conges/detail', [$congesController, 'showDemandeDetail']);
$router->post('/conges/annuler', [$congesController, 'annulerDemande']);

// Routes pour les managers/admin (validation et planning)
$router->get('/conges/validation', [$congesController, 'listeValidation']);
$router->post('/conges/approuver', [$congesController, 'approuverDemande']);
$router->post('/conges/refuser', [$congesController, 'refuserDemande']);
$router->get('/conges/planning', [$congesController, 'planning']);

// API routes (AJAX)
Flight::route('GET /conges/solde', [$congesController, 'getSolde']);
Flight::route('GET /conges/calculer-jours', [$congesController, 'calculerJours']);
Flight::route('GET /conges/verifier-conflit', [$congesController, 'verifierConflit']);

