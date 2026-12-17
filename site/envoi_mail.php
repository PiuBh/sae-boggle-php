<?php
// Envoi d'e-mails par SMTP avec PHPMailer, copié dans lib/phpmailer (pas de Composer).
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

require_once __DIR__ . '/fonctions.php';
require_once __DIR__ . '/lib/phpmailer/Exception.php';
require_once __DIR__ . '/lib/phpmailer/PHPMailer.php';
require_once __DIR__ . '/lib/phpmailer/SMTP.php';

// Renvoie true si le serveur SMTP a accepté le message, false sinon (le détail part dans le journal).
function envoyer_mail($destinataire, $sujet, $texte)
{
    // true : une erreur lève une exception au lieu de passer inaperçue.
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        // Le dialogue SMTP contient l'identifiant et le mot de passe : il ne doit jamais s'afficher.
        $mail->SMTPDebug = SMTP::DEBUG_OFF;
        $mail->Host      = lire_config('SMTP_HOST');
        $mail->Port      = (int) lire_config('SMTP_PORT');
        $mail->SMTPAuth  = true;
        $mail->Username  = lire_config('SMTP_USER');
        $mail->Password  = lire_config('SMTP_PASS');
        // 465 : chiffré dès la connexion (réglage du compte étudiant) ; sinon STARTTLS, en général sur 587.
        if ($mail->Port === 465) {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        // Sans limite, un serveur SMTP injoignable bloquerait la page plusieurs minutes.
        $mail->Timeout = 10;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom(lire_config('MAIL_EXPEDITEUR'), 'Boggle en ligne');
        $mail->addAddress($destinataire);
        $mail->isHTML(false);
        $mail->Subject = $sujet;
        $mail->Body    = $texte;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // ErrorInfo peut citer des adresses : on les masque avant de journaliser.
        $detail = str_replace($destinataire, '***', $mail->ErrorInfo);
        $detail = str_replace(lire_config('SMTP_USER'), '***', $detail);
        $detail = str_replace(lire_config('MAIL_EXPEDITEUR'), '***', $detail);
        error_log('envoi_mail.php : envoi impossible : ' . $detail);
        return false;
    }
}
