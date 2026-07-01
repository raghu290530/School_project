    </div> <!-- Close container -->

    <?php
    // Get footer content from database
    $db = Database::getInstance()->getConnection();
    $footerContact = $db->query("SELECT * FROM footer_content WHERE section = 'contact' AND is_active = 1 ORDER BY display_order")->fetchAll();
    $footerSocial = $db->query("SELECT * FROM footer_content WHERE section = 'social_media' AND is_active = 1 ORDER BY display_order")->fetchAll();
    ?>

    <!-- Footer -->
    <footer style="background: linear-gradient(135deg, var(--ctef-primary-dark) 0%, var(--ctef-primary) 100%); color: rgba(255,255,255,0.92); margin-top: 3rem;">
        <div class="container py-5">
            <div class="row">
                <!-- Contact Information -->
                <div class="col-lg-4 mb-4">
                    <h5 class="mb-3"><i class="bi bi-info-circle"></i> Contact</h5>
                    <?php foreach ($footerContact as $contact): ?>
                        <div class="mb-2">
                            <?php if ($contact['link_url']): ?>
                                <a href="<?php echo htmlspecialchars($contact['link_url']); ?>" class="text-decoration-none" style="color: var(--ctef-primary-light);">
                                    <i class="<?php echo htmlspecialchars($contact['icon_class']); ?>"></i> <?php echo htmlspecialchars($contact['title']); ?>
                                </a>
                            <?php else: ?>
                                <i class="<?php echo htmlspecialchars($contact['icon_class']); ?>"></i> <strong><?php echo htmlspecialchars($contact['title']); ?>:</strong>
                            <?php endif; ?>
                            <div class="ms-3"><?php echo nl2br(htmlspecialchars($contact['content'])); ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Social Media -->
                <div class="col-lg-4 mb-4">
                    <h5 class="mb-3"><i class="bi bi-share"></i> Suivez-nous</h5>
                    <div class="d-flex gap-3">
                        <?php foreach ($footerSocial as $social): ?>
                            <a href="<?php echo htmlspecialchars($social['link_url']); ?>" class="text-decoration-none" style="color: var(--ctef-primary-light);" target="_blank">
                                <i class="<?php echo htmlspecialchars($social['icon_class']); ?> fs-4"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Quick Links -->
                <div class="col-lg-4 mb-4">
                    <h5 class="mb-3"><i class="bi bi-link"></i> Liens rapides</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="register.php" class="text-decoration-none" style="color: var(--ctef-primary-light);">Inscription</a></li>
                        <li class="mb-2"><a href="login.php" class="text-decoration-none" style="color: var(--ctef-primary-light);">Connexion</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none" style="color: var(--ctef-primary-light);">Résultats</a></li>
                        <li class="mb-2"><a href="#" class="text-decoration-none" style="color: var(--ctef-primary-light);">Contact</a></li>
                    </ul>
                </div>
            </div>

            <hr style="border-color: rgba(255,255,255,0.2);">

            <div class="text-center">
                <p class="mb-0">&copy; <?php echo date('Y'); ?> Centre Tamoul d'Enseignements en France. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?php echo SITE_URL; ?>/assets/js/main.js"></script>
</body>
</html>
