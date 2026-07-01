<?php
$pageTitle = 'Détails de l\'inscription';
require_once '../includes/header.php';

requireRole(['manager', 'admin']);

$db = Database::getInstance()->getConnection();
$registrationId = (int)($_GET['id'] ?? 0);

// Get registration details
$stmt = $db->prepare("
    SELECT r.*, c.*, u.email, eg.name as group_name, eg.exam_date, eg.exam_time, eg.venue_address
    FROM registrations r
    JOIN candidates c ON r.candidate_id = c.id
    JOIN users u ON c.user_id = u.id
    LEFT JOIN registration_subjects rs ON r.id = rs.registration_id
    LEFT JOIN subjects s ON rs.subject_id = s.id
    LEFT JOIN exam_groups eg ON s.group_id = eg.id
    WHERE r.id = ?
    LIMIT 1
");
$stmt->execute([$registrationId]);
$registration = $stmt->fetch();

if (!$registration) {
    setFlashMessage('danger', 'Inscription introuvable.');
    redirect('registrations.php');
}

// Get subjects
$stmt = $db->prepare("
    SELECT s.name, s.fee, rs.tamil_level_id, tl.level_name
    FROM registration_subjects rs
    JOIN subjects s ON rs.subject_id = s.id
    LEFT JOIN tamil_levels tl ON rs.tamil_level_id = tl.id
    WHERE rs.registration_id = ?
");
$stmt->execute([$registrationId]);
$subjects = $stmt->fetchAll();
?>

<div class="mb-3">
    <a href="registrations.php" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Retour
    </a>
    <button onclick="window.print()" class="btn btn-primary">
        <i class="bi bi-printer"></i> Imprimer
    </button>
</div>

<div class="card">
    <div class="card-header">
        <h4 class="mb-0">Détails de l'inscription</h4>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-6">
                <h5>Informations du candidat</h5>
                <table class="table table-sm">
                    <tr>
                        <th>Numéro d'inscription:</th>
                        <td><strong class="reg-number"><?php echo htmlspecialchars($registration['registration_number']); ?></strong></td>
                    </tr>
                    <tr>
                        <th>Nom complet:</th>
                        <td><?php echo htmlspecialchars($registration['first_name'] . ' ' . $registration['last_name']); ?></td>
                    </tr>
                    <tr>
                        <th>Date de naissance:</th>
                        <td><?php echo formatDate($registration['date_of_birth']); ?></td>
                    </tr>
                    <tr>
                        <th>Classe:</th>
                        <td><?php echo htmlspecialchars($registration['class']); ?></td>
                    </tr>
                    <tr>
                        <th>Email:</th>
                        <td><?php echo htmlspecialchars($registration['email']); ?></td>
                    </tr>
                    <tr>
                        <th>Téléphone:</th>
                        <td><?php echo htmlspecialchars($registration['phone']); ?></td>
                    </tr>
                    <tr>
                        <th>Adresse:</th>
                        <td><?php echo htmlspecialchars($registration['address'] . ', ' . $registration['postal_code'] . ' ' . $registration['city']); ?></td>
                    </tr>
                    <tr>
                        <th>Parent/Tuteur:</th>
                        <td><?php echo htmlspecialchars($registration['parent_name']); ?></td>
                    </tr>
                    <tr>
                        <th>Contact d'urgence:</th>
                        <td><?php echo htmlspecialchars($registration['emergency_contact']); ?></td>
                    </tr>
                </table>
            </div>
            
            <div class="col-md-6">
                <h5>Informations de paiement</h5>
                <table class="table table-sm">
                    <tr>
                        <th>Montant total:</th>
                        <td><strong><?php echo formatMoney($registration['total_fee']); ?></strong></td>
                    </tr>
                    <tr>
                        <th>Statut:</th>
                        <td>
                            <?php
                            $statusClass = ['pending' => 'warning', 'paid' => 'success', 'overdue' => 'danger', 'cancelled' => 'secondary'];
                            $statusText = ['pending' => 'En attente', 'paid' => 'Payé', 'overdue' => 'En retard', 'cancelled' => 'Annulé'];
                            ?>
                            <span class="badge bg-<?php echo $statusClass[$registration['payment_status']]; ?>">
                                <?php echo $statusText[$registration['payment_status']]; ?>
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Date limite:</th>
                        <td><?php echo formatDate($registration['payment_deadline']); ?></td>
                    </tr>
                    <?php if ($registration['payment_date']): ?>
                    <tr>
                        <th>Date de paiement:</th>
                        <td><?php echo formatDate($registration['payment_date']); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <th>Date d'inscription:</th>
                        <td><?php echo formatDate($registration['created_at']); ?></td>
                    </tr>
                </table>
                
                <?php if ($registration['exam_date']): ?>
                <h5 class="mt-3">Informations d'examen</h5>
                <table class="table table-sm">
                    <tr>
                        <th>Groupe:</th>
                        <td><?php echo htmlspecialchars($registration['group_name']); ?></td>
                    </tr>
                    <tr>
                        <th>Date:</th>
                        <td><?php echo formatDate($registration['exam_date']); ?></td>
                    </tr>
                    <tr>
                        <th>Heure:</th>
                        <td><?php echo date('H:i', strtotime($registration['exam_time'])); ?></td>
                    </tr>
                    <tr>
                        <th>Lieu:</th>
                        <td><?php echo htmlspecialchars($registration['venue_address']); ?></td>
                    </tr>
                </table>
                <?php endif; ?>
            </div>
        </div>
        
        <hr>
        
        <h5>Matières inscrites</h5>
        <table class="table table-bordered">
            <thead>
                <tr>
                    <th>Matière</th>
                    <th>Niveau Tamil</th>
                    <th>Frais</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($subjects as $subject): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($subject['name']); ?></td>
                        <td><?php echo $subject['level_name'] ? htmlspecialchars($subject['level_name']) : '-'; ?></td>
                        <td><?php echo formatMoney($subject['fee']); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr>
                    <th colspan="2" class="text-end">Total:</th>
                    <th><?php echo formatMoney($registration['total_fee']); ?></th>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
