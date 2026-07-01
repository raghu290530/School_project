<?php
$pageTitle = 'Gestion du contenu de la page d\'accueil';
require_once '../includes/header.php';

requireRole('manager');

$db = Database::getInstance()->getConnection();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        switch ($action) {
            case 'update_homepage_content':
                $section = $_POST['section'];
                $title = $_POST['title'];
                $content = $_POST['content'];
                $id = $_POST['id'] ?? null;

                if ($id) {
                    $stmt = $db->prepare("UPDATE homepage_content SET title = ?, content = ?, updated_at = NOW() WHERE id = ?");
                    $stmt->execute([$title, $content, $id]);
                } else {
                    $stmt = $db->prepare("INSERT INTO homepage_content (section, title, content, display_order, is_active) VALUES (?, ?, ?, 1, 1)");
                    $stmt->execute([$section, $title, $content]);
                }
                setFlashMessage('success', 'Contenu mis à jour avec succès.');
                break;

            case 'add_gallery_image':
                $title = $_POST['title'];
                $caption = $_POST['caption'];
                $imagePath = '';

                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = '../assets/images/gallery/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $fileName = uniqid() . '_' . basename($_FILES['image']['name']);
                    $targetPath = $uploadDir . $fileName;

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                        $imagePath = 'assets/images/gallery/' . $fileName;
                    }
                }

                if ($imagePath) {
                    $stmt = $db->prepare("INSERT INTO image_gallery (title, image_path, caption, display_order, is_active) VALUES (?, ?, ?, (SELECT COALESCE(MAX(display_order), 0) + 1 FROM image_gallery), 1)");
                    $stmt->execute([$title, $imagePath, $caption]);
                    setFlashMessage('success', 'Image ajoutée à la galerie.');
                }
                break;

            case 'delete_gallery_image':
                $id = $_POST['id'];
                $stmt = $db->prepare("SELECT image_path FROM image_gallery WHERE id = ?");
                $stmt->execute([$id]);
                $image = $stmt->fetch();

                if ($image && file_exists('../' . $image['image_path'])) {
                    unlink('../' . $image['image_path']);
                }

                $stmt = $db->prepare("DELETE FROM image_gallery WHERE id = ?");
                $stmt->execute([$id]);
                setFlashMessage('success', 'Image supprimée de la galerie.');
                break;

            case 'add_news':
                $title = $_POST['title'];
                $content = $_POST['content'];
                $newsType = $_POST['news_type'];
                $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
                $imagePath = '';

                if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = '../assets/images/news/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    $fileName = uniqid() . '_' . basename($_FILES['image']['name']);
                    $targetPath = $uploadDir . $fileName;

                    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                        $imagePath = 'assets/images/news/' . $fileName;
                    }
                }

                $stmt = $db->prepare("INSERT INTO news_updates (title, content, news_type, is_featured, is_active, image_path) VALUES (?, ?, ?, ?, 1, ?)");
                $stmt->execute([$title, $content, $newsType, $isFeatured, $imagePath]);
                setFlashMessage('success', 'Actualité ajoutée.');
                break;

            case 'update_footer':
                $id = $_POST['id'];
                $title = $_POST['title'];
                $content = $_POST['content'];
                $linkUrl = $_POST['link_url'];

                $stmt = $db->prepare("UPDATE footer_content SET title = ?, content = ?, link_url = ?, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$title, $content, $linkUrl, $id]);
                setFlashMessage('success', 'Contenu du pied de page mis à jour.');
                break;
        }

        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

// Get data for display
$homepageContent = $db->query("SELECT * FROM homepage_content ORDER BY section, display_order")->fetchAll(PDO::FETCH_GROUP);
$galleryImages = $db->query("SELECT * FROM image_gallery ORDER BY display_order")->fetchAll();
$newsUpdates = $db->query("SELECT * FROM news_updates ORDER BY published_at DESC LIMIT 10")->fetchAll();
$footerContent = $db->query("SELECT * FROM footer_content ORDER BY section, display_order")->fetchAll(PDO::FETCH_GROUP);
?>

