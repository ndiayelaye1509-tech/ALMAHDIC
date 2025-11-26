<?php
// ============================================
// SCRIPT DE CONFIRMATION FINALE POST-PAIEMENT
// Restaurant Le Délice - Dakar
// ============================================

session_start();
header('Content-Type: text/html; charset=UTF-8');

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'restaurant3_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Configuration Email
define('EMAIL_GERANT', 'lnndiaye001@gmail.com');
define('EMAIL_FROM', 'ndiayelaye1509@gmail.com');
define('EMAIL_FROM_NAME', 'Restaurant Le Délice');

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
        return null;
    }
}

// ============================================
// FONCTION : Envoyer les emails de confirmation
// ============================================
function envoyerEmailConfirmation($reservation_id) {
    $pdo = getDBConnection();
    if (!$pdo) return false;

    try {
        // Récupérer les détails de la réservation
        $stmt = $pdo->prepare("
            SELECT * FROM reservations 
            WHERE id = :id AND statut = 'CONFIRME'
        ");
        $stmt->execute([':id' => $reservation_id]);
        $reservation = $stmt->fetch();

        if (!$reservation) return false;

        // Formatage des données
        $date_formatted = date('d/m/Y', strtotime($reservation['date_reservation']));
        $heure_formatted = date('H\hi', strtotime($reservation['heure_reservation']));
        $nom_complet = $reservation['prenom'] . ' ' . $reservation['nom'];

        // ====================================
        // EMAIL AU CLIENT
        // ====================================
        $subject_client = "✅ Réservation confirmée - Restaurant Le Délice";
        
        $message_client = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: white; border-left: 4px solid #27ae60; padding: 20px; margin: 20px 0; border-radius: 5px; }
                .detail-row { padding: 10px 0; border-bottom: 1px solid #e0e0e0; }
                .detail-label { font-weight: bold; color: #666; }
                .detail-value { color: #333; }
                .footer { text-align: center; margin-top: 30px; color: #999; font-size: 12px; }
                .btn { display: inline-block; background: #27ae60; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🎉 Réservation Confirmée !</h1>
                </div>
                <div class='content'>
                    <p>Bonjour <strong>$nom_complet</strong>,</p>
                    <p>Nous avons le plaisir de vous confirmer votre réservation au Restaurant Le Délice.</p>
                    
                    <div class='info-box'>
                        <h3 style='color: #27ae60; margin-bottom: 15px;'>📋 Détails de votre réservation</h3>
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
                            <span class='detail-value'>{$reservation['nombre_personnes']} personne(s)</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Téléphone :</span>
                            <span class='detail-value'>{$reservation['telephone']}</span>
                        </div>
                        <div class='detail-row' style='border-bottom: none;'>
                            <span class='detail-label'>Numéro de réservation :</span>
                            <span class='detail-value'>#RES-" . str_pad($reservation_id, 6, '0', STR_PAD_LEFT) . "</span>
                        </div>
                    </div>

                    <p><strong>⚠ Important :</strong></p>
                    <ul>
                        <li>Veuillez arriver 10 minutes avant l'heure de votre réservation.</li>
                        <li>En cas d'empêchement, merci de nous prévenir au minimum 2 heures à l'avance.</li>
                        <li>Conservez ce mail comme preuve de votre réservation.</li>
                    </ul>

                    <p style='margin-top: 30px;'>Nous avons hâte de vous accueillir !</p>
                    <p><strong>L'équipe du Restaurant Le Délice</strong></p>
                </div>
                <div class='footer'>
                    <p>Restaurant Le Délice - Dakar, Sénégal</p>
                    <p>Ce mail a été envoyé automatiquement, merci de ne pas y répondre.</p>
                </div>
            </div>
        </body>
        </html>
        ";

        $headers_client = "MIME-Version: 1.0\r\n";
        $headers_client .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers_client .= "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM . ">\r\n";

        mail($reservation['email'], $subject_client, $message_client, $headers_client);

        // ====================================
        // EMAIL AU GÉRANT
        // ====================================
        $subject_gerant = "🔔 Nouvelle réservation confirmée - " . $date_formatted;
        
        $message_gerant = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: #2c3e50; color: white; padding: 20px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: white; border: 2px solid #3498db; padding: 20px; margin: 20px 0; border-radius: 5px; }
                .detail-row { padding: 12px 0; border-bottom: 1px solid #e0e0e0; display: flex; justify-content: space-between; }
                .detail-label { font-weight: bold; color: #666; }
                .detail-value { color: #333; font-weight: 600; }
                .highlight { background: #fff3cd; padding: 15px; border-radius: 5px; margin: 20px 0; border-left: 4px solid #ffc107; }
                .phone-link { color: #27ae60; font-size: 18px; font-weight: bold; text-decoration: none; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>🔔 Nouvelle Réservation</h1>
                </div>
                <div class='content'>
                    <p><strong>Une nouvelle réservation vient d'être confirmée.</strong></p>
                    
                    <div class='info-box'>
                        <h3 style='color: #2c3e50; margin-bottom: 15px;'>👤 Informations Client</h3>
                        <div class='detail-row'>
                            <span class='detail-label'>Nom complet :</span>
                            <span class='detail-value'>$nom_complet</span>
                        </div>
                        <div class='detail-row'>
                            <span class='detail-label'>Email :</span>
                            <span class='detail-value'>{$reservation['email']}</span>
                        </div>
                        <div class='detail-row' style='border-bottom: none;'>
                            <span class='detail-label'>Téléphone :</span>
                            <span class='detail-value'>
                                <a href='tel:{$reservation['telephone']}' class='phone-link'>
                                    📞 {$reservation['telephone']}
                                </a>
                            </span>
                        </div>
                    </div>

                    <div class='highlight'>
                        <h3 style='color: #f39c12; margin-bottom: 10px;'>📅 Détails de la Réservation</h3>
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
                            <span class='detail-value'>{$reservation['nombre_personnes']} personne(s)</span>
                        </div>
                        <div class='detail-row' style='border-bottom: none;'>
                            <span class='detail-label'>N° de réservation :</span>
                            <span class='detail-value'>#RES-" . str_pad($reservation_id, 6, '0', STR_PAD_LEFT) . "</span>
                        </div>
                    </div>

                    <p style='margin-top: 20px;'><strong>📊 Statut :</strong> <span style='color: #27ae60; font-weight: bold;'>CONFIRMÉ ET PAYÉ</span></p>
                    <p style='font-size: 12px; color: #666;'>Date de confirmation : " . date('d/m/Y à H:i') . "</p>
                </div>
            </div>
        </body>
        </html>
        ";

        $headers_gerant = "MIME-Version: 1.0\r\n";
        $headers_gerant .= "Content-type: text/html; charset=UTF-8\r\n";
        $headers_gerant .= "From: " . EMAIL_FROM_NAME . " <" . EMAIL_FROM . ">\r\n";

        mail(EMAIL_GERANT, $subject_gerant, $message_gerant, $headers_gerant);

        // Marquer les emails comme envoyés
        $stmt = $pdo->prepare("
            UPDATE reservations 
            SET email_confirmation_envoye = TRUE 
            WHERE id = :id
        ");
        $stmt->execute([':id' => $reservation_id]);

        return true;

    } catch (Exception $e) {
        error_log("Erreur envoi email: " . $e->getMessage());
        return false;
    }
}

// ============================================
// TRAITEMENT DU FORMULAIRE
// ============================================
$step = $_POST['step'] ?? 'form';
$telephone = '';
$reservation = null;
$error_message = '';
$success_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $telephone = trim($_POST['telephone'] ?? '');

    // Validation du numéro de téléphone
    if (!preg_match('/^[0-9]{9}$/', $telephone)) {
        $error_message = "Le numéro de téléphone doit contenir exactement 9 chiffres.";
        $step = 'form';
    } else {
        $pdo = getDBConnection();

        if (!$pdo) {
            $error_message = "Erreur de connexion à la base de données. Veuillez réessayer.";
            $step = 'form';
        } else {
            // ÉTAPE 1 : Rechercher la réservation EN_ATTENTE
            if ($step === 'search') {
                try {
                    $stmt = $pdo->prepare("
                        SELECT * FROM reservations
                        WHERE telephone = :telephone
                        AND statut = 'EN_ATTENTE'
                        AND date_expiration > NOW()
                        ORDER BY date_creation DESC
                        LIMIT 1
                    ");
                    $stmt->execute([':telephone' => $telephone]);
                    $reservation = $stmt->fetch();

                    if (!$reservation) {
                        $error_message = "Aucune réservation en attente trouvée pour ce numéro ou le délai de 1 heure a expiré. Veuillez effectuer une nouvelle réservation.";
                        $step = 'form';
                    } else {
                        $step = 'confirm';
                    }
                } catch (PDOException $e) {
                    error_log("Erreur SQL: " . $e->getMessage());
                    $error_message = "Une erreur technique s'est produite. Veuillez réessayer.";
                    $step = 'form';
                }
            }

            // ÉTAPE 2 : Confirmation définitive
            if ($step === 'finalize' && isset($_POST['reservation_id'])) {
                $reservation_id = intval($_POST['reservation_id']);

                try {
                    // Vérifier que la réservation existe toujours et est EN_ATTENTE
                    $stmt = $pdo->prepare("
                        SELECT * FROM reservations
                        WHERE id = :id
                        AND telephone = :telephone
                        AND statut = 'EN_ATTENTE'
                        AND date_expiration > NOW()
                    ");
                    $stmt->execute([
                        ':id' => $reservation_id,
                        ':telephone' => $telephone
                    ]);
                    $reservation = $stmt->fetch();

                    if (!$reservation) {
                        $error_message = "Cette réservation n'est plus disponible ou a expiré.";
                        $step = 'form';
                    } else {
                        // Mettre à jour le statut à CONFIRME
                        $stmt = $pdo->prepare("
                            UPDATE reservations
                            SET statut = 'CONFIRME',
                                date_confirmation = NOW()
                            WHERE id = :id
                        ");
                        $stmt->execute([':id' => $reservation_id]);

                        // Logger l'action
                        $stmt = $pdo->prepare("
                            INSERT INTO logs_reservations (reservation_id, action, details, ip_address)
                            VALUES (:id, 'CONFIRMATION', :details, :ip)
                        ");
                        $stmt->execute([
                            ':id' => $reservation_id,
                            ':details' => "Réservation confirmée après paiement",
                            ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown'
                        ]);

                        // Envoyer les emails
                        envoyerEmailConfirmation($reservation_id);

                        $success_message = "Votre réservation a été confirmée avec succès ! Vous recevrez un email de confirmation dans quelques instants.";
                        $step = 'success';
                    }
                } catch (PDOException $e) {
                    error_log("Erreur SQL: " . $e->getMessage());
                    $error_message = "Une erreur technique s'est produite lors de la confirmation. Veuillez réessayer.";
                    $step = 'form';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de Réservation - Restaurant Le Délice</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 550px;
            width: 100%;
            padding: 40px 30px;
            animation: fadeIn 0.6s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .header h1 {
            color: #333;
            font-size: 26px;
            margin-bottom: 8px;
        }
        .header p {
            color: #666;
            font-size: 14px;
        }
        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 14px;
        }
        .alert-error {
            background: #ffe6e6;
            border-left: 4px solid #e74c3c;
            color: #c0392b;
        }
        .alert-success {
            background: #d4edda;
            border-left: 4px solid #28a745;
            color: #155724;
        }
        .form-group {
            margin-bottom: 25px;
        }
        .form-group label {
            display: block;
            color: #333;
            font-weight: 600;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .form-group input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 15px;
            transition: all 0.3s ease;
        }
        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
        }
        .reservation-details {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 25px;
        }
        .reservation-details h3 {
            color: #333;
            font-size: 18px;
            margin-bottom: 15px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            color: #666;
            font-weight: 500;
        }
        .detail-value {
            color: #333;
            font-weight: 600;
        }
        .btn {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.5);
        }
        .btn-success {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(39, 174, 96, 0.4);
        }
        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(39, 174, 96, 0.5);
        }
        .btn-secondary {
            background: transparent;
            color: #666;
            border: 2px solid #e0e0e0;
            margin-top: 15px;
        }
        .btn-secondary:hover {
            background: #f8f9fa;
            border-color: #667eea;
            color: #667eea;
        }
        .success-icon {
            text-align: center;
            font-size: 70px;
            margin-bottom: 20px;
        }
        @media (max-width: 600px) {
            .container { padding: 30px 20px; }
            .header h1 { font-size: 22px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if ($step === 'form'): ?>
            <!-- FORMULAIRE DE RECHERCHE -->
            <div class="header">
                <h1>🔍 Confirmer ma Réservation</h1>
                <p>Entrez votre numéro de téléphone pour retrouver votre réservation</p>
            </div>

            <?php if ($error_message): ?>
                <div class="alert alert-error">
                    <strong>⚠ Erreur :</strong> <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="step" value="search">
                
                <div class="form-group">
                    <label for="telephone">Numéro de Téléphone</label>
                    <input 
                        type="tel" 
                        id="telephone" 
                        name="telephone" 
                        placeholder="771234567" 
                        maxlength="9" 
                        pattern="[0-9]{9}" 
                        required
                        value="<?php echo htmlspecialchars($telephone); ?>"
                    >
                    <p style="font-size: 12px; color: #666; margin-top: 5px;">Format : 9 chiffres</p>
                </div>

                <button type="submit" class="btn btn-primary">
                    🔍 Rechercher ma Réservation
                </button>

                <a href="index.html" class="btn btn-secondary" style="display: block; text-align: center; text-decoration: none;">
                    ← Retour à l'accueil
                </a>
            </form>

        <?php elseif ($step === 'confirm' && $reservation): ?>
            <!-- AFFICHAGE DES DÉTAILS + BOUTON CONFIRMATION -->
            <div class="header">
                <h1>✅ Réservation Trouvée !</h1>
                <p>Vérifiez les informations avant de confirmer</p>
            </div>

            <div class="reservation-details">
                <h3>📋 Vos informations</h3>
                <div class="detail-row">
                    <span class="detail-label">Nom complet</span>
                    <span class="detail-value"><?php echo htmlspecialchars($reservation['prenom'] . ' ' . $reservation['nom']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Email</span>
                    <span class="detail-value"><?php echo htmlspecialchars($reservation['email']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Téléphone</span>
                    <span class="detail-value"><?php echo htmlspecialchars($reservation['telephone']); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Date</span>
                    <span class="detail-value"><?php echo date('d/m/Y', strtotime($reservation['date_reservation'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Heure</span>
                    <span class="detail-value"><?php echo date('H\hi', strtotime($reservation['heure_reservation'])); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Nombre de personnes</span>
                    <span class="detail-value"><?php echo $reservation['nombre_personnes']; ?> personne<?php echo $reservation['nombre_personnes'] > 1 ? 's' : ''; ?></span>
                </div>
            </div>

            <form method="POST" action="">
                <input type="hidden" name="step" value="finalize">
                <input type="hidden" name="telephone" value="<?php echo htmlspecialchars($reservation['telephone']); ?>">
                <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                
                <button type="submit" class="btn btn-success">
                    ✅ Confirmer Définitivement ma Réservation
                </button>
            </form>

            <a href="index.html" class="btn btn-secondary" style="display: block; text-align: center; text-decoration: none;">
                ← Annuler
            </a>

        <?php elseif ($step === 'success'): ?>
            <!-- MESSAGE DE SUCCÈS -->
            <div class="success-icon">🎉</div>
            <div class="header">
                <h1>Réservation Confirmée !</h1>
                <p>Votre table vous attend</p>
            </div>

            <div class="alert alert-success">
                <strong>✅ Succès :</strong> <?php echo htmlspecialchars($success_message); ?>
            </div>

            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <p style="color: #666; font-size: 14px; line-height: 1.6;">
                    <strong>📧 Emails envoyés :</strong><br>
                    • Confirmation à votre adresse email<br>
                    • Notification au restaurant
                </p>
            </div>

            <a href="index.html" class="btn btn-primary" style="display: block; text-align: center; text-decoration: none;">
                🏠 Retour à l'accueil
            </a>
        <?php endif; ?>
    </div>
</body>
</html>