<?php
// ============================================
// API - RÉCUPÉRATION DES DISPONIBILITÉS
// Restaurant Le Délice - Dakar
// ============================================

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_NAME', 'restaurant3_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Créneaux horaires
$creneaux = [
    '10:00:00' => '10h00',
    '12:00:00' => '12h00',
    '14:00:00' => '14h00',
    '16:00:00' => '16h00',
    '18:00:00' => '18h00',
    '20:00:00' => '20h00',
    '22:00:00' => '22h00',
    '00:00:00' => '00h00'
];

try {
    // Connexion à la base de données
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    // Récupérer les paramètres
    $date = $_GET['date'] ?? date('Y-m-d');
    
    // Valider la date
    $date_obj = DateTime::createFromFormat('Y-m-d', $date);
    if (!$date_obj) {
        throw new Exception("Date invalide");
    }

    $response = [
        'success' => true,
        'date' => $date,
        'date_formatted' => $date_obj->format('d/m/Y'),
        'creneaux' => []
    ];

    // Pour chaque créneau horaire
    foreach ($creneaux as $heure_sql => $heure_display) {
        // Compter les réservations confirmées pour ce créneau
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as total
            FROM reservations
            WHERE date_reservation = :date
            AND heure_reservation = :heure
            AND statut = 'CONFIRME'
        ");
        $stmt->execute([
            ':date' => $date,
            ':heure' => $heure_sql
        ]);
        $result = $stmt->fetch();
        
        $reserves = intval($result['total']);
        $capacite = 20;
        $disponibles = $capacite - $reserves;
        
        // Vérifier si le créneau est dans le passé (pour aujourd'hui uniquement)
        $est_passe = false;
        if ($date === date('Y-m-d')) {
            $heure_creneau = DateTime::createFromFormat('H:i:s', $heure_sql);
            $maintenant = new DateTime();
            
            // Si c'est minuit (00:00), on considère que c'est pour le lendemain
            if ($heure_sql === '00:00:00') {
                $est_passe = false;
            } else {
                $est_passe = $heure_creneau < $maintenant;
            }
        }
        
        // Déterminer le statut
        $statut = 'disponible';
        $message = "$disponibles place(s) restante(s)";
        
        if ($est_passe) {
            $statut = 'passe';
            $message = 'Créneau passé';
        } elseif ($disponibles <= 0) {
            $statut = 'complet';
            $message = 'Complet ❌';
        } elseif ($disponibles <= 3) {
            $statut = 'limite';
            $message = "Dernières places ! ($disponibles)";
        }
        
        $response['creneaux'][] = [
            'heure' => $heure_sql,
            'heure_display' => $heure_display,
            'capacite' => $capacite,
            'reserves' => $reserves,
            'disponibles' => $disponibles,
            'statut' => $statut,
            'message' => $message,
            'est_passe' => $est_passe,
            'est_complet' => ($disponibles <= 0),
            'est_selectionnable' => (!$est_passe && $disponibles > 0)
        ];
    }

    // Statistiques globales pour la journée
    $total_disponibles = array_sum(array_column($response['creneaux'], 'disponibles'));
    $total_reserves = array_sum(array_column($response['creneaux'], 'reserves'));
    $total_capacite = count($creneaux) * 20;
    
    $response['statistiques'] = [
        'total_places' => $total_capacite,
        'total_reserves' => $total_reserves,
        'total_disponibles' => $total_disponibles,
        'pourcentage_occupation' => round(($total_reserves / $total_capacite) * 100, 1)
    ];

    echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Erreur de connexion à la base de données'
    ]);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>