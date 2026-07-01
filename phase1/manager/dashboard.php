<?php
$pageTitle = 'Tableau de bord Manager';
require_once '../includes/header.php';

requireRole('manager');

$db = Database::getInstance()->getConnection();
$currentYear = getSetting('current_year', date('Y'));

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM registrations WHERE year = ?");
$stmt->execute([$currentYear]);
$totalRegistrations = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM registrations WHERE year = ? AND payment_status = 'paid'");
$stmt->execute([$currentYear]);
$paidRegistrations = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM registrations WHERE year = ? AND payment_status = 'pending'");
$stmt->execute([$currentYear]);
$pendingPayments = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT SUM(total_fee) as total FROM registrations WHERE year = ? AND payment_status = 'paid'");
$stmt->execute([$currentYear]);
$totalRevenue = $stmt->fetch()['total'] ?? 0;
?>

<h2 class="mb-4"><i class="bi bi-speedometer2"></i> Tableau de bord Manager</h2>

<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card dashboard-card bg-primary text-white">
            <div class="card-body">
                <i class="bi bi-people"></i>
                <div class="stat-number text-white"><?php echo $totalRegistrations; ?></div>
                <p class="mb-0">Inscriptions totales</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card dashboard-card bg-success text-white">
            <div class="card-body">
                <i class="bi bi-check-circle"></i>
                <div class="stat-number text-white"><?php echo $paidRegistrations; ?></div>
                <p class="mb-0">Paiements reçus</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card dashboard-card bg-warning text-white">
            <div class="card-body">
                <i class="bi bi-clock"></i>
                <div class="stat-number text-white"><?php echo $pendingPayments; ?></div>
                <p class="mb-0">En attente</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card dashboard-card bg-info text-white">
            <div class="card-body">
                <i class="bi bi-currency-euro"></i>
                <div class="stat-number text-white"><?php echo number_format($totalRevenue, 0); ?> €</div>
                <p class="mb-0">Revenus</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-list-check text-primary" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Gérer les inscriptions</h5>
                <p class="text-muted">Voir, modifier et gérer les inscriptions des candidats</p>
                <a href="registrations.php" class="btn btn-primary">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-trophy text-success" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Saisir les résultats</h5>
                <p class="text-muted">Entrer les notes et résultats des examens</p>
                <a href="results.php" class="btn btn-success">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-bar-chart text-warning" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Rapports</h5>
                <p class="text-muted">Générer des rapports et statistiques</p>
                <a href="reports.php" class="btn btn-warning">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-envelope text-info" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Convocations</h5>
                <p class="text-muted">Envoyer les convocations aux candidats</p>
                <a href="convocations.php" class="btn btn-info">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-house text-secondary" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Contenu du site</h5>
                <p class="text-muted">Gérer le contenu de la page d'accueil</p>
                <a href="homepage_content.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
