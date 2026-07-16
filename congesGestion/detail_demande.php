<?php
ob_start();
$current_page = $current_page ?? 'conges';
$isAdmin = $isAdmin ?? false;
?>

<div class="row">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Détails de la Demande de Congé</h2>
            <a href="/conges/historique" class="btn btn-outline-secondary">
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
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Type de congé :</strong></p>
                        <p><span class="badge bg-secondary"><?= htmlspecialchars($demande['type_conge_libelle']) ?></span></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Statut :</strong></p>
                        <?php
                        $badgeClass = 'bg-secondary';
                        if ($demande['statut_code'] == 'APPROUVEE') $badgeClass = 'bg-success';
                        elseif ($demande['statut_code'] == 'REFUSEE') $badgeClass = 'bg-danger';
                        elseif ($demande['statut_code'] == 'EN_ATTENTE') $badgeClass = 'bg-warning';
                        elseif ($demande['statut_code'] == 'ANNULEE') $badgeClass = 'bg-secondary';
                        ?>
                        <p><span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($demande['statut_libelle']) ?></span></p>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Date de début :</strong></p>
                        <p><?= date('d/m/Y', strtotime($demande['date_debut'])) ?></p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Date de fin :</strong></p>
                        <p><?= date('d/m/Y', strtotime($demande['date_fin'])) ?></p>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Nombre de jours :</strong></p>
                        <p><?= number_format($demande['nombre_jours'], 1) ?> jours ouvrés</p>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Date de demande :</strong></p>
                        <p><?= date('d/m/Y à H:i', strtotime($demande['date_creation'])) ?></p>
                    </div>
                </div>

                <?php if ($demande['motif']): ?>
                <div class="mb-3">
                    <p class="mb-1"><strong>Motif :</strong></p>
                    <p class="text-muted"><?= nl2br(htmlspecialchars($demande['motif'])) ?></p>
                </div>
                <?php endif; ?>

                <?php if ($demande['justificatif']): ?>
                <div class="mb-3">
                    <p class="mb-1"><strong>Justificatif :</strong></p>
                    <a href="/<?= $demande['justificatif'] ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                        <i class="ti ti-file me-2"></i>Voir le justificatif
                    </a>
                </div>
                <?php endif; ?>

                <?php if ($demande['commentaire_approbation']): ?>
                <div class="mb-3">
                    <p class="mb-1"><strong>Commentaire du responsable :</strong></p>
                    <div class="alert alert-info">
                        <?= nl2br(htmlspecialchars($demande['commentaire_approbation'])) ?>
                    </div>
                </div>
                <?php endif; ?>

                <?php if ($demande['date_approbation']): ?>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Date d'approbation/refus :</strong></p>
                        <p><?= date('d/m/Y à H:i', strtotime($demande['date_approbation'])) ?></p>
                    </div>
                    <?php if ($demande['approuve_par']): ?>
                    <div class="col-md-6">
                        <p class="mb-1"><strong>Traité par :</strong></p>
                        <p><?= htmlspecialchars($demande['approuveur_nom'] . ' ' . $demande['approuveur_prenom']) ?></p>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if ($isAdmin && $demande['statut_code'] == 'EN_ATTENTE'): ?>
                <hr>
                <div class="d-flex gap-2">
                    <button onclick="approuverDemande(<?= $demande['id'] ?>)" class="btn btn-success">
                        <i class="ti ti-check me-2"></i>Approuver
                    </button>
                    <button onclick="refuserDemande(<?= $demande['id'] ?>)" class="btn btn-danger">
                        <i class="ti ti-x me-2"></i>Refuser
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-light">
                <h5 class="mb-0">Employé</h5>
            </div>
            <div class="card-body">
                <p class="mb-1"><strong>Nom :</strong></p>
                <p><?= htmlspecialchars($demande['employe_nom'] . ' ' . $demande['employe_prenom']) ?></p>
                <p class="mb-1"><strong>Email :</strong></p>
                <p><?= htmlspecialchars($demande['employe_email']) ?></p>
                <?php if ($demande['solde_employe'] !== null): ?>
                <hr>
                <p class="mb-1"><strong>Solde disponible :</strong></p>
                <p class="text-primary fs-4"><?= number_format($demande['solde_employe'], 1) ?> jours</p>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($historique)): ?>
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-header bg-light">
                <h5 class="mb-0">Historique</h5>
            </div>
            <div class="card-body">
                <div class="timeline">
                    <?php foreach ($historique as $entry): ?>
                        <div class="mb-3 pb-3 border-bottom">
                            <p class="mb-1">
                                <strong><?= htmlspecialchars($entry['action']) ?></strong>
                            </p>
                            <small class="text-muted">
                                <?= date('d/m/Y à H:i', strtotime($entry['date_action'])) ?>
                            </small>
                            <?php if ($entry['effectue_par_nom']): ?>
                                <p class="mb-0 mt-1">
                                    <small>Par : <?= htmlspecialchars($entry['effectue_par_nom'] . ' ' . $entry['effectue_par_prenom']) ?></small>
                                </p>
                            <?php endif; ?>
                            <?php if ($entry['commentaire']): ?>
                                <p class="mb-0 mt-1 text-muted">
                                    <small><?= htmlspecialchars($entry['commentaire']) ?></small>
                                </p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($isAdmin && $demande['statut_code'] == 'EN_ATTENTE'): ?>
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
<?php endif; ?>

<?php
$content = ob_get_clean();
include __DIR__ . '/../layout.php';
?>

