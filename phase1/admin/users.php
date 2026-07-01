<?php
$pageTitle = 'Gestion des utilisateurs';
require_once '../includes/header.php';

requireRole('admin');

$db = Database::getInstance()->getConnection();

// Handle user creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    if (verifyCsrfToken($_POST['csrf_token'])) {
        $email = sanitizeInput($_POST['email']);
        $password = $_POST['password'];
        $role = $_POST['role'];
        
        if (in_array($role, ['admin', 'manager'])) {
            // Check if email exists
            $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                setFlashMessage('danger', 'Cet email est déjà utilisé.');
            } else {
                $hashedPassword = hashPassword($password);
                $stmt = $db->prepare("INSERT INTO users (email, password, role, status) VALUES (?, ?, ?, 'active')");
                $stmt->execute([$email, $hashedPassword, $role]);
                
                logActivity(getUserId(), 'user_create', "Utilisateur créé: $email ($role)");
                setFlashMessage('success', 'Utilisateur créé avec succès.');
                redirect($_SERVER['PHP_SELF']);
            }
        }
    }
}

// Handle user deletion
if (isset($_GET['delete']) && isset($_GET['token'])) {
    if (verifyCsrfToken($_GET['token'])) {
        $userId = (int)$_GET['delete'];
        
        if ($userId !== getUserId()) {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND role IN ('admin', 'manager')");
            $stmt->execute([$userId]);
            
            logActivity(getUserId(), 'user_delete', "Utilisateur supprimé: ID $userId");
            setFlashMessage('success', 'Utilisateur supprimé.');
        } else {
            setFlashMessage('danger', 'Vous ne pouvez pas supprimer votre propre compte.');
        }
        redirect($_SERVER['PHP_SELF']);
    }
}

// Handle status toggle
if (isset($_GET['toggle']) && isset($_GET['token'])) {
    if (verifyCsrfToken($_GET['token'])) {
        $userId = (int)$_GET['toggle'];
        
        if ($userId !== getUserId()) {
            $stmt = $db->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?");
            $stmt->execute([$userId]);
            
            logActivity(getUserId(), 'user_status_toggle', "Statut modifié: ID $userId");
            setFlashMessage('success', 'Statut mis à jour.');
        }
        redirect($_SERVER['PHP_SELF']);
    }
}

// Get all admin and manager users
$stmt = $db->query("SELECT * FROM users WHERE role IN ('admin', 'manager') ORDER BY role, email");
$users = $stmt->fetchAll();
?>

<h2 class="mb-4"><i class="bi bi-people-fill"></i> Gestion des utilisateurs</h2>

<div class="row">
    <div class="col-md-4 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Créer un utilisateur</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="needs-validation" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
                    
                    <div class="mb-3">
                        <label for="email" class="form-label required">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password" class="form-label required">Mot de passe</label>
                        <input type="password" class="form-control" id="password" name="password" required minlength="6">
                        <small class="text-muted">Minimum 6 caractères</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="role" class="form-label required">Rôle</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="">Sélectionnez...</option>
                            <option value="admin">Administrateur</option>
                            <option value="manager">Manager</option>
                        </select>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" name="create_user" class="btn btn-success">
                            <i class="bi bi-plus-circle"></i> Créer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-8 mb-4">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Liste des utilisateurs</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Email</th>
                                <th>Rôle</th>
                                <th>Statut</th>
                                <th>Dernière connexion</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['role'] === 'admin' ? 'danger' : 'primary'; ?>">
                                            <?php echo $user['role'] === 'admin' ? 'Admin' : 'Manager'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo $user['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                            <?php echo $user['status'] === 'active' ? 'Actif' : 'Inactif'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php echo $user['last_login'] ? date('d/m/Y H:i', strtotime($user['last_login'])) : 'Jamais'; ?>
                                    </td>
                                    <td class="action-buttons">
                                        <?php if ($user['id'] !== getUserId()): ?>
                                            <a href="?toggle=<?php echo $user['id']; ?>&token=<?php echo csrfToken(); ?>" 
                                               class="btn btn-sm btn-warning" title="Changer le statut">
                                                <i class="bi bi-toggle-on"></i>
                                            </a>
                                            <a href="?delete=<?php echo $user['id']; ?>&token=<?php echo csrfToken(); ?>" 
                                               class="btn btn-sm btn-danger btn-delete" title="Supprimer">
                                                <i class="bi bi-trash"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="badge bg-info">Vous</span>
                                        <?php endif; ?>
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
