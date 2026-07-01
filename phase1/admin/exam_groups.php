<?php
$pageTitle = 'Groupes d\'examen';
require_once '../includes/header.php';

requireRole('admin');

$db = Database::getInstance()->getConnection();

// Handle group creation/update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_group'])) {
    if (verifyCsrfToken($_POST['csrf_token'])) {
        $id = (int)($_POST['group_id'] ?? 0);
        $name = sanitizeInput($_POST['name']);
        $description = sanitizeInput($_POST['description']);
        $examDate = $_POST['exam_date'] ?: null;
        $examTime = $_POST['exam_time'] ?: null;
        $venueAddress = sanitizeInput($_POST['venue_address']);
        $instructions = sanitizeInput($_POST['instructions']);
        $status = $_POST['status'];
        
        if ($id > 0) {
            $stmt = $db->prepare("UPDATE exam_groups SET name = ?, description = ?, exam_date = ?, exam_time = ?, venue_address = ?, instructions = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $description, $examDate, $examTime, $venueAddress, $instructions, $status, $id]);
            logActivity(getUserId(), 'exam_group_update', "Groupe d'examen mis à jour: $name");
            setFlashMessage('success', 'Groupe mis à jour.');
        } else {
            $stmt = $db->prepare("INSERT INTO exam_groups (name, description, exam_date, exam_time, venue_address, instructions, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $description, $examDate, $examTime, $venueAddress, $instructions, $status]);
            logActivity(getUserId(), 'exam_group_create', "Groupe d'examen créé: $name");
            setFlashMessage('success', 'Groupe créé.');
        }
        redirect($_SERVER['PHP_SELF']);
    }
}

// Get all exam groups
$stmt = $db->query("SELECT * FROM exam_groups ORDER BY name");
$examGroups = $stmt->fetchAll();

// Get group for editing
$editGroup = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    foreach ($examGroups as $g) {
        if ($g['id'] == $editId) {
            $editGroup = $g;
            break;
        }
    }
}
?>

<h2 class="mb-4"><i class="bi bi-calendar-event"></i> Gestion des groupes d'examen</h2>

<div class="row">
    <div class="col-md-5 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0"><?php echo $editGroup ? 'Modifier' : 'Créer'; ?> un groupe</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <?php if ($editGroup): ?>
                        <input type="hidden" name="group_id" value="<?php echo $editGroup['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="mb-3">
                        <label for="name" class="form-label required">Nom du groupe</label>
                        <input type="text" class="form-control" id="name" name="name" required
                               value="<?php echo $editGroup ? htmlspecialchars($editGroup['name']) : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea class="form-control" id="description" name="description" rows="2"><?php echo $editGroup ? htmlspecialchars($editGroup['description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="exam_date" class="form-label">Date de l'examen</label>
                        <input type="date" class="form-control" id="exam_date" name="exam_date"
                               value="<?php echo $editGroup ? $editGroup['exam_date'] : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="exam_time" class="form-label">Heure de l'examen</label>
                        <input type="time" class="form-control" id="exam_time" name="exam_time"
                               value="<?php echo $editGroup ? $editGroup['exam_time'] : ''; ?>">
                    </div>
                    
                    <div class="mb-3">
                        <label for="venue_address" class="form-label">Adresse du lieu</label>
                        <textarea class="form-control" id="venue_address" name="venue_address" rows="3"><?php echo $editGroup ? htmlspecialchars($editGroup['venue_address']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="instructions" class="form-label">Instructions</label>
                        <textarea class="form-control" id="instructions" name="instructions" rows="3"><?php echo $editGroup ? htmlspecialchars($editGroup['instructions']) : ''; ?></textarea>
                    </div>
                    
                    <div class="mb-3">
                        <label for="status" class="form-label required">Statut</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active" <?php echo ($editGroup && $editGroup['status'] === 'active') ? 'selected' : ''; ?>>Actif</option>
                            <option value="inactive" <?php echo ($editGroup && $editGroup['status'] === 'inactive') ? 'selected' : ''; ?>>Inactif</option>
                        </select>
                    </div>
                    
                    <div class="d-grid gap-2">
                        <button type="submit" name="save_group" class="btn btn-success">
                            <i class="bi bi-save"></i> <?php echo $editGroup ? 'Mettre à jour' : 'Créer'; ?>
                        </button>
                        <?php if ($editGroup): ?>
                            <a href="exam_groups.php" class="btn btn-secondary">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-7 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Liste des groupes</h5>
            </div>
            <div class="card-body">
                <?php foreach ($examGroups as $group): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="card-title"><?php echo htmlspecialchars($group['name']); ?></h5>
                                    <p class="card-text text-muted"><?php echo htmlspecialchars($group['description']); ?></p>
                                </div>
                                <span class="badge bg-<?php echo $group['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                    <?php echo ucfirst($group['status']); ?>
                                </span>
                            </div>
                            
                            <hr>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Date :</strong> 
                                        <?php echo $group['exam_date'] ? formatDate($group['exam_date']) : 'Non définie'; ?>
                                    </p>
                                    <p class="mb-1"><strong>Heure :</strong> 
                                        <?php echo $group['exam_time'] ? date('H:i', strtotime($group['exam_time'])) : 'Non définie'; ?>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p class="mb-1"><strong>Lieu :</strong></p>
                                    <p class="text-muted small"><?php echo nl2br(htmlspecialchars($group['venue_address'])); ?></p>
                                </div>
                            </div>
                            
                            <?php if ($group['instructions']): ?>
                                <p class="mb-1 mt-2"><strong>Instructions :</strong></p>
                                <p class="text-muted small"><?php echo nl2br(htmlspecialchars($group['instructions'])); ?></p>
                            <?php endif; ?>
                            
                            <div class="mt-3">
                                <a href="?edit=<?php echo $group['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-pencil"></i> Modifier
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                
                <?php if (empty($examGroups)): ?>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Aucun groupe d'examen configuré.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
