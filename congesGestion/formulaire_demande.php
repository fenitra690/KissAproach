<?php
ob_start();
$current_page = $current_page ?? 'conges';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0"><?= isset($demande) ? 'Modifier' : 'Nouvelle' ?> Demande de Congé</h2>
            <a href="/conges/dashboard" class="btn btn-outline-secondary">
                <i class="ti ti-arrow-left me-2"></i>Retour
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Informations de la demande</h5>
            </div>
            <div class="card-body">
                <form id="formDemande" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="type_conge_id" class="form-label">Type de congé <span class="text-danger">*</span></label>
                            <select class="form-select" id="type_conge_id" name="type_conge_id" required>
                                <option value="">-- Sélectionner --</option>
                                <?php foreach ($typesConges as $type): ?>
                                    <option value="<?= $type['id'] ?>" 
                                            data-paye="<?= $type['est_paye'] ? '1' : '0' ?>"
                                            data-justificatif="<?= $type['necessite_justificatif'] ? '1' : '0' ?>"
                                            <?= (isset($demande) && $demande['type_conge_id'] == $type['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($type['libelle']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="date_debut" class="form-label">Date de début <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="date_debut" name="date_debut" 
                                   value="<?= isset($demande) ? $demande['date_debut'] : '' ?>" 
                                   required min="<?= date('Y-m-d') ?>">
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="date_fin" class="form-label">Date de fin <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="date_fin" name="date_fin" 
                                   value="<?= isset($demande) ? $demande['date_fin'] : '' ?>" 
                                   required>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="nombre_jours" class="form-label">Nombre de jours</label>
                            <input type="text" class="form-control" id="nombre_jours" readonly 
                                   value="<?= isset($demande) ? number_format($demande['nombre_jours'], 1) : '0' ?> jours ouvrés">
                            <small class="text-muted">Calculé automatiquement (jours ouvrés)</small>
                        </div>

                        <div class="col-12 mb-3">
                            <label for="motif" class="form-label">Motif</label>
                            <textarea class="form-control" id="motif" name="motif" rows="3" 
                                      placeholder="Précisez le motif de votre demande..."><?= isset($demande) ? htmlspecialchars($demande['motif']) : '' ?></textarea>
                        </div>

                        <div class="col-12 mb-3" id="justificatifSection" style="display: none;">
                            <label for="justificatif" class="form-label">Justificatif <span class="text-danger">*</span></label>
                            <input type="file" class="form-control" id="justificatif" name="justificatif" 
                                   accept=".pdf,.jpg,.jpeg,.png">
                            <small class="text-muted">Format accepté : PDF, JPG, PNG</small>
                            <?php if (isset($demande) && $demande['justificatif']): ?>
                                <div class="mt-2">
                                    <a href="/<?= $demande['justificatif'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                        <i class="ti ti-file"></i> Voir le justificatif actuel
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="alert alert-info" id="infoSolde" style="display: none;">
                        <i class="ti ti-info-circle me-2"></i>
                        <span id="infoSoldeText"></span>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="/conges/dashboard" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="ti ti-send me-2"></i>Soumettre la demande
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Mon Solde</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <h6 class="text-muted mb-1">Solde disponible</h6>
                    <h3 class="text-primary mb-0"><?= number_format($solde['solde_actuel'] ?? 0, 1) ?> jours</h3>
                </div>
                <hr>
                <div class="mb-2">
                    <small class="text-muted">Jours acquis cette année :</small>
                    <strong><?= number_format($solde['jours_acquis'] ?? 0, 1) ?></strong>
                </div>
                <div class="mb-2">
                    <small class="text-muted">Jours pris :</small>
                    <strong><?= number_format($solde['jours_pris'] ?? 0, 1) ?></strong>
                </div>
                <div>
                    <small class="text-muted">Jours reportés :</small>
                    <strong><?= number_format($solde['jours_reports'] ?? 0, 1) ?></strong>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-3">
            <div class="card-header bg-light">
                <h5 class="mb-0">Informations</h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2">
                        <i class="ti ti-info-circle text-info me-2"></i>
                        <small>Les congés payés sont calculés à raison de <strong>2.5 jours/mois</strong></small>
                    </li>
                    <li class="mb-2">
                        <i class="ti ti-info-circle text-info me-2"></i>
                        <small>Les congés sont cumulables sur <strong>3 ans maximum (90 jours)</strong></small>
                    </li>
                    <li class="mb-2">
                        <i class="ti ti-info-circle text-info me-2"></i>
                        <small>Un délai de préavis de <strong>15 jours</strong> est recommandé</small>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('formDemande');
    const dateDebut = document.getElementById('date_debut');
    const dateFin = document.getElementById('date_fin');
    const typeConge = document.getElementById('type_conge_id');
    const nombreJours = document.getElementById('nombre_jours');
    const justificatifSection = document.getElementById('justificatifSection');
    const justificatifInput = document.getElementById('justificatif');
    const infoSolde = document.getElementById('infoSolde');
    const infoSoldeText = document.getElementById('infoSoldeText');

    // Gérer l'affichage du champ justificatif
    typeConge.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        const necessiteJustificatif = selectedOption.dataset.justificatif === '1';
        justificatifSection.style.display = necessiteJustificatif ? 'block' : 'none';
        if (necessiteJustificatif) {
            justificatifInput.required = true;
        } else {
            justificatifInput.required = false;
        }
    });

    // Calculer le nombre de jours
    function calculerJours() {
        const debut = dateDebut.value;
        const fin = dateFin.value;
        
        if (!debut || !fin) {
            nombreJours.value = '0 jours ouvrés';
            return;
        }

        fetch(`/conges/calculer-jours?date_debut=${debut}&date_fin=${fin}`)
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    nombreJours.value = data.nombre_jours + ' jours ouvrés';
                    
                    // Vérifier le solde si congé payé
                    const selectedOption = typeConge.options[typeConge.selectedIndex];
                    if (selectedOption && selectedOption.dataset.paye === '1') {
                        verifierSolde(data.nombre_jours);
                    } else {
                        infoSolde.style.display = 'none';
                    }
                }
            })
            .catch(error => console.error('Error:', error));
    }

    // Vérifier le solde disponible
    function verifierSolde(nbJours) {
        const soldeActuel = <?= $solde['solde_actuel'] ?? 0 ?>;
        if (nbJours > soldeActuel) {
            infoSoldeText.textContent = `Attention : Vous demandez ${nbJours} jours mais votre solde disponible est de ${soldeActuel} jours.`;
            infoSolde.className = 'alert alert-warning';
            infoSolde.style.display = 'block';
        } else {
            infoSoldeText.textContent = `Votre solde disponible est suffisant pour cette demande.`;
            infoSolde.className = 'alert alert-info';
            infoSolde.style.display = 'block';
        }
    }

    dateDebut.addEventListener('change', calculerJours);
    dateFin.addEventListener('change', calculerJours);
    typeConge.addEventListener('change', calculerJours);

    // Soumettre le formulaire
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(form);
        
        fetch('/conges/soumettre', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Demande de congé soumise avec succès !');
                window.location.href = '/conges/dashboard';
            } else {
                alert('Erreur : ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Une erreur est survenue lors de la soumission');
        });
    });
});
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>

