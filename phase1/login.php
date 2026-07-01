<?php
$pageTitle = 'Connexion';
require_once 'includes/header.php';

if (isLoggedIn()) {
    $role = getUserRole();
    redirect(SITE_URL . '/' . $role . '/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        $error = 'Erreur de sécurité. Veuillez réessayer.';
    } else {
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        
        if (empty($email) || empty($password)) {
            $error = 'Veuillez remplir tous les champs.';
        } else {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT id, email, password, role, status FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && verifyPassword($password, $user['password'])) {
                if ($user['status'] === 'inactive') {
                    $error = 'Votre compte est désactivé. Contactez l\'administrateur.';
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Update last login
                    $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $stmt->execute([$user['id']]);
                    
                    logActivity($user['id'], 'login', 'Connexion réussie');
                    
                    redirect(SITE_URL . '/' . $user['role'] . '/dashboard.php');
                }
            } else {
                $error = 'Email ou mot de passe incorrect.';
            }
        }
    }
}
?>

<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card">
            <div class="card-header">
                <h4 class="mb-0"><i class="bi bi-box-arrow-in-right"></i> Connexion</h4>
            </div>
            <div class="card-body">
                <?php if (isset($_GET['timeout'])): ?>
                    <div class="alert alert-warning">
                        Votre session a expiré. Veuillez vous reconnecter.
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" class="needs-validation auth-card p-0" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    
                    <div class="mb-3">
                        <label for="email" class="form-label required">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        <div class="invalid-feedback">Veuillez entrer un email valide.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label required">Mot de passe</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="invalid-feedback">Veuillez entrer votre mot de passe.</div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-box-arrow-in-right"></i> Se connecter
                        </button>
                    </div>
                </form>
                
                <hr>
                
                <div class="text-center">
                    <p class="mb-0">Pas encore inscrit ?</p>
                    <a href="register.php" class="btn btn-outline-primary btn-sm mt-2">
                        <i class="bi bi-pencil-square"></i> Créer un compte
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
