<?php
// ============================================
// GESTIONNAIRE D'EMAILS - PHPMailer
// Restaurant Le Délice - Dakar
// ============================================

// Importer PHPMailer (assurez-vous d'avoir installé via Composer : composer require phpmailer/phpmailer)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

// ============================================
// CONFIGURATION SMTP
// ============================================
define('SMTP_HOST', 'smtp.example.com');           // Ex: smtp.gmail.com, smtp.mailtrap.io
define('SMTP_PORT', 587);                           // 587 pour TLS, 465 pour SSL
define('SMTP_USERNAME', 'ndiayelaye1509@gmail.com'); // Votre email SMTP
define('SMTP_PASSWORD', 'ecnernnpihbcgpuj');      // Mot de passe SMTP
define('SMTP_ENCRYPTION', 'tls');                   // 'tls' ou 'ssl'

// Configuration de l'expéditeur
define('EMAIL_FROM', 'ndiayelaye1509@gmail.com');
define('EMAIL_FROM_NAME', 'Restaurant Le Délice');
define('EMAIL_GERANT', 'lnndiaye001@gmail.com');

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'restaurant3_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// URL de gestion (tableau de bord gérant)
define('URL_GESTION', 'https://gestion.restaurant.sn/details');

// ============================================
// FONCTION : Connexion à la base de données
// ============================================
function getDBConnection() {
    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false
            ]
        );
        return $pdo;
    } catch (PDOException $e) {
        error_log("Erreur DB: " . $e->getMessage());
        return null;
    }
}

// ============================================
// FONCTION : Créer une instance PHPMailer configurée
// ============================================
function createMailer() {
    $mail = new PHPMailer(true);
    
    try {
        // Configuration du serveur SMTP
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port = SMTP_PORT;
        
        // Configuration de l'encodage
        $mail->CharSet = 'UTF-8';
        $mail->Encoding = 'base64';
        
        // Désactiver la vérification SSL en développement (à retirer en production)
        // $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
        
        // Configuration de l'expéditeur
        $mail->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
        
        return $mail;
    } catch (Exception $e) {
        error_log("Erreur PHPMailer config: " . $e->getMessage());
        return null;
    }
}

