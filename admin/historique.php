<?php
session_start();

 
require "../configue.php"; 

if(!isset($_SESSION['id'])){
    header("Location:../login.php");
    exit;
}

$total_entree = 0;
$total_sortie = 0;
$transferts = [];
$account_id = 0;

if (isset($_GET['account_id']) && intval($_GET['account_id']) > 0) {
    $user_id = intval($_GET['account_id']);  
    
     
    $stmt_acc = $conn->prepare("SELECT id FROM accounts WHERE user_id = :user_id LIMIT 1");
    $stmt_acc->execute(['user_id' => $user_id]);
    $account = $stmt_acc->fetch(PDO::FETCH_ASSOC);
    
    if ($account) {
        $account_id = $account['id'];  

        
        $sql = "SELECT 
                    tr.*,
                    sender_user.name AS sender_name,
                    receiver_user.name AS receiver_name
                FROM transactions tr
                LEFT JOIN accounts sender_acc ON sender_acc.id = tr.sender_account
                LEFT JOIN users sender_user ON sender_user.id = sender_acc.user_id
                LEFT JOIN accounts receiver_acc ON receiver_acc.id = tr.receiver_account
                LEFT JOIN users receiver_user ON receiver_user.id = receiver_acc.user_id
                WHERE tr.sender_account = :acc_id OR tr.receiver_account = :acc_id
                ORDER BY tr.id DESC"; 

        $stmt = $conn->prepare($sql);
        $stmt->execute(['acc_id' => $account_id]); 
        $transferts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        
        foreach($transferts as $t) {
            if ($t['type'] == 'deposit') {
                $total_entree += $t['amount'];
            } elseif ($t['type'] == 'withdrawal') {
                $total_sortie += $t['amount'];
            } elseif ($t['type'] == 'transfer') {
                if ($t['sender_account'] == $account_id) {
                    $total_sortie += $t['amount'];
                } else {
                    $total_entree += $t['amount'];
                }
            }
        }
    } else {
       
        echo "<div style='background:#fee2e2; color:#b91c1c; padding:15px; margin:20px; border-radius:8px; font-weight:bold;'>";
        echo "🚨 Had l-User (ID: $user_id) ma-3ndo 7ta compte linked f la table 'accounts'!";
        echo "</div>";
        exit;
    }
    
} else {
    header("Location: comptes.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique du Compte</title>
 
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        body {
            background-color: #f1f5f9;
            color: #334155;
            padding: 20px;
        }
        .container {
            max-width: 1100px;
            margin: 0 auto;
        }
        h2 {
            margin-bottom: 20px;
            color: #0f172a;
        }
        .chart-section {
            background: #ffffff;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            margin-bottom: 30px;
        }
        .chart-container {
            position: relative;
            max-height: 350px;
            width: 100%;
        }
        .table-section {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            overflow: hidden;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        th, td {
            padding: 14px 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-weight: 600;
        }
        tr:hover {
            background-color: #f8fafc;
        }
        .badge {
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }
        .badge-in {
            background-color: #dcfce7;
            color: #15803d;
        }
        .badge-out {
            background-color: #fee2e2;
            color: #b91c1c;
        }
        .badge-virement {
            background-color: #fef3c7;
            color: #d97706;           
        }
        .amount {
            font-weight: 600;
        }
        .amt-pos { color: #16a34a; }     
        .amt-neg { color: #dc2626; }     
        .amt-warn { color: #d97706; }   
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="container">
    <h2>Historique & Statistiques du Compte N° <?= $account_id ?></h2>

 
    <div class="chart-section">
        <div class="chart-container">
            <canvas id="transactionChart"></canvas>
        </div>
    </div>
 
    <div class="table-section">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th>Expéditeur (Sender)</th>
                    <th>Destinataire (Receiver)</th>
                    <th>Type</th>
                    <th>Montant</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($transferts as $transfert): 
                    
                    $is_incoming = true;
                    if ($transfert['type'] == 'withdrawal' || ($transfert['type'] == 'transfer' && $transfert['sender_account'] == $account_id)) {
                        $is_incoming = false;
                    }
                ?>
                <tr>
                    <td>#<?= htmlspecialchars($transfert['id']) ?></td>
                    <td><?= htmlspecialchars($transfert['created_at']) ?></td>
                    <td><?= htmlspecialchars($transfert['sender_name']) ?></td>
                    <td><?= htmlspecialchars($transfert['receiver_name']) ?></td>
                    <td>
                        <?php if($transfert['type'] == "deposit"){ ?>
                            <span class="badge badge-in"><i class="fas fa-arrow-down"></i> Dépôt</span>
                        <?php } elseif($transfert['type'] == "withdraw"){ ?>
                            <span class="badge badge-out"><i class="fas fa-arrow-up"></i> Retrait</span>
                        <?php } else { ?>
                            <span class="badge badge-virement">
                                <i class="fas fa-exchange-alt"></i> Virement <?= $is_incoming ? '(Reçu)' : '(Envoyé)' ?>
                            </span>
                        <?php } ?>
                    </td>
                    <td class="amount <?php 
                        if ($transfert['type'] == 'transfer') {
                            echo 'amt-warn'; 
                        } else {
                            echo $is_incoming ? 'amt-pos' : 'amt-neg'; 
                        }
                    ?>">
                        <?php 
                        if ($transfert['type'] == 'deposit') {
                            echo '+ ';
                        } elseif ($transfert['type'] == 'withdrawal') {
                            echo '- ';
                        } else {
                                    
                            echo $is_incoming ? '+ ' : '- ';
                        }
                        ?>
                        <?= number_format($transfert['amount'], 2) ?> DH
                    </td>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    const ctx = document.getElementById('transactionChart').getContext('2d');
    
 
    const totalEntree = <?= $total_entree ?>;
    const totalSortie = <?= $total_sortie ?>;

    const myChart = new Chart(ctx, {
        type: 'bar', 
        data: {
            labels: ['Argent Reçu (Entrées)', 'Argent Envoyé (Sorties)'],
            datasets: [{
                label: 'Total des mouvements (DH)',
                data: [totalEntree, totalSortie], 
                backgroundColor: [
                    '#22c55e', 
                    '#ef4444'  
                ],
                borderWidth: 1,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>

</body>
</html>