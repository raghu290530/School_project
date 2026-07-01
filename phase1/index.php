<?php
$pageTitle = 'Accueil';
require_once 'includes/header.php';

// Get dynamic content from database
$db = Database::getInstance()->getConnection();

// Get homepage content
$trustInfo = $db->query("SELECT * FROM homepage_content WHERE section = 'trust_info' AND is_active = 1 ORDER BY display_order LIMIT 1")->fetch();
$announcements = $db->query("SELECT * FROM homepage_content WHERE section = 'announcements' AND is_active = 1 ORDER BY display_order LIMIT 5")->fetchAll();
$statistics = $db->query("SELECT * FROM homepage_content WHERE section = 'statistics' AND is_active = 1 ORDER BY display_order LIMIT 3")->fetchAll();
$featuredContent = $db->query("SELECT * FROM homepage_content WHERE section = 'featured_content' AND is_active = 1 ORDER BY display_order LIMIT 1")->fetch();

// Get image gallery
$galleryImages = $db->query("SELECT * FROM image_gallery WHERE is_active = 1 ORDER BY display_order LIMIT 10")->fetchAll();

// Get latest news
$latestNews = $db->query("SELECT * FROM news_updates WHERE is_active = 1 ORDER BY published_at DESC LIMIT 5")->fetchAll();

// Get footer content
$footerContact = $db->query("SELECT * FROM footer_content WHERE section = 'contact' AND is_active = 1 ORDER BY display_order")->fetchAll();
$footerSocial = $db->query("SELECT * FROM footer_content WHERE section = 'social_media' AND is_active = 1 ORDER BY display_order")->fetchAll();

$currentYear = getSetting('current_year', date('Y'));
$registrationOpen = getSetting('registration_open', '1') == '1';
?>

<!-- Hero Section with Image Slider -->
<section class="hero-slider mb-5">
    <div id="imageCarousel" class="carousel slide" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <?php foreach ($galleryImages as $index => $image): ?>
                <button type="button" data-bs-target="#imageCarousel" data-bs-slide-to="<?php echo $index; ?>" <?php echo $index === 0 ? 'class="active"' : ''; ?>></button>
            <?php endforeach; ?>
        </div>
        <div class="carousel-inner">
            <?php foreach ($galleryImages as $index => $image): ?>
                <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>">
                    <img src="<?php echo htmlspecialchars($image['image_path']); ?>" class="d-block w-100" alt="<?php echo htmlspecialchars($image['title']); ?>" style="height: 400px; object-fit: cover;">
                    <?php if ($image['caption']): ?>
                        <div class="carousel-caption d-none d-md-block">
                            <h5><?php echo htmlspecialchars($image['title']); ?></h5>
                            <p><?php echo htmlspecialchars($image['caption']); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#imageCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#imageCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>
</section>

<div class="container">
    <!-- Trust Information Section -->
    <?php if ($trustInfo): ?>
        <section class="trust-info mb-5">
            <div class="row">
                <div class="col-lg-8 mx-auto text-center">
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-5">
                            <h2 class="card-title mb-4" style="color: var(--ctef-primary);"><?php echo htmlspecialchars($trustInfo['title']); ?></h2>
                            <p class="card-text lead"><?php echo nl2br(htmlspecialchars($trustInfo['content'])); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Announcements and Statistics -->
    <section class="announcements-stats mb-5">
        <div class="row">
            <!-- Announcements -->
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-megaphone"></i> Annonces importantes</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($announcements)): ?>
                            <p class="text-muted">Aucune annonce pour le moment.</p>
                        <?php else: ?>
                            <?php foreach ($announcements as $announcement): ?>
                                <div class="alert alert-info mb-3">
                                    <h6><?php echo htmlspecialchars($announcement['title']); ?></h6>
                                    <p class="mb-0"><?php echo nl2br(htmlspecialchars($announcement['content'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Statistics -->
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-bar-chart"></i> Statistiques</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($statistics)): ?>
                            <p class="text-muted">Statistiques non disponibles.</p>
                        <?php else: ?>
                            <?php foreach ($statistics as $stat): ?>
                                <div class="mb-3">
                                    <h6><?php echo htmlspecialchars($stat['title']); ?></h6>
                                    <p class="text-muted mb-0"><?php echo htmlspecialchars($stat['content']); ?></p>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Content Section -->
    <?php if ($featuredContent): ?>
        <section class="featured-content mb-5">
            <div class="row">
                <div class="col-lg-10 mx-auto">
                    <div class="card text-center" style="background: linear-gradient(135deg, var(--ctef-primary) 0%, var(--ctef-primary-lighter) 100%); color: white;">
                        <div class="card-body p-5">
                            <h3 class="card-title mb-4"><?php echo htmlspecialchars($featuredContent['title']); ?></h3>
                            <p class="card-text lead mb-4"><?php echo nl2br(htmlspecialchars($featuredContent['content'])); ?></p>

                            <?php if ($registrationOpen): ?>
                                <div class="d-flex justify-content-center gap-3">
                                    <a href="register.php" class="btn btn-light btn-lg">
                                        <i class="bi bi-pencil-square"></i> S'inscrire maintenant
                                    </a>
                                    <a href="login.php" class="btn btn-outline-light btn-lg">
                                        <i class="bi bi-box-arrow-in-right"></i> Se connecter
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Latest Updates Section -->
    <section class="latest-updates mb-5">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-newspaper"></i> Dernières actualités</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($latestNews)): ?>
                            <p class="text-muted">Aucune actualité pour le moment.</p>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach ($latestNews as $news): ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card h-100 <?php echo $news['is_featured'] ? 'border-primary' : ''; ?>">
                                            <?php if ($news['image_path']): ?>
                                                <img src="<?php echo htmlspecialchars($news['image_path']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($news['title']); ?>" style="height: 150px; object-fit: cover;">
                                            <?php endif; ?>
                                            <div class="card-body">
                                                <h6 class="card-title"><?php echo htmlspecialchars($news['title']); ?></h6>
                                                <p class="card-text small"><?php echo substr(htmlspecialchars(strip_tags($news['content'])), 0, 100) . '...'; ?></p>
                                                <small class="text-muted">
                                                    <i class="bi bi-calendar"></i> <?php echo date('d/m/Y', strtotime($news['published_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Custom CSS for carousel -->
<style>
.hero-slider .carousel-item img {
    filter: brightness(0.7);
}

.hero-slider .carousel-caption {
    background: rgba(0,0,0,0.5);
    border-radius: 8px;
    padding: 1rem;
}

@media (max-width: 768px) {
    .hero-slider .carousel-item img {
        height: 250px;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>