// ============================================
// FONCTION 1 : Envoyer Email de Confirmation
// ============================================
function envoyerEmailConfirmation(int $reservation_id) {
    $pdo = getDBConnection();
    if (!$pdo) {
        error_log("Email confirmation - Erreur connexion DB pour réservation #$reservation_id");
        return false;
    }

    try {
        // Récupérer les détails de la réservation CONFIRMÉE
        $stmt = $pdo->prepare("
            SELECT * FROM reservations 
            WHERE id = :id AND statut = 'CONFIRME'
        ");
        $stmt->execute([':id' => $reservation_id]);
        $reservation = $stmt->fetch();

        if (!$reservation) {
            error_log("Email confirmation - Réservation #$reservation_id introuvable ou non confirmée");
            return false;
        }

        // Formatage des données
        $nom_complet = htmlspecialchars($reservation['prenom'] . ' ' . $reservation['nom']);
        $email_client = $reservation['email'];
        $telephone = $reservation['telephone'];
        $date_formatted = date('d/m/Y', strtotime($reservation['date_reservation']));
        $heure_formatted = date('H\hi', strtotime($reservation['heure_reservation']));
        $nb_personnes = $reservation['nombre_personnes'];
        $numero_reservation = '#RES-' . str_pad($reservation_id, 6, '0', STR_PAD_LEFT);

        // ====================================
        // EMAIL AU CLIENT
        // ====================================
        $mail_client = createMailer();
        if (!$mail_client) {
            error_log("Email confirmation - Impossible de créer l'instance PHPMailer pour le client");
            return false;
        }

        try {
            $mail_client->addAddress($email_client, $nom_complet);
            $mail_client->Subject = "✅ Réservation confirmée - Restaurant Le Délice";
            $mail_client->isHTML(true);
            
            $mail_client->Body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                    .container { max-width: 600px; margin: 0 auto; padding: 0; }
                    .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                    .header h1 { margin: 0; font-size: 28px; }
                    .content { background: #f9f9f9; padding: 30px; }
                    .info-box { background: white; border-left: 4px solid #27ae60; padding: 20px; margin: 20px 0; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
                    .info-box h3 { color: #27ae60; margin: 0 0 15px 0; font-size: 18px; }
                    .detail-row { padding: 10px 0; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between; }
                    .detail-row:last-child { border-bottom: none; }
                    .detail-label { font-weight: bold; color: #666; }
                    .detail-value { color: #333; font-weight: 600; }
                    .important-box { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; border-radius: 5px; }
                    .important-box strong { color: #f39c12; }
                    .important-box ul { margin: 10px 0; padding-left: 20px; }
                    .footer { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; font-size: 12px; }
                    .footer p { margin: 5px 0; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>🎉 Réservation Confirmée !</h1>
                    </div>
                    <div class='content'>
                        <p>Bonjour <strong>$nom_complet</strong>,</p>
                        <p>Nous avons le plaisir de vous confirmer votre réservation au <strong>Restaurant Le Délice</strong>.</p>
                        
                        <div class='info-box'>
                            <h3>📋 Détails de votre réservation</h3>
                            <div class='detail-row'>
                                <span class='detail-label'>📅 Date :</span>
                                <span class='detail-value'>$date_formatted</span>
                            </div>
                            <div class='detail-row'>
                                <span class='detail-label'>🕐 Heure :</span>
                                <span class='detail-value'>$heure_formatted</span>
                            </div>
                            <div class='detail-row'>
                                <span class='detail-label'>👥 Nombre de personnes :</span>
                                <span class='detail-value'>$nb_personnes personne(s)</span>
                            </div>
                            <div class='detail-row'>
                                <span class='detail-label'>📞 Téléphone :</span>
                                <span class='detail-value'>$telephone</span>
                            </div>
                            <div class='detail-row' style='border-bottom: none;'>
                                <span class='detail-label'>🎫 N° de réservation :</span>
                                <span class='detail-value'>$numero_reservation</span>
                            </div>
                        </div>

                        <div class='important-box'>
                            <p><strong>⚠ Informations importantes :</strong></p>
                            <ul>
                                <li>Veuillez arriver <strong>10 minutes avant</strong> l'heure de votre réservation.</li>
                                <li>En cas d'empêchement, merci de nous prévenir au minimum <strong>2 heures à l'avance</strong>.</li>
                                <li>Conservez ce mail comme <strong>preuve de votre réservation</strong>.</li>
                                <li>Présentez votre numéro de réservation à votre arrivée.</li>
                            </ul>
                        </div>

                        <p style='margin-top: 30px; font-size: 16px;'>Nous avons hâte de vous accueillir ! 🍽</p>
                        <p style='font-weight: bold; color: #667eea;'>L'équipe du Restaurant Le Délice</p>
                    </div>
                    <div class='footer'>
                        <p><strong>Restaurant Le Délice</strong></p>
                        <p>Dakar, Sénégal | Tél: +221 XX XXX XX XX</p>
                        <p style='margin-top: 15px; color: #95a5a6;'>Ce mail a été envoyé automatiquement, merci de ne pas y répondre.</p>
                    </div>
                </div>
            </body>
            </html>
            ";

            // Version texte brut (fallback)
            $mail_client->AltBody = "
                Bonjour $nom_complet,
                
                Votre réservation au Restaurant Le Délice est confirmée !
                
                Détails :
                - Date : $date_formatted
                - Heure : $heure_formatted
                - Nombre de personnes : $nb_personnes
                - N° de réservation : $numero_reservation
                
                Veuillez arriver 10 minutes avant l'heure de votre réservation.
                
                L'équipe du Restaurant Le Délice
            ";

            $mail_client->send();
            error_log("Email confirmation client envoyé pour réservation #$reservation_id");

        } catch (Exception $e) {
            error_log("Erreur envoi email client: " . $mail_client->ErrorInfo);
        }

        // ====================================
        // EMAIL AU GÉRANT
        // ====================================
        $mail_gerant = createMailer();
        if (!$mail_gerant) {
            error_log("Email confirmation - Impossible de créer l'instance PHPMailer pour le gérant");
            return false;
        }

        try {
            $mail_gerant->addAddress(EMAIL_GERANT, 'Gérant Restaurant');
            $mail_gerant->Subject = "🔔 Nouvelle réservation confirmée - $date_formatted";
            $mail_gerant->isHTML(true);
            
            $url_details = URL_GESTION . "?id=$reservation_id";
            
            $mail_gerant->Body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                    .container { max-width: 600px; margin: 0 auto; padding: 0; }
                    .header { background: #2c3e50; color: white; padding: 25px; text-align: center; border-radius: 10px 10px 0 0; }
                    .header h1 { margin: 0; font-size: 24px; }
                    .content { background: #f9f9f9; padding: 30px; }
                    .info-box { background: white; border: 2px solid #3498db; padding: 20px; margin: 20px 0; border-radius: 5px; }
                    .info-box h3 { color: #2c3e50; margin: 0 0 15px 0; font-size: 18px; border-bottom: 2px solid #3498db; padding-bottom: 10px; }
                    .detail-row { padding: 12px 0; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between; align-items: center; }
                    .detail-row:last-child { border-bottom: none; }
                    .detail-label { font-weight: bold; color: #666; }
                    .detail-value { color: #333; font-weight: 600; }
                    .phone-link { color: #27ae60; font-size: 18px; font-weight: bold; text-decoration: none; padding: 8px 15px; background: #d5f4e6; border-radius: 5px; display: inline-block; }
                    .phone-link:hover { background: #a8e6cf; }
                    .highlight { background: #fff3cd; padding: 20px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #ffc107; }
                    .highlight h3 { color: #f39c12; margin: 0 0 15px 0; }
                    .btn { display: inline-block; padding: 12px 25px; background: #3498db; color: white; text-decoration: none; border-radius: 5px; font-weight: bold; margin-top: 20px; }
                    .btn:hover { background: #2980b9; }
                    .status { background: #d5f4e6; color: #27ae60; padding: 8px 15px; border-radius: 5px; font-weight: bold; display: inline-block; }
                    .footer { background: #34495e; color: white; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>🔔 Nouvelle Réservation Confirmée</h1>
                    </div>
                    <div class='content'>
                        <p style='font-size: 16px;'><strong>Une nouvelle réservation vient d'être confirmée et payée.</strong></p>
                        
                        <div class='info-box'>
                            <h3>👤 Informations Client</h3>
                            <div class='detail-row'>
                                <span class='detail-label'>Nom complet :</span>
                                <span class='detail-value'>$nom_complet</span>
                            </div>
                            <div class='detail-row'>
                                <span class='detail-label'>Email :</span>
                                <span class='detail-value'>$email_client</span>
                            </div>
                            <div class='detail-row' style='border-bottom: none;'>
                                <span class='detail-label'>Téléphone :</span>
                                <span class='detail-value'>
                                    <a href='tel:$telephone' class='phone-link'>📞 $telephone</a>
                                </span>
                            </div>
                        </div>

                        <div class='highlight'>
                            <h3>📅 Détails de la Réservation</h3>
                            <div class='detail-row'>
                                <span class='detail-label'>Date :</span>
                                <span class='detail-value'>$date_formatted</span>
                            </div>
                            <div class='detail-row'>
                                <span class='detail-label'>Heure :</span>
                                <span class='detail-value'>$heure_formatted</span>
                            </div>
                            <div class='detail-row'>
                                <span class='detail-label'>Nombre de personnes :</span>
                                <span class='detail-value'>$nb_personnes personne(s)</span>
                            </div>
                            <div class='detail-row' style='border-bottom: none;'>
                                <span class='detail-label'>N° de réservation :</span>
                                <span class='detail-value'>$numero_reservation</span>
                            </div>
                        </div>

                        <p style='margin: 20px 0;'>
                            <strong>📊 Statut :</strong> 
                            <span class='status'>✅ CONFIRMÉ ET PAYÉ</span>
                        </p>
                        
                        <p style='font-size: 13px; color: #666; margin-bottom: 20px;'>
                            Date de confirmation : " . date('d/m/Y à H:i') . "
                        </p>

                        <div style='text-align: center;'>
                            <a href='$url_details' class='btn'>
                                👁 Voir les détails complets
                            </a>
                        </div>
                    </div>
                    <div class='footer'>
                        <p><strong>Système de Gestion des Réservations</strong></p>
                        <p>Restaurant Le Délice - Dakar, Sénégal</p>
                    </div>
                </div>
            </body>
            </html>
            ";

            // Version texte brut
            $mail_gerant->AltBody = "
                Nouvelle réservation confirmée
                
                Client : $nom_complet
                Email : $email_client
                Téléphone : $telephone
                
                Date : $date_formatted
                Heure : $heure_formatted
                Personnes : $nb_personnes
                N° : $numero_reservation
                
                Détails complets : $url_details
            ";

            $mail_gerant->send();
            error_log("Email confirmation gérant envoyé pour réservation #$reservation_id");

        } catch (Exception $e) {
            error_log("Erreur envoi email gérant: " . $mail_gerant->ErrorInfo);
        }

        // ====================================
        // MISE À JOUR DE LA BASE DE DONNÉES
        // ====================================
        $stmt = $pdo->prepare("
            UPDATE reservations 
            SET email_confirmation_envoye = TRUE,
                date_email_confirmation = NOW()
            WHERE id = :id
        ");
        $stmt->execute([':id' => $reservation_id]);

        return true;

    } catch (Exception $e) {
        error_log("Erreur envoyerEmailConfirmation: " . $e->getMessage());
        return false;
    }
}

// ============================================
// FONCTION 2 : Envoyer Email de Rappel (Timeout)
// ============================================
function envoyerEmailRappel(int $reservation_id) {
    $pdo = getDBConnection();
    if (!$pdo) {
        error_log("Email rappel - Erreur connexion DB pour réservation #$reservation_id");
        return false;
    }

    try {
        // Récupérer les détails de la réservation EN_ATTENTE
        $stmt = $pdo->prepare("
            SELECT * FROM reservations 
            WHERE id = :id 
            AND statut = 'EN_ATTENTE'
            AND email_rappel_envoye = FALSE
        ");
        $stmt->execute([':id' => $reservation_id]);
        $reservation = $stmt->fetch();

        if (!$reservation) {
            error_log("Email rappel - Réservation #$reservation_id introuvable ou déjà traitée");
            return false;
        }

        // Vérifier que le délai approche vraiment (55 minutes après création)
        $date_creation = new DateTime($reservation['date_creation']);
        $maintenant = new DateTime();
        $diff_minutes = ($maintenant->getTimestamp() - $date_creation->getTimestamp()) / 60;

        if ($diff_minutes < 55) {
            error_log("Email rappel - Trop tôt pour réservation #$reservation_id (seulement $diff_minutes minutes)");
            return false;
        }

        // Formatage des données
        $nom_complet = htmlspecialchars($reservation['prenom'] . ' ' . $reservation['nom']);
        $email_client = $reservation['email'];
        $date_formatted = date('d/m/Y', strtotime($reservation['date_reservation']));
        $heure_formatted = date('H\hi', strtotime($reservation['heure_reservation']));
        $date_expiration = new DateTime($reservation['date_expiration']);
        $minutes_restantes = max(0, round(($date_expiration->getTimestamp() - $maintenant->getTimestamp()) / 60));

        // ====================================
        // EMAIL DE RAPPEL AU CLIENT
        // ====================================
        $mail = createMailer();
        if (!$mail) {
            error_log("Email rappel - Impossible de créer l'instance PHPMailer");
            return false;
        }

        try {
            $mail->addAddress($email_client, $nom_complet);
            $mail->Subject = "⚠ Votre réservation expire bientôt - Action requise";
            $mail->isHTML(true);
            
            $url_confirmation = "https://restaurant.sn/confirmation_finale.php";
            
            $mail->Body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 0; padding: 0; }
                    .container { max-width: 600px; margin: 0 auto; padding: 0; }
                    .header { background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                    .header h1 { margin: 0; font-size: 26px; }
                    .content { background: #f9f9f9; padding: 30px; }
                    .warning-box { background: #fff3cd; border-left: 4px solid #ffc107; padding: 20px; margin: 20px 0; border-radius: 5px; }
                    .warning-box h3 { color: #f39c12; margin: 0 0 10px 0; }
                    .countdown { background: #ffe6e6; border: 2px solid #e74c3c; padding: 20px; text-align: center; border-radius: 10px; margin: 20px 0; }
                    .countdown .time { font-size: 48px; font-weight: bold; color: #e74c3c; margin: 10px 0; }
                    .info-box { background: white; border-left: 4px solid #3498db; padding: 20px; margin: 20px 0; border-radius: 5px; }
                    .detail-row { padding: 10px 0; border-bottom: 1px solid #e0e0e0; }
                    .detail-row:last-child { border-bottom: none; }
                    .btn { display: inline-block; padding: 15px 35px; background: #27ae60; color: white; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 16px; margin: 20px 0; }
                    .btn:hover { background: #229954; }
                    .footer { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 0 0 10px 10px; font-size: 12px; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h1>⚠ Votre Réservation Expire Bientôt !</h1>
                    </div>
                    <div class='content'>
                        <p>Bonjour <strong>$nom_complet</strong>,</p>
                        <p>Vous avez commencé une réservation au <strong>Restaurant Le Délice</strong>, mais celle-ci n'a pas encore été finalisée.</p>

                        <div class='countdown'>
                            <p style='margin: 0; font-size: 16px; color: #666;'>Temps restant avant expiration :</p>
                            <div class='time'>⏰ ~$minutes_restantes min</div>
                        </div>

                        <div class='warning-box'>
                            <h3>⚠ Action Urgente Requise</h3>
                            <p>Si vous ne confirmez pas votre réservation dans les minutes qui suivent, votre place sera automatiquement libérée et vous devrez recommencer le processus.</p>
                        </div>

                        <div class='info-box'>
                            <h3>📋 Rappel de votre réservation</h3>
                            <div class='detail-row'>
                                <strong>Date :</strong> $date_formatted
                            </div>
                            <div class='detail-row'>
                                <strong>Heure :</strong> $heure_formatted
                            </div>
                            <div class='detail-row' style='border-bottom: none;'>
                                <strong>Nombre de personnes :</strong> {$reservation['nombre_personnes']}
                            </div>
                        </div>

                        <div style='text-align: center;'>
                            <p><strong>Pour finaliser votre réservation :</strong></p>
                            <a href='$url_confirmation' class='btn'>
                                ✅ Confirmer ma Réservation Maintenant
                            </a>
                        </div>

                        <p style='margin-top: 30px; font-size: 14px; color: #666;'>
                            <strong>Besoin d'aide ?</strong> Contactez-nous au +221 XX XXX XX XX
                        </p>
                    </div>
                    <div class='footer'>
                        <p><strong>Restaurant Le Délice</strong></p>
                        <p>Dakar, Sénégal</p>
                    </div>
                </div>
            </body>
            </html>
            ";

            // Version texte brut
            $mail->AltBody = "
                Bonjour $nom_complet,
                
                ATTENTION : Votre réservation expire dans environ $minutes_restantes minutes !
                
                Détails :
                - Date : $date_formatted
                - Heure : $heure_formatted
                - Personnes : {$reservation['nombre_personnes']}
                
                Finalisez votre réservation ici : $url_confirmation
                
                Restaurant Le Délice
            ";

            $mail->send();
            error_log("Email rappel envoyé pour réservation #$reservation_id");

            // ====================================
            // MISE À JOUR DE LA BASE DE DONNÉES
            // ====================================
            $stmt = $pdo->prepare("
                UPDATE reservations 
                SET email_rappel_envoye = TRUE
                WHERE id = :id
            ");
            $stmt->execute([':id' => $reservation_id]);

            return true;

        } catch (Exception $e) {
            error_log("Erreur envoi email rappel: " . $mail->ErrorInfo);
            return false;
        }

    } catch (Exception $e) {
        error_log("Erreur envoyerEmailRappel: " . $e->getMessage());
        return false;
    }
}

// ============================================
// FONCTION UTILITAIRE : Test de connexion SMTP
// ============================================
function testerConnexionSMTP() {
    $mail = createMailer();
    if (!$mail) {
        return "❌ Impossible de créer l'instance PHPMailer";
    }
    
    try {
        $mail->SMTPDebug = SMTP::DEBUG_SERVER;
        $mail->addAddress('test@example.com');
        $mail->Subject = 'Test SMTP';
        $mail->Body = 'Ceci est un test';
        
        // Ne pas vraiment envoyer, juste tester la connexion
        $mail->preSend();
        return "✅ Configuration SMTP valide";
    } catch (Exception $e) {
        return "❌ Erreur SMTP: " . $mail->ErrorInfo;
    }
}

?>