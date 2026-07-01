-- CTEF Database Schema
-- Centre Tamoul d'Enseignements en France
-- Compatible with MySQL 5.7+

CREATE DATABASE IF NOT EXISTS ctef_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ctef_db;

-- Users table (Admin, Manager, Student)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'manager', 'student') NOT NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Candidates table
CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    date_of_birth DATE NOT NULL,
    class VARCHAR(50) NOT NULL,
    parent_name VARCHAR(200),
    phone VARCHAR(20) NOT NULL,
    address TEXT,
    city VARCHAR(100),
    postal_code VARCHAR(10),
    emergency_contact VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_class (class)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Exam groups (Older/Younger)
CREATE TABLE exam_groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    exam_date DATE,
    exam_time TIME,
    venue_address TEXT,
    instructions TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Subjects table
CREATE TABLE subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    group_id INT NOT NULL,
    is_obligatory TINYINT(1) DEFAULT 0,
    fee DECIMAL(10,2) DEFAULT 0.00,
    min_registrations INT DEFAULT 5,
    status ENUM('active', 'inactive', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES exam_groups(id) ON DELETE CASCADE,
    INDEX idx_group (group_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tamil levels (Valar Nilai 1-12)
CREATE TABLE tamil_levels (
    id INT AUTO_INCREMENT PRIMARY KEY,
    level_name VARCHAR(50) NOT NULL,
    level_number INT NOT NULL,
    UNIQUE KEY (level_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registrations table
CREATE TABLE registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    candidate_id INT NOT NULL,
    year INT NOT NULL,
    total_fee DECIMAL(10,2) NOT NULL,
    payment_status ENUM('pending', 'paid', 'overdue', 'cancelled') DEFAULT 'pending',
    payment_date TIMESTAMP NULL,
    payment_deadline DATE NOT NULL,
    registration_number VARCHAR(50) UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    INDEX idx_candidate (candidate_id),
    INDEX idx_year (year),
    INDEX idx_payment_status (payment_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Registration subjects (many-to-many)
CREATE TABLE registration_subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    registration_id INT NOT NULL,
    subject_id INT NOT NULL,
    tamil_level_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (tamil_level_id) REFERENCES tamil_levels(id) ON DELETE SET NULL,
    UNIQUE KEY unique_reg_subject (registration_id, subject_id),
    INDEX idx_registration (registration_id),
    INDEX idx_subject (subject_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Results table
CREATE TABLE results (
    id INT AUTO_INCREMENT PRIMARY KEY,
    candidate_id INT NOT NULL,
    subject_id INT NOT NULL,
    registration_id INT NOT NULL,
    marks DECIMAL(5,2),
    grade VARCHAR(10),
    remarks TEXT,
    entered_by INT NOT NULL,
    entered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE,
    FOREIGN KEY (registration_id) REFERENCES registrations(id) ON DELETE CASCADE,
    FOREIGN KEY (entered_by) REFERENCES users(id),
    UNIQUE KEY unique_result (candidate_id, subject_id, registration_id),
    INDEX idx_candidate (candidate_id),
    INDEX idx_registration (registration_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Settings table
CREATE TABLE settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    description TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Email logs
CREATE TABLE email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email_type ENUM('confirmation', 'invoice', 'convocation', 'reminder', 'other') NOT NULL,
    recipient VARCHAR(255) NOT NULL,
    subject VARCHAR(500),
    body TEXT,
    status ENUM('sent', 'failed', 'pending') DEFAULT 'pending',
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    error_message TEXT,
    INDEX idx_recipient (recipient),
    INDEX idx_type (email_type),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Activity logs
CREATE TABLE activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Homepage content
CREATE TABLE homepage_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section VARCHAR(50) NOT NULL, -- 'trust_info', 'announcements', 'statistics', 'featured_content'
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Image gallery for slider
CREATE TABLE image_gallery (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- News and updates
CREATE TABLE news_updates (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Footer content
CREATE TABLE footer_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section VARCHAR(50) NOT NULL, -- 'contact', 'social_media', 'links'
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default admin user (password: admin123)
INSERT INTO users (email, password, role, status) VALUES 
('admin@ctef.fr', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active');

-- Insert Tamil levels (Valar Nilai 1-12)
INSERT INTO tamil_levels (level_name, level_number) VALUES
('Valar Nilai 1', 1),
('Valar Nilai 2', 2),
('Valar Nilai 3', 3),
('Valar Nilai 4', 4),
('Valar Nilai 5', 5),
('Valar Nilai 6', 6),
('Valar Nilai 7', 7),
('Valar Nilai 8', 8),
('Valar Nilai 9', 9),
('Valar Nilai 10', 10),
('Valar Nilai 11', 11),
('Valar Nilai 12', 12);

-- Insert exam groups
INSERT INTO exam_groups (name, description, exam_date, exam_time, venue_address, instructions, status) VALUES
('Lycée (Older Students)', 'Groupe pour les élèves de Lycée', '2024-06-15', '09:00:00', 'À définir par l\'administrateur', 'Apportez votre carte d\'identité et votre convocation.', 'active'),
('Collège (Younger Students)', 'Groupe pour les élèves de Collège', '2024-06-16', '09:00:00', 'À définir par l\'administrateur', 'Apportez votre carte d\'identité et votre convocation.', 'active');

-- Insert default subjects for Lycée (group_id = 1)
INSERT INTO subjects (name, group_id, is_obligatory, fee, min_registrations, status) VALUES
('Enseignements Scientifiques', 1, 1, 15.00, 0, 'active'),
('Philosophie', 1, 1, 15.00, 0, 'active'),
('Anglais', 1, 0, 10.00, 5, 'active'),
('Grand Oral', 1, 0, 10.00, 5, 'active'),
('Mathématiques', 1, 0, 10.00, 5, 'active'),
('NSI', 1, 0, 10.00, 5, 'active'),
('Physique-Chimie', 1, 0, 10.00, 5, 'active'),
('Tamoul', 1, 0, 10.00, 5, 'active');

-- Insert default homepage content
INSERT INTO homepage_content (section, title, content, display_order, is_active) VALUES
('trust_info', 'À propos du CTEF', 'Le Centre Tamoul d\'Enseignements en France (CTEF) est une organisation éducative dédiée à la préservation et à la promotion de la langue et de la culture tamoule en France. Depuis plus de 20 ans, nous organisons des examens d\'aptitude annuels pour évaluer les compétences linguistiques et culturelles des jeunes générations.', 1, 1),
('announcements', 'Inscriptions 2024', 'Les inscriptions pour les examens 2024 sont maintenant ouvertes. Ne manquez pas cette opportunité de valoriser vos compétences en tamoul !', 1, 1),
('statistics', 'Statistiques 2023', 'Plus de 500 candidats ont participé à nos examens l\'année dernière, avec un taux de réussite de 85%.', 1, 1),
('featured_content', 'Inscrivez-vous maintenant', 'Rejoignez notre communauté et participez aux examens d\'aptitude tamoule.', 1, 1);

-- Insert default image gallery
INSERT INTO image_gallery (title, image_path, caption, display_order, is_active) VALUES
('CTEF Logo', 'assets/images/logo.jpg', 'Centre Tamoul d\'Enseignements en France', 1, 1),
('Examens 2023', 'assets/images/exam-2023.jpg', 'Session d\'examens 2023', 2, 1),
('Cérémonie de remise des prix', 'assets/images/ceremony.jpg', 'Remise des prix aux lauréats', 3, 1);

-- Insert default news
INSERT INTO news_updates (title, content, news_type, is_featured, is_active) VALUES
('Résultats des examens 2023 disponibles', 'Les résultats des examens d\'aptitude 2023 sont maintenant disponibles en ligne. Connectez-vous à votre compte pour consulter vos notes.', 'announcement', 1, 1),
('Nouveau programme d\'enseignement', 'Découvrez notre nouveau programme d\'enseignement enrichi pour l\'année 2024, avec de nouvelles matières optionnelles.', 'news', 0, 1),
('Journée portes ouvertes', 'Participez à notre journée portes ouvertes le 15 mai 2024 pour découvrir nos installations et rencontrer notre équipe.', 'update', 0, 1);

-- Insert default footer content
INSERT INTO footer_content (section, title, content, icon_class, link_url, display_order, is_active) VALUES
('contact', 'Adresse', '123 Rue de la Culture\n75001 Paris, France', 'bi bi-geo-alt-fill', '', 1, 1),
('contact', 'Téléphone', '+33 1 23 45 67 89', 'bi bi-telephone-fill', 'tel:+33123456789', 2, 1),
('contact', 'Email', 'contact@ctef.fr', 'bi bi-envelope-fill', 'mailto:contact@ctef.fr', 3, 1),
('social_media', 'Facebook', 'Suivez-nous sur Facebook', 'bi bi-facebook', 'https://facebook.com/ctef', 1, 1),
('social_media', 'Twitter', 'Suivez-nous sur Twitter', 'bi bi-twitter', 'https://twitter.com/ctef', 2, 1),
('social_media', 'Instagram', 'Suivez-nous sur Instagram', 'bi bi-instagram', 'https://instagram.com/ctef', 3, 1);

-- Insert default subjects for Collège (group_id = 2)
INSERT INTO subjects (name, group_id, is_obligatory, fee, min_registrations, status) VALUES
('Français', 2, 1, 15.00, 0, 'active'),
('Mathématiques', 2, 1, 15.00, 0, 'active'),
('Anglais', 2, 0, 10.00, 5, 'active'),
('Grand Oral de Brevet', 2, 0, 10.00, 5, 'active'),
('Histoire-Géographie', 2, 0, 10.00, 5, 'active'),
('Sciences', 2, 0, 10.00, 5, 'active'),
('Tamoul', 2, 0, 10.00, 5, 'active');

-- Insert default settings
INSERT INTO settings (setting_key, setting_value, description) VALUES
('site_name', 'Centre Tamoul d\'Enseignements en France', 'Nom du site'),
('current_year', '2024', 'Année d\'examen en cours'),
('contact_email', 'contact@ctef.fr', 'Email de contact principal'),
('payment_deadline_days', '30', 'Nombre de jours pour payer après inscription'),
('convocation_days_before', '14', 'Jours avant examen pour envoyer convocations'),
('registration_open', '1', 'Inscriptions ouvertes (1) ou fermées (0)'),
('smtp_host', '', 'Serveur SMTP'),
('smtp_port', '587', 'Port SMTP'),
('smtp_username', '', 'Nom d\'utilisateur SMTP'),
('smtp_password', '', 'Mot de passe SMTP'),
('smtp_from_email', 'noreply@ctef.fr', 'Email expéditeur'),
('smtp_from_name', 'CTEF', 'Nom expéditeur');
