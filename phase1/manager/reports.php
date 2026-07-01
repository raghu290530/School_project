<?php
$pageTitle = 'Rapports';
require_once '../includes/header.php';

requireRole(['manager', 'admin']);

$db = Database::getInstance()->getConnection();
$currentYear = getSetting('current_year', date('Y'));

// Get report type
$reportType = $_GET['type'] ?? 'overview';

// Overview statistics
if ($reportType === 'overview') {
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM registrations WHERE year = ?");
    $stmt->execute([$currentYear]);
    $totalRegistrations = $stmt->fetch()['total'];
    
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM registrations WHERE year = ? AND payment_status = 'paid'");
    $stmt->execute([$currentYear]);
    $paidCount = $stmt->fetch()['total'];
    
    $stmt = $db->prepare("SELECT SUM(total_fee) as total FROM registrations WHERE year = ? AND payment_status = 'paid'");
    $stmt->execute([$currentYear]);
    $totalRevenue = $stmt->fetch()['total'] ?? 0;
    
    // By class
    $stmt = $db->prepare("
        SELECT c.class, COUNT(*) as count
        FROM registrations r
        JOIN candidates c ON r.candidate_id = c.id
        WHERE r.year = ?
        GROUP BY c.class
        ORDER BY c.class
    ");
    $stmt->execute([$currentYear]);
    $byClass = $stmt->fetchAll();
    
    // By subject
    $stmt = $db->prepare("
        SELECT s.name, COUNT(*) as count
        FROM registration_subjects rs
        JOIN subjects s ON rs.subject_id = s.id
        JOIN registrations r ON rs.registration_id = r.id
        WHERE r.year = ?
        GROUP BY s.id
        ORDER BY count DESC
    ");
    $stmt->execute([$currentYear]);
    $bySubject = $stmt->fetchAll();
}

// Rankings
if ($reportType === 'rankings') {
    $classFilter = $_GET['class'] ?? 'all';
    
    $query = "
        SELECT c.id, c.first_name, c.last_name, c.class, r.registration_number,
               AVG(res.marks) as average_marks, COUNT(res.id) as subjects_count
        FROM candidates c
        JOIN registrations r ON c.id = r.candidate_id
        LEFT JOIN results res ON c.id = res.candidate_id AND r.id = res.registration_id
        WHERE r.year = ? AND r.payment_status = 'paid'
    ";
    $params = [$currentYear];
    
    if ($classFilter !== 'all') {
        $query .= " AND c.class = ?";
        $params[] = $classFilter;
    }
    
    $query .= " GROUP BY c.id HAVING subjects_count > 0 ORDER BY average_marks DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $rankings = $stmt->fetchAll();
    
    // Get classes
    $stmt = $db->query("SELECT DISTINCT class FROM candidates ORDER BY class");
    $classes = $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>

<h2 class="mb-4"><i class="bi bi-bar-chart"></i> Rapports</h2>

<div class="card mb-4">
    <div class="card-body">
        <div class="btn-group" role="group">
            <a href="?type=overview" class="btn btn-<?php echo $reportType === 'overview' ? 'primary' : 'outline-primary'; ?>">
                Vue d'ensemble
            </a>
            <a href="?type=rankings" class="btn btn-<?php echo $reportType === 'rankings' ? 'primary' : 'outline-primary'; ?>">
                Classements
            </a>
        </div>
    </div>
</div>

<?php if ($reportType === 'overview'): ?>
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-primary"><?php echo $totalRegistrations; ?></h3>
                    <p class="mb-0">Inscriptions totales</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-success"><?php echo $paidCount; ?></h3>
                    <p class="mb-0">Paiements reçus</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-info"><?php echo number_format($totalRevenue, 0); ?> €</h3>
                    <p class="mb-0">Revenus totaux</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h3 class="text-warning"><?php echo $totalRegistrations - $paidCount; ?></h3>
                    <p class="mb-0">En attente</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Inscriptions par classe</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Classe</th>
                                <th class="text-end">Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($byClass as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['class']); ?></td>
                                    <td class="text-end"><strong><?php echo $row['count']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 mb-4">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Matières les plus choisies</h5>
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Matière</th>
                                <th class="text-end">Inscriptions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($bySubject, 0, 10) as $row): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td class="text-end"><strong><?php echo $row['count']; ?></strong></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($reportType === 'rankings'): ?>
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="">
                <input type="hidden" name="type" value="rankings">
                <div class="row">
                    <div class="col-md-4">
                        <label for="class" class="form-label">Filtrer par classe</label>
                        <select class="form-select" id="class" name="class" onchange="this.form.submit()">
                            <option value="all" <?php echo $classFilter === 'all' ? 'selected' : ''; ?>>Toutes les classes</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo htmlspecialchars($class); ?>" <?php echo $classFilter === $class ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($class); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Classement des candidats</h5>
            <button class="btn btn-sm btn-success" onclick="exportToCSV('rankings-table', 'classement_<?php echo $currentYear; ?>')">
                <i class="bi bi-download"></i> Exporter CSV
            </button>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover" id="rankings-table">
                    <thead>
                        <tr>
                            <th>Rang</th>
                            <th>N° Inscription</th>
                            <th>Nom</th>
                            <th>Classe</th>
                            <th>Nombre de matières</th>
                            <th>Moyenne</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $rank = 1;
                        foreach ($rankings as $student): 
                        ?>
                            <tr>
                                <td>
                                    <strong class="text-primary">#<?php echo $rank; ?></strong>
                                    <?php if ($rank === 1): ?>
                                        <i class="bi bi-trophy-fill text-warning"></i>
                                    <?php elseif ($rank === 2): ?>
                                        <i class="bi bi-trophy-fill text-secondary"></i>
                                    <?php elseif ($rank === 3): ?>
                                        <i class="bi bi-trophy-fill" style="color: #cd7f32;"></i>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($student['registration_number']); ?></td>
                                <td><?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['class']); ?></td>
                                <td><?php echo $student['subjects_count']; ?></td>
                                <td><strong><?php echo number_format($student['average_marks'], 2); ?>/20</strong></td>
                            </tr>
                        <?php 
                            $rank++;
                        endforeach; 
                        ?>
                        
                        <?php if (empty($rankings)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">Aucun résultat disponible.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
