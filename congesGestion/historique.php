<?php
ob_start();
$current_page = $current_page ?? 'conges';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Historique des Demandes de Congés</h2>
            <a href="/conges/demande" class="btn btn-primary">
                <i class="ti ti-plus me-2"></i>Nouvelle Demande
            </a>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form method="GET" action="/conges/historique" class="mb-0">
                    <label for="statut" class="form-label">Filtrer par statut</label>
                    <select class="form-select" id="statut" name="statut" onchange="this.form.submit()">
                        <option value="">Tous les statuts</option>
                        <?php foreach ($statuts as $statut): ?>
                            <option value="<?= $statut['id'] ?>" <?= $statutFiltre == $statut['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($statut['libelle']) ?>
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
            <div class="card-body">
                <?php if (empty($demandes)): ?>
                    <div class="text-center py-5">
                        <i class="ti ti-calendar-x fs-1 text-muted"></i>
                        <p class="text-muted mt-3">Aucune demande trouvée</p>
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
                                            <a href="/conges/detail?id=<?= $demande['id'] ?>" class="btn btn-sm btn-outline-info" title="Voir les détails">
                                                <i class="ti ti-eye"></i>
                                            </a>
                                            <?php if ($demande['statut_code'] == 'EN_ATTENTE'): ?>
                                                <button onclick="annulerDemande(<?= $demande['id'] ?>)" class="btn btn-sm btn-outline-danger" title="Annuler">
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

