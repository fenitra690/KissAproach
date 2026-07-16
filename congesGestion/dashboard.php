<?php
ob_start();
$current_page = $current_page ?? 'conges';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Gestion des Congés</h2>
            <a href="/conges/demande" class="btn btn-primary">
                <i class="ti ti-plus me-2"></i>Nouvelle Demande
            </a>
        </div>
    </div>
</div>

<!-- Cartes de résumé du solde -->
<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="avatar-sm bg-primary-subtle rounded-circle d-flex align-items-center justify-content-center">
                            <i class="ti ti-calendar-check text-primary fs-4"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Solde Actuel</h6>
                        <h3 class="mb-0"><?= number_format($solde['solde_actuel'] ?? 0, 1) ?> <small class="text-muted fs-6">jours</small></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="avatar-sm bg-success-subtle rounded-circle d-flex align-items-center justify-content-center">
                            <i class="ti ti-arrow-down text-success fs-4"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Jours Acquis</h6>
                        <h3 class="mb-0"><?= number_format($solde['jours_acquis'] ?? 0, 1) ?> <small class="text-muted fs-6">jours</small></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="avatar-sm bg-info-subtle rounded-circle d-flex align-items-center justify-content-center">
                            <i class="ti ti-calendar-off text-info fs-4"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Jours Pris</h6>
                        <h3 class="mb-0"><?= number_format($solde['jours_pris'] ?? 0, 1) ?> <small class="text-muted fs-6">jours</small></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center">
                    <div class="flex-shrink-0">
                        <div class="avatar-sm bg-warning-subtle rounded-circle d-flex align-items-center justify-content-center">
                            <i class="ti ti-arrow-up text-warning fs-4"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 ms-3">
                        <h6 class="mb-0 text-muted">Jours Reportés</h6>
                        <h3 class="mb-0"><?= number_format($solde['jours_reports'] ?? 0, 1) ?> <small class="text-muted fs-6">jours</small></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Informations complémentaires -->
<?php if ($soldeConsolide): ?>
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Résumé Global (<?= $annee ?>)</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-4">
                        <p class="mb-1"><strong>Total acquis (toutes années) :</strong></p>
                        <p class="fs-4 text-primary"><?= number_format($soldeConsolide['total_acquis'] ?? 0, 1) ?> jours</p>
                    </div>
                    <div class="col-md-4">
                        <p class="mb-1"><strong>Total pris (toutes années) :</strong></p>
                        <p class="fs-4 text-info"><?= number_format($soldeConsolide['total_pris'] ?? 0, 1) ?> jours</p>
                    </div>
                    <div class="col-md-4">
                        <p class="mb-1"><strong>Solde maximum autorisé :</strong></p>
                        <p class="fs-4 text-success">90 jours (3 ans)</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Liste des demandes récentes -->
<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Mes Demandes de Congés</h5>
                <a href="/conges/historique" class="btn btn-sm btn-outline-primary">Voir tout l'historique</a>
            </div>
            <div class="card-body">
                <?php if (empty($demandes)): ?>
                    <div class="text-center py-5">
                        <i class="ti ti-calendar-x fs-1 text-muted"></i>
                        <p class="text-muted mt-3">Aucune demande de congé pour le moment</p>
                        <a href="/conges/demande" class="btn btn-primary">Créer une demande</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Date Début</th>
                                    <th>Date Fin</th>
                                    <th>Nombre Jours</th>
                                    <th>Statut</th>
                                    <th>Date Demande</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demandes as $demande): ?>
                                    <tr>
                                        <td>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($demande['type_conge_libelle']) ?></span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($demande['date_debut'])) ?></td>
                                        <td><?= date('d/m/Y', strtotime($demande['date_fin'])) ?></td>
                                        <td><?= number_format($demande['nombre_jours'], 1) ?> jours</td>
                                        <td>
                                            <?php
                                            $badgeClass = 'bg-secondary';
                                            if ($demande['statut_code'] == 'APPROUVEE') $badgeClass = 'bg-success';
                                            elseif ($demande['statut_code'] == 'REFUSEE') $badgeClass = 'bg-danger';
                                            elseif ($demande['statut_code'] == 'EN_ATTENTE') $badgeClass = 'bg-warning';
                                            elseif ($demande['statut_code'] == 'ANNULEE') $badgeClass = 'bg-secondary';
                                            ?>
                                            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($demande['statut_libelle']) ?></span>
                                        </td>
                                        <td><?= date('d/m/Y H:i', strtotime($demande['date_creation'])) ?></td>
                                        <td>
                                            <a href="/conges/detail?id=<?= $demande['id'] ?>" class="btn btn-sm btn-outline-info">
                                                <i class="ti ti-eye"></i>
                                            </a>
                                            <?php if ($demande['statut_code'] == 'EN_ATTENTE'): ?>
                                                <button onclick="annulerDemande(<?= $demande['id'] ?>)" class="btn btn-sm btn-outline-danger">
                                                    <i class="ti ti-x"></i>
                                                </button>
                                            <?php endif; ?>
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
function annulerDemande(id) {
    if (!confirm('Êtes-vous sûr de vouloir annuler cette demande ?')) {
        return;
    }
    
    fetch('/conges/annuler', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ id: id })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Demande annulée avec succès');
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

