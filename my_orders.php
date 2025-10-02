<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'client') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$orders = [];
$error = '';

try {
    $stmt = $pdo->prepare("
        SELECT o.*, 
               COUNT(oi.id) as items_count,
               SUM(oi.quantity) as total_items
        FROM orders o 
        LEFT JOIN order_items oi ON o.id = oi.order_id 
        WHERE o.user_id = ? 
        GROUP BY o.id 
        ORDER BY o.order_date DESC
    ");
    $stmt->execute([$user_id]);
    $orders = $stmt->fetchAll();
} catch(PDOException $e) {
    $error = "Erreur lors de la récupération des commandes : " . $e->getMessage();
}

if(isset($_POST['cancel_order'])) {
    $order_id = intval($_POST['order_id']);
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ? AND status NOT IN ('annulée', 'livrée')");
        $stmt->execute([$order_id, $user_id]);
        $order = $stmt->fetch();
        
        if($order) {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'annulée' WHERE id = ?");
            $stmt->execute([$order_id]);
            
            $stmt = $pdo->prepare("
                SELECT oi.product_id, oi.quantity 
                FROM order_items oi 
                WHERE oi.order_id = ?
            ");
            $stmt->execute([$order_id]);
            $items = $stmt->fetchAll();
            
            foreach($items as $item) {
                $stmt = $pdo->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['product_id']]);
            }
            
            $_SESSION['success'] = "Commande #$order_id annulée avec succès.";
            header("Location: my_orders.php");
            exit();
        } else {
            $error = "Impossible d'annuler cette commande.";
        }
    } catch(PDOException $e) {
        $error = "Erreur lors de l'annulation : " . $e->getMessage();
    }
}

