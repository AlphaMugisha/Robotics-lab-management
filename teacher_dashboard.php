<?php
session_start();
require 'db.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php"); exit();
}

$view = $_GET['view'] ?? 'requests';

// 2. Logic: Deny Request
if (isset($_GET['deny_id'])) {
    $id = $_GET['deny_id'];
    $pdo->prepare("UPDATE loans SET status = 'denied' WHERE loan_id = ?")->execute([$id]);
    header("Location: teacher_dashboard.php?view=requests"); exit();
}

// 3. Logic: Confirm Return
if (isset($_GET['return_id'])) {
    $id = $_GET['return_id'];
    $stmt = $pdo->prepare("SELECT item_id, quantity_requested FROM loans WHERE loan_id = ?");
    $stmt->execute([$id]);
    $loan = $stmt->fetch();

    if ($loan) {
        $pdo->prepare("UPDATE equipment SET available_quantity = available_quantity + ? WHERE item_id = ?")
            ->execute([$loan['quantity_requested'], $loan['item_id']]);
        $pdo->prepare("UPDATE loans SET status = 'returned' WHERE loan_id = ?")->execute([$id]);
    }
    header("Location: teacher_dashboard.php?view=requests"); exit();
}

// 4. Logic: Toggle Stock Availability
if (isset($_GET['toggle_id'])) {
    $pdo->prepare("UPDATE equipment SET is_active = NOT is_active WHERE item_id = ?")->execute([$_GET['toggle_id']]);
    header("Location: teacher_dashboard.php?view=stock"); exit();
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Admin | RoboLab</title>
    <style>
        :root {
            --sidebar-dark: #0f172a;
            --accent-blue: #3b82f6;
            --bg-body: #050a18;
            --text-main: #ffffff;
            --card-bg: #1e293b;
            --border: rgba(255, 255, 255, 0.1);
        }

        [data-theme="light"] {
            --bg-body: #f8fafc;
            --text-main: #0f172a;
            --card-bg: #ffffff;
            --border: #e2e8f0;
            --sidebar-dark: #f1f5f9;
        }

        body { 
            margin: 0; font-family: 'Segoe UI', sans-serif; color: var(--text-main); 
            height: 100vh; display: flex; overflow: hidden; 
            background-color: var(--bg-body); transition: 0.3s ease; 
        }

        /* --- Vertical Sidebar --- */
        .sidebar { 
            width: 260px; height: 100vh; background: var(--sidebar-dark); 
            border-right: 1px solid var(--border); padding: 40px 20px; 
            display: flex; flex-direction: column; z-index: 100; 
        }
        .sidebar h2 { color: var(--accent-blue); font-size: 22px; margin-bottom: 30px; font-weight: 800; }
        .sidebar nav { flex: 1; display: flex; flex-direction: column; }
        .sidebar a { 
            display: block; color: #94a3b8; text-decoration: none; 
            padding: 12px 15px; border-radius: 10px; margin-bottom: 8px; transition: 0.2s; 
        }
        .sidebar a.active, .sidebar a:hover { background: rgba(59, 130, 246, 0.1); color: var(--accent-blue); }

        /* --- Main Content --- */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; }
        .content-card { 
            background: var(--card-bg); border: 1px solid var(--border); 
            border-radius: 12px; padding: 25px; margin-bottom: 20px; 
        }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 12px; color: #64748b; font-size: 11px; text-transform: uppercase; border-bottom: 1px solid var(--border); }
        td { padding: 15px 12px; border-bottom: 1px solid var(--border); font-size: 14px; }
        
        .btn { padding: 8px 16px; border-radius: 6px; font-size: 12px; font-weight: bold; color: white; cursor: pointer; text-decoration: none; border: none; }
        .btn-blue { background: var(--accent-blue); }
        .btn-red { background: #ef4444; }

        /* --- Adjusted Toggle Button --- */
        .theme-toggle { 
            width: 100%; padding: 12px; 
            padding-bottom: 30px; /* Added padding-bottom as requested */
            border-radius: 8px; border: 1px solid var(--border); 
            background: var(--card-bg); color: var(--text-main); cursor: pointer; 
            font-weight: bold; font-size: 12px;
        }

        .student-info strong { display: block; font-size: 15px; }
        .student-info small { color: #64748b; font-size: 12px; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>NGA ADMIN</h2>
    <p style="color: #64748b; font-size: 12px; margin-bottom: 30px;">User: <?= htmlspecialchars($_SESSION['full_name']) ?></p>
    <nav>
        <a href="?view=requests" class="<?= $view == 'requests' ? 'active' : '' ?>">📋 Requests</a>
        <a href="?view=stock" class="<?= $view == 'stock' ? 'active' : '' ?>">📦 Inventory</a>
        <a href="manage_stock.php">⚙️ Manage</a>
        <a href="logout.php" style="color: #ef4444; margin-top: 20px;">🚪 Sign Out</a>
    </nav>

    <div style="padding-top: 20px; border-top: 1px solid var(--border);">
        <button id="themeBtn" class="theme-toggle">🌙 Dark Mode</button>
    </div>
</div>

<div class="main-content">
    <div class="content-card">
        <h1 style="margin:0; font-size: 24px; color: var(--accent-blue);"><?= $view == 'stock' ? 'Inventory' : 'Requests' ?></h1>
    </div>

    <div class="content-card">
        <table>
            <?php if ($view == 'stock'): ?>
                <thead>
                    <tr><th>Item</th><th>Stock</th><th>Action</th></tr>
                </thead>
                <tbody>
                    <?php
                    $stock = $pdo->query("SELECT * FROM equipment ORDER BY item_name ASC")->fetchAll();
                    foreach ($stock as $s): ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($s['item_name']) ?></strong></td>
                        <td><?= $s['available_quantity'] ?> / <?= $s['total_quantity'] ?></td>
                        <td><a href="?toggle_id=<?= $s['item_id'] ?>&view=stock" class="btn btn-blue">Toggle</a></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php else: ?>
                <thead>
                    <tr><th>Student Info</th><th>Item</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody>
                    <?php
                    $sql = "SELECT l.*, e.item_name FROM loans l JOIN equipment e ON l.item_id = e.item_id ORDER BY l.request_date DESC";
                    foreach ($pdo->query($sql)->fetchAll() as $r): 
                        $late = ($r['status'] == 'issued' && !empty($r['due_date']) && $r['due_date'] < date('Y-m-d'));
                    ?>
                    <tr>
                        <td class="student-info">
                            <strong><?= htmlspecialchars($r['student_name_input'] ?? 'User') ?></strong>
                            <small><?= htmlspecialchars($r['student_grade'] ?? 'N/A') ?> | <?= htmlspecialchars($r['project_name'] ?? 'Lab') ?></small>
                        </td>
                        <td><?= htmlspecialchars($r['item_name']) ?> (x<?= $r['quantity_requested'] ?>)</td>
                        <td><span style="color: <?= $late ? '#ef4444' : 'inherit' ?>; font-weight:bold;"><?= $late ? 'LATE' : strtoupper($r['status']) ?></span></td>
                        <td>
                            <?php if ($r['status'] == 'pending'): ?>
                                <a href="deadline.php?loan_id=<?= $r['loan_id'] ?>" class="btn btn-blue">Approve</a>
                                <a href="?deny_id=<?= $r['loan_id'] ?>" class="btn btn-red">Deny</a>
                            <?php elseif ($r['status'] == 'issued'): ?>
                                <a href="?return_id=<?= $r['loan_id'] ?>" class="btn btn-red">Return</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            <?php endif; ?>
        </table>
    </div>
</div>

<script>
    const themeBtn = document.getElementById('themeBtn');
    const html = document.documentElement;

    const currentTheme = localStorage.getItem('nga-teacher-theme') || 'dark';
    applyTheme(currentTheme);

    themeBtn.onclick = () => {
        const theme = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        applyTheme(theme);
    };

    function applyTheme(t) {
        html.setAttribute('data-theme', t);
        themeBtn.innerText = t === 'dark' ? '🌙 Dark Mode' : '☀️ Light Mode';
        localStorage.setItem('nga-teacher-theme', t);
    }
</script>
</body>
</html>