<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'client') {
    header("Location: login.php");
    exit();
}

if(!isset($_GET['id'])) {
    header("Location: my_orders.php");
    exit();
}

$order_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("
        SELECT o.*, u.username, u.email 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        WHERE o.id = ? AND o.user_id = ?
    ");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch();
    
    if(!$order) {
        header("Location: my_orders.php");
        exit();
    }
    
    $stmt = $pdo->prepare("
        SELECT oi.*, p.image_path, p.category 
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();
    
} catch(PDOException $e) {
    die("Erreur : " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails de la commande #<?php echo $order_id; ?> - Notre Boutique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-shop"></i> Notre Boutique
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="my_orders.php">
                    <i class="bi bi-arrow-left"></i> Retour à mes commandes
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>
                <i class="bi bi-receipt"></i> Détails de la commande #<?php echo $order_id; ?>
            </h2>
            <div class="btn-group">
                <button class="btn btn-outline-primary" onclick="window.print()">
                    <i class="bi bi-printer"></i> Imprimer
                </button>
                <a href="invoice.php?id=<?php echo $order_id; ?>" class="btn btn-outline-success">
                    <i class="bi bi-download"></i> Télécharger la facture
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Articles commandés</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach($items as $item): ?>
                        <div class="row align-items-center mb-3 pb-3 border-bottom">
                            <div class="col-2">
                                <?php if(!empty($item['image_path']) && file_exists($item['image_path'])): ?>
                                    <img src="<?php echo $item['image_path']; ?>" 
                                         class="img-fluid rounded" 
                                         alt="<?php echo $item['product_name']; ?>">
                                <?php else: ?>
                                    <div class="bg-light d-flex align-items-center justify-content-center rounded" style="height: 80px;">
                                        <i class="bi bi-image text-muted"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-6">
                                <h6 class="mb-1"><?php echo $item['product_name']; ?></h6>
                                <small class="text-muted">Catégorie: <?php echo $item['category']; ?></small>
                            </div>
                            <div class="col-2 text-center">
                                <span class="text-muted">x<?php echo $item['quantity']; ?></span>
                            </div>
                            <div class="col-2 text-end">
                                <strong><?php echo number_format($item['total_price'], 2); ?> $</strong>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Résumé</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Sous-total:</span>
                            <span><?php echo number_format($order['total_amount'], 2); ?> $</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Livraison:</span>
                            <span class="text-success">Gratuite</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Taxes:</span>
                            <span><?php echo number_format($order['total_amount'] * 0.15, 2); ?> $</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total:</span>
                            <span class="text-primary"><?php echo number_format($order['total_amount'] * 1.15, 2); ?> $</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>