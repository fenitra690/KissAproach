<?php
ob_start();
$current_page = $current_page ?? 'conges_validation';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Validation des Demandes de Congés</h2>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form method="GET" action="/conges/validation" class="mb-0">
                    <label for="departement_id" class="form-label">Filtrer par département</label>
                    <select class="form-select" id="departement_id" name="departement_id" onchange="this.form.submit()">
                        <option value="">Tous les départements</option>
                        <?php foreach ($departements as $dept): ?>
                            <option value="<?= $dept['id'] ?>" <?= $departementFiltre == $dept['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($dept['nom']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Demandes en attente de validation</h5>
            </div>
            <div class="card-body">
                <?php if (empty($demandes)): ?>
                    <div class="text-center py-5">
                        <i class="ti ti-check-circle fs-1 text-success"></i>
                        <p class="text-muted mt-3">Aucune demande en attente</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Employé</th>
                                    <th>Département</th>
                                    <th>Type</th>
                                    <th>Date Début</th>
                                    <th>Date Fin</th>
                                    <th>Nombre Jours</th>
                                    <th>Solde Disponible</th>
                                    <th>Date Demande</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demandes as $demande): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($demande['employe_nom'] . ' ' . $demande['employe_prenom']) ?></strong><br>
                                            <small class="text-muted"><?= htmlspecialchars($demande['employe_email']) ?></small>
                                        </td>
                                        <td><?= htmlspecialchars($demande['departement_nom'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($demande['type_conge_libelle']) ?></span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($demande['date_debut'])) ?></td>
                                        <td><?= date('d/m/Y', strtotime($demande['date_fin'])) ?></td>
                                        <td><?= number_format($demande['nombre_jours'], 1) ?> jours</td>
                                        <td>
                                            <?php if ($demande['type_conge_code'] == 'CP'): ?>
                                                <span class="<?= ($demande['solde_employe'] ?? 0) < $demande['nombre_jours'] ? 'text-danger' : 'text-success' ?>">
                                                    <?= number_format($demande['solde_employe'] ?? 0, 1) ?> jours
                                                </span>
                                                <?php if (($demande['solde_employe'] ?? 0) < $demande['nombre_jours']): ?>
                                                    <br><small class="text-danger">⚠️ Solde insuffisant</small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($demande['date_creation'])) ?></td>
                                        <td>
                                            <div class="d-flex gap-1">
                                                <a href="/conges/detail?id=<?= $demande['id'] ?>" class="btn btn-sm btn-outline-info" title="Voir les détails">
                                                    <i class="ti ti-eye"></i>
                                                </a>
                                                <button onclick="approuverDemande(<?= $demande['id'] ?>)" 
                                                        class="btn btn-sm btn-success" 
                                                        title="Approuver"
                                                        <?= ($demande['type_conge_code'] == 'CP' && ($demande['solde_employe'] ?? 0) < $demande['nombre_jours']) ? 'disabled' : '' ?>>
                                                    <i class="ti ti-check"></i>
                                                </button>
                                                <button onclick="refuserDemande(<?= $demande['id'] ?>)" 
                                                        class="btn btn-sm btn-danger" 
                                                        title="Refuser">
                                                    <i class="ti ti-x"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function approuverDemande(id) {
    const commentaire = prompt('Commentaire (optionnel) :');
    
    fetch('/conges/approuver', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: id, commentaire: commentaire || null })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Demande approuvée avec succès');
            location.reload();
        } else {
            alert('Erreur : ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Une erreur est survenue');
    });
}

function refuserDemande(id) {
    const commentaire = prompt('Motif du refus (obligatoire) :');
    if (!commentaire) {
        alert('Le motif du refus est obligatoire');
        return;
    }
    
    fetch('/conges/refuser', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: id, commentaire: commentaire })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Demande refusée');
            location.reload();
        } else {
            alert('Erreur : ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Une erreur est survenue');
    });
}
</script>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>

