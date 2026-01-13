<?php
session_start();
require 'db.php';

// Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php"); exit();
}

// 1. LOGIC: ADD NEW MATERIAL
if (isset($_POST['add_item'])) {
    $name = $_POST['item_name'];
    $qty = (int)$_POST['quantity'];
    $stmt = $pdo->prepare("INSERT INTO equipment (item_name, total_quantity, available_quantity, is_active) VALUES (?, ?, ?, 1)");
    $stmt->execute([$name, $qty, $qty]);
    header("Location: manage_stock.php"); exit();
}

// 2. LOGIC: DELETE MATERIAL
if (isset($_GET['delete_id'])) {
    $pdo->prepare("DELETE FROM equipment WHERE item_id = ?")->execute([$_GET['delete_id']]);
    header("Location: manage_stock.php"); exit();
}

// 3. LOGIC: TOGGLE AVAILABILITY
if (isset($_GET['toggle_id'])) {
    $pdo->prepare("UPDATE equipment SET is_active = NOT is_active WHERE item_id = ?")->execute([$_GET['toggle_id']]);
    header("Location: manage_stock.php"); exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Inventory | NGA RoboLab</title>
    <style>
        :root {
            --marriott-red: #d4001d;
            --glass: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        /* --- Global Animations & Background --- */
        @keyframes bgMove { 0% { background-position: 0% 50%; } 50% { background-position: 100% 50%; } 100% { background-position: 0% 50%; } }
        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        body {
            margin: 0; font-family: 'Segoe UI', sans-serif; color: white;
            height: 100vh; display: flex; overflow: hidden;
            background: linear-gradient(-45deg, #0f172a, #1e293b, #d4001d, #0f172a);
            background-size: 400% 400%; animation: bgMove 15s ease infinite;
        }

        /* --- Glass Sidebar --- */
        .sidebar {
            width: 260px; height: 100vh; background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(20px); border-right: 1px solid var(--glass-border);
            padding: 40px 20px; box-sizing: border-box; z-index: 100;
        }
        .sidebar h2 { color: var(--marriott-red); margin-bottom: 40px; }
        .sidebar a {
            display: block; color: #94a3b8; text-decoration: none; padding: 12px 15px;
            border-radius: 12px; margin-bottom: 10px; transition: 0.3s;
        }
        .sidebar a:hover, .sidebar a.active { background: var(--glass); color: white; border: 1px solid var(--glass-border); transform: translateX(5px); }

        /* --- Main Content Layout --- */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        
        /* --- Glass Cards --- */
        .glass-card {
            background: var(--glass); backdrop-filter: blur(15px);
            border: 1px solid var(--glass-border); border-radius: 24px;
            padding: 30px; box-shadow: 0 20px 40px rgba(0,0,0,0.2);
            margin-bottom: 30px; animation: fadeInUp 0.5s ease;
        }

        h2, h3 { color: var(--marriott-red); margin-top: 0; }

        /* --- Form Styling --- */
        .form-add { display: flex; gap: 15px; }
        .form-add input {
            flex: 1; padding: 14px; background: rgba(0,0,0,0.3);
            border: 1px solid var(--glass-border); border-radius: 12px;
            color: white; outline: none; transition: 0.3s;
        }
        .form-add input:focus { border-color: var(--marriott-red); }

        /* --- Glass Table --- */
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: #94a3b8; font-size: 12px; text-transform: uppercase; border-bottom: 1px solid var(--glass-border); }
        td { padding: 20px 15px; border-bottom: 1px solid rgba(255,255,255,0.05); }

        .btn {
            padding: 10px 16px; border-radius: 10px; text-decoration: none; font-size: 11px;
            font-weight: bold; color: white; transition: 0.3s; display: inline-block; border: none; cursor: pointer;
        }
        .btn-add { background: var(--marriott-red); }
        .btn-toggle { background: rgba(255,255,255,0.1); border: 1px solid var(--glass-border); }
        .btn-delete { background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239,68,68,0.2); }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.3); }

        .status-text { font-weight: bold; font-size: 13px; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>NGA ADMIN</h2>
    <nav>
        <a href="teacher_dashboard.php?view=requests">📋 Requests</a>
        <a href="teacher_dashboard.php?view=stock">📦 Inventory</a>
        <a href="manage_stock.php" class="active">⚙️ Manage</a>
        <a href="logout.php" style="color: #f87171; margin-top: 50px;">Sign Out</a>
    </nav>
</div>

<div class="main-content">
    <div class="glass-card">
        <h2>Add New Equipment</h2>
        <form method="POST" class="form-add">
            <input type="text" name="item_name" placeholder="Item Name (e.g. Raspberry Pi 4)" required>
            <input type="number" name="quantity" placeholder="Quantity" required min="1">
            <button type="submit" name="add_item" class="btn btn-add">Add to Lab</button>
        </form>
    </div>

    <div class="glass-card">
        <h3>Inventory Control</h3>
        <table>
            <thead>
                <tr>
                    <th>Material Name</th>
                    <th>Stock (Avail/Total)</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $items = $pdo->query("SELECT * FROM equipment ORDER BY item_name ASC")->fetchAll();
                foreach ($items as $item): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($item['item_name']) ?></strong></td>
                    <td><?= $item['available_quantity'] ?> / <?= $item['total_quantity'] ?></td>
                    <td>
                        <span class="status-text" style="color: <?= $item['is_active'] ? '#22c55e' : '#f87171' ?>;">
                            <?= $item['is_active'] ? '● Active' : '● Maintenance' ?>
                        </span>
                    </td>
                    <td style="display: flex; gap: 10px;">
                        <a href="?toggle_id=<?= $item['item_id'] ?>" class="btn btn-toggle">
                            <?= $item['is_active'] ? 'Set Off' : 'Set On' ?>
                        </a>
                        <a href="?delete_id=<?= $item['item_id'] ?>" class="btn btn-delete" onclick="return confirm('Permanently delete this item?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>