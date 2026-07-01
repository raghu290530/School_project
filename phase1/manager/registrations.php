<?php
$pageTitle = 'Gérer les inscriptions';
require_once '../includes/header.php';

requireRole(['manager', 'admin']);

$db = Database::getInstance()->getConnection();
$currentYear = getSetting('current_year', date('Y'));

// Handle payment status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    if (verifyCsrfToken($_POST['csrf_token'])) {
        $registrationId = (int)$_POST['registration_id'];
        $status = $_POST['payment_status'];
        
        if ($status === 'paid') {
            $stmt = $db->prepare("UPDATE registrations SET payment_status = 'paid', payment_date = NOW() WHERE id = ?");
            $stmt->execute([$registrationId]);
            
            // Send payment confirmation email
            require_once '../includes/email.php';
            $stmt = $db->prepare("
                SELECT c.first_name, c.last_name, u.email, r.registration_number, r.total_fee, r.payment_date
                FROM registrations r
                JOIN candidates c ON r.candidate_id = c.id
                JOIN users u ON c.user_id = u.id
                WHERE r.id = ?
            ");
            $stmt->execute([$registrationId]);
            $data = $stmt->fetch();
            
            if ($data) {
                $emailHandler = new EmailHandler();
                $candidateData = [
                    'first_name' => $data['first_name'],
                    'last_name' => $data['last_name'],
                    'email' => $data['email']
                ];
                $registrationData = [
                    'registration_number' => $data['registration_number'],
                    'total_fee' => $data['total_fee'],
                    'payment_date' => $data['payment_date']
                ];
                $emailHandler->sendPaymentConfirmation($candidateData, $registrationData);
            }
            
            logActivity(getUserId(), 'payment_update', 'Paiement marqué comme reçu pour inscription #' . $registrationId);
            setFlashMessage('success', 'Paiement mis à jour avec succès.');
        } else {
            $stmt = $db->prepare("UPDATE registrations SET payment_status = ? WHERE id = ?");
            $stmt->execute([$status, $registrationId]);
            setFlashMessage('success', 'Statut mis à jour avec succès.');
        }
        
        redirect($_SERVER['PHP_SELF']);
    }
}

