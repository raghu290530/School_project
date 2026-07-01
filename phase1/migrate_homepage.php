<?php
// Database migration script for homepage content tables
require_once 'config/database.php';

$db = Database::getInstance()->getConnection();

try {
    // Create homepage_content table
    $sql = "CREATE TABLE IF NOT EXISTS homepage_content (
        id INT AUTO_INCREMENT PRIMARY KEY,
        section VARCHAR(50) NOT NULL,
        title VARCHAR(255),
        content TEXT,
        image_path VARCHAR(500),
        link_url VARCHAR(500),
        link_text VARCHAR(100),
        display_order INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_section (section),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $db->exec($sql);
    echo "Created homepage_content table\n";

    // Create image_gallery table
    $sql = "CREATE TABLE IF NOT EXISTS image_gallery (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255),
        image_path VARCHAR(500) NOT NULL,
        caption TEXT,
        display_order INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_active (is_active),
        INDEX idx_order (display_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $db->exec($sql);
    echo "Created image_gallery table\n";

    // Create news_updates table
    $sql = "CREATE TABLE IF NOT EXISTS news_updates (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        content TEXT,
        image_path VARCHAR(500),
        news_type ENUM('news', 'announcement', 'update') DEFAULT 'news',
        is_featured TINYINT(1) DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        published_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_type (news_type),
        INDEX idx_featured (is_featured),
        INDEX idx_active (is_active),
        INDEX idx_published (published_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $db->exec($sql);
    echo "Created news_updates table\n";

    // Create footer_content table
    $sql = "CREATE TABLE IF NOT EXISTS footer_content (
        id INT AUTO_INCREMENT PRIMARY KEY,
        section VARCHAR(50) NOT NULL,
        title VARCHAR(255),
        content TEXT,
        icon_class VARCHAR(100),
        link_url VARCHAR(500),
        display_order INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_section (section),
        INDEX idx_active (is_active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    $db->exec($sql);
    echo "Created footer_content table\n";

    // Insert default data
    $inserts = [
        "INSERT IGNORE INTO homepage_content (section, title, content, display_order, is_active) VALUES
        ('trust_info', 'À propos du CTEF', 'Le Centre Tamoul d\\'Enseignements en France (CTEF) est une organisation éducative dédiée à la préservation et à la promotion de la langue et de la culture tamoule en France. Depuis plus de 20 ans, nous organisons des examens d\\'aptitude annuels pour évaluer les compétences linguistiques et culturelles des jeunes générations.', 1, 1),
        ('announcements', 'Inscriptions 2024', 'Les inscriptions pour les examens 2024 sont maintenant ouvertes. Ne manquez pas cette opportunité de valoriser vos compétences en tamoul !', 1, 1),
        ('statistics', 'Statistiques 2023', 'Plus de 500 candidats ont participé à nos examens l\\'année dernière, avec un taux de réussite de 85%.', 1, 1),
        ('featured_content', 'Inscrivez-vous maintenant', 'Rejoignez notre communauté et participez aux examens d\\'aptitude tamoule.', 1, 1);",

        "INSERT IGNORE INTO image_gallery (title, image_path, caption, display_order, is_active) VALUES
        ('CTEF Logo', 'assets/images/logo.jpg', 'Centre Tamoul d\\'Enseignements en France', 1, 1);",

        "INSERT IGNORE INTO news_updates (title, content, news_type, is_featured, is_active) VALUES
        ('Résultats des examens 2023 disponibles', 'Les résultats des examens d\\'aptitude 2023 sont maintenant disponibles en ligne. Connectez-vous à votre compte pour consulter vos notes.', 'announcement', 1, 1);",

        "INSERT IGNORE INTO footer_content (section, title, content, icon_class, link_url, display_order, is_active) VALUES
        ('contact', 'Adresse', '123 Rue de la Culture\\n75001 Paris, France', 'bi bi-geo-alt-fill', '', 1, 1),
        ('contact', 'Téléphone', '+33 1 23 45 67 89', 'bi bi-telephone-fill', 'tel:+33123456789', 2, 1),
        ('contact', 'Email', 'contact@ctef.fr', 'bi bi-envelope-fill', 'mailto:contact@ctef.fr', 3, 1),
        ('social_media', 'Facebook', 'Suivez-nous sur Facebook', 'bi bi-facebook', 'https://facebook.com/ctef', 1, 1),
        ('social_media', 'Twitter', 'Suivez-nous sur Twitter', 'bi bi-twitter', 'https://twitter.com/ctef', 2, 1),
        ('social_media', 'Instagram', 'Suivez-nous sur Instagram', 'bi bi-instagram', 'https://instagram.com/ctef', 3, 1);"
    ];

    foreach ($inserts as $insert) {
        $db->exec($insert);
    }

    echo "Migration completed successfully!\n";

} catch (Exception $e) {
    echo "Migration failed: " . $e->getMessage() . "\n";
}
?>