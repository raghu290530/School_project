<?php
$pageTitle = 'Inscription';
require_once 'includes/header.php';
require_once 'includes/email.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/student/dashboard.php');
}

if (getSetting('registration_open', '1') != '1') {
    setFlashMessage('warning', 'Les inscriptions sont actuellement fermées.');
    redirect(SITE_URL);
}

$error = '';
$step = isset($_POST['step']) ? (int)$_POST['step'] : 1;

$db = Database::getInstance()->getConnection();

// Get class groups
$classGroups = getClassGroups();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_registration'])) {
    if (!verifyCsrfToken($_POST['csrf_token'])) {
        $error = 'Erreur de sécurité.';
    } else {
        // Validate and process registration
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        $confirmPassword = $_POST['confirm_password'];
        
        if ($password !== $confirmPassword) {
            $error = 'Les mots de passe ne correspondent pas.';
        } elseif (strlen($password) < 6) {
            $error = 'Le mot de passe doit contenir au moins 6 caractères.';
        } else {
            // Check if email exists
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Cet email est déjà utilisé.';
            } else {
                try {
                    $db->beginTransaction();
                    
                    // Create user
                    $hashedPassword = hashPassword($password);
                    $stmt = $db->prepare("INSERT INTO users (email, password, role, status) VALUES (?, ?, 'student', 'active')");
                    $stmt->execute([$email, $hashedPassword]);
                    $userId = $db->lastInsertId();
                    
                    // Create candidate
                    $stmt = $db->prepare("INSERT INTO candidates (user_id, first_name, last_name, date_of_birth, class, parent_name, phone, address, city, postal_code, emergency_contact) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([
                        $userId,
                        sanitizeInput($_POST['first_name']),
                        sanitizeInput($_POST['last_name']),
                        $_POST['date_of_birth'],
                        $_POST['class'],
                        sanitizeInput($_POST['parent_name']),
                        sanitizeInput($_POST['phone']),
                        sanitizeInput($_POST['address']),
                        sanitizeInput($_POST['city']),
                        sanitizeInput($_POST['postal_code']),
                        sanitizeInput($_POST['emergency_contact'])
                    ]);
                    $candidateId = $db->lastInsertId();
                    
                    // Calculate total fee and create registration
                    $totalFee = 0;
                    $subjects = $_POST['subjects'] ?? [];
                    
                    foreach ($subjects as $subjectId) {
                        $stmt = $db->prepare("SELECT fee FROM subjects WHERE id = ?");
                        $stmt->execute([$subjectId]);
                        $subject = $stmt->fetch();
                        if ($subject) {
                            $totalFee += $subject['fee'];
                        }
                    }
                    
                    $currentYear = getSetting('current_year', date('Y'));
                    $deadlineDays = getSetting('payment_deadline_days', 30);
                    $deadline = date('Y-m-d', strtotime("+$deadlineDays days"));
                    
                    $stmt = $db->prepare("INSERT INTO registrations (candidate_id, year, total_fee, payment_status, payment_deadline) VALUES (?, ?, ?, 'pending', ?)");
                    $stmt->execute([$candidateId, $currentYear, $totalFee, $deadline]);
                    $registrationId = $db->lastInsertId();
                    
                    // Generate registration number
                    $regNumber = generateRegistrationNumber($currentYear, $registrationId);
                    $stmt = $db->prepare("UPDATE registrations SET registration_number = ? WHERE id = ?");
                    $stmt->execute([$regNumber, $registrationId]);
                    
                    // Add subjects to registration
                    $subjectsList = [];
                    foreach ($subjects as $subjectId) {
                        $tamilLevel = isset($_POST['tamil_level_' . $subjectId]) ? $_POST['tamil_level_' . $subjectId] : null;
                        
                        $stmt = $db->prepare("INSERT INTO registration_subjects (registration_id, subject_id, tamil_level_id) VALUES (?, ?, ?)");
                        $stmt->execute([$registrationId, $subjectId, $tamilLevel]);
                        
                        // Get subject details for email
                        $stmt = $db->prepare("SELECT name FROM subjects WHERE id = ?");
                        $stmt->execute([$subjectId]);
                        $subjectData = $stmt->fetch();
                        
                        $subjectInfo = ['name' => $subjectData['name']];
                        if ($tamilLevel) {
                            $stmt = $db->prepare("SELECT level_number FROM tamil_levels WHERE id = ?");
                            $stmt->execute([$tamilLevel]);
                            $level = $stmt->fetch();
                            $subjectInfo['tamil_level'] = $level['level_number'];
                        }
                        $subjectsList[] = $subjectInfo;
                    }
                    
                    $db->commit();
                    
                    // Send confirmation email
                    $emailHandler = new EmailHandler();
                    $candidateData = [
                        'first_name' => $_POST['first_name'],
                        'last_name' => $_POST['last_name'],
                        'email' => $email
                    ];
                    $registrationData = [
                        'registration_number' => $regNumber,
                        'total_fee' => $totalFee,
                        'payment_deadline' => $deadline
                    ];
                    $emailHandler->sendConfirmationEmail($candidateData, $registrationData, $subjectsList);
                    
                    logActivity($userId, 'registration', 'Nouvelle inscription: ' . $regNumber);
                    
                    setFlashMessage('success', 'Inscription réussie ! Votre numéro d\'inscription est ' . $regNumber . '. Un email de confirmation a été envoyé.');
                    redirect(SITE_URL . '/login.php');
                    
                } catch (Exception $e) {
                    $db->rollBack();
                    $error = 'Erreur lors de l\'inscription. Veuillez réessayer.';
                    error_log($e->getMessage());
                }
            }
        }
    }
}

