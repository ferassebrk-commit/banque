<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique du Compte</title>
    <!-- Style CSS -->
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
        /* Style dial l-blassa dial l-Chart */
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
        /* Style dial l-tableau */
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
        /* Badges dial l-virements (In / Out) */
        .badge {
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .badge-in {
            background-color: #dcfce7;
            color: #15803d;
        }
        .badge-out {
            background-color: #fee2e2;
            color: #b91c1c;
        }
    </style>

    <!-- Inclusion dial Chart.js via CDN -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="container">
    <h2>Historique & Statistiques du Compte</h2>

    <!-- 📊 Section 1: Le Graphique (Chart.js) -->
    <div class="chart-section">
        <div class="chart-container">
            <canvas id="transactionChart"></canvas>
        </div>
    </div>

    <!-- 📋 Section 2: Le Tableau des Transactions -->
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
                <!-- Hna l-code PHP dial la boucle `foreach` -->
                <!-- Ghadi ndir lik tsal dial kifash t-affichiha -->
                <?php 
                // Had les variables ghir bach n-hsbo l-majmo3 dial l-Chart (ghadi n-khdmou bihom l-tht)
                $total_entree = 0;
                $total_sortie = 0;

                foreach ($transferts as $transfert): 
                    // N-choufo wach l-compte dial l-client houwa lismeft (Sortie) aw l-receveur (Entrée)
                    // (T-qdder t-bdel $account_id b la variable li 3ndk)
                    $is_sender = ($transfert['sender_account'] == $account_id);
                    
                    if ($is_sender) {
                        $total_sortie += $transfert['montant'];
                    } else {
                        $total_entree += $transfert['montant'];
                    }
                ?>
                <tr>
                    <td>#<?php echo $transfert['id']; ?></td>
                    <td><?php echo $transfert['date_transaction']; ?></td>
                    <td><?php echo htmlspecialchars($transfert['sender_name']); ?></td>
                    <td><?php echo htmlspecialchars($transfert['receiver_name']); ?></td>
                    <td>
                        <?php if ($is_sender): ?>
                            <span class="badge badge-out">Débit (Sortie)</span>
                        <?php else: ?>
                            <span class="badge badge-in">Crédit (Entrée)</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight: bold; color: <?php echo $is_sender ? '#b91c1c' : '#15803d'; ?>">
                        <?php echo ($is_sender ? '-' : '+') . number_format($transfert['montant'], 2); ?> DH
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 🛠️ JavaScript dial Chart.js -->
<script>
    // Kan-akhdo l-id dial l-canvas
    const ctx = document.getElementById('transactionChart').getContext('2d');
    
    // Hna kan-passiw les totaux li hsebna f PHP l JavaScript
    const totalEntree = <?php echo $total_entree; ?>;
    const totalSortie = <?php echo $total_sortie; ?>;

    const myChart = new Chart(ctx, {
        type: 'bar', // Tqder t-bdlo b 'pie' aw 'doughnut' ila bghiti daira
        data: {
            labels: ['Argent Reçu (Entrées)', 'Argent Envoyé (Sorties)'],
            datasets: [{
                label: 'Total des mouvements (DH)',
                data: [totalEntree, totalSortie], // L-données dialna
                backgroundColor: [
                    '#22c55e', // Akhdar dial l'entrée
                    '#ef4444'  // Ahmar dial l'envoi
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