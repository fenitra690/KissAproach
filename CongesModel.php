<?php
namespace app\models;

use PDO;

class CongesModel {
    protected $db;
    
    // Taux d'acquisition par défaut : 2.5 jours/mois
    const TAUX_ACQUISITION_MOIS = 2.5;
    // Durée de cumul : 3 ans
    const DUREE_CUMUL_ANNEES = 3;
    // Solde maximum : 90 jours
    const SOLDE_MAXIMUM = 90.0;

    public function __construct($db) {
        $this->db = $db;
    }

    /**
     * Récupérer tous les types de congés
     */
    public function getAllTypesConges() {
        $query = "SELECT * FROM types_conges ORDER BY libelle";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer un type de congé par ID
     */
    public function getTypeCongeById($id) {
        $query = "SELECT * FROM types_conges WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer tous les statuts de demande
     */
    public function getAllStatutsDemande() {
        $query = "SELECT * FROM statuts_demande_conge ORDER BY id";
        $stmt = $this->db->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer le solde de congés d'un employé pour une année
     */
    public function getSoldeConges($employeId, $annee = null) {
        if ($annee === null) {
            $annee = date('Y');
        }
        
        $query = "SELECT * FROM soldes_conges WHERE employe_id = ? AND annee = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$employeId, $annee]);
        $solde = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Si le solde n'existe pas, le créer
        if (!$solde) {
            $this->initialiserSoldeEmploye($employeId, $annee);
            return $this->getSoldeConges($employeId, $annee);
        }
        
        return $solde;
    }

    /**
     * Initialiser ou mettre à jour le solde d'un employé pour une année
     */
    public function initialiserSoldeEmploye($employeId, $annee = null) {
        if ($annee === null) {
            $annee = date('Y');
        }
        
        // Vérifier si le solde existe déjà
        $existing = $this->getSoldeConges($employeId, $annee);
        if ($existing) {
            return $existing;
        }
        
        // Récupérer l'année précédente pour calculer les reports
        $anneePrecedente = $annee - 1;
        $soldePrecedent = $this->getSoldeConges($employeId, $anneePrecedente);
        $joursReports = 0;
        
        if ($soldePrecedent && $soldePrecedent['solde_actuel'] > 0) {
            // Calculer les reports (max 30 jours reportables)
            $joursReports = min(30.0, $soldePrecedent['solde_actuel']);
        }
        
        // Calculer les jours acquis pour l'année
        // Si l'employé est embauché dans l'année, calculer pro rata
        $joursAcquis = $this->calculerJoursAcquisAnnee($employeId, $annee);
        
        // Insérer le solde
        $query = "INSERT INTO soldes_conges 
                  (employe_id, annee, solde_initial, jours_acquis, jours_reports, solde_actuel, solde_max) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($query);
        $soldeActuel = $joursReports + $joursAcquis;
        $soldeMax = self::SOLDE_MAXIMUM;
        
        $stmt->execute([
            $employeId, 
            $annee, 
            0, 
            $joursAcquis, 
            $joursReports, 
            min($soldeActuel, $soldeMax),
            $soldeMax
        ]);
        
        return $this->getSoldeConges($employeId, $annee);
    }

    /**
     * Calculer les jours acquis pour une année donnée
     * 2.5 jours/mois, pro rata si embauché dans l'année
     */
    public function calculerJoursAcquisAnnee($employeId, $annee) {
        // Récupérer la date d'embauche
        $query = "SELECT date_embauche FROM employes WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$employeId]);
        $employe = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$employe || !$employe['date_embauche']) {
            // Si pas de date d'embauche, considérer toute l'année
            return self::TAUX_ACQUISITION_MOIS * 12;
        }
        
        $dateEmbauche = new \DateTime($employe['date_embauche']);
        $debutAnnee = new \DateTime("$annee-01-01");
        $finAnnee = new \DateTime("$annee-12-31");
        
        // Si embauché après le début de l'année
        if ($dateEmbauche > $debutAnnee) {
            $moisTravail = 12 - (int)$dateEmbauche->format('n') + 1;
            // Si embauché cette année
            if ($dateEmbauche->format('Y') == $annee) {
                $moisTravail = 12 - (int)$dateEmbauche->format('n') + 1;
            } else {
                return 0;
            }
        } else {
            $moisTravail = 12;
        }
        
        return self::TAUX_ACQUISITION_MOIS * $moisTravail;
    }

    /**
     * Mettre à jour le solde après une demande approuvée
     */
    public function mettreAJourSolde($employeId, $nombreJours, $annee = null) {
        if ($annee === null) {
            $annee = date('Y');
        }
        
        $solde = $this->getSoldeConges($employeId, $annee);
        if (!$solde) {
            $solde = $this->initialiserSoldeEmploye($employeId, $annee);
        }
        
        $nouveauSoldePris = $solde['jours_pris'] + $nombreJours;
        $nouveauSoldeActuel = $solde['jours_acquis'] + $solde['jours_reports'] - $nouveauSoldePris;
        
        $query = "UPDATE soldes_conges 
                  SET jours_pris = ?, 
                      solde_actuel = ?,
                      date_derniere_mise_a_jour = NOW()
                  WHERE employe_id = ? AND annee = ?";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            $nouveauSoldePris,
            max(0, $nouveauSoldeActuel),
            $employeId,
            $annee
        ]);
    }