<div class="row">
    <div class="col-12">
        <h2 class="mb-4"><i class="bi bi-house"></i> Gestion du contenu de la page d'accueil</h2>

        <?php if (isset($_SESSION['flash_message'])): ?>
            <div class="alert alert-<?php echo $_SESSION['flash_type']; ?> alert-dismissible fade show">
                <?php echo $_SESSION['flash_message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
        <?php endif; ?>

        <!-- Homepage Content Management -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-file-text"></i> Contenu de la page d'accueil</h5>
            </div>
            <div class="card-body">
                <div class="accordion" id="homepageAccordion">
                    <!-- Trust Information -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#trustInfo">
                                Informations de confiance
                            </button>
                        </h2>
                        <div id="trustInfo" class="accordion-collapse collapse show" data-bs-parent="#homepageAccordion">
                            <div class="accordion-body">
                                <?php $content = $homepageContent['trust_info'][0] ?? null; ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="update_homepage_content">
                                    <input type="hidden" name="section" value="trust_info">
                                    <input type="hidden" name="id" value="<?php echo $content['id'] ?? ''; ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Titre</label>
                                        <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($content['title'] ?? ''); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Contenu</label>
                                        <textarea class="form-control" name="content" rows="4" required><?php echo htmlspecialchars($content['content'] ?? ''); ?></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Mettre à jour</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Announcements -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#announcements">
                                Annonces
                            </button>
                        </h2>
                        <div id="announcements" class="accordion-collapse collapse" data-bs-parent="#homepageAccordion">
                            <div class="accordion-body">
                                <?php foreach (($homepageContent['announcements'] ?? []) as $announcement): ?>
                                    <form method="post" class="mb-3 p-3 border rounded">
                                        <input type="hidden" name="action" value="update_homepage_content">
                                        <input type="hidden" name="section" value="announcements">
                                        <input type="hidden" name="id" value="<?php echo $announcement['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Titre</label>
                                            <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($announcement['title']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Contenu</label>
                                            <textarea class="form-control" name="content" rows="3" required><?php echo htmlspecialchars($announcement['content']); ?></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Mettre à jour</button>
                                    </form>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Statistics -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#statistics">
                                Statistiques
                            </button>
                        </h2>
                        <div id="statistics" class="accordion-collapse collapse" data-bs-parent="#homepageAccordion">
                            <div class="accordion-body">
                                <?php foreach (($homepageContent['statistics'] ?? []) as $stat): ?>
                                    <form method="post" class="mb-3 p-3 border rounded">
                                        <input type="hidden" name="action" value="update_homepage_content">
                                        <input type="hidden" name="section" value="statistics">
                                        <input type="hidden" name="id" value="<?php echo $stat['id']; ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Titre</label>
                                            <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($stat['title']); ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Contenu</label>
                                            <textarea class="form-control" name="content" rows="2" required><?php echo htmlspecialchars($stat['content']); ?></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary">Mettre à jour</button>
                                    </form>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Featured Content -->
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#featuredContent">
                                Contenu en vedette
                            </button>
                        </h2>
                        <div id="featuredContent" class="accordion-collapse collapse" data-bs-parent="#homepageAccordion">
                            <div class="accordion-body">
                                <?php $content = $homepageContent['featured_content'][0] ?? null; ?>
                                <form method="post">
                                    <input type="hidden" name="action" value="update_homepage_content">
                                    <input type="hidden" name="section" value="featured_content">
                                    <input type="hidden" name="id" value="<?php echo $content['id'] ?? ''; ?>">
                                    <div class="mb-3">
                                        <label class="form-label">Titre</label>
                                        <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($content['title'] ?? ''); ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Contenu</label>
                                        <textarea class="form-control" name="content" rows="3" required><?php echo htmlspecialchars($content['content'] ?? ''); ?></textarea>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Mettre à jour</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Image Gallery Management -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-images"></i> Galerie d'images (Slider)</h5>
            </div>
            <div class="card-body">
                <!-- Add new image -->
                <form method="post" enctype="multipart/form-data" class="mb-4 p-3 border rounded">
                    <input type="hidden" name="action" value="add_gallery_image">
                    <h6>Ajouter une nouvelle image</h6>
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">Titre</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Image</label>
                            <input type="file" class="form-control" name="image" accept="image/*" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Légende (optionnel)</label>
                            <input type="text" class="form-control" name="caption">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success mt-3">Ajouter l'image</button>
                </form>

                <!-- Existing images -->
                <div class="row">
                    <?php foreach ($galleryImages as $image): ?>
                        <div class="col-md-3 mb-3">
                            <div class="card">
                                <img src="../<?php echo htmlspecialchars($image['image_path']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($image['title']); ?>" style="height: 150px; object-fit: cover;">
                                <div class="card-body">
                                    <h6 class="card-title"><?php echo htmlspecialchars($image['title']); ?></h6>
                                    <p class="card-text small"><?php echo htmlspecialchars($image['caption'] ?? ''); ?></p>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="action" value="delete_gallery_image">
                                        <input type="hidden" name="id" value="<?php echo $image['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Êtes-vous sûr de vouloir supprimer cette image ?')">Supprimer</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- News Management -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-newspaper"></i> Actualités et mises à jour</h5>
            </div>
            <div class="card-body">
                <!-- Add new news -->
                <form method="post" enctype="multipart/form-data" class="mb-4 p-3 border rounded">
                    <input type="hidden" name="action" value="add_news">
                    <h6>Ajouter une actualité</h6>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Titre</label>
                            <input type="text" class="form-control" name="title" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Type</label>
                            <select class="form-control" name="news_type" required>
                                <option value="news">Actualité</option>
                                <option value="announcement">Annonce</option>
                                <option value="update">Mise à jour</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">En vedette</label>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_featured" value="1">
                                <label class="form-check-label">Oui</label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contenu</label>
                        <textarea class="form-control" name="content" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Image (optionnel)</label>
                        <input type="file" class="form-control" name="image" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-success">Ajouter l'actualité</button>
                </form>

                <!-- Recent news -->
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Titre</th>
                                <th>Type</th>
                                <th>Publié le</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($newsUpdates as $news): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($news['title']); ?></td>
                                    <td><?php echo htmlspecialchars($news['news_type']); ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($news['published_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary">Modifier</button>
                                        <button class="btn btn-sm btn-outline-danger">Supprimer</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Footer Content Management -->
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-info-circle"></i> Contenu du pied de page</h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <!-- Contact Information -->
                    <div class="col-md-6">
                        <h6>Informations de contact</h6>
                        <?php foreach (($footerContent['contact'] ?? []) as $contact): ?>
                            <form method="post" class="mb-3 p-3 border rounded">
                                <input type="hidden" name="action" value="update_footer">
                                <input type="hidden" name="id" value="<?php echo $contact['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label">Titre</label>
                                    <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($contact['title']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Contenu</label>
                                    <textarea class="form-control" name="content" rows="2" required><?php echo htmlspecialchars($contact['content']); ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Lien (optionnel)</label>
                                    <input type="url" class="form-control" name="link_url" value="<?php echo htmlspecialchars($contact['link_url'] ?? ''); ?>">
                                </div>
                                <button type="submit" class="btn btn-primary">Mettre à jour</button>
                            </form>
                        <?php endforeach; ?>
                    </div>

                    <!-- Social Media -->
                    <div class="col-md-6">
                        <h6>Réseaux sociaux</h6>
                        <?php foreach (($footerContent['social_media'] ?? []) as $social): ?>
                            <form method="post" class="mb-3 p-3 border rounded">
                                <input type="hidden" name="action" value="update_footer">
                                <input type="hidden" name="id" value="<?php echo $social['id']; ?>">
                                <div class="mb-3">
                                    <label class="form-label">Titre</label>
                                    <input type="text" class="form-control" name="title" value="<?php echo htmlspecialchars($social['title']); ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Lien</label>
                                    <input type="url" class="form-control" name="link_url" value="<?php echo htmlspecialchars($social['link_url']); ?>" required>
                                </div>
                                <button type="submit" class="btn btn-primary">Mettre à jour</button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>