// Get subjects based on selected class
$selectedClass = $_POST['class'] ?? '';
$groupId = $selectedClass ? getGroupIdByClass($selectedClass) : 0;

$subjects = [];
if ($groupId) {
    $stmt = $db->prepare("SELECT * FROM subjects WHERE group_id = ? AND status = 'active' ORDER BY is_obligatory DESC, name ASC");
    $stmt->execute([$groupId]);
    $subjects = $stmt->fetchAll();
}

// Get Tamil levels
$stmt = $db->query("SELECT * FROM tamil_levels ORDER BY level_number ASC");
$tamilLevels = $stmt->fetchAll();
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0"><i class="bi bi-pencil-square"></i> Inscription à l'examen <?php echo getSetting('current_year'); ?></h4>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation" novalidate id="registration-form">
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    <input type="hidden" name="step" value="2">
                    
                    <h5 class="mb-3">Informations personnelles</h5>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="first_name" class="form-label required">Prénom</label>
                            <input type="text" class="form-control" id="first_name" name="first_name" required 
                                   value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="last_name" class="form-label required">Nom</label>
                            <input type="text" class="form-control" id="last_name" name="last_name" required 
                                   value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="date_of_birth" class="form-label required">Date de naissance</label>
                            <input type="date" class="form-control" id="date_of_birth" name="date_of_birth" required 
                                   value="<?php echo htmlspecialchars($_POST['date_of_birth'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="class" class="form-label required">Classe actuelle</label>
                            <select class="form-select" id="class" name="class" required onchange="this.form.submit()">
                                <option value="">Sélectionnez...</option>
                                <optgroup label="Lycée">
                                    <?php foreach ($classGroups['lycee'] as $class): ?>
                                        <option value="<?php echo $class; ?>" <?php echo ($selectedClass === $class) ? 'selected' : ''; ?>>
                                            <?php echo $class; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <optgroup label="Collège">
                                    <?php foreach ($classGroups['college'] as $class): ?>
                                        <option value="<?php echo $class; ?>" <?php echo ($selectedClass === $class) ? 'selected' : ''; ?>>
                                            <?php echo $class; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="email" class="form-label required">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="phone" class="form-label required">Téléphone</label>
                            <input type="tel" class="form-control" id="phone" name="phone" required 
                                   value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="address" class="form-label required">Adresse</label>
                        <input type="text" class="form-control" id="address" name="address" required 
                               value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-8 mb-3">
                            <label for="city" class="form-label required">Ville</label>
                            <input type="text" class="form-control" id="city" name="city" required 
                                   value="<?php echo htmlspecialchars($_POST['city'] ?? ''); ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="postal_code" class="form-label required">Code postal</label>
                            <input type="text" class="form-control" id="postal_code" name="postal_code" required 
                                   value="<?php echo htmlspecialchars($_POST['postal_code'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="parent_name" class="form-label required">Nom du parent/tuteur</label>
                            <input type="text" class="form-control" id="parent_name" name="parent_name" required 
                                   value="<?php echo htmlspecialchars($_POST['parent_name'] ?? ''); ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="emergency_contact" class="form-label required">Contact d'urgence</label>
                            <input type="tel" class="form-control" id="emergency_contact" name="emergency_contact" required 
                                   value="<?php echo htmlspecialchars($_POST['emergency_contact'] ?? ''); ?>">
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <h5 class="mb-3">Mot de passe</h5>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="password" class="form-label required">Mot de passe</label>
                            <input type="password" class="form-control" id="password" name="password" required minlength="6">
                            <small class="text-muted">Minimum 6 caractères</small>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="confirm_password" class="form-label required">Confirmer le mot de passe</label>
                            <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                        </div>
                    </div>
                    
                    <?php if ($selectedClass && !empty($subjects)): ?>
                        <hr class="my-4">
                        
                        <h5 class="mb-3">Sélection des matières</h5>
                        
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> Les matières obligatoires sont automatiquement incluses. 
                            Sélectionnez les matières optionnelles souhaitées.
                        </div>
                        
                        <?php foreach ($subjects as $subject): ?>
                            <div class="subject-checkbox">
                                <input type="checkbox" class="subject-checkbox-input" 
                                       name="subjects[]" 
                                       value="<?php echo $subject['id']; ?>" 
                                       id="subject_<?php echo $subject['id']; ?>"
                                       data-fee="<?php echo $subject['fee']; ?>"
                                       <?php echo $subject['is_obligatory'] ? 'checked disabled' : ''; ?>>
                                <label for="subject_<?php echo $subject['id']; ?>">
                                    <strong><?php echo htmlspecialchars($subject['name']); ?></strong>
                                    <?php if ($subject['is_obligatory']): ?>
                                        <span class="badge bg-danger">Obligatoire</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Optionnel</span>
                                    <?php endif; ?>
                                    <span class="float-end"><?php echo formatMoney($subject['fee']); ?></span>
                                </label>
                                
                                <?php if ($subject['is_obligatory']): ?>
                                    <input type="hidden" name="subjects[]" value="<?php echo $subject['id']; ?>">
                                <?php endif; ?>
                                
                                <?php if (stripos($subject['name'], 'tamoul') !== false): ?>
                                    <div class="tamil-level-select" id="tamil-level-<?php echo $subject['id']; ?>">
                                        <label for="tamil_level_<?php echo $subject['id']; ?>" class="form-label">
                                            Niveau Valar Nilai
                                        </label>
                                        <select class="form-select" name="tamil_level_<?php echo $subject['id']; ?>" 
                                                id="tamil_level_select_<?php echo $subject['id']; ?>">
                                            <option value="">Sélectionnez un niveau...</option>
                                            <?php foreach ($tamilLevels as $level): ?>
                                                <option value="<?php echo $level['id']; ?>">
                                                    <?php echo htmlspecialchars($level['level_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="fee-summary mt-4">
                            <h5>Récapitulatif des frais</h5>
                            <p class="mb-0">
                                <strong>Total à payer :</strong> 
                                <span id="total-fee" style="color:var(--primary);" class="fs-4 fw-bold">0.00 €</span>
                            </p>
                            <small class="text-muted">
                                À payer dans les <?php echo getSetting('payment_deadline_days', 30); ?> jours suivant l'inscription
                            </small>
                        </div>
                        
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" name="submit_registration" class="btn btn-primary btn-lg">
                                <i class="bi bi-check-circle"></i> Valider l'inscription
                            </button>
                        </div>
                    <?php elseif ($selectedClass): ?>
                        <div class="alert alert-warning mt-3">
                            Aucune matière disponible pour cette classe.
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mt-3">
                            Veuillez sélectionner votre classe pour voir les matières disponibles.
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Calculate initial fee on page load
document.addEventListener('DOMContentLoaded', function() {
    const obligatorySubjects = document.querySelectorAll('.subject-checkbox-input:checked');
    let total = 0;
    obligatorySubjects.forEach(checkbox => {
        total += parseFloat(checkbox.dataset.fee) || 0;
    });
    document.getElementById('total-fee').textContent = total.toFixed(2) + ' €';
});
</script>

<?php require_once 'includes/footer.php'; ?>
