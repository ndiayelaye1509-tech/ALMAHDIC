<?php
// ============================================
// SCRIPT DE VÉRIFICATION DE DISPONIBILITÉ
// Restaurant Le Délice - Dakar
// ============================================

session_start();
header('Content-Type: text/html; charset=UTF-8');

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'restaurant3_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Créneaux horaires autorisés
$creneaux_autorises = ['10:00:00', '12:00:00', '14:00:00', '16:00:00', '18:00:00', '20:00:00', '22:00:00', '00:00:00'];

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
        afficherErreur("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
        exit;
    }
}

// ============================================
// FONCTION : Afficher une erreur avec style
// ============================================
function afficherErreur($message) {
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Erreur - Réservation</title>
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
            .error-container {
                background: white;
                border-radius: 20px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                max-width: 500px;
                width: 100%;
                padding: 40px 30px;
                text-align: center;
            }
            .error-icon {
                font-size: 60px;
                margin-bottom: 20px;
            }
            .error-title {
                color: #e74c3c;
                font-size: 24px;
                margin-bottom: 15px;
                font-weight: 600;
            }
            .error-message {
                color: #555;
                font-size: 16px;
                line-height: 1.6;
                margin-bottom: 30px;
            }
            .btn-retour {
                display: inline-block;
                padding: 14px 30px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                text-decoration: none;
                border-radius: 10px;
                font-weight: 600;
                transition: transform 0.3s ease;
            }
            .btn-retour:hover {
                transform: translateY(-2px);
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <div class="error-icon">⚠</div>
            <h1 class="error-title">Une erreur s'est produite</h1>
            <p class="error-message"><?php echo htmlspecialchars($message); ?></p>
            <a href="index.html" class="btn-retour">← Retour au formulaire</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ============================================
// FONCTION : Afficher la page de paiement
// ============================================
function afficherPagePaiement($prenom, $nom, $email, $telephone, $date, $heure, $nombre_personnes) {
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Paiement - Réservation</title>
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
            .payment-container {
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
            .success-icon {
                text-align: center;
                font-size: 70px;
                margin-bottom: 20px;
            }
            .payment-title {
                color: #27ae60;
                font-size: 26px;
                text-align: center;
                margin-bottom: 15px;
                font-weight: 600;
            }
            .payment-subtitle {
                color: #666;
                text-align: center;
                font-size: 15px;
                margin-bottom: 30px;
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
            .price-box {
                background: #fff3cd;
                border-left: 4px solid #ffc107;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 25px;
                text-align: center;
            }
            .price-box .amount {
                font-size: 32px;
                color: #f39c12;
                font-weight: 700;
            }
            .price-box .currency {
                font-size: 18px;
                color: #666;
            }
            .info-box {
                background: #e8f4fd;
                border-left: 4px solid #2196F3;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 25px;
                font-size: 14px;
                color: #555;
            }
            .btn-payment {
                display: block;
                width: 100%;
                padding: 18px;
                background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
                color: white;
                text-decoration: none;
                text-align: center;
                border-radius: 10px;
                font-size: 18px;
                font-weight: 600;
                transition: all 0.3s ease;
                box-shadow: 0 4px 15px rgba(39, 174, 96, 0.4);
            }
            .btn-payment:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(39, 174, 96, 0.5);
            }
            .btn-secondary {
                display: block;
                width: 100%;
                padding: 14px;
                background: transparent;
                color: #666;
                text-decoration: none;
                text-align: center;
                border-radius: 10px;
                font-size: 14px;
                font-weight: 600;
                margin-top: 15px;
                border: 2px solid #e0e0e0;
                transition: all 0.3s ease;
            }
            .btn-secondary:hover {
                background: #f8f9fa;
                border-color: #667eea;
                color: #667eea;
            }
            @media (max-width: 600px) {
                .payment-container { padding: 30px 20px; }
                .payment-title { font-size: 22px; }
            }
        </style>
    </head>
    <body>
        <div class="payment-container">
            <div class="success-icon">✅</div>
            <h1 class="payment-title">Place Réservée !</h1>
            <p class="payment-subtitle">Votre réservation est en attente de confirmation</p>

            <div class="reservation-details">
                <h3>📋 Détails de votre réservation</h3>
                <div class="detail-row">
                    <span class="detail-label">Nom complet</span>
                    <span class="detail-value"><?php echo htmlspecialchars($prenom . ' ' . $nom); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Email</span>
                    <span class="detail-value"><?php echo htmlspecialchars($email); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Téléphone</span>
                    <span class="detail-value"><?php echo htmlspecialchars($telephone); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Date</span>
                    <span class="detail-value"><?php echo date('d/m/Y', strtotime($date)); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Heure</span>
                    <span class="detail-value"><?php echo date('H\hi', strtotime($heure)); ?></span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Nombre de personnes</span>
                    <span class="detail-value"><?php echo $nombre_personnes; ?> personne<?php echo $nombre_personnes > 1 ? 's' : ''; ?></span>
                </div>
            </div>

            <div class="price-box">
                <div class="amount">500 <span class="currency">FCFA</span></div>
                <div style="margin-top: 5px; font-size: 14px; color: #666;">Frais de réservation</div>
            </div>

            <div class="info-box">
                <strong>⏰ Important :</strong> Vous avez <strong>60 minutes</strong> pour effectuer le paiement et confirmer votre réservation. Passé ce délai, votre place sera automatiquement libérée.
            </div>

            <a href="https://jsiqqqln.mychariow.shop/prd_gfavwf/checkout" class="btn-payment" target="_blank">
                💳 Payer pour accéder au planning (500F)
            </a>

            <a href="index.html" class="btn-secondary">← Annuler la réservation</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// ============================================
// VALIDATION DES DONNÉES POST
// ============================================
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    afficherErreur("Méthode de requête non autorisée. Veuillez utiliser le formulaire.");
}

// Récupération et nettoyage des données
$prenom = trim($_POST['prenom'] ?? '');
$nom = trim($_POST['nom'] ?? '');
$email = trim($_POST['email'] ?? '');
$telephone = trim($_POST['telephone'] ?? '');
$date_reservation = $_POST['date_reservation'] ?? '';
$heure_reservation = $_POST['heure_reservation'] ?? '';
$nombre_personnes = intval($_POST['nombre_personnes'] ?? 0);

// ============================================
// VALIDATIONS CÔTÉ SERVEUR
// ============================================

// Validation Prénom et Nom
if (empty($prenom) || empty($nom)) {
    afficherErreur("Le prénom et le nom sont obligatoires.");
}

if (strlen($prenom) > 100 || strlen($nom) > 100) {
    afficherErreur("Le prénom et le nom ne doivent pas dépasser 100 caractères.");
}

// Validation Email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    afficherErreur("L'adresse email n'est pas valide.");
}

// Validation Téléphone (exactement 9 chiffres)
if (!preg_match('/^[0-9]{9}$/', $telephone)) {
    afficherErreur("Le numéro de téléphone doit contenir exactement 9 chiffres.");
}

// Validation Date
$date_obj = DateTime::createFromFormat('Y-m-d', $date_reservation);
$today = new DateTime();
$today->setTime(0, 0, 0);
$max_date = (new DateTime())->modify('+20 days');

if (!$date_obj || $date_obj < $today || $date_obj > $max_date) {
    afficherErreur("La date de réservation doit être comprise entre aujourd'hui et dans 20 jours maximum.");
}

// Validation Heure (créneau autorisé)
if (!in_array($heure_reservation, $creneaux_autorises)) {
    afficherErreur("Le créneau horaire sélectionné n'est pas valide.");
}

// Validation Nombre de personnes
if ($nombre_personnes < 1 || $nombre_personnes > 10) {
    afficherErreur("Le nombre de personnes doit être compris entre 1 et 10.");
}

// ============================================
// CONNEXION À LA BASE DE DONNÉES
// ============================================
$pdo = getDBConnection();

try {
    // ============================================
    // VÉRIFICATION 1 : Quota de réservations (20 max/créneau)
    // ============================================
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM reservations
        WHERE date_reservation = :date
        AND heure_reservation = :heure
        AND statut = 'CONFIRME'
    ");
    $stmt->execute([
        ':date' => $date_reservation,
        ':heure' => $heure_reservation
    ]);
    $result = $stmt->fetch();
    
    if ($result['total'] >= 20) {
        afficherErreur("Désolé, ce créneau horaire est complet. Veuillez choisir une autre date ou heure.");
    }

    // ============================================
    // VÉRIFICATION 2 : Réservation EN_ATTENTE existante pour ce téléphone
    // ============================================
    $stmt = $pdo->prepare("
        SELECT id, date_reservation, heure_reservation
        FROM reservations
        WHERE telephone = :telephone
        AND statut = 'EN_ATTENTE'
        AND date_expiration > NOW()
    ");
    $stmt->execute([':telephone' => $telephone]);
    $reservation_attente = $stmt->fetch();
    
    if ($reservation_attente) {
        $date_attente = date('d/m/Y', strtotime($reservation_attente['date_reservation']));
        $heure_attente = date('H\hi', strtotime($reservation_attente['heure_reservation']));
        afficherErreur("Vous avez déjà une réservation en attente de paiement pour le $date_attente à $heure_attente. Veuillez la finaliser ou attendre son expiration avant d'en créer une nouvelle.");
    }

    // ============================================
    // CRÉATION DE LA RÉSERVATION (Statut: EN_ATTENTE)
    // ============================================
    $stmt = $pdo->prepare("
        INSERT INTO reservations (
            prenom, nom, email, telephone,
            date_reservation, heure_reservation, nombre_personnes,
            statut, date_creation, date_expiration
        ) VALUES (
            :prenom, :nom, :email, :telephone,
            :date_reservation, :heure_reservation, :nombre_personnes,
            'EN_ATTENTE', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE)
        )
    ");
    
    $stmt->execute([
        ':prenom' => $prenom,
        ':nom' => $nom,
        ':email' => $email,
        ':telephone' => $telephone,
        ':date_reservation' => $date_reservation,
        ':heure_reservation' => $heure_reservation,
        ':nombre_personnes' => $nombre_personnes
    ]);
    
    $reservation_id = $pdo->lastInsertId();

    // Enregistrer l'ID de réservation en session (utile pour la confirmation)
    $_SESSION['reservation_id'] = $reservation_id;
    $_SESSION['reservation_telephone'] = $telephone;

    // ============================================
    // LOG DE L'ACTION
    // ============================================
    $stmt = $pdo->prepare("
        INSERT INTO logs_reservations (reservation_id, action, details, ip_address)
        VALUES (:id, 'CREATION', :details, :ip)
    ");
    $stmt->execute([
        ':id' => $reservation_id,
        ':details' => "Réservation créée pour $prenom $nom - $date_reservation à $heure_reservation",
        ':ip' => $_SERVER['REMOTE_ADDR'] ?? 'Unknown'
    ]);

    // ============================================
    // AFFICHAGE DE LA PAGE DE PAIEMENT
    // ============================================
    afficherPagePaiement($prenom, $nom, $email, $telephone, $date_reservation, $heure_reservation, $nombre_personnes);

} catch (PDOException $e) {
    // Log de l'erreur (à adapter selon votre système de logs)
    error_log("Erreur SQL: " . $e->getMessage());
    afficherErreur("Une erreur technique s'est produite. Veuillez réessayer dans quelques instants.");
}
?>