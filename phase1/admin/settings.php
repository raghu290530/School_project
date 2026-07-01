<?php
$pageTitle = 'Paramètres';
require_once '../includes/header.php';

requireRole('admin');

$db = Database::getInstance()->getConnection();

// Handle settings update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    if (verifyCsrfToken($_POST['csrf_token'])) {
        $settings = $_POST['settings'] ?? [];
        
        foreach ($settings as $key => $value) {
            updateSetting($key, $value);
        }
        
        logActivity(getUserId(), 'settings_update', 'Paramètres mis à jour');
        setFlashMessage('success', 'Paramètres mis à jour avec succès.');
        redirect($_SERVER['PHP_SELF']);
    }
}

// Get all settings
$stmt = $db->query("SELECT * FROM settings ORDER BY setting_key");
$allSettings = $stmt->fetchAll();

// Group settings
$generalSettings = [];
$emailSettings = [];

foreach ($allSettings as $setting) {
    if (strpos($setting['setting_key'], 'smtp_') === 0) {
        $emailSettings[] = $setting;
    } else {
        $generalSettings[] = $setting;
    }
}
?>

<h2 class="mb-4"><i class="bi bi-gear"></i> Paramètres du système</h2>

<form method="POST" action="" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?php echo csrfToken(); ?>">
    
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Paramètres généraux</h5>
        </div>
        <div class="card-body">
            <?php foreach ($generalSettings as $setting): ?>
                <div class="mb-3">
                    <label for="<?php echo $setting['setting_key']; ?>" class="form-label">
                        <?php echo ucfirst(str_replace('_', ' ', $setting['setting_key'])); ?>
                    </label>
                    
                    <?php if ($setting['setting_key'] === 'registration_open'): ?>
                        <select class="form-select" id="<?php echo $setting['setting_key']; ?>" 
                                name="settings[<?php echo $setting['setting_key']; ?>]">
                            <option value="1" <?php echo $setting['setting_value'] == '1' ? 'selected' : ''; ?>>Ouvertes</option>
                            <option value="0" <?php echo $setting['setting_value'] == '0' ? 'selected' : ''; ?>>Fermées</option>
                        </select>
                    <?php else: ?>
                        <input type="text" class="form-control" id="<?php echo $setting['setting_key']; ?>" 
                               name="settings[<?php echo $setting['setting_key']; ?>]" 
                               value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                    <?php endif; ?>
                    
                    <?php if ($setting['description']): ?>
                        <small class="text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="card mb-4">
        <div class="card-header">
            <h5 class="mb-0">Configuration Email (SMTP)</h5>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> 
                Configurez votre serveur SMTP pour l'envoi d'emails. Laissez vide pour utiliser la fonction mail() de PHP.
            </div>
            
            <?php foreach ($emailSettings as $setting): ?>
                <div class="mb-3">
                    <label for="<?php echo $setting['setting_key']; ?>" class="form-label">
                        <?php echo ucfirst(str_replace(['smtp_', '_'], ['', ' '], $setting['setting_key'])); ?>
                    </label>
                    
                    <?php if ($setting['setting_key'] === 'smtp_password'): ?>
                        <input type="password" class="form-control" id="<?php echo $setting['setting_key']; ?>" 
                               name="settings[<?php echo $setting['setting_key']; ?>]" 
                               value="<?php echo htmlspecialchars($setting['setting_value']); ?>"
                               placeholder="••••••••">
                    <?php else: ?>
                        <input type="text" class="form-control" id="<?php echo $setting['setting_key']; ?>" 
                               name="settings[<?php echo $setting['setting_key']; ?>]" 
                               value="<?php echo htmlspecialchars($setting['setting_value']); ?>">
                    <?php endif; ?>
                    
                    <?php if ($setting['description']): ?>
                        <small class="text-muted"><?php echo htmlspecialchars($setting['description']); ?></small>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    
    <div class="d-grid gap-2">
        <button type="submit" name="update_settings" class="btn btn-success btn-lg">
            <i class="bi bi-save"></i> Enregistrer les paramètres
        </button>
    </div>
</form>

<?php require_once '../includes/footer.php'; ?>
