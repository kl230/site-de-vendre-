<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'client') {
    header("Location: login.php");
    exit();
}

if(!isset($_GET['order_id'])) {
    header("Location: dashboard.php");
    exit();
}

$order_id = $_GET['order_id'];

try {
    $stmt = $pdo->prepare("
        SELECT o.*, oi.product_name, oi.quantity, oi.unit_price, oi.total_price 
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order_items = $stmt->fetchAll();
    
    if(empty($order_items)) {
        header("Location: dashboard.php");
        exit();
    }
    
    $order = $order_items[0]; 
    
} catch(PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation de commande - Notre Boutique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card border-success">
                    <div class="card-header bg-success text-white text-center">
                        <i class="bi bi-check-circle-fill" style="font-size: 3rem;"></i>
                        <h2 class="mt-3">Commande confirmée !</h2>
                    </div>
                    <div class="card-body text-center">
                        <p class="lead">Merci pour votre commande !</p>
                        <p>Votre commande <strong>#<?php echo $order_id; ?></strong> a été enregistrée avec succès.</p>
                        
                        <div class="row mt-4">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <strong>Résumé de la commande</strong>
                                    </div>
                                    <div class="card-body">
                                        <p>Numéro de commande: <strong>#<?php echo $order_id; ?></strong></p>
                                        <p>Date: <?php echo date('d/m/Y à H:i', strtotime($order['order_date'])); ?></p>
                                        <p>Total: <strong><?php echo number_format($order['total_amount'], 2); ?> $</strong></p>
                                        <p>Statut: <span class="badge bg-warning"><?php echo $order['status']; ?></span></p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <strong>Articles commandés</strong>
                                    </div>
                                    <div class="card-body">
                                        <?php foreach($order_items as $item): ?>
                                            <div class="d-flex justify-content-between">
                                                <span><?php echo $item['product_name']; ?> x<?php echo $item['quantity']; ?></span>
                                                <span><?php echo number_format($item['total_price'], 2); ?> $</span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <a href="dashboard.php" class="btn btn-primary">
                                <i class="bi bi-shop"></i> Continuer mes achats
                            </a>
                            <a href="my_orders.php" class="btn btn-outline-secondary">
                                <i class="bi bi-list-check"></i> Voir mes commandes
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>