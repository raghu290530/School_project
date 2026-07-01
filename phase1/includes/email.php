<?php
// Email Handler using PHPMailer
// Note: Install PHPMailer via Composer: composer require phpmailer/phpmailer
// Or download manually from https://github.com/PHPMailer/PHPMailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class EmailHandler {
    private $mailer;
    
    public function __construct() {
        // Check if PHPMailer is available
        if (!class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            // Fallback to PHP mail() function
            $this->mailer = null;
            return;
        }
        
        $this->mailer = new PHPMailer(true);
        
        try {
            // SMTP Configuration
            $smtpHost = getSetting('smtp_host');
            
            if (!empty($smtpHost)) {
                $this->mailer->isSMTP();
                $this->mailer->Host = $smtpHost;
                $this->mailer->SMTPAuth = true;
                $this->mailer->Username = getSetting('smtp_username');
                $this->mailer->Password = getSetting('smtp_password');
                $this->mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $this->mailer->Port = getSetting('smtp_port', 587);
            }
            
            $this->mailer->setFrom(getSetting('smtp_from_email', 'noreply@ctef.fr'), getSetting('smtp_from_name', 'CTEF'));
            $this->mailer->CharSet = 'UTF-8';
            $this->mailer->isHTML(true);
            
        } catch (Exception $e) {
            error_log("Mailer Error: " . $e->getMessage());
        }
    }
    
    public function sendEmail($to, $subject, $body, $type = 'other') {
        try {
            if ($this->mailer === null) {
                // Fallback to mail()
                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type: text/html; charset=UTF-8\r\n";
                $headers .= "From: " . getSetting('smtp_from_name', 'CTEF') . " <" . getSetting('smtp_from_email', 'noreply@ctef.fr') . ">\r\n";
                
                $result = mail($to, $subject, $body, $headers);
                $this->logEmail($type, $to, $subject, $body, $result ? 'sent' : 'failed');
                return $result;
            }
            
            $this->mailer->clearAddresses();
            $this->mailer->addAddress($to);
            $this->mailer->Subject = $subject;
            $this->mailer->Body = $body;
            
            $result = $this->mailer->send();
            $this->logEmail($type, $to, $subject, $body, 'sent');
            return true;
            
        } catch (Exception $e) {
            $this->logEmail($type, $to, $subject, $body, 'failed', $e->getMessage());
            error_log("Email Error: " . $e->getMessage());
            return false;
        }
    }
    
    private function logEmail($type, $recipient, $subject, $body, $status, $error = null) {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("INSERT INTO email_logs (email_type, recipient, subject, body, status, error_message) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$type, $recipient, $subject, $body, $status, $error]);
    }
    
    public function sendConfirmationEmail($candidateData, $registrationData, $subjects) {
        $subject = "Confirmation d'inscription - CTEF " . getSetting('current_year');
        
        $subjectsList = '';
        foreach ($subjects as $sub) {
            $subjectsList .= '<li>' . htmlspecialchars($sub['name']);
            if (isset($sub['tamil_level'])) {
                $subjectsList .= ' (Valar Nilai ' . $sub['tamil_level'] . ')';
            }
            $subjectsList .= '</li>';
        }
        
        $body = $this->getEmailTemplate('confirmation', [
            'candidate_name' => $candidateData['first_name'] . ' ' . $candidateData['last_name'],
            'registration_number' => $registrationData['registration_number'],
            'subjects_list' => $subjectsList,
            'total_fee' => formatMoney($registrationData['total_fee']),
            'deadline' => formatDate($registrationData['payment_deadline'])
        ]);
        
        return $this->sendEmail($candidateData['email'], $subject, $body, 'confirmation');
    }
    
    public function sendConvocationEmail($candidateData, $examGroup) {
        $subject = "Convocation à l'examen - CTEF " . getSetting('current_year');
        
        $body = $this->getEmailTemplate('convocation', [
            'candidate_name' => $candidateData['first_name'] . ' ' . $candidateData['last_name'],
            'exam_date' => formatDate($examGroup['exam_date']),
            'exam_time' => date('H:i', strtotime($examGroup['exam_time'])),
            'venue' => $examGroup['venue_address'],
            'instructions' => $examGroup['instructions']
        ]);
        
        return $this->sendEmail($candidateData['email'], $subject, $body, 'convocation');
    }
    
    public function sendPaymentConfirmation($candidateData, $registrationData) {
        $subject = "Confirmation de paiement - CTEF " . getSetting('current_year');
        
        $body = $this->getEmailTemplate('invoice', [
            'candidate_name' => $candidateData['first_name'] . ' ' . $candidateData['last_name'],
            'registration_number' => $registrationData['registration_number'],
            'amount' => formatMoney($registrationData['total_fee']),
            'payment_date' => formatDate($registrationData['payment_date'])
        ]);
        
        return $this->sendEmail($candidateData['email'], $subject, $body, 'invoice');
    }
    
    private function getEmailTemplate($type, $data) {
        $templates = [
            'confirmation' => '
                <html>
                <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
                    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd;">
                        <h2 style="color: #d9534f;">Centre Tamoul d\'Enseignements en France</h2>
                        <h3>Confirmation d\'inscription</h3>
                        <p>Bonjour <strong>{candidate_name}</strong>,</p>
                        <p>Votre inscription a été enregistrée avec succès.</p>
                        <p><strong>Numéro d\'inscription :</strong> {registration_number}</p>
                        <h4>Matières sélectionnées :</h4>
                        <ul>{subjects_list}</ul>
                        <p><strong>Montant total à payer :</strong> {total_fee}</p>
                        <p><strong>Date limite de paiement :</strong> {deadline}</p>
                        <p>Veuillez effectuer le paiement avant la date limite pour valider votre inscription.</p>
                        <p>Cordialement,<br>L\'équipe CTEF</p>
                    </div>
                </body>
                </html>
            ',
            'convocation' => '
                <html>
                <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
                    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd;">
                        <h2 style="color: #d9534f;">Centre Tamoul d\'Enseignements en France</h2>
                        <h3>Convocation à l\'examen</h3>
                        <p>Bonjour <strong>{candidate_name}</strong>,</p>
                        <p>Vous êtes convoqué(e) à l\'examen aux détails suivants :</p>
                        <p><strong>Date :</strong> {exam_date}</p>
                        <p><strong>Heure :</strong> {exam_time}</p>
                        <p><strong>Lieu :</strong> {venue}</p>
                        <h4>Instructions :</h4>
                        <p>{instructions}</p>
                        <p>Veuillez vous présenter 15 minutes avant l\'heure de début avec votre carte d\'identité.</p>
                        <p>Cordialement,<br>L\'équipe CTEF</p>
                    </div>
                </body>
                </html>
            ',
            'invoice' => '
                <html>
                <body style="font-family: Arial, sans-serif; line-height: 1.6; color: #333;">
                    <div style="max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd;">
                        <h2 style="color: #d9534f;">Centre Tamoul d\'Enseignements en France</h2>
                        <h3>Confirmation de paiement</h3>
                        <p>Bonjour <strong>{candidate_name}</strong>,</p>
                        <p>Nous avons bien reçu votre paiement.</p>
                        <p><strong>Numéro d\'inscription :</strong> {registration_number}</p>
                        <p><strong>Montant payé :</strong> {amount}</p>
                        <p><strong>Date de paiement :</strong> {payment_date}</p>
                        <p>Votre inscription est maintenant confirmée. Vous recevrez votre convocation deux semaines avant l\'examen.</p>
                        <p>Cordialement,<br>L\'équipe CTEF</p>
                    </div>
                </body>
                </html>
            '
        ];
        
        $template = $templates[$type] ?? '';
        foreach ($data as $key => $value) {
            $template = str_replace('{' . $key . '}', $value, $template);
        }
        
        return $template;
    }
}
