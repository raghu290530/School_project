<?php
$pageTitle = 'Saisir les résultats';
require_once '../includes/header.php';

requireRole(['manager', 'admin']);

$db = Database::getInstance()->getConnection();
$currentYear = getSetting('current_year', date('Y'));

// Handle result submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_results'])) {
    if (verifyCsrfToken($_POST['csrf_token'])) {
        $candidateId = (int)$_POST['candidate_id'];
        $registrationId = (int)$_POST['registration_id'];
        $results = $_POST['results'] ?? [];
        
        try {
            $db->beginTransaction();
            
            foreach ($results as $subjectId => $data) {
                $marks = !empty($data['marks']) ? $data['marks'] : null;
                $grade = !empty($data['grade']) ? $data['grade'] : null;
                $remarks = !empty($data['remarks']) ? $data['remarks'] : null;
                
                // Check if result exists
                $stmt = $db->prepare("SELECT id FROM results WHERE candidate_id = ? AND subject_id = ? AND registration_id = ?");
                $stmt->execute([$candidateId, $subjectId, $registrationId]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    $stmt = $db->prepare("UPDATE results SET marks = ?, grade = ?, remarks = ?, entered_by = ? WHERE id = ?");
                    $stmt->execute([$marks, $grade, $remarks, getUserId(), $existing['id']]);
                } else {
                    $stmt = $db->prepare("INSERT INTO results (candidate_id, subject_id, registration_id, marks, grade, remarks, entered_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$candidateId, $subjectId, $registrationId, $marks, $grade, $remarks, getUserId()]);
                }
            }
            
            $db->commit();
            logActivity(getUserId(), 'results_entry', 'Résultats saisis pour candidat #' . $candidateId);
            setFlashMessage('success', 'Résultats enregistrés avec succès.');
            redirect($_SERVER['PHP_SELF']);
            
        } catch (Exception $e) {
            $db->rollBack();
            setFlashMessage('danger', 'Erreur lors de l\'enregistrement des résultats.');
        }
    }
}

// Get candidates with paid registrations
$stmt = $db->prepare("
    SELECT c.id, c.first_name, c.last_name, c.class, r.id as registration_id, r.registration_number
    FROM candidates c
    JOIN registrations r ON c.id = r.candidate_id
    WHERE r.year = ? AND r.payment_status = 'paid'
    ORDER BY c.last_name, c.first_name
");
$stmt->execute([$currentYear]);
$candidates = $stmt->fetchAll();

// Get selected candidate
$selectedCandidateId = (int)($_GET['candidate'] ?? 0);
$selectedCandidate = null;
$subjects = [];
$existingResults = [];

if ($selectedCandidateId) {
    foreach ($candidates as $c) {
        if ($c['id'] == $selectedCandidateId) {
            $selectedCandidate = $c;
            break;
        }
    }
    
    if ($selectedCandidate) {
        // Get subjects for this candidate
        $stmt = $db->prepare("
            SELECT s.id, s.name, rs.tamil_level_id, tl.level_name
            FROM registration_subjects rs
            JOIN subjects s ON rs.subject_id = s.id
            LEFT JOIN tamil_levels tl ON rs.tamil_level_id = tl.id
            WHERE rs.registration_id = ?
            ORDER BY s.name
        ");
        $stmt->execute([$selectedCandidate['registration_id']]);
        $subjects = $stmt->fetchAll();
        
        // Get existing results
        $stmt = $db->prepare("SELECT subject_id, marks, grade, remarks FROM results WHERE candidate_id = ? AND registration_id = ?");
        $stmt->execute([$selectedCandidateId, $selectedCandidate['registration_id']]);
        $existingResults = $stmt->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_UNIQUE);
    }
}
?>

<h2 class="mb-4"><i class="bi bi-trophy"></i> Saisir les résultats</h2>

<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="">
            <div class="row">
                <div class="col-md-8">
                    <label for="candidate" class="form-label">Sélectionner un candidat</label>
                    <select class="form-select" id="candidate" name="candidate" onchange="this.form.submit()">
                        <option value="">-- Choisir un candidat --</option>
                        <?php foreach ($candidates as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo $selectedCandidateId == $c['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['registration_number'] . ' - ' . $c['first_name'] . ' ' . $c['last_name'] . ' (' . $c['class'] . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Charger
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if ($selectedCandidate && !empty($subjects)): ?>
    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                Résultats pour <?php echo htmlspecialchars($selectedCandidate['first_name'] . ' ' . $selectedCandidate['last_name']); ?>
                <span class="badge bg-secondary"><?php echo htmlspecialchars($selectedCandidate['class']); ?></span>
            </h5>
        </div>
        <div class="card-body">
            <form method="POST" action="" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                <input type="hidden" name="candidate_id" value="<?php echo $selectedCandidate['id']; ?>">
                <input type="hidden" name="registration_id" value="<?php echo $selectedCandidate['registration_id']; ?>">
                
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Matière</th>
                                <th style="width: 150px;">Note (sur 20)</th>
                                <th style="width: 150px;">Grade</th>
                                <th>Remarques</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject): ?>
                                <?php
                                $existing = $existingResults[$subject['id']] ?? null;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($subject['name']); ?></strong>
                                        <?php if ($subject['level_name']): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($subject['level_name']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <input type="number" class="form-control" 
                                               name="results[<?php echo $subject['id']; ?>][marks]" 
                                               min="0" max="20" step="0.25"
                                               value="<?php echo $existing ? htmlspecialchars($existing['marks']) : ''; ?>">
                                    </td>
                                    <td>
                                        <select class="form-select" name="results[<?php echo $subject['id']; ?>][grade]">
                                            <option value="">-</option>
                                            <option value="A" <?php echo ($existing && $existing['grade'] === 'A') ? 'selected' : ''; ?>>A</option>
                                            <option value="B" <?php echo ($existing && $existing['grade'] === 'B') ? 'selected' : ''; ?>>B</option>
                                            <option value="C" <?php echo ($existing && $existing['grade'] === 'C') ? 'selected' : ''; ?>>C</option>
                                            <option value="D" <?php echo ($existing && $existing['grade'] === 'D') ? 'selected' : ''; ?>>D</option>
                                            <option value="E" <?php echo ($existing && $existing['grade'] === 'E') ? 'selected' : ''; ?>>E</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control" 
                                               name="results[<?php echo $subject['id']; ?>][remarks]"
                                               value="<?php echo $existing ? htmlspecialchars($existing['remarks']) : ''; ?>">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" name="save_results" class="btn btn-success btn-lg">
                        <i class="bi bi-save"></i> Enregistrer les résultats
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php elseif ($selectedCandidateId): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i> Aucune matière trouvée pour ce candidat.
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
