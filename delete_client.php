<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée. Seules les requêtes POST sont acceptées.'
    ]);
    exit();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Accès non autorisé. Vous devez être administrateur pour effectuer cette action.'
    ]);
    exit();
}

if (!isset($_POST['client_id']) || empty($_POST['client_id'])) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'ID client manquant.'
    ]);
    exit();
}

$client_id = intval($_POST['client_id']);

if ($client_id <= 0) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'ID client invalide.'
    ]);
    exit();
}

$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare("SELECT id, username, role FROM users WHERE id = ?");
    $stmt->execute([$client_id]);
    $client = $stmt->fetch();

    if (!$client) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Client non trouvé.'
        ]);
        exit();
    }

    if ($client['role'] !== 'client') {
        $pdo->rollBack();
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Impossible de supprimer un administrateur.'
        ]);
        exit();
    }

    $has_orders = false;
    $orders_count = 0;
    
    try {
        $tableExists = $pdo->query("SHOW TABLES LIKE 'orders'")->rowCount() > 0;
        
        if ($tableExists) {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE user_id = ?");
            $stmt->execute([$client_id]);
            $orders_count = $stmt->fetch()['count'];
            $has_orders = ($orders_count > 0);
        }
    } catch (PDOException $e) {
        $has_orders = false;
    }

    if ($has_orders) {
        $pdo->rollBack();
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => "Impossible de supprimer le client. Il a $orders_count commande(s) associée(s). Supprimez d'abord ses commandes ou désactivez le compte à la place."
        ]);
        exit();
    }

    try {
        
    } catch (PDOException $e) {
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'client'");
    $stmt->execute([$client_id]);
    
    $rows_affected = $stmt->rowCount();

    if ($rows_affected === 0) {
        $pdo->rollBack();
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => 'Aucun client trouvé avec cet ID ou suppression non autorisée.'
        ]);
        exit();
    }

    $pdo->commit();

    error_log("Client supprimé - ID: $client_id, Nom: " . $client['username'] . " par l'admin: " . $_SESSION['username']);

    echo json_encode([
        'success' => true,
        'message' => 'Client supprimé avec succès.',
        'client_id' => $client_id,
        'client_name' => $client['username']
    ]);

} catch (PDOException $e) {
    $pdo->rollBack();
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur de base de données: ' . $e->getMessage()
    ]);
    exit();
}
?>