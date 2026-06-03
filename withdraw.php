<?php
session_start();
require "configue.php";

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

if($_SERVER['REQUEST_METHOD'] == 'POST'){

    $amount = floatval($_POST['amount']);

    $sql = "SELECT * FROM accounts WHERE user_id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $_SESSION['user_id']]);
    $account = $stmt->fetch();

    if($account){
        if($amount <= 0){
            $_SESSION['error'] = "Please enter a valid amount";
            header("Location: withdraw.php");
            exit();
        }
        if($amount > $account['balance']){
            $_SESSION['error'] = "Insufficient funds.";
            header("Location: withdraw.php");
            exit();
        }
        
        try {
            // Sécurisation de l'opération financière
            $conn->beginTransaction();

            // 1. Débit du compte
            $sql = "UPDATE accounts SET balance = balance - :amount WHERE user_id = :id";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':amount' => $amount,
                ':id' => $_SESSION['user_id']
            ]);

            // 2. Enregistrement de la transaction historique
            $sql = "INSERT INTO transactions(sender_account, receiver_account, type, amount, status)
                    VALUES(:sender_account, :receiver_account, 'withdraw', :amount, 'success')";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':sender_account' => $account['id'],
                ':receiver_account' => $account['id'],
                ':amount' => $amount
            ]);

            $conn->commit();
            header("Location: dashboard.php");
            exit();

        } catch (Exception $e) {
            // En cas de panne au milieu, on annule tout
            $conn->rollBack();
            $_SESSION['error'] = "Transaction failed: " . $e->getMessage();
            header("Location: withdraw.php");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Withdraw | MyBank</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" href="icon's/icon_Banque.png">
    
    <style>
        :root {
            --primary-color: #2563eb;
            --bg-color: #f8fafc;
            --sidebar-color: #1e293b;
            --sidebar-hover: #334155;
            --card-bg: #ffffff;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --input-bg: #ffffff;
            --menu-link-color: #94a3b8;
        }

        body.dark {
            --primary-color: #3b82f6;
            --bg-color: #0f172a;
            --sidebar-color: #020617;
            --sidebar-hover: #0f172a;
            --card-bg: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #334155;
            --input-bg: #0f172a;
        }

        body {
            background-color: var(--bg-color) !important;
            color: var(--text-main) !important;
            transition: background-color 0.3s, color 0.3s;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        h2, label, input, .sidebar, .card, .nav-links a {
            transition: background-color 0.3s, color 0.3s, border-color 0.3s;
        }

        /* --- MODERN SIDEBAR UX DESIGN --- */
        .sidebar {
            background-color: var(--sidebar-color) !important;
            transition: background-color 0.3s;
            display: flex;
            flex-direction: column;
            width: 260px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            padding: 24px 16px;
            box-sizing: border-box;
            z-index: 100;
        }

        .brand-logo {
            font-size: 24px;
            font-weight: 700;
            color: #ffffff;
            margin-bottom: 32px;
            padding-left: 12px;
            letter-spacing: 0.5px;
        }

        .brand-logo span {
            color: var(--primary-color) !important;
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 0;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .nav-links li {
            width: 100%;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            color: var(--menu-link-color);
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s ease-in-out;
            background: transparent;
            border: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            box-sizing: border-box;
        }

        .nav-item i {
            font-size: 18px;
            width: 24px;
            text-align: center;
        }

        .nav-item:hover {
            background-color: var(--sidebar-hover);
            color: #ffffff;
            padding-left: 20px;
        }

        .nav-item.active {
            background-color: var(--primary-color);
            color: #ffffff;
            border-left: 4px solid #ffffff;
            border-radius: 4px 8px 8px 4px;
        }

        /* Footer contenant Dark Mode et Logout */
        .sidebar-footer {
            margin-top: auto;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .logout-btn {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 12px 16px;
            color: #f87171;
            text-decoration: none;
            font-size: 15px;
            font-weight: 500;
            border-radius: 8px;
            transition: all 0.2s;
        }

        .logout-btn:hover {
            background-color: rgba(239, 68, 68, 0.1);
            color: #ef4444;
            padding-left: 20px;
        }

        /* --- LAYOUT STRUCTURE --- */
        .app-wrapper {
            display: flex;
        }

        .main-content {
            margin-left: 260px;
            width: calc(100% - 260px);
            padding: 40px;
            box-sizing: border-box;
        }

        .card { 
            background: var(--card-bg) !important; 
            border: 1px solid var(--border-color);
            color: var(--text-main) !important;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
        }

        .form-group label { 
            color: var(--text-main) !important; 
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .form-group input {
            background-color: var(--input-bg) !important;
            color: var(--text-main) !important;
            border: 1px solid var(--border-color) !important;
            width: 100%;
            padding: 12px;
            border-radius: 6px;
            box-sizing: border-box;
            font-size: 16px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body id="body">
    <script>
        if(localStorage.getItem('theme') === 'dark'){
            document.getElementById('body').classList.add('dark');
        }
    </script>

    <?php if(isset($_SESSION['error'])){?>
            <script>
                alert(<?= json_encode($_SESSION['error']) ?>);
            </script>
    <?php unset($_SESSION['error']);
           }
    ?>
    
    <div class="app-wrapper">
        <nav class="sidebar">
            <div class="brand-logo">My<span>Bank</span></div>
            
            <ul class="nav-links">
                <li>
                    <a href="dashboard.php" class="nav-item">
                        <i class="fas fa-chart-pie"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li>
                    <a href="deposit.php" class="nav-item">
                        <i class="fas fa-wallet"></i>
                        <span>Deposit</span>
                    </a>
                </li>
                <li>
                    <a href="withdraw.php" class="nav-item active">
                        <i class="fas fa-money-bill-wave"></i>
                        <span>Withdraw</span>
                    </a>
                </li>
                <li>
                    <a href="transfer.php" class="nav-item">
                        <i class="fas fa-exchange-alt"></i>
                        <span>Transfer</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-footer">
                <button id="themeToggle" class="nav-item">
                    <i class="fas fa-moon" id="themeIcon"></i>
                    <span id="themeText">Dark Mode</span>
                </button>
                <a href="Logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </div>
        </nav>

        <main class="main-content">
            <div style="max-width: 600px; margin: 80px auto 0 auto;">
                <div class="card">
                    <h2 style="margin-bottom: 25px;">Withdraw Funds</h2>
                    <form action="" method="POST">
                        <div class="form-group">
                            <label>Amount to Withdraw (DH)</label>
                            <input type="number" name="amount" placeholder="0.00" min="0.01" step="0.01" required>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width: 100%; padding: 12px; font-size: 15px; font-weight: 600; cursor: pointer;">Process Withdrawal</button>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        const themeToggle = document.getElementById('themeToggle');
        const body = document.getElementById('body');
        const themeIcon = document.getElementById('themeIcon');
        const themeText = document.getElementById('themeText');

        function updateInterfaceTheme(isDark) {
            if (isDark) {
                themeIcon.className = "fas fa-sun";
                themeText.textContent = "Light Mode";
            } else {
                themeIcon.className = "fas fa-moon";
                themeText.textContent = "Dark Mode";
            }
        }

        themeToggle.addEventListener('click', () => {
            body.classList.toggle('dark');
            const isDarkActive = body.classList.contains('dark');
            
            if (isDarkActive) {
                localStorage.setItem('theme', 'dark');
            } else {
                localStorage.setItem('theme', 'light');
            }
            updateInterfaceTheme(isDarkActive);
        });

        if (localStorage.getItem('theme') === 'dark') {
            body.classList.add('dark');
            updateInterfaceTheme(true);
        }
    </script>
</body>
</html>