$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
if($filter != 'all') {
    try {
        $stmt = $pdo->prepare("
            SELECT o.*, 
                   COUNT(oi.id) as items_count,
                   SUM(oi.quantity) as total_items
            FROM orders o 
            LEFT JOIN order_items oi ON o.id = oi.order_id 
            WHERE o.user_id = ? AND o.status = ?
            GROUP BY o.id 
            ORDER BY o.order_date DESC
        ");
        $stmt->execute([$user_id, $filter]);
        $orders = $stmt->fetchAll();
    } catch(PDOException $e) {
        $error = "Erreur lors du filtrage : " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Commandes - Notre Boutique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .order-card {
            transition: transform 0.2s, box-shadow 0.2s;
            border-left: 4px solid #0d6efd;
        }
        .order-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .status-badge {
            font-size: 0.8em;
            padding: 0.4em 0.8em;
        }
        .order-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 0.375rem;
        }
        .stats-card {
            background: linear-gradient(45deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }
        .filter-active {
            background-color: #0d6efd !important;
            color: white !important;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-shop"></i> Notre Boutique
            </a>
            <div class="navbar-nav ms-auto">
                <span class="nav-link">Bonjour, <?php echo $_SESSION['username']; ?></span>
                <a class="nav-link" href="dashboard.php">
                    <i class="bi bi-house"></i> Accueil
                </a>
                <a class="nav-link" href="logout.php">
                    <i class="bi bi-box-arrow-right"></i> Déconnexion
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>
                <i class="bi bi-list-check"></i> Mes Commandes
            </h2>
            <div>
                <a href="dashboard.php" class="btn btn-outline-primary">
                    <i class="bi bi-bag"></i> Continuer mes achats
                </a>
            </div>
        </div>

        <!-- Messages d'alerte -->
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistiques -->
        <?php if(!empty($orders)): ?>
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card stats-card">
                    <div class="card-body text-center">
                        <i class="bi bi-inbox" style="font-size: 2rem;"></i>
                        <h4><?php echo count($orders); ?></h4>
                        <p class="mb-0">Commandes totales</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body text-center">
                        <i class="bi bi-clock" style="font-size: 2rem;"></i>
                        <h4><?php echo count(array_filter($orders, function($o) { return $o['status'] == 'en_attente'; })); ?></h4>
                        <p class="mb-0">En attente</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                        <h4><?php echo count(array_filter($orders, function($o) { return $o['status'] == 'livrée'; })); ?></h4>
                        <p class="mb-0">Livrées</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-danger text-white">
                    <div class="card-body text-center">
                        <i class="bi bi-x-circle" style="font-size: 2rem;"></i>
                        <h4><?php echo count(array_filter($orders, function($o) { return $o['status'] == 'annulée'; })); ?></h4>
                        <p class="mb-0">Annulées</p>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Filtres -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="btn-group" role="group">
                    <a href="my_orders.php?filter=all" 
                       class="btn btn-outline-primary <?php echo $filter == 'all' ? 'filter-active' : ''; ?>">
                        Toutes les commandes
                    </a>
                    <a href="my_orders.php?filter=en_attente" 
                       class="btn btn-outline-warning <?php echo $filter == 'en_attente' ? 'filter-active' : ''; ?>">
                        En attente
                    </a>
                    <a href="my_orders.php?filter=expédiée" 
                       class="btn btn-outline-info <?php echo $filter == 'expédiée' ? 'filter-active' : ''; ?>">
                        Expédiées
                    </a>
                    <a href="my_orders.php?filter=livrée" 
                       class="btn btn-outline-success <?php echo $filter == 'livrée' ? 'filter-active' : ''; ?>">
                        Livrées
                    </a>
                    <a href="my_orders.php?filter=annulée" 
                       class="btn btn-outline-danger <?php echo $filter == 'annulée' ? 'filter-active' : ''; ?>">
                        Annulées
                    </a>
                </div>
            </div>
        </div>

        <!-- Liste des commandes -->
        <?php if(empty($orders)): ?>
            <div class="card text-center py-5">
                <div class="card-body">
                    <i class="bi bi-inbox" style="font-size: 4rem; color: #6c757d;"></i>
                    <h4 class="mt-3">Aucune commande trouvée</h4>
                    <p class="text-muted">Vous n'avez pas encore passé de commande.</p>
                    <a href="dashboard.php" class="btn btn-primary">
                        <i class="bi bi-bag"></i> Découvrir nos produits
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach($orders as $order): 
                    $status_class = [
                        'en_attente' => 'bg-warning',
                        'expédiée' => 'bg-info',
                        'livrée' => 'bg-success',
                        'annulée' => 'bg-danger'
                    ][$order['status']] ?? 'bg-secondary';
                ?>
                <div class="col-12 mb-4">
                    <div class="card order-card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0">Commande #<?php echo $order['id']; ?></h5>
                                <small class="text-muted">Passée le <?php echo date('d/m/Y à H:i', strtotime($order['order_date'])); ?></small>
                            </div>
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge <?php echo $status_class; ?> status-badge">
                                    <?php echo ucfirst($order['status']); ?>
                                </span>
                                <span class="fw-bold"><?php echo number_format($order['total_amount'], 2); ?> $</span>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <!-- Informations principales -->
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong><i class="bi bi-box-seam"></i> Articles :</strong>
                                    <?php echo $order['total_items']; ?> article(s) dans <?php echo $order['items_count']; ?> produit(s)
                                </div>
                                <div class="col-md-6">
                                    <strong><i class="bi bi-geo-alt"></i> Livraison :</strong>
                                    <?php echo substr($order['address'], 0, 50); ?>...
                                </div>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <strong><i class="bi bi-credit-card"></i> Paiement :</strong>
                                    <?php echo ucfirst(str_replace('_', ' ', $order['payment_method'])); ?>
                                </div>
                                <div class="col-md-6">
                                    <strong><i class="bi bi-truck"></i> Livraison estimée :</strong>
                                    <?php 
                                    $delivery_date = date('d/m/Y', strtotime($order['order_date'] . ' + 5 days'));
                                    echo $delivery_date;
                                    ?>
                                </div>
                            </div>

                            <div class="mt-3">
                                <button class="btn btn-outline-secondary btn-sm" 
                                        type="button" 
                                        data-bs-toggle="collapse" 
                                        data-bs-target="#orderDetails<?php echo $order['id']; ?>">
                                    <i class="bi bi-chevron-down"></i> Voir les détails
                                </button>
                                
                                <div class="collapse mt-3" id="orderDetails<?php echo $order['id']; ?>">
                                    <?php
                                    try {
                                        $stmt = $pdo->prepare("
                                            SELECT oi.*, p.image_path 
                                            FROM order_items oi 
                                            LEFT JOIN products p ON oi.product_id = p.id 
                                            WHERE oi.order_id = ?
                                        ");
                                        $stmt->execute([$order['id']]);
                                        $items = $stmt->fetchAll();
                                    } catch(PDOException $e) {
                                        $items = [];
                                    }
                                    ?>
                                    
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Produit</th>
                                                    <th>Prix unitaire</th>
                                                    <th>Quantité</th>
                                                    <th>Total</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($items as $item): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <?php if(!empty($item['image_path']) && file_exists($item['image_path'])): ?>
                                                                <img src="<?php echo $item['image_path']; ?>" 
                                                                     class="order-image me-3" 
                                                                     alt="<?php echo $item['product_name']; ?>">
                                                            <?php else: ?>
                                                                <div class="order-image bg-light d-flex align-items-center justify-content-center me-3">
                                                                    <i class="bi bi-image text-muted"></i>
                                                                </div>
                                                            <?php endif; ?>
                                                            <span><?php echo $item['product_name']; ?></span>
                                                        </div>
                                                    </td>
                                                    <td><?php echo number_format($item['unit_price'], 2); ?> $</td>
                                                    <td><?php echo $item['quantity']; ?></td>
                                                    <td class="fw-bold"><?php echo number_format($item['total_price'], 2); ?> $</td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top">
                                <div>
                                    <?php if($order['status'] == 'en_attente'): ?>
                                        <form action="my_orders.php" method="POST" class="d-inline">
                                            <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                            <button type="submit" name="cancel_order" 
                                                    class="btn btn-outline-danger btn-sm"
                                                    onclick="return confirm('Êtes-vous sûr de vouloir annuler cette commande ?')">
                                                <i class="bi bi-x-circle"></i> Annuler la commande
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    
                                    <a href="order_details.php?id=<?php echo $order['id']; ?>" 
                                       class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-eye"></i> Voir les détails
                                    </a>
                                </div>
                                
                                <?php if($order['status'] == 'livrée'): ?>
                                    <button class="btn btn-success btn-sm" disabled>
                                        <i class="bi bi-check-circle"></i> Commande livrée
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const collapseButtons = document.querySelectorAll('[data-bs-toggle="collapse"]');
            collapseButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const icon = this.querySelector('i');
                    if (icon.classList.contains('bi-chevron-down')) {
                        icon.classList.remove('bi-chevron-down');
                        icon.classList.add('bi-chevron-up');
                    } else {
                        icon.classList.remove('bi-chevron-up');
                        icon.classList.add('bi-chevron-down');
                    }
                });
            });

            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>