<?php
$pageTitle = 'Mon espace';
require_once '../includes/header.php';

requireRole('student');

$db = Database::getInstance()->getConnection();
$userId = getUserId();

// Get candidate info
$stmt = $db->prepare("SELECT * FROM candidates WHERE user_id = ?");
$stmt->execute([$userId]);
$candidate = $stmt->fetch();

if (!$candidate) {
    setFlashMessage('danger', 'Profil candidat introuvable.');
    redirect(SITE_URL);
}

// Get registrations
$stmt = $db->prepare("SELECT * FROM registrations WHERE candidate_id = ? ORDER BY year DESC");
$stmt->execute([$candidate['id']]);
$registrations = $stmt->fetchAll();

// Get current year registration
$currentYear = getSetting('current_year', date('Y'));
$stmt = $db->prepare("SELECT * FROM registrations WHERE candidate_id = ? AND year = ?");
$stmt->execute([$candidate['id'], $currentYear]);
$currentRegistration = $stmt->fetch();

// Get subjects for current registration
$subjects = [];
if ($currentRegistration) {
    $stmt = $db->prepare("
        SELECT s.name, s.fee, rs.tamil_level_id, tl.level_name
        FROM registration_subjects rs
        JOIN subjects s ON rs.subject_id = s.id
        LEFT JOIN tamil_levels tl ON rs.tamil_level_id = tl.id
        WHERE rs.registration_id = ?
    ");
    $stmt->execute([$currentRegistration['id']]);
    $subjects = $stmt->fetchAll();
}

// Get results for current registration
$results = [];
if ($currentRegistration) {
    $stmt = $db->prepare("
        SELECT s.name as subject_name, r.marks, r.grade, r.remarks
        FROM results r
        JOIN subjects s ON r.subject_id = s.id
        WHERE r.candidate_id = ? AND r.registration_id = ?
    ");
    $stmt->execute([$candidate['id'], $currentRegistration['id']]);
    $results = $stmt->fetchAll();
}
?>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-person"></i> Mon profil</h5>
            </div>
            <div class="card-body">
                <p><strong>Nom :</strong> <?php echo htmlspecialchars($candidate['first_name'] . ' ' . $candidate['last_name']); ?></p>
                <p><strong>Date de naissance :</strong> <?php echo formatDate($candidate['date_of_birth']); ?></p>
                <p><strong>Classe :</strong> <?php echo htmlspecialchars($candidate['class']); ?></p>
                <p><strong>Email :</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
                <p><strong>Téléphone :</strong> <?php echo htmlspecialchars($candidate['phone']); ?></p>
            </div>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <?php if ($currentRegistration): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0"><i class="bi bi-file-text"></i> Mon inscription <?php echo $currentYear; ?></h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Numéro d'inscription :</strong><br>
                            <span class="reg-number"><?php echo htmlspecialchars($currentRegistration['registration_number']); ?></span></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Statut du paiement :</strong><br>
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
                            <span class="badge bg-<?php echo $statusClass[$currentRegistration['payment_status']]; ?> fs-6">
                                <?php echo $statusText[$currentRegistration['payment_status']]; ?>
                            </span></p>
                        </div>
                    </div>
                    
                    <p><strong>Montant total :</strong> <?php echo formatMoney($currentRegistration['total_fee']); ?></p>
                    
                    <?php if ($currentRegistration['payment_status'] === 'pending'): ?>
                        <p><strong>Date limite de paiement :</strong> 
                        <span class="text-danger"><?php echo formatDate($currentRegistration['payment_deadline']); ?></span></p>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> 
                            Veuillez effectuer le paiement avant la date limite pour valider votre inscription.
                        </div>
                    <?php elseif ($currentRegistration['payment_status'] === 'paid'): ?>
                        <p><strong>Date de paiement :</strong> <?php echo formatDate($currentRegistration['payment_date']); ?></p>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> 
                            Votre inscription est confirmée. Vous recevrez votre convocation par email.
                        </div>
                    <?php endif; ?>
                    
                    <h6 class="mt-3">Matières inscrites :</h6>
                    <ul class="list-group">
                        <?php foreach ($subjects as $subject): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($subject['name']); ?>
                                <?php if ($subject['tamil_level_id']): ?>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($subject['level_name']); ?></span>
                                <?php endif; ?>
                                <span><?php echo formatMoney($subject['fee']); ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
            
            <?php if (!empty($results)): ?>
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-trophy"></i> Mes résultats</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Matière</th>
                                        <th>Note</th>
                                        <th>Grade</th>
                                        <th>Remarques</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($results as $result): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($result['subject_name']); ?></td>
                                            <td><strong><?php echo $result['marks'] ? number_format($result['marks'], 2) : '-'; ?></strong></td>
                                            <td><span class="badge bg-primary"><?php echo htmlspecialchars($result['grade'] ?? '-'); ?></span></td>
                                            <td><?php echo htmlspecialchars($result['remarks'] ?? '-'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> Les résultats ne sont pas encore disponibles.
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> Vous n'avez pas d'inscription pour l'année <?php echo $currentYear; ?>.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
