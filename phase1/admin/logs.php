<?php
$pageTitle = 'Journaux';
require_once '../includes/header.php';

requireRole('admin');

$db = Database::getInstance()->getConnection();

$logType = $_GET['type'] ?? 'activity';

if ($logType === 'activity') {
    $stmt = $db->prepare("
        SELECT al.*, u.email
        FROM activity_logs al
        LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT 100
    ");
    $stmt->execute();
    $logs = $stmt->fetchAll();
} else {
    $stmt = $db->prepare("
        SELECT * FROM email_logs
        ORDER BY sent_at DESC
        LIMIT 100
    ");
    $stmt->execute();
    $logs = $stmt->fetchAll();
}
?>

<h2 class="mb-4"><i class="bi bi-clock-history"></i> Journaux</h2>

<div class="card mb-4">
    <div class="card-body">
        <div class="btn-group" role="group">
            <a href="?type=activity" class="btn btn-<?php echo $logType === 'activity' ? 'primary' : 'outline-primary'; ?>">
                Activité
            </a>
            <a href="?type=email" class="btn btn-<?php echo $logType === 'email' ? 'primary' : 'outline-primary'; ?>">
                Emails
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">
            <?php echo $logType === 'activity' ? 'Journal d\'activité' : 'Journal des emails'; ?>
        </h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <?php if ($logType === 'activity'): ?>
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>Date/Heure</th>
                            <th>Utilisateur</th>
                            <th>Action</th>
                            <th>Description</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($log['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($log['email'] ?? 'Système'); ?></td>
                                <td><span class="badge bg-secondary"><?php echo htmlspecialchars($log['action']); ?></span></td>
                                <td><?php echo htmlspecialchars($log['description']); ?></td>
                                <td><small><?php echo htmlspecialchars($log['ip_address']); ?></small></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <table class="table table-sm table-hover">
                    <thead>
                        <tr>
                            <th>Date/Heure</th>
                            <th>Type</th>
                            <th>Destinataire</th>
                            <th>Sujet</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($log['sent_at'])); ?></td>
                                <td><span class="badge bg-info"><?php echo htmlspecialchars($log['email_type']); ?></span></td>
                                <td><?php echo htmlspecialchars($log['recipient']); ?></td>
                                <td><?php echo htmlspecialchars($log['subject']); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $log['status'] === 'sent' ? 'success' : 'danger'; ?>">
                                        <?php echo htmlspecialchars($log['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
