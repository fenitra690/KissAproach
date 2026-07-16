<?php
ob_start();
$current_page = $current_page ?? 'conges_planning';
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Planning des Absences</h2>
        </div>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <form method="GET" action="/conges/planning" class="row g-3">
                    <div class="col-md-3">
                        <label for="date_debut" class="form-label">Date de début</label>
                        <input type="date" class="form-control" id="date_debut" name="date_debut" 
                               value="<?= htmlspecialchars($dateDebut) ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label for="date_fin" class="form-label">Date de fin</label>
                        <input type="date" class="form-control" id="date_fin" name="date_fin" 
                               value="<?= htmlspecialchars($dateFin) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label for="departement_id" class="form-label">Département</label>
                        <select class="form-select" id="departement_id" name="departement_id">
                            <option value="">Tous les départements</option>
                            <?php foreach ($departements as $dept): ?>
                                <option value="<?= $dept['id'] ?>" <?= $departementFiltre == $dept['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($dept['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="ti ti-search me-2"></i>Rechercher
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Absences programmées</h5>
            </div>
            <div class="card-body">
                <?php if (empty($absences)): ?>
                    <div class="text-center py-5">
                        <i class="ti ti-calendar-off fs-1 text-muted"></i>
                        <p class="text-muted mt-3">Aucune absence programmée pour cette période</p>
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
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($absences as $absence): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($absence['employe_nom'] . ' ' . $absence['employe_prenom']) ?></strong>
                                        </td>
                                        <td><?= htmlspecialchars($absence['departement_nom'] ?? 'N/A') ?></td>
                                        <td>
                                            <span class="badge bg-secondary"><?= htmlspecialchars($absence['type_conge_libelle']) ?></span>
                                        </td>
                                        <td><?= date('d/m/Y', strtotime($absence['date_debut'])) ?></td>
                                        <td><?= date('d/m/Y', strtotime($absence['date_fin'])) ?></td>
                                        <td><?= number_format($absence['nombre_jours'], 1) ?> jours</td>
                                        <td>
                                            <?php
                                            $badgeClass = 'bg-secondary';
                                            if ($absence['statut_libelle'] == 'Approuvée') $badgeClass = 'bg-success';
                                            elseif ($absence['statut_libelle'] == 'En Attente') $badgeClass = 'bg-warning';
                                            ?>
                                            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($absence['statut_libelle']) ?></span>
                                        </td>
                                        <td>
                                            <a href="/conges/detail?id=<?= $absence['id'] ?>" class="btn btn-sm btn-outline-info">
                                                <i class="ti ti-eye"></i>
                                            </a>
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

<!-- Calendrier visuel (optionnel) -->
<div class="row mt-4">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Vue calendrier (à implémenter)</h5>
            </div>
            <div class="card-body">
                <p class="text-muted">Une vue calendrier peut être ajoutée ici pour visualiser les absences de manière plus graphique.</p>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>

