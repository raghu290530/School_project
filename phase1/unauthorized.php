<?php
$pageTitle = 'Accès non autorisé';
require_once 'includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-6 text-center">
        <div class="card">
            <div class="card-body">
                <i class="bi bi-exclamation-triangle text-danger" style="font-size: 5rem;"></i>
                <h2 class="mt-3">Accès non autorisé</h2>
                <p class="text-muted">Vous n'avez pas les permissions nécessaires pour accéder à cette page.</p>
                <a href="<?php echo SITE_URL; ?>" class="btn btn-danger">
                    <i class="bi bi-house"></i> Retour à l'accueil
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
