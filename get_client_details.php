<?php
session_start();
require_once 'config.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo "<div class='alert alert-danger'>Accès non autorisé. Veuillez vous connecter en tant qu'administrateur.</div>";
    exit();
}

if(!isset($_GET['client_id']) || empty($_GET['client_id'])) {
    echo "<div class='alert alert-danger'>ID client non spécifié dans l'URL</div>";
    echo "<p>Paramètres reçus: " . htmlspecialchars(print_r($_GET, true)) . "</p>";
    exit();
}

$client_id = intval($_GET['client_id']);

if($client_id <= 0) {
    echo "<div class='alert alert-danger'>ID client invalide: " . $client_id . "</div>";
    exit();
}

try {
    // Récupérer les informations de base du client
    $stmt = $pdo->prepare("SELECT id, username, email, created_at FROM users WHERE id = ? AND role = 'client'");
    $stmt->execute([$client_id]);
    $client = $stmt->fetch();
    
    if(!$client) {
        echo "<div class='alert alert-danger'>Client non trouvé (ID: " . $client_id . ")</div>";
        exit();
    }
    
    echo "<h4><i class='bi bi-person-circle'></i> Informations du client</h4>";
    echo "<div class='row mb-4'>";
    echo "<div class='col-md-6'>";
    echo "<div class='card'>";
    echo "<div class='card-body'>";
    echo "<h5 class='card-title'>Informations personnelles</h5>";
    echo "<p><strong>ID :</strong> " . $client['id'] . "</p>";
    echo "<p><strong>Nom d'utilisateur :</strong> " . htmlspecialchars($client['username']) . "</p>";
    echo "<p><strong>Email :</strong> " . htmlspecialchars($client['email']) . "</p>";
    echo "<p><strong>Date d'inscription :</strong> " . date('d/m/Y à H:i', strtotime($client['created_at'])) . "</p>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    echo "<div class='col-md-6'>";
    echo "<div class='card'>";
    echo "<div class='card-body'>";
    echo "<h5 class='card-title'>Statistiques</h5>";
    
    // Vérifier si la table orders existe
    try {
        $tableExists = $pdo->query("SHOW TABLES LIKE 'orders'")->rowCount() > 0;
        
        if($tableExists) {
            // Nombre total de commandes
            $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
            $stmt->execute([$client_id]);
            $order_count = $stmt->fetch()['order_count'];
            
            // Montant total des commandes
            $stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount), 0) as total_spent FROM orders WHERE user_id = ?");
            $stmt->execute([$client_id]);
            $total_spent = $stmt->fetch()['total_spent'];
            
            // Dernière commande
            $stmt = $pdo->prepare("SELECT order_date FROM orders WHERE user_id = ? ORDER BY order_date DESC LIMIT 1");
            $stmt->execute([$client_id]);
            $last_order = $stmt->fetch();
            
            echo "<p><strong>Nombre total de commandes :</strong> <span class='badge bg-primary'>" . $order_count . "</span></p>";
            echo "<p><strong>Montant total dépensé :</strong> <span class='badge bg-success'>" . $total_spent . " $</span></p>";
            
            if($last_order) {
                echo "<p><strong>Dernière commande :</strong> " . date('d/m/Y', strtotime($last_order['order_date'])) . "</p>";
            } else {
                echo "<p><strong>Dernière commande :</strong> Aucune</p>";
            }
            
        } else {
            echo "<p><strong>Commandes :</strong> Table non configurée</p>";
        }
    } catch(PDOException $e) {
        echo "<p><strong>Commandes :</strong> Erreur de base de données</p>";
    }
    
    echo "</div>";
    echo "</div>";
    echo "</div>";
    echo "</div>";
    
    // Afficher l'historique des commandes si la table existe
    try {
        if($tableExists) {
            $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
            $stmt->execute([$client_id]);
            $order_count = $stmt->fetch()['order_count'];
            
            if($order_count > 0) {
                echo "<h5><i class='bi bi-cart-check'></i> Historique des commandes</h5>";
                
                $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_date DESC");
                $stmt->execute([$client_id]);
                $orders = $stmt->fetchAll();
                
                foreach($orders as $order) {
                    $status_class = '';
                    switch(strtolower($order['status'])) {
                        case 'livré': $status_class = 'bg-success'; break;
                        case 'en cours': 
                        case 'en traitement': $status_class = 'bg-warning'; break;
                        case 'annulé': $status_class = 'bg-danger'; break;
                        default: $status_class = 'bg-secondary';
                    }
                    
                    echo "<div class='card mb-3'>";
                    echo "<div class='card-header'>";
                    echo "<div class='d-flex justify-content-between align-items-center'>";
                    echo "<h6 class='mb-0'>Commande #" . $order['id'] . "</h6>";
                    echo "<span class='badge " . $status_class . "'>" . htmlspecialchars($order['status']) . "</span>";
                    echo "</div>";
                    echo "<small class='text-muted'>" . date('d/m/Y à H:i', strtotime($order['order_date'])) . "</small>";
                    echo "</div>";
                    echo "<div class='card-body'>";
                    
                    // Informations de base de la commande
                    echo "<div class='row mb-3'>";
                    echo "<div class='col-md-3'><strong>Total :</strong> " . $order['total_amount'] . " $</div>";
                    echo "<div class='col-md-9'><strong>Date :</strong> " . date('d/m/Y à H:i', strtotime($order['order_date'])) . "</div>";
                    echo "</div>";
                    
                    // Détails des produits de la commande
                    try {
                        $stmt_items = $pdo->prepare("
                            SELECT oi.*, p.name, p.price, p.image_path 
                            FROM order_items oi 
                            LEFT JOIN products p ON oi.product_id = p.id 
                            WHERE oi.order_id = ?
                        ");
                        $stmt_items->execute([$order['id']]);
                        $order_items = $stmt_items->fetchAll();
                        
                        if(count($order_items) > 0) {
                            echo "<h6>Produits commandés :</h6>";
                            echo "<div class='table-responsive'>";
                            echo "<table class='table table-sm table-bordered'>";
                            echo "<thead class='table-light'><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr></thead>";
                            echo "<tbody>";
                            
                            $total_order = 0;
                            foreach($order_items as $item) {
                                $subtotal = $item['price'] * $item['quantity'];
                                $total_order += $subtotal;
                                echo "<tr>";
                                echo "<td>";
                                if(!empty($item['image_path']) && file_exists($item['image_path'])) {
                                    echo "<img src='" . $item['image_path'] . "' style='width: 30px; height: 30px; object-fit: cover; margin-right: 10px;' class='rounded'>";
                                }
                                echo htmlspecialchars($item['name']);
                                echo "</td>";
                                echo "<td>" . $item['price'] . " $</td>";
                                echo "<td>" . $item['quantity'] . "</td>";
                                echo "<td>" . $subtotal . " $</td>";
                                echo "</tr>";
                            }
                            
                            echo "<tr class='table-active fw-bold'>";
                            echo "<td colspan='3' class='text-end'>Total commande :</td>";
                            echo "<td>" . $total_order . " $</td>";
                            echo "</tr>";
                            
                            echo "</tbody>";
                            echo "</table>";
                            echo "</div>";
                        }
                    } catch(PDOException $e) {
                        echo "<div class='alert alert-warning'><small>Impossible de charger les détails des produits: " . $e->getMessage() . "</small></div>";
                    }
                    
                    echo "</div>";
                    echo "</div>";
                }
            } else {
                echo "<div class='alert alert-info'>";
                echo "<h6><i class='bi bi-info-circle'></i> Aucune commande</h6>";
                echo "<p class='mb-0'>Ce client n'a pas encore passé de commande.</p>";
                echo "</div>";
            }
        } else {
            echo "<div class='alert alert-warning'>";
            echo "<h6><i class='bi bi-exclamation-triangle'></i> Système de commandes non configuré</h6>";
            echo "<p class='mb-0'>La table des commandes n'est pas encore configurée dans la base de données.</p>";
            echo "</div>";
        }
    } catch(PDOException $e) {
        echo "<div class='alert alert-danger'>";
        echo "<h6><i class='bi bi-exclamation-triangle'></i> Erreur de chargement des commandes</h6>";
        echo "<p class='mb-0'>" . $e->getMessage() . "</p>";
        echo "</div>";
    }
    
} catch(PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<h5><i class='bi bi-exclamation-triangle'></i> Erreur base de données</h5>";
    echo "<p>" . $e->getMessage() . "</p>";
    echo "</div>";
}
?>