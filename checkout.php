<?php
session_start();
require_once 'config.php';

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'client') {
    header("Location: login.php");
    exit();
}

if(empty($_SESSION['cart'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';
$address = '';
$payment_method = '';

try {
    foreach($_SESSION['cart'] as $product_id => $item) {
        $stmt = $pdo->prepare("SELECT quantity, name FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();
        
        if(!$product) {
            $error = "Le produit '{$item['name']}' n'existe plus.";
            break;
        }
        
        if($product['quantity'] < $item['quantity']) {
            $error = "Stock insuffisant pour '{$item['name']}'. Quantité disponible : {$product['quantity']}";
            break;
        }
    }
} catch(PDOException $e) {
    $error = "Erreur lors de la vérification du stock : " . $e->getMessage();
}

if(isset($_POST['place_order']) && empty($error)) {
    $address = trim($_POST['address']);
    $payment_method = $_POST['payment_method'];
    
    if(empty($address)) {
        $error = "Veuillez saisir une adresse de livraison.";
    } elseif(empty($payment_method)) {
        $error = "Veuillez sélectionner un mode de paiement.";
    } else {
        try {
            $pdo->beginTransaction();
            
            $total_amount = 0;
            foreach($_SESSION['cart'] as $item) {
                $total_amount += $item['price'] * $item['quantity'];
            }
            
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status, address, payment_method, order_date) VALUES (?, ?, 'en_attente', ?, ?, NOW())");
            $stmt->execute([
                $_SESSION['user_id'],
                $total_amount,
                $address,
                $payment_method
            ]);
            
            $order_id = $pdo->lastInsertId();
            
            foreach($_SESSION['cart'] as $product_id => $item) {
                $stmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, unit_price, total_price) VALUES (?, ?, ?, ?, ?, ?)");
                $item_total = $item['price'] * $item['quantity'];
                $stmt->execute([
                    $order_id,
                    $product_id,
                    $item['name'],
                    $item['quantity'],
                    $item['price'],
                    $item_total
                ]);
                
                $stmt = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $product_id]);
            }
            
            $pdo->commit();
            
            unset($_SESSION['cart']);
            $_SESSION['order_success'] = "Votre commande #$order_id a été passée avec succès!";
            header("Location: order_confirmation.php?order_id=" . $order_id);
            exit();
            
        } catch(PDOException $e) {
            $pdo->rollBack();
            $error = "Erreur lors du traitement de la commande : " . $e->getMessage();
        }
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch(PDOException $e) {
    $user = null;
}

$cart_total = 0;
$item_count = 0;
foreach($_SESSION['cart'] as $item) {
    $cart_total += $item['price'] * $item['quantity'];
    $item_count += $item['quantity'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Finaliser la commande - Notre Boutique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .summary-card {
            position: sticky;
            top: 20px;
        }
        .product-image-small {
            width: 60px;
            height: 60px;
            object-fit: cover;
        }
        .step-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2rem;
        }
        .step {
            text-align: center;
            flex: 1;
        }
        .step-number {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
        }
        .step.active .step-number {
            background: #0d6efd;
            color: white;
        }
        .step.completed .step-number {
            background: #198754;
            color: white;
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
                    <i class="bi bi-arrow-left"></i> Retour aux achats
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="step-indicator">
            <div class="step completed">
                <div class="step-number">1</div>
                <div>Panier</div>
            </div>
            <div class="step active">
                <div class="step-number">2</div>
                <div>Commande</div>
            </div>
            <div class="step">
                <div class="step-number">3</div>
                <div>Confirmation</div>
            </div>
        </div>

        <h2 class="mb-4">Finaliser votre commande</h2>
        
        <?php if($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <form action="checkout.php" method="POST" id="checkout-form">
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0">
                                <i class="bi bi-truck"></i> Informations de livraison
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if($user): ?>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label class="form-label">Nom complet</label>
                                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <label for="address" class="form-label">Adresse de livraison *</label>
                                <textarea class="form-control" id="address" name="address" rows="4" 
                                          placeholder="Saisissez votre adresse complète (rue, code postal, ville, pays)" 
                                          required><?php echo htmlspecialchars($address); ?></textarea>
                                <div class="form-text">Assurez-vous que l'adresse est correcte pour une livraison sans problème.</div>
                            </div>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0">
                                <i class="bi bi-credit-card"></i> Méthode de paiement
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" 
                                           id="card" value="carte" required>
                                    <label class="form-check-label" for="card">
                                        <i class="bi bi-credit-card-2-front"></i> Carte de crédit/débit
                                    </label>
                                </div>
                                <div class="ps-4 mt-2">
                                    <small class="text-muted">Paiement sécurisé par carte bancaire</small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" 
                                           id="paypal" value="paypal">
                                    <label class="form-check-label" for="paypal">
                                        <i class="bi bi-paypal"></i> PayPal
                                    </label>
                                </div>
                                <div class="ps-4 mt-2">
                                    <small class="text-muted">Paiement via votre compte PayPal</small>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" 
                                           id="cash" value="livraison">
                                    <label class="form-check-label" for="cash">
                                        <i class="bi bi-cash"></i> Paiement à la livraison
                                    </label>
                                </div>
                                <div class="ps-4 mt-2">
                                    <small class="text-muted">Vous payez lorsque vous recevez votre commande</small>
                                </div>
                            </div>
                            
                            <div id="payment-details" class="mt-3" style="display: none;">
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="cart.php" class="btn btn-secondary">
                            <i class="bi bi-arrow-left"></i> Retour au panier
                        </a>
                        <button type="submit" name="place_order" class="btn btn-primary btn-lg">
                            <i class="bi bi-check-circle"></i> Confirmer la commande
                        </button>
                    </div>
                </form>
            </div>

            <div class="col-lg-4">
                <div class="card summary-card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-receipt"></i> Récapitulatif
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Articles (<?php echo $item_count; ?>):</span>
                            <span><?php echo number_format($cart_total, 2); ?> $</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Livraison:</span>
                            <span class="text-success">Gratuite</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Taxes:</span>
                            <span><?php echo number_format($cart_total * 0.15, 2); ?> $</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between fw-bold fs-5">
                            <span>Total:</span>
                            <span class="text-primary"><?php echo number_format($cart_total * 1.15, 2); ?> $</span>
                        </div>
                    </div>
                </div>

                <div class="card mt-3">
                    <div class="card-header">
                        <h6 class="mb-0">Détails des articles</h6>
                    </div>
                    <div class="card-body">
                        <?php foreach($_SESSION['cart'] as $product_id => $item): ?>
                            <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                                <?php if(!empty($item['image']) && file_exists($item['image'])): ?>
                                    <img src="<?php echo $item['image']; ?>" class="product-image-small rounded me-3" alt="<?php echo $item['name']; ?>">
                                <?php else: ?>
                                    <div class="product-image-small bg-light d-flex align-items-center justify-content-center rounded me-3">
                                        <i class="bi bi-image text-muted"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="flex-grow-1">
                                    <div class="fw-bold"><?php echo $item['name']; ?></div>
                                    <div class="text-muted small"><?php echo $item['quantity']; ?> x <?php echo $item['price']; ?> $</div>
                                </div>
                                <div class="fw-bold">
                                    <?php echo number_format($item['price'] * $item['quantity'], 2); ?> $
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="alert alert-info mt-3">
                    <h6><i class="bi bi-info-circle"></i> Informations importantes</h6>
                    <ul class="small mb-0">
                        <li>Délai de livraison : 2-5 jours ouvrables</li>
                        <li>Retours acceptés sous 30 jours</li>
                        <li>Support client : 24h/24, 7j/7</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container text-center">
            <p class="mb-0">&copy; 2024 Notre Boutique. Tous droits réservés.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const paymentDetails = document.getElementById('payment-details');
                if (this.value === 'carte') {
                    paymentDetails.innerHTML = `
                        <div class="border p-3 rounded">
                            <h6>Informations de carte</h6>
                            <div class="mb-2">
                                <input type="text" class="form-control" placeholder="Numéro de carte" disabled>
                            </div>
                            <div class="row">
                                <div class="col-6">
                                    <input type="text" class="form-control" placeholder="MM/AA" disabled>
                                </div>
                                <div class="col-6">
                                    <input type="text" class="form-control" placeholder="CVV" disabled>
                                </div>
                            </div>
                        </div>
                    `;
                    paymentDetails.style.display = 'block';
                } else {
                    paymentDetails.style.display = 'none';
                }
            });
        });

        document.getElementById('checkout-form').addEventListener('submit', function(e) {
            const address = document.getElementById('address').value.trim();
            const paymentMethod = document.querySelector('input[name="payment_method"]:checked');
            
            if (!address) {
                e.preventDefault();
                alert('Veuillez saisir votre adresse de livraison.');
                return;
            }
            
            if (!paymentMethod) {
                e.preventDefault();
                alert('Veuillez sélectionner un mode de paiement.');
                return;
            }
            
            if (!confirm('Confirmez-vous votre commande ?')) {
                e.preventDefault();
            }
        });

        document.getElementById('address').addEventListener('input', function() {
            localStorage.setItem('checkout_address', this.value);
        });

        document.addEventListener('DOMContentLoaded', function() {
            const savedAddress = localStorage.getItem('checkout_address');
            if (savedAddress && !document.getElementById('address').value) {
                document.getElementById('address').value = savedAddress;
            }
        });
    </script>
</body>
</html>