    /**
     * Créer une demande de congé
     */
    public function creerDemande($data) {
        // Calculer le nombre de jours ouvrés
        $nombreJours = $this->calculerJoursOuvres($data['date_debut'], $data['date_fin']);
        
        $query = "INSERT INTO demandes_conges 
                  (employe_id, type_conge_id, date_debut, date_fin, nombre_jours, motif, justificatif, statut_demande_id) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, 1)";
        
        $stmt = $this->db->prepare($query);
        $result = $stmt->execute([
            $data['employe_id'],
            $data['type_conge_id'],
            $data['date_debut'],
            $data['date_fin'],
            $nombreJours,
            $data['motif'] ?? null,
            $data['justificatif'] ?? null,
            $data['statut_demande_id'] ?? 1
        ]);
        
        if ($result) {
            $demandeId = $this->db->lastInsertId();
            // Créer un historique
            $this->creerHistorique($demandeId, $data['employe_id'], 'CREATION', null, 1, null);
            return $demandeId;
        }
        
        return false;
    }

    /**
     * Calculer le nombre de jours ouvrés entre deux dates (excluant weekends)
     */
    public function calculerJoursOuvres($dateDebut, $dateFin) {
        $debut = new \DateTime($dateDebut);
        $fin = new \DateTime($dateFin);
        $fin->modify('+1 day'); // Inclure le jour de fin
        
        $jours = 0;
        $current = clone $debut;
        
        while ($current < $fin) {
            $jourSemaine = (int)$current->format('w'); // 0 = dimanche, 6 = samedi
            if ($jourSemaine != 0 && $jourSemaine != 6) {
                $jours++;
            }
            $current->modify('+1 day');
        }
        
        return $jours;
    }

    /**
     * Récupérer une demande par ID
     */
    public function getDemandeById($id) {
        $query = "SELECT dc.*, 
                         tc.libelle as type_conge_libelle, 
                         tc.code as type_conge_code,
                         tc.est_paye,
                         sdc.libelle as statut_libelle,
                         sdc.code as statut_code,
                         u.nom as employe_nom,
                         u.prenom as employe_prenom,
                         u.email as employe_email,
                         sc.solde_actuel as solde_employe
                  FROM demandes_conges dc
                  JOIN types_conges tc ON dc.type_conge_id = tc.id
                  JOIN statuts_demande_conge sdc ON dc.statut_demande_id = sdc.id
                  JOIN employes e ON dc.employe_id = e.id
                  JOIN utilisateurs u ON e.utilisateur_id = u.id
                  LEFT JOIN soldes_conges sc ON sc.employe_id = e.id AND sc.annee = YEAR(dc.date_debut)
                  WHERE dc.id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer toutes les demandes d'un employé
     */
    public function getDemandesByEmploye($employeId, $statut = null) {
        $query = "SELECT dc.*, 
                         tc.libelle as type_conge_libelle, 
                         tc.code as type_conge_code,
                         sdc.libelle as statut_libelle,
                         sdc.code as statut_code
                  FROM demandes_conges dc
                  JOIN types_conges tc ON dc.type_conge_id = tc.id
                  JOIN statuts_demande_conge sdc ON dc.statut_demande_id = sdc.id
                  WHERE dc.employe_id = ?";
        
        $params = [$employeId];
        if ($statut !== null) {
            $query .= " AND dc.statut_demande_id = ?";
            $params[] = $statut;
        }
        
        $query .= " ORDER BY dc.date_creation DESC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer toutes les demandes en attente pour validation (pour managers/admin)
     */
    public function getDemandesEnAttente($departementId = null) {
        $query = "SELECT dc.*, 
                         tc.libelle as type_conge_libelle, 
                         tc.code as type_conge_code,
                         u.nom as employe_nom,
                         u.prenom as employe_prenom,
                         u.email as employe_email,
                         e.departement_id,
                         d.nom as departement_nom,
                         sc.solde_actuel as solde_employe
                  FROM demandes_conges dc
                  JOIN types_conges tc ON dc.type_conge_id = tc.id
                  JOIN employes e ON dc.employe_id = e.id
                  JOIN utilisateurs u ON e.utilisateur_id = u.id
                  LEFT JOIN departements d ON e.departement_id = d.id
                  LEFT JOIN soldes_conges sc ON sc.employe_id = e.id AND sc.annee = YEAR(dc.date_debut)
                  WHERE dc.statut_demande_id = 1";
        
        $params = [];
        if ($departementId !== null) {
            $query .= " AND e.departement_id = ?";
            $params[] = $departementId;
        }
        
        $query .= " ORDER BY dc.date_creation ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Approuver une demande de congé
     */
    public function approuverDemande($demandeId, $approuvePar, $commentaire = null) {
        $demande = $this->getDemandeById($demandeId);
        if (!$demande) {
            return false;
        }
        
        // Vérifier le solde disponible
        if ($demande['type_conge_code'] == 'CP') {
            $solde = $this->getSoldeConges($demande['employe_id'], date('Y', strtotime($demande['date_debut'])));
            if ($solde['solde_actuel'] < $demande['nombre_jours']) {
                return ['success' => false, 'message' => 'Solde insuffisant'];
            }
        }
        
        $query = "UPDATE demandes_conges 
                  SET statut_demande_id = 2, 
                      approuve_par = ?, 
                      date_approbation = NOW(),
                      commentaire_approbation = ?
                  WHERE id = ?";
        
        $stmt = $this->db->prepare($query);
        $result = $stmt->execute([$approuvePar, $commentaire, $demandeId]);
        
        if ($result) {
            // Mettre à jour le solde si congé payé
            if ($demande['type_conge_code'] == 'CP') {
                $annee = date('Y', strtotime($demande['date_debut']));
                $this->mettreAJourSolde($demande['employe_id'], $demande['nombre_jours'], $annee);
            }
            
            // Créer historique
            $this->creerHistorique($demandeId, $demande['employe_id'], 'APPROBATION', 1, 2, $approuvePar, $commentaire);
            return ['success' => true];
        }
        
        return ['success' => false, 'message' => 'Erreur lors de l\'approbation'];
    }

    /**
     * Refuser une demande de congé
     */
    public function refuserDemande($demandeId, $refusePar, $commentaire) {
        $demande = $this->getDemandeById($demandeId);
        if (!$demande) {
            return false;
        }
        
        $query = "UPDATE demandes_conges 
                  SET statut_demande_id = 3, 
                      approuve_par = ?, 
                      date_approbation = NOW(),
                      commentaire_approbation = ?
                  WHERE id = ?";
        
        $stmt = $this->db->prepare($query);
        $result = $stmt->execute([$refusePar, $commentaire, $demandeId]);
        
        if ($result) {
            $this->creerHistorique($demandeId, $demande['employe_id'], 'REFUS', 1, 3, $refusePar, $commentaire);
            return true;
        }
        
        return false;
    }

    /**
     * Annuler une demande de congé
     */
    public function annulerDemande($demandeId, $employeId) {
        $demande = $this->getDemandeById($demandeId);
        if (!$demande || $demande['employe_id'] != $employeId) {
            return false;
        }
        
        // Si déjà approuvée, rembourser le solde
        if ($demande['statut_demande_id'] == 2 && $demande['type_conge_code'] == 'CP') {
            $annee = date('Y', strtotime($demande['date_debut']));
            $solde = $this->getSoldeConges($demande['employe_id'], $annee);
            if ($solde) {
                $nouveauSoldePris = max(0, $solde['jours_pris'] - $demande['nombre_jours']);
                $nouveauSoldeActuel = $solde['jours_acquis'] + $solde['jours_reports'] - $nouveauSoldePris;
                
                $query = "UPDATE soldes_conges 
                          SET jours_pris = ?, 
                              solde_actuel = ?,
                              date_derniere_mise_a_jour = NOW()
                          WHERE employe_id = ? AND annee = ?";
                $stmt = $this->db->prepare($query);
                $stmt->execute([
                    $nouveauSoldePris,
                    $nouveauSoldeActuel,
                    $demande['employe_id'],
                    $annee
                ]);
            }
        }
        
        $query = "UPDATE demandes_conges 
                  SET statut_demande_id = 4 
                  WHERE id = ? AND employe_id = ?";
        
        $stmt = $this->db->prepare($query);
        $result = $stmt->execute([$demandeId, $employeId]);
        
        if ($result) {
            $this->creerHistorique($demandeId, $employeId, 'ANNULATION', $demande['statut_demande_id'], 4, $employeId);
            return true;
        }
        
        return false;
    }

    /**
     * Récupérer l'historique d'une demande
     */
    public function getHistoriqueDemande($demandeId) {
        $query = "SELECT h.*, 
                         u.nom as effectue_par_nom,
                         u.prenom as effectue_par_prenom
                  FROM historiques_conges h
                  LEFT JOIN employes e ON h.effectue_par = e.id
                  LEFT JOIN utilisateurs u ON e.utilisateur_id = u.id
                  WHERE h.demande_conge_id = ?
                  ORDER BY h.date_action ASC";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$demandeId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Créer un historique d'action
     */
    private function creerHistorique($demandeId, $employeId, $action, $ancienStatutId, $nouveauStatutId, $effectuePar = null, $commentaire = null) {
        $query = "INSERT INTO historiques_conges 
                  (demande_conge_id, employe_id, action, ancien_statut_id, nouveau_statut_id, effectue_par, commentaire) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($query);
        return $stmt->execute([
            $demandeId,
            $employeId,
            $action,
            $ancienStatutId,
            $nouveauStatutId,
            $effectuePar,
            $commentaire
        ]);
    }

    /**
     * Récupérer le planning des absences pour une période
     */
    public function getPlanningAbsences($dateDebut = null, $dateFin = null, $departementId = null) {
        if ($dateDebut === null) {
            $dateDebut = date('Y-m-01'); // Début du mois
        }
        if ($dateFin === null) {
            $dateFin = date('Y-m-t'); // Fin du mois
        }
        
        $query = "SELECT dc.*, 
                         tc.libelle as type_conge_libelle,
                         tc.code as type_conge_code,
                         u.nom as employe_nom,
                         u.prenom as employe_prenom,
                         e.departement_id,
                         d.nom as departement_nom,
                         sdc.libelle as statut_libelle
                  FROM demandes_conges dc
                  JOIN types_conges tc ON dc.type_conge_id = tc.id
                  JOIN statuts_demande_conge sdc ON dc.statut_demande_id = sdc.id
                  JOIN employes e ON dc.employe_id = e.id
                  JOIN utilisateurs u ON e.utilisateur_id = u.id
                  LEFT JOIN departements d ON e.departement_id = d.id
                  WHERE dc.date_debut <= ? 
                    AND dc.date_fin >= ?
                    AND dc.statut_demande_id IN (1, 2)";
        
        $params = [$dateFin, $dateDebut];
        
        if ($departementId !== null) {
            $query .= " AND e.departement_id = ?";
            $params[] = $departementId;
        }
        
        $query .= " ORDER BY dc.date_debut ASC";
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupérer le solde consolidé (sur plusieurs années) d'un employé
     */
    public function getSoldeConsolide($employeId) {
        $query = "SELECT 
                    SUM(solde_actuel) as solde_total,
                    SUM(jours_acquis) as total_acquis,
                    SUM(jours_pris) as total_pris,
                    MAX(annee) as derniere_annee
                  FROM soldes_conges 
                  WHERE employe_id = ?
                  GROUP BY employe_id";
        $stmt = $this->db->prepare($query);
        $stmt->execute([$employeId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Vérifier si un employé peut poser des congés (vérification de conflit)
     */
    public function verifierConflit($employeId, $dateDebut, $dateFin, $excludeDemandeId = null) {
        $query = "SELECT COUNT(*) as count 
                  FROM demandes_conges 
                  WHERE employe_id = ? 
                    AND statut_demande_id IN (1, 2)
                    AND (
                        (date_debut <= ? AND date_fin >= ?) OR
                        (date_debut >= ? AND date_debut <= ?) OR
                        (date_fin >= ? AND date_fin <= ?)
                    )";
        
        $params = [$employeId, $dateFin, $dateDebut, $dateDebut, $dateFin, $dateDebut, $dateFin];
        
        if ($excludeDemandeId !== null) {
            $query .= " AND id != ?";
            $params[] = $excludeDemandeId;
        }
        
        $stmt = $this->db->prepare($query);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'] > 0;
    }
}

