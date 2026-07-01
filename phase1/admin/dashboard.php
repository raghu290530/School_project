<?php
$pageTitle = 'Tableau de bord Admin';
require_once '../includes/header.php';

requireRole('admin');

$db = Database::getInstance()->getConnection();
$currentYear = getSetting('current_year', date('Y'));

// Get statistics
$stmt = $db->prepare("SELECT COUNT(*) as total FROM registrations WHERE year = ?");
$stmt->execute([$currentYear]);
$totalRegistrations = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
$totalStudents = $stmt->fetch()['total'];

$stmt = $db->query("SELECT COUNT(*) as total FROM subjects WHERE status = 'active'");
$totalSubjects = $stmt->fetch()['total'];

$stmt = $db->prepare("SELECT COUNT(*) as total FROM results WHERE registration_id IN (SELECT id FROM registrations WHERE year = ?)");
$stmt->execute([$currentYear]);
$totalResults = $stmt->fetch()['total'];

// Recent activity
$stmt = $db->prepare("
    SELECT al.*, u.email
    FROM activity_logs al
    LEFT JOIN users u ON al.user_id = u.id
    ORDER BY al.created_at DESC
    LIMIT 10
");
$stmt->execute();
$recentActivity = $stmt->fetchAll();
?>

<h2 class="mb-4"><i class="bi bi-speedometer2"></i> Tableau de bord Administrateur</h2>

<div class="row mb-4">
    <div class="col-md-3 mb-3">
        <div class="card dashboard-card bg-primary text-white">
            <div class="card-body">
                <i class="bi bi-people"></i>
                <div class="stat-number text-white"><?php echo $totalRegistrations; ?></div>
                <p class="mb-0">Inscriptions <?php echo $currentYear; ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card dashboard-card bg-success text-white">
            <div class="card-body">
                <i class="bi bi-person-check"></i>
                <div class="stat-number text-white"><?php echo $totalStudents; ?></div>
                <p class="mb-0">Étudiants</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card dashboard-card bg-info text-white">
            <div class="card-body">
                <i class="bi bi-book"></i>
                <div class="stat-number text-white"><?php echo $totalSubjects; ?></div>
                <p class="mb-0">Matières actives</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-3">
        <div class="card dashboard-card bg-warning text-white">
            <div class="card-body">
                <i class="bi bi-trophy"></i>
                <div class="stat-number text-white"><?php echo $totalResults; ?></div>
                <p class="mb-0">Résultats saisis</p>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-gear text-primary" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Paramètres</h5>
                <p class="text-muted">Configuration du système</p>
                <a href="settings.php" class="btn btn-primary">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-people-fill text-success" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Utilisateurs</h5>
                <p class="text-muted">Gérer admins et managers</p>
                <a href="users.php" class="btn btn-success">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-book-half text-info" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Matières</h5>
                <p class="text-muted">Gérer les matières</p>
                <a href="subjects.php" class="btn btn-info">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-calendar-event text-warning" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Groupes d'examen</h5>
                <p class="text-muted">Configurer dates et lieux</p>
                <a href="exam_groups.php" class="btn btn-warning">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-list-check text-secondary" style="font-size: 3rem;"></i>
                <h5 class="mt-3">Inscriptions</h5>
                <p class="text-muted">Voir toutes les inscriptions</p>
                <a href="../manager/registrations.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-body text-center">
                <i class="bi bi-clock-history" style="font-size: 3rem; color: var(--primary);"></i>
                <h5 class="mt-3">Journaux</h5>
                <p class="text-muted">Activité et emails</p>
                <a href="logs.php" class="btn btn-primary">
                    <i class="bi bi-arrow-right"></i> Accéder
                </a>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Activité récente</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover">
                <thead>
                    <tr>
                        <th>Date/Heure</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentActivity as $activity): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($activity['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($activity['email'] ?? 'Système'); ?></td>
                            <td><span class="badge bg-secondary"><?php echo htmlspecialchars($activity['action']); ?></span></td>
                            <td><?php echo htmlspecialchars($activity['description']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
