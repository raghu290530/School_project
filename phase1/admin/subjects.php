<?php
$pageTitle = 'Gestion des matières';
require_once '../includes/header.php';

requireRole('admin');

$db = Database::getInstance()->getConnection();

// Handle subject creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_subject'])) {
    if (verifyCsrfToken($_POST['csrf_token'])) {
        $id = (int)($_POST['subject_id'] ?? 0);
        $name = sanitizeInput($_POST['name']);
        $groupId = (int)$_POST['group_id'];
        $isObligatory = isset($_POST['is_obligatory']) ? 1 : 0;
        $fee = (float)$_POST['fee'];
        $minRegistrations = (int)$_POST['min_registrations'];
        $status = $_POST['status'];
        
        if ($id > 0) {
            $stmt = $db->prepare("UPDATE subjects SET name = ?, group_id = ?, is_obligatory = ?, fee = ?, min_registrations = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $groupId, $isObligatory, $fee, $minRegistrations, $status, $id]);
            logActivity(getUserId(), 'subject_update', "Matière mise à jour: $name");
            setFlashMessage('success', 'Matière mise à jour.');
        } else {
            $stmt = $db->prepare("INSERT INTO subjects (name, group_id, is_obligatory, fee, min_registrations, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $groupId, $isObligatory, $fee, $minRegistrations, $status]);
            logActivity(getUserId(), 'subject_create', "Matière créée: $name");
            setFlashMessage('success', 'Matière créée.');
        }
        redirect($_SERVER['PHP_SELF']);
    }
}

// Handle subject deletion
if (isset($_GET['delete']) && isset($_GET['token'])) {
    if (verifyCsrfToken($_GET['token'])) {
        $id = (int)$_GET['delete'];
        $stmt = $db->prepare("DELETE FROM subjects WHERE id = ?");
        $stmt->execute([$id]);
        logActivity(getUserId(), 'subject_delete', "Matière supprimée: ID $id");
        setFlashMessage('success', 'Matière supprimée.');
        redirect($_SERVER['PHP_SELF']);
    }
}

// Get exam groups
$stmt = $db->query("SELECT * FROM exam_groups ORDER BY name");
$examGroups = $stmt->fetchAll();

// Get all subjects
$stmt = $db->query("SELECT s.*, eg.name as group_name FROM subjects s JOIN exam_groups eg ON s.group_id = eg.id ORDER BY eg.name, s.is_obligatory DESC, s.name");
$subjects = $stmt->fetchAll();

// Get subject for editing
$editSubject = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($subjects as $s) {
        if ($s['id'] == $editId) {
            $editSubject = $s;
            break;
        }
    }
}
?>

<h2 class="mb-4"><i class="bi bi-book-half"></i> Gestion des matières</h2>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo $editSubject ? 'Modifier' : 'Créer'; ?> une matière</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <?php if ($editSubject): ?>
                        <input type="hidden" name="subject_id" value="<?php echo $editSubject['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label required">Nom de la matière</label>
                        <input type="text" class="form-control" id="name" name="name" required
                               value="<?php echo $editSubject ? htmlspecialchars($editSubject['name']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="group_id" class="form-label required">Groupe</label>
                        <select class="form-select" id="group_id" name="group_id" required>
                            <option value="">Sélectionnez...</option>
                            <?php foreach ($examGroups as $group): ?>
                                <option value="<?php echo $group['id']; ?>" 
                                        <?php echo ($editSubject && $editSubject['group_id'] == $group['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($group['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="is_obligatory" name="is_obligatory"
                                   <?php echo ($editSubject && $editSubject['is_obligatory']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_obligatory">
                                Matière obligatoire
                            </label>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="fee" class="form-label required">Frais (€)</label>
                        <input type="number" class="form-control" id="fee" name="fee" step="0.01" min="0" required
                               value="<?php echo $editSubject ? $editSubject['fee'] : '10.00'; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="min_registrations" class="form-label required">Inscriptions minimum</label>
                        <input type="number" class="form-control" id="min_registrations" name="min_registrations" min="0" required
                               value="<?php echo $editSubject ? $editSubject['min_registrations'] : '5'; ?>">
                        <small class="text-muted">Pour les matières optionnelles</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label required">Statut</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?php echo ($editSubject && $editSubject['status'] === 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($editSubject && $editSubject['status'] === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                            <option value="cancelled" <?php echo ($editSubject && $editSubject['status'] === 'cancelled') ? 'selected' : ''; ?>>Annulée</option>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" name="save_subject" class="btn btn-success">
                            <i class="bi bi-save"></i> <?php echo $editSubject ? 'Mettre à jour' : 'Créer'; ?>
                        </button>
                        <?php if ($editSubject): ?>
                            <a href="subjects.php" class="btn btn-secondary">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Liste des matières</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Matière</th>
                                <th>Groupe</th>
                                <th>Type</th>
                                <th>Frais</th>
                                <th>Min. inscr.</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($subject['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($subject['group_name']); ?></td>
                                    <td>
                                        <?php if ($subject['is_obligatory']): ?>
                                            <span class="badge bg-danger">Obligatoire</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Optionnel</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo formatMoney($subject['fee']); ?></td>
                                    <td><?php echo $subject['min_registrations']; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $subject['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo ucfirst($subject['status']); ?>
                                        </span>
                                    </td>
                                    <td class="action-buttons">
                                        <a href="?edit=<?php echo $subject['id']; ?>" class="btn btn-sm btn-primary" title="Modifier">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?delete=<?php echo $subject['id']; ?>&token=<?php echo csrfToken(); ?>" 
                                           class="btn btn-sm btn-danger btn-delete" title="Supprimer">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
