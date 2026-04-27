<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard</title>
<style>
body {
    margin: 0;
    font-family: Arial, sans-serif;
    display: flex;
}

/* SIDEBAR */
.sidebar {
    width: 220px;
    height: 100vh;
    background: #1e1e2f;
    color: white;
    padding: 20px;
}

.sidebar h2 {
    text-align: center;
}

.sidebar a {
    display: block;
    color: white;
    text-decoration: none;
    margin: 15px 0;
    padding: 10px;
    border-radius: 5px;
}

.sidebar a:hover {
    background: #34344a;
}

/* MAIN */
.main {
    flex: 1;
    background: #f4f4f4;
}

/* NAVBAR */
.navbar {
    background: white;
    padding: 15px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

/* CARDS */
.cards {
    display: flex;
    gap: 20px;
    padding: 20px;
}

.card {
    flex: 1;
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

/* TABLE */
.table-container {
    padding: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    background: white;
}

th, td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
}

th {
    background: #eee;
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h2>Admin</h2>
    <a href="">Dashboard</a>
    <a href="users.php">Users</a>
    <a href="transactions.php">Transactions</a>
    <a href="settings.php">Settings</a>
</div>

<!-- MAIN -->
<div class="main">

    <!-- NAVBAR -->
    <div class="navbar">
        <strong>Bienvenue Admin</strong>
    </div>

    <!-- CARDS -->
    <div class="cards">
        <div class="card">
            <h3>Users</h3>
            <p>120</p>
        </div>
        <div class="card">
            <h3>Transactions</h3>
            <p>350</p>
        </div>
        <div class="card">
            <h3>Total Balance</h3>
            <p>120,000 DH</p>
        </div>
    </div>

    <!-- TABLE -->
    <div class="table-container">
        <h3>Liste des utilisateurs</h3>
        <table>
            <tr>
                <th>ID</th>
                <th>Nom</th>
                <th>Email</th>
                <th>Action</th>
            </tr>
            <tr>
                <td>1</td>
                <td>Ali</td>
                <td>ali@email.com</td>
                <td><button>Supprimer</button></td>
            </tr>
        </table>
    </div>

</div>

</body>
</html>