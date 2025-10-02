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
        SELECT o.*, u.username, u.email, u.phone, u.address as user_address 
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
        SELECT oi.*, p.image_path, p.category, p.brand 
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$order_id]);
    $items = $stmt->fetchAll();
    
    $subtotal = $order['total_amount'];
    $tax_rate = 0.15; 
    $tax_amount = $subtotal * $tax_rate;
    $shipping = 0;
    $total = $subtotal + $tax_amount + $shipping;
    
} catch(PDOException $e) {
    die("Erreur : " . $e->getMessage());
}

if(isset($_GET['download']) && $_GET['download'] == 'pdf') {
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="facture-' . $order_id . '.pdf"');
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facture #<?php echo $order_id; ?> - Notre Boutique</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            .container {
                max-width: 100% !important;
                padding: 0 !important;
            }
            .card {
                border: none !important;
                box-shadow: none !important;
            }
            .invoice-header {
                background: #f8f9fa !important;
                -webkit-print-color-adjust: exact;
            }
            body {
                font-size: 12pt;
                color: #000;
            }
        }
        
        .invoice-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .invoice-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
        }
        
        .invoice-body {
            padding: 2rem;
        }
        
        .company-logo {
            font-size: 2rem;
            font-weight: bold;
        }
        
        .invoice-title {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0;
        }
        
        .summary-card {
            background: #f8f9fa;
            border-left: 4px solid #007bff;
        }
        
        .table-invoice th {
            background: #f8f9fa;
            border-bottom: 2px solid #dee2e6;
        }
        
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 6rem;
            color: rgba(0,0,0,0.1);
            z-index: -1;
            font-weight: bold;
        }
        
        .signature-area {
            margin-top: 100px;
            border-top: 2px solid #dee2e6;
            padding-top: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark no-print">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-shop"></i> Notre Boutique
            </a>
            <div class="navbar-nav ms-auto">
                <button onclick="window.print()" class="btn btn-light me-2">
                    <i class="bi bi-printer"></i> Imprimer
                </button>
                <a href="invoice.php?id=<?php echo $order_id; ?>&download=pdf" class="btn btn-success me-2">
                    <i class="bi bi-download"></i> PDF
                </a>
                <a href="my_orders.php" class="btn btn-outline-light">
                    <i class="bi bi-arrow-left"></i> Retour
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4 mb-5">
        <div class="invoice-container">
            <!-- En-tête de la facture -->
            <div class="invoice-header">
                <div class="row">
                    <div class="col-md-6">
                        <div class="company-logo">
                            <i class="bi bi-shop"></i> NOTRE BOUTIQUE
                        </div>
                        <p class="mb-0">Votre partenaire de confiance</p>
                    </div>
                    <div class="col-md-6 text-end">
                        <h1 class="invoice-title">FACTURE</h1>
                        <p class="mb-0">N° <?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></p>
                    </div>
                </div>
            </div>

            <div class="invoice-body">
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-light">
                                <strong>Émetteur</strong>
                            </div>
                            <div class="card-body">
                                <strong>NOTRE BOUTIQUE SARL</strong><br>
                                123 Avenue du Commerce<br>
                                75001 Paris, France<br>
                                SIRET: 123 456 789 00012<br>
                                TVA: FR12 345678901<br>
                                Email: contact@notreboutique.com<br>
                                Tél: +33 1 23 45 67 89
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-light">
                                <strong>Client</strong>
                            </div>
                            <div class="card-body">
                                <strong><?php echo htmlspecialchars($order['username']); ?></strong><br>
                                <?php if(!empty($order['user_address'])): ?>
                                    <?php echo nl2br(htmlspecialchars($order['user_address'])); ?><br>
                                <?php endif; ?>
                                <?php if(!empty($order['email'])): ?>
                                    Email: <?php echo htmlspecialchars($order['email']); ?><br>
                                <?php endif; ?>
                                <?php if(!empty($order['phone'])): ?>
                                    Tél: <?php echo htmlspecialchars($order['phone']); ?><br>
                                <?php endif; ?>
                                Client depuis: <?php echo date('m/Y', strtotime($_SESSION['registration_date'] ?? $order['order_date'])); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Détails de la facture -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <div class="card summary-card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3">
                                        <strong>Date de facturation:</strong><br>
                                        <?php echo date('d/m/Y', strtotime($order['order_date'])); ?>
                                    </div>
                                    <div class="col-md-3">
                                        <strong>Date d'échéance:</strong><br>
                                        <?php echo date('d/m/Y', strtotime($order['order_date'] . ' + 30 days')); ?>
                                    </div>
                                    <div class="col-md-3">
                                        <strong>Mode de paiement:</strong><br>
                                        <?php 
                                        $payment_methods = [
                                            'carte' => 'Carte de crédit',
                                            'paypal' => 'PayPal',
                                            'livraison' => 'Paiement à la livraison'
                                        ];
                                        echo $payment_methods[$order['payment_method']] ?? ucfirst($order['payment_method']);
                                        ?>
                                    </div>
                                    <div class="col-md-3">
                                        <strong>Statut:</strong><br>
                                        <span class="badge bg-<?php 
                                            echo match($order['status']) {
                                                'livrée' => 'success',
                                                'annulée' => 'danger',
                                                default => 'warning'
                                            };
                                        ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-bordered table-invoice">
                        <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="45%">Description</th>
                                <th width="10%" class="text-center">Qté</th>
                                <th width="15%" class="text-end">Prix unitaire</th>
                                <th width="15%" class="text-end">Montant HT</th>
                                <th width="10%" class="text-center">TVA</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($items as $index => $item): ?>
                            <tr>
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($item['product_name']); ?></strong><br>
                                    <small class="text-muted">
                                        Réf: PROD<?php echo str_pad($item['product_id'], 4, '0', STR_PAD_LEFT); ?>
                                        <?php if(!empty($item['category'])): ?>
                                            | Catégorie: <?php echo $item['category']; ?>
                                        <?php endif; ?>
                                        <?php if(!empty($item['brand'])): ?>
                                            | Marque: <?php echo $item['brand']; ?>
                                        <?php endif; ?>
                                    </small>
                                </td>
                                <td class="text-center"><?php echo $item['quantity']; ?></td>
                                <td class="text-end"><?php echo number_format($item['unit_price'], 2); ?> $</td>
                                <td class="text-end"><?php echo number_format($item['total_price'], 2); ?> $</td>
                                <td class="text-center">15%</td>
                            </tr>
                            <?php endforeach; ?>
                            
                            <?php for($i = count($items); $i < 8; $i++): ?>
                            <tr>
                                <td><?php echo $i + 1; ?></td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                                <td>&nbsp;</td>
                            </tr>
                            <?php endfor; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Totaux -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-light">
                                <strong>Informations supplémentaires</strong>
                            </div>
                            <div class="card-body">
                                <p><strong>Adresse de livraison:</strong></p>
                                <p><?php echo nl2br(htmlspecialchars($order['address'])); ?></p>
                                
                                <p><strong>Conditions de paiement:</strong></p>
                                <p>Paiement net à 30 jours. Escompte de 2% pour paiement sous 10 jours.</p>
                                
                                <p><strong>Conditions de retour:</strong></p>
                                <p>Retours acceptés sous 30 jours après réception.</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-light">
                                <strong>Récapitulatif</strong>
                            </div>
                            <div class="card-body">
                                <table class="table table-sm table-borderless">
                                    <tr>
                                        <td>Sous-total HT:</td>
                                        <td class="text-end"><?php echo number_format($subtotal, 2); ?> $</td>
                                    </tr>
                                    <tr>
                                        <td>Frais de livraison:</td>
                                        <td class="text-end text-success">Gratuit</td>
                                    </tr>
                                    <tr>
                                        <td>TVA (15%):</td>
                                        <td class="text-end"><?php echo number_format($tax_amount, 2); ?> $</td>
                                    </tr>
                                    <tr class="table-active">
                                        <td><strong>Total TTC:</strong></td>
                                        <td class="text-end"><strong><?php echo number_format($total, 2); ?> $</strong></td>
                                    </tr>
                                    <?php if($subtotal > 100): ?>
                                    <tr class="table-success">
                                        <td>Remise (10%):</td>
                                        <td class="text-end">-<?php echo number_format($subtotal * 0.1, 2); ?> $</td>
                                    </tr>
                                    <tr class="table-active">
                                        <td><strong>Total après remise:</strong></td>
                                        <td class="text-end"><strong><?php echo number_format($total - ($subtotal * 0.1), 2); ?> $</strong></td>
                                    </tr>
                                    <?php endif; ?>
                                </table>
                                
                                <div class="mt-3 p-2 bg-light rounded">
                                    <small class="text-muted">
                                        <i class="bi bi-info-circle"></i>
                                        Montant en dollars US. Taux de change applicable au jour du paiement.
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mt-5">
                    <div class="col-md-6">
                        <div class="signature-area">
                            <p>Fait à Paris, le <?php echo date('d/m/Y'); ?></p>
                            <p><strong>Pour NOTRE BOUTIQUE SARL</strong></p>
                            <br><br>
                            <p>_________________________</p>
                            <p>Le Directeur</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="signature-area">
                            <p>Bon pour accord, le <?php echo date('d/m/Y'); ?></p>
                            <br><br>
                            <p>_________________________</p>
                            <p>Le Client</p>
                        </div>
                    </div>
                </div>

                <div class="row mt-5 pt-4 border-top">
                    <div class="col-md-12 text-center">
                        <p class="text-muted small">
                            <strong>NOTRE BOUTIQUE SARL</strong> - Capital social: 50 000 € - RCS Paris 123 456 789<br>
                            IBAN: FR76 1234 5678 9012 3456 7890 123 - BIC: ABCDEFGHXYZ<br>
                            Site web: www.notreboutique.com - Email: facturation@notreboutique.com<br>
                            SIRET: 123 456 789 00012 - Code APE: 4791A
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filigrane (caché à l'impression) -->
        <?php if($order['status'] == 'annulée'): ?>
            <div class="watermark no-print">ANNULÉE</div>
        <?php elseif($order['status'] == 'payée'): ?>
            <div class="watermark no-print">PAYÉE</div>
        <?php endif; ?>
    </div>

    <div class="container mt-4" style="display: none;" id="legal-print">
        <div class="card">
            <div class="card-header">
                <strong>Mentions légales et conditions générales de vente</strong>
            </div>
            <div class="card-body small">
                <p><strong>Article 1 - Objet</strong><br>
                Les présentes conditions régissent les ventes par Notre Boutique SARL.</p>
                
                <p><strong>Article 2 - Prix</strong><br>
                Les prix sont indiqués en dollars US et TTC. Notre Boutique se réserve le droit de modifier ses prix à tout moment.</p>
                
                <p><strong>Article 3 - Livraison</strong><br>
                Les livraisons sont effectuées à l'adresse indiquée par le client dans un délai de 2 à 5 jours ouvrables.</p>
                
                <p><strong>Article 4 - Droit de rétractation</strong><br>
                Conformément à l'article L.121-21 du Code de la consommation, le client dispose d'un délai de 14 jours pour se rétracter.</p>
                
                <p><strong>Article 5 - Garanties</strong><br>
                Tous nos produits bénéficient de la garantie légale de conformité et de la garantie des vices cachés.</p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function beforePrint() {
            document.getElementById('legal-print').style.display = 'block';
        }
        
        function afterPrint() {
            document.getElementById('legal-print').style.display = 'none';
        }
        
        if (window.matchMedia) {
            const mediaQueryList = window.matchMedia('print');
            mediaQueryList.addListener((mql) => {
                if (mql.matches) {
                    beforePrint();
                } else {
                    afterPrint();
                }
            });
        }
        
        window.onbeforeprint = beforePrint;
        window.onafterprint = afterPrint;
        
        document.addEventListener('DOMContentLoaded', function() {
            const pdfButton = document.querySelector('a[href*="download=pdf"]');
            if (pdfButton) {
                pdfButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    alert('Fonctionnalité PDF avancée à implémenter. Utilisez le bouton "Imprimer" et sauvegardez en PDF.');
                    <?php echo $order_id; ?>
                });
            }
        });
        
        window.printOptimized = function() {
            const originalTitle = document.title;
            document.title = 'Facture_<?php echo $order_id; ?>_<?php echo date('Y-m-d'); ?>';
            window.print();
            document.title = originalTitle;
        };
    </script>
</body>
</html>