<?php
// Envoi d'e-mails : par SMTP avec PHPMailer, copié dans lib/phpmailer (pas de Composer), ou par un relais HTTPS.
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

// Renvoie true si le relais a accepté la demande (code 202), false sinon.
// Le sujet, le texte et l'expéditeur sont fixés par le relais : on n'envoie que l'adresse et le lien.
function envoyer_par_relais(string $destinataire, string $lien): bool
{
    // Sans JSON_UNESCAPED_SLASHES, chaque / du lien serait écrit \/.
    $corps = json_encode([
        'type' => 'password_reset',
        'to'   => $destinataire,
        'link' => $lien,
    ], JSON_UNESCAPED_SLASHES);

    $curl = curl_init('https://tfressin.fr/elearning/api/v1/send');
    curl_setopt_array($curl, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $corps,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . lire_config('RELAY_API_KEY'),
            'Content-Type: application/json',
        ],
        // Sans cette option, curl_exec afficherait la réponse du relais dans la page.
        CURLOPT_RETURNTRANSFER => true,
        // Sans limite, un relais qui ne répond pas bloquerait la page.
        CURLOPT_TIMEOUT        => 10,
    ]);
    $reponse = curl_exec($curl);
    // Le code vaut 0 si le relais n'a pas pu être joint.
    $code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($code === 202) {
        return true;
    }

    // Le journal ne reçoit ni la clé, ni l'adresse, ni le lien : seulement le code et le mot d'erreur du relais.
    $detail = 'Relais : code ' . $code;
    $donnees = json_decode((string) $reponse, true);
    $erreur = $donnees['error'] ?? '';
    // On n'accepte qu'un mot simple : un texte libre pourrait citer l'adresse ou ajouter de fausses lignes au journal.
    if (is_string($erreur) && preg_match('/^[a-z0-9_]{1,50}\z/i', $erreur)) {
        $detail .= ' (' . $erreur . ')';
    }
    error_log($detail);
    return false;
}

// Relais en ligne, car l'hébergeur bloque les ports SMTP ; SMTP en local, car le relais refuse un lien vers localhost.
// C'est la présence de la clé du relais qui fait le choix.
function envoyer_reinitialisation(string $email, string $lien, string $sujet, string $texte): bool
{
    if (lire_config('RELAY_API_KEY') !== '') {
        return envoyer_par_relais($email, $lien);
    }
    return envoyer_mail($email, $sujet, $texte);
}