// Get filters
$filterStatus = $_GET['status'] ?? 'all';
$filterClass = $_GET['class'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$query = "
    SELECT r.*, c.first_name, c.last_name, c.class, c.phone, u.email
    FROM registrations r
    JOIN candidates c ON r.candidate_id = c.id
    JOIN users u ON c.user_id = u.id
    WHERE r.year = ?
";
$params = [$currentYear];

if ($filterStatus !== 'all') {
    $query .= " AND r.payment_status = ?";
    $params[] = $filterStatus;
}

if ($filterClass !== 'all') {
    $query .= " AND c.class = ?";
    $params[] = $filterClass;
}

if (!empty($search)) {
    $query .= " AND (c.first_name LIKE ? OR c.last_name LIKE ? OR r.registration_number LIKE ? OR u.email LIKE ?)";
    $searchTerm = "%$search%";
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
    $params[] = $searchTerm;
}

$query .= " ORDER BY r.created_at DESC";

$stmt = $db->prepare($query);
$stmt->execute($params);
$registrations = $stmt->fetchAll();

// Get unique classes
$stmt = $db->query("SELECT DISTINCT class FROM candidates ORDER BY class");
$classes = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<h2 class="mb-4"><i class="bi bi-list-check"></i> Gérer les inscriptions</h2>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-3">
                <label for="status" class="form-label">Statut</label>
                <select class="form-select" id="status" name="status" onchange="this.form.submit()">
                    <option value="all" <?php echo $filterStatus === 'all' ? 'selected' : ''; ?>>Tous</option>
                    <option value="pending" <?php echo $filterStatus === 'pending' ? 'selected' : ''; ?>>En attente</option>
                    <option value="paid" <?php echo $filterStatus === 'paid' ? 'selected' : ''; ?>>Payé</option>
                    <option value="overdue" <?php echo $filterStatus === 'overdue' ? 'selected' : ''; ?>>En retard</option>
                </select>
            </div>
            
            <div class="col-md-3">
                <label for="class" class="form-label">Classe</label>
                <select class="form-select" id="class" name="class" onchange="this.form.submit()">
                    <option value="all" <?php echo $filterClass === 'all' ? 'selected' : ''; ?>>Toutes</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo htmlspecialchars($class); ?>" <?php echo $filterClass === $class ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($class); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="col-md-4">
                <label for="search" class="form-label">Rechercher</label>
                <input type="text" class="form-control" id="search" name="search" 
                       placeholder="Nom, email, numéro..." value="<?php echo htmlspecialchars($search); ?>">
            </div>
            
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Rechercher
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Liste des inscriptions (<?php echo count($registrations); ?>)</h5>
        <button class="btn btn-sm btn-success" onclick="exportToCSV('registrations-table', 'inscriptions_<?php echo $currentYear; ?>')">
            <i class="bi bi-download"></i> Exporter CSV
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover" id="registrations-table">
                <thead>
                    <tr>
                        <th>N° Inscription</th>
                        <th>Candidat</th>
                        <th>Classe</th>
                        <th>Email</th>
                        <th>Téléphone</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($registrations as $reg): ?>
                        <tr class="searchable-row">
                            <td><strong class="reg-number"><?php echo htmlspecialchars($reg['registration_number']); ?></strong></td>
                            <td><?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($reg['class']); ?></td>
                            <td><?php echo htmlspecialchars($reg['email']); ?></td>
                            <td><?php echo htmlspecialchars($reg['phone']); ?></td>
                            <td><?php echo formatMoney($reg['total_fee']); ?></td>
                            <td>
                                <?php
                                $statusClass = [
                                    'pending' => 'warning',
                                    'paid' => 'success',
                                    'overdue' => 'danger',
                                    'cancelled' => 'secondary'
                                ];
                                $statusText = [
                                    'pending' => 'En attente',
                                    'paid' => 'Payé',
                                    'overdue' => 'En retard',
                                    'cancelled' => 'Annulé'
                                ];
                                ?>
                                <span class="badge bg-<?php echo $statusClass[$reg['payment_status']]; ?>">
                                    <?php echo $statusText[$reg['payment_status']]; ?>
                                </span>
                            </td>
                            <td class="action-buttons">
                                <a href="view_registration.php?id=<?php echo $reg['id']; ?>" class="btn btn-sm btn-info" title="Voir détails">
                                    <i class="bi bi-eye"></i>
                                </a>
                                <?php if ($reg['payment_status'] !== 'paid'): ?>
                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" 
                                            data-bs-target="#paymentModal<?php echo $reg['id']; ?>" title="Marquer comme payé">
                                        <i class="bi bi-check-circle"></i>
                                    </button>
                                    
                                    <!-- Payment Modal -->
                                    <div class="modal fade" id="paymentModal<?php echo $reg['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Mettre à jour le paiement</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST" action="">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                                                        <input type="hidden" name="registration_id" value="<?php echo $reg['id']; ?>">
                                                        
                                                        <p><strong>Candidat :</strong> <?php echo htmlspecialchars($reg['first_name'] . ' ' . $reg['last_name']); ?></p>
                                                        <p><strong>Montant :</strong> <?php echo formatMoney($reg['total_fee']); ?></p>
                                                        
                                                        <div class="mb-3">
                                                            <label for="payment_status" class="form-label">Statut</label>
                                                            <select class="form-select" name="payment_status" required>
                                                                <option value="paid">Payé</option>
                                                                <option value="pending">En attente</option>
                                                                <option value="overdue">En retard</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                        <button type="submit" name="update_payment" class="btn btn-success">Confirmer</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    
                    <?php if (empty($registrations)): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted">Aucune inscription trouvée.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
