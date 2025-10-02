<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$clients = [];
if($_SESSION['role'] == 'admin') {
    try {
        $stmt = $pdo->prepare("SELECT id, username, email, created_at FROM users WHERE role = 'client' ORDER BY created_at DESC");
        $stmt->execute();
        $clients = $stmt->fetchAll();
    } catch(PDOException $e) {
        $clients_error = "Erreur lors de la récupération des clients : " . $e->getMessage();
    }
}

$stats = [];
if($_SESSION['role'] == 'admin') {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_products FROM products");
        $stmt->execute();
        $stats['total_products'] = $stmt->fetch()['total_products'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as products_in_stock FROM products WHERE quantity > 0");
        $stmt->execute();
        $stats['products_in_stock'] = $stmt->fetch()['products_in_stock'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_clients FROM users WHERE role = 'client'");
        $stmt->execute();
        $stats['total_clients'] = $stmt->fetch()['total_clients'];
        
        $stmt = $pdo->prepare("SELECT COUNT(*) as total_orders FROM orders");
        $stmt->execute();
        $stats['total_orders'] = $stmt->fetch()['total_orders'];
        
    } catch(PDOException $e) {
        $stats_error = "Erreur lors de la récupération des statistiques : " . $e->getMessage();
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE quantity > 0");
    $stmt->execute();
    $products = $stmt->fetchAll();
} catch(PDOException $e) {
    $products_error = "Une erreur s'est produite lors de la récupération des produits : " . $e->getMessage();
}

$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .product-image {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        .no-image {
            height: 200px;
            background-color: #f8f9faab;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #6c757d;
        }
        .card {
            transition: transform 0.2s;
            cursor: pointer;
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .badge-cart {
            position: relative;
            top: -10px;
            left: -5px;
        }
        .quick-add-btn {
            margin-top: 10px;
        }
        .nav-tabs .nav-link {
            color: #495057;
            font-weight: 500;
        }
        .nav-tabs .nav-link.active {
            font-weight: 600;
        }
        .stats-card {
            border-left: 4px solid #9c9fa4ff;
            background-color: #e5d1c3;
        }
        .stats-card .card-body .bi {
            color: #6c757d;
        }
        .client-table th {
            background-color: #f8f9fa7f;
        }
        .order-status-delivered { background-color: #d4edda; color: #155724; }
        .order-status-pending { background-color: #fff3cd; color: #856404; }
        .order-status-cancelled { background-color: #f8d7da; color: #721c24; }
        .modal-xl-custom { max-width: 95%; }
        .btn-loading {
            position: relative;
            pointer-events: none;
        }
        .btn-loading::after {
            content: '';
            position: absolute;
            width: 16px;
            height: 16px;
            top: 50%;
            left: 50%;
            margin-left: -8px;
            margin-top: -8px;
            border: 2px solid transparent;
            border-top-color: currentColor;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <img class="image" src="12.jpg" style="height: 40px; margin-right: 10px;"><a class="navbar-brand" href="dashboard.php">Notre Boutique en Ligne</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="nav-link">Bonjour, <?php echo $_SESSION['username']; ?></span>
                    </li>
                    
                    <?php if($_SESSION['role'] == 'client'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">
                            <i class="bi bi-cart"></i> Panier
                            <?php if(!empty($_SESSION['cart'])): ?>
                                <span class="badge bg-danger badge-cart"><?php echo count($_SESSION['cart']); ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php if($_SESSION['role'] == 'admin'): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Gestion des produits</a>
                    </li>
                    <?php endif; ?>
                    
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">Déconnexion</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php if($_SESSION['role'] == 'admin'): ?>
        <ul class="nav nav-tabs mb-4" id="dashboardTabs">
            <li class="nav-item">
                <a class="nav-link <?php echo $active_tab == 'dashboard' ? 'active' : ''; ?>" 
                   href="dashboard.php?tab=dashboard">
                    <i class="bi bi-speedometer2"></i> Tableau de bord
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $active_tab == 'clients' ? 'active' : ''; ?>" 
                   href="dashboard.php?tab=clients">
                    <i class="bi bi-people"></i> Gestion des clients
                </a>
            </li>
        </ul>
        <?php endif; ?>

        <?php if($active_tab == 'dashboard'): ?>
        
        <?php if($_SESSION['role'] == 'admin'): ?>
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card stats-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title"><?php echo $stats['total_products'] ?? 0; ?></h5>
                                <p class="card-text">Produits total</p>
                            </div>
                            <div class="align-self-center">
                                <i class="bi bi-box-seam" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card success">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title"><?php echo $stats['products_in_stock'] ?? 0; ?></h5>
                                <p class="card-text">En stock</p>
                            </div>
                            <div class="align-self-center">
                                <i class="bi bi-check-circle" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card warning">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title"><?php echo $stats['total_clients'] ?? 0; ?></h5>
                                <p class="card-text">Clients</p>
                            </div>
                            <div class="align-self-center">
                                <i class="bi bi-people" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card stats-card info">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="card-title"><?php echo $stats['total_orders'] ?? 0; ?></h5>
                                <p class="card-text">Commandes</p>
                            </div>
                            <div class="align-self-center">
                                <i class="bi bi-cart-check" style="font-size: 2rem;"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <h2 class="mb-4">Produits disponibles</h2>
        
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($products_error)): ?>
            <div class="alert alert-danger"><?php echo $products_error; ?></div>
        <?php endif; ?>
        
        <div class="row">
            <?php if($products && count($products) > 0): ?>
                <?php foreach($products as $product): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <a href="product_details.php?id=<?php echo $product['id']; ?>" style="text-decoration: none; color: inherit;">
                            <?php if(!empty($product['image_path']) && file_exists($product['image_path'])): ?>
                                <img src="<?php echo $product['image_path']; ?>" class="product-image" alt="<?php echo $product['name']; ?>">
                            <?php else: ?>
                                <div class="no-image">
                                    <i class="bi bi-image" style="font-size: 3rem;"></i>
                                </div>
                            <?php endif; ?>
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title"><?php echo $product['name']; ?></h5>
                                <p class="card-text text-primary fw-bold">Prix : <?php echo $product['price']; ?> $</p>
                                <p class="card-text">
                                    <small class="text-<?php echo $product['quantity'] > 5 ? 'success' : ($product['quantity'] > 0 ? 'warning' : 'danger'); ?>">
                                        Quantité disponible : <?php echo $product['quantity']; ?>
                                    </small>
                                </p>
                                <p class="card-text">
                                    <span class="badge bg-secondary"><?php echo $product['category']; ?></span>
                                    <span class="badge bg-info"><?php echo $product['brand']; ?></span>
                                </p>
                                
                                <?php if(!empty($product['description'])): ?>
                                    <p class="card-text text-muted small">
                                        <?php echo strlen($product['description']) > 100 ? substr($product['description'], 0, 100) . '...' : $product['description']; ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        </a>
                        
                        <?php if($_SESSION['role'] == 'client'): ?>
                        <div class="card-footer bg-transparent">
                            <div class="d-grid gap-2">
                                <a href="product_details.php?id=<?php echo $product['id']; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-eye"></i> Voir les détails
                                </a>
                                
                                <?php if($product['quantity'] > 0): ?>
                                <form action="cart.php" method="POST" class="d-grid">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" name="add_to_cart" class="btn btn-success btn-sm quick-add-btn">
                                        <i class="bi bi-cart-plus"></i> Ajouter au panier
                                    </button>
                                </form>
                                <?php else: ?>
                                <button class="btn btn-danger btn-sm" disabled>
                                    <i class="bi bi-x-circle"></i> Rupture de stock
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-info text-center">
                        <i class="bi bi-info-circle" style="font-size: 2rem;"></i>
                        <h4>Aucun produit disponible pour le moment</h4>
                        <p class="mb-0">Revenez plus tard pour découvrir nos nouveaux produits.</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php elseif($active_tab == 'clients' && $_SESSION['role'] == 'admin'): ?>
        <h2 class="mb-4">Gestion des clients</h2>
        
        <?php if(isset($_SESSION['delete_success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?php echo $_SESSION['delete_success']; unset($_SESSION['delete_success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['delete_error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?php echo $_SESSION['delete_error']; unset($_SESSION['delete_error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if(isset($clients_error)): ?>
            <div class="alert alert-danger"><?php echo $clients_error; ?></div>
        <?php endif; ?>
        
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="bi bi-people"></i> Liste des clients (<?php echo count($clients); ?>)
                </h5>
            </div>
            <div class="card-body">
                <?php if($clients && count($clients) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover client-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nom d'utilisateur</th>
                                <th>Email</th>
                                <th>Date d'inscription</th>
                                <th>Nombre de commandes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            foreach($clients as $client): 
                                try {
                                    $stmt = $pdo->prepare("SELECT COUNT(*) as order_count FROM orders WHERE user_id = ?");
                                    $stmt->execute([$client['id']]);
                                    $order_count = $stmt->fetch()['order_count'];
                                } catch(PDOException $e) {
                                    $order_count = 0;
                                }
                            ?>
                            <tr>
                                <td><?php echo $client['id']; ?></td>
                                <td><?php echo htmlspecialchars($client['username']); ?></td>
                                <td><?php echo htmlspecialchars($client['email']); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($client['created_at'])); ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $order_count > 0 ? 'success' : 'secondary'; ?>">
                                        <?php echo $order_count; ?> commande(s)
                                    </span>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary" 
                                            onclick="viewClientDetails(<?php echo $client['id']; ?>)">
                                        <i class="bi bi-eye"></i> Détails complets
                                    </button>
                                    <button class="btn btn-sm btn-outline-danger delete-client-btn" 
                                            data-client-id="<?php echo $client['id']; ?>"
                                            data-client-name="<?php echo htmlspecialchars($client['username']); ?>">
                                        <i class="bi bi-trash"></i> Supprimer
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="alert alert-info text-center">
                    <i class="bi bi-info-circle" style="font-size: 2rem;"></i>
                    <h4>Aucun client inscrit</h4>
                    <p class="mb-0">Aucun client ne s'est encore inscrit sur la plateforme.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="clientDetailsModal" tabindex="-1">
        <div class="modal-dialog modal-xl-custom">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Détails complets du client</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="clientDetailsContent" style="max-height: 70vh; overflow-y: auto;">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewClientDetails(clientId) {
            console.log('Chargement des détails pour client ID:', clientId);
            
            if (!clientId || clientId <= 0) {
                alert('ID client invalide');
                return;
            }
            
            document.getElementById('clientDetailsContent').innerHTML = `
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                    <p>Chargement des détails du client ID: ${clientId}...</p>
                </div>
            `;
            
            const modal = new bootstrap.Modal(document.getElementById('clientDetailsModal'));
            modal.show();
            
            const url = 'get_client_details.php?client_id=' + encodeURIComponent(clientId);
            console.log('URL appelée:', url);
            
            fetch(url)
                .then(response => {
                    console.log('Statut réponse:', response.status, response.statusText);
                    if (!response.ok) {
                        throw new Error('Erreur HTTP ' + response.status + ': ' + response.statusText);
                    }
                    return response.text();
                })
                .then(data => {
                    console.log('Données reçues avec succès, longueur:', data.length);
                    document.getElementById('clientDetailsContent').innerHTML = data;
                })
                .catch(error => {
                    console.error('Erreur AJAX:', error);
                    document.getElementById('clientDetailsContent').innerHTML = `
                        <div class="alert alert-danger">
                            <h5><i class="bi bi-exclamation-triangle"></i> Erreur de chargement</h5>
                            <p><strong>Détails :</strong> ${error.message}</p>
                            <p><strong>Client ID :</strong> ${clientId}</p>
                            <p><strong>URL :</strong> ${url}</p>
                            <div class="mt-3">
                                <button class="btn btn-sm btn-outline-primary" onclick="viewClientDetails(${clientId})">
                                    <i class="bi bi-arrow-clockwise"></i> Réessayer
                                </button>
                            </div>
                        </div>
                    `;
                });
        }
        
        function deleteClient(clientId, clientName, buttonElement) {
            if(!confirm(`Êtes-vous sûr de vouloir supprimer le client "${clientName}" ?\n\nCette action est irréversible et supprimera définitivement le client du système.`)) {
                return;
            }
            
            buttonElement.classList.add('btn-loading');
            buttonElement.disabled = true;
            const originalText = buttonElement.innerHTML;
            buttonElement.innerHTML = '<i class="bi bi-trash"></i> Suppression...';
            
            fetch('delete_client.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'client_id=' + clientId
            })
            .then(response => {
                const contentType = response.headers.get('content-type');
                if (!contentType || !contentType.includes('application/json')) {
                    throw new Error('Réponse non-JSON reçue du serveur');
                }
                return response.json();
            })
            .then(data => {
                if(data.success) {
                    showMessage('success', `Client "${clientName}" supprimé avec succès.`);
                    setTimeout(() => {
                        window.location.reload();
                    }, 1500);
                } else {
                    showMessage('error', data.message);
                    buttonElement.classList.remove('btn-loading');
                    buttonElement.disabled = false;
                    buttonElement.innerHTML = originalText;
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                showMessage('error', 'Erreur lors de la suppression: ' + error.message);
                buttonElement.classList.remove('btn-loading');
                buttonElement.disabled = false;
                buttonElement.innerHTML = originalText;
            });
        }
        
        function showMessage(type, message) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                ${message}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            `;
            
            const container = document.querySelector('.container');
            container.insertBefore(alertDiv, container.firstChild);
            
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.remove();
                }
            }, 5000);
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
            
            const cards = document.querySelectorAll('.card');
            cards.forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });
            
            const currentUrl = new URL(window.location.href);
            const activeTab = currentUrl.searchParams.get('tab') || 'dashboard';
            
            document.querySelectorAll('.nav-tabs .nav-link').forEach(tab => {
                tab.classList.remove('active');
                if(tab.getAttribute('href').includes('tab=' + activeTab)) {
                    tab.classList.add('active');
                }
            });
            
            document.querySelectorAll('.delete-client-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const clientId = this.getAttribute('data-client-id');
                    const clientName = this.getAttribute('data-client-name');
                    deleteClient(clientId, clientName, this);
                });
            });
        });
    </script>
</body>
</html>