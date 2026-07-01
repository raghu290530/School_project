<?php
$pageTitle = 'Envoyer les convocations';
require_once '../includes/header.php';
require_once '../includes/email.php';

requireRole(['manager', 'admin']);

$db = Database::getInstance()->getConnection();
$currentYear = getSetting('current_year', date('Y'));

// Handle send convocations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_convocations'])) {
    if (verifyCsrfToken($_POST['csrf_token'])) {
        $groupId = (int)$_POST['group_id'];
        
        // Get exam group details
        $stmt = $db->prepare("SELECT * FROM exam_groups WHERE id = ?");
        $stmt->execute([$groupId]);
        $examGroup = $stmt->fetch();
        
        if ($examGroup) {
            // Get paid candidates for this group
            $stmt = $db->prepare("
                SELECT DISTINCT c.id, c.first_name, c.last_name, u.email
                FROM candidates c
                JOIN registrations r ON c.id = r.candidate_id
                JOIN users u ON c.user_id = u.id
                JOIN registration_subjects rs ON r.id = rs.registration_id
                JOIN subjects s ON rs.subject_id = s.id
                WHERE r.year = ? AND r.payment_status = 'paid' AND s.group_id = ?
            ");
            $stmt->execute([$currentYear, $groupId]);
            $candidates = $stmt->fetchAll();
            
            $emailHandler = new EmailHandler();
            $sent = 0;
            $failed = 0;
            
            foreach ($candidates as $candidate) {
                $candidateData = [
                    'first_name' => $candidate['first_name'],
                    'last_name' => $candidate['last_name'],
                    'email' => $candidate['email']
                ];
                
                if ($emailHandler->sendConvocationEmail($candidateData, $examGroup)) {
                    $sent++;
                } else {
                    $failed++;
                }
            }
            
            logActivity(getUserId(), 'send_convocations', "Convocations envoyées: $sent réussies, $failed échouées");
            setFlashMessage('success', "$sent convocations envoyées avec succès. $failed échecs.");
            redirect($_SERVER['PHP_SELF']);
        }
    }
}

// Get exam groups
$stmt = $db->query("SELECT * FROM exam_groups WHERE status = 'active' ORDER BY name");
$examGroups = $stmt->fetchAll();

// Get statistics for each group
$groupStats = [];
foreach ($examGroups as $group) {
    $stmt = $db->prepare("
        SELECT COUNT(DISTINCT c.id) as total
        FROM candidates c
        JOIN registrations r ON c.id = r.candidate_id
        JOIN registration_subjects rs ON r.id = rs.registration_id
        JOIN subjects s ON rs.subject_id = s.id
        WHERE r.year = ? AND r.payment_status = 'paid' AND s.group_id = ?
    ");
    $stmt->execute([$currentYear, $group['id']]);
    $groupStats[$group['id']] = $stmt->fetch()['total'];
}
?>

<h2 class="mb-4"><i class="bi bi-envelope"></i> Envoyer les convocations</h2>

<div class="alert alert-info">
    <i class="bi bi-info-circle"></i> 
    Les convocations seront envoyées uniquement aux candidats ayant payé leurs frais d'inscription.
</div>

<?php foreach ($examGroups as $group): ?>
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0"><?php echo htmlspecialchars($group['name']); ?></h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <p><strong>Date de l'examen :</strong> <?php echo $group['exam_date'] ? formatDate($group['exam_date']) : 'Non définie'; ?></p>
                    <p><strong>Heure :</strong> <?php echo $group['exam_time'] ? date('H:i', strtotime($group['exam_time'])) : 'Non définie'; ?></p>
                    <p><strong>Lieu :</strong> <?php echo htmlspecialchars($group['venue_address']); ?></p>
                    <p><strong>Candidats payés :</strong> <span class="badge bg-primary"><?php echo $groupStats[$group['id']]; ?></span></p>
                </div>
                <div class="col-md-6">
                    <p><strong>Instructions :</strong></p>
                    <p><?php echo nl2br(htmlspecialchars($group['instructions'])); ?></p>
                </div>
            </div>
            
            <?php if ($group['exam_date'] && $groupStats[$group['id']] > 0): ?>
                <form method="POST" action="" onsubmit="return confirm('Envoyer les convocations à <?php echo $groupStats[$group['id']]; ?> candidats ?');">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <input type="hidden" name="group_id" value="<?php echo $group['id']; ?>">
                    <button type="submit" name="send_convocations" class="btn btn-success">
                        <i class="bi bi-send"></i> Envoyer les convocations (<?php echo $groupStats[$group['id']]; ?> candidats)
                    </button>
                </form>
            <?php else: ?>
                <div class="alert alert-warning mb-0">
                    <?php if (!$group['exam_date']): ?>
                        La date d'examen n'est pas encore définie.
                    <?php else: ?>
                        Aucun candidat payé pour ce groupe.
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>

<?php if (empty($examGroups)): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i> Aucun groupe d'examen configuré.
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
