<?php
session_start();
require 'db.php';

// --- CORE SECURITY & LOGIC ---
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php"); exit();
}

$user_id = $_SESSION['user_id'];
$display_name = $_SESSION['full_name'] ?? 'Student';
$view = $_GET['view'] ?? 'menu';

// Extension Logic
if (isset($_GET['request_ext'])) {
    $pdo->prepare("UPDATE loans SET extension_requested = 1 WHERE loan_id = ? AND user_id = ?")
        ->execute([$_GET['request_ext'], $user_id]);
    header("Location: student_dashboard.php?view=my_requests"); exit();
}
?>

<!DOCTYPE html>
<html lang="en" data-theme="dark" data-animation="on">
<head>
    <meta charset="UTF-8">
    <title>NGA RoboLab | Student</title>
    <style>
        :root { 
            --primary-color: #d4001d; 
            --accent-glow: rgba(212, 0, 29, 0.4);
            --bg-body: #0f172a;
            --text-main: #ffffff;
            --glass-bg: rgba(255, 255, 255, 0.05);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        [data-theme="light"] {
            --bg-body: #f1f5f9;
            --text-main: #0f172a;
            --glass-bg: rgba(255, 255, 255, 0.7);
            --glass-border: rgba(0, 0, 0, 0.08);
        }

        /* --- AURORA MESH BACKGROUND --- */
        @keyframes aurora {
            0% { background-position: 0% 50%; transform: scale(1); }
            50% { background-position: 100% 50%; transform: scale(1.1); }
            100% { background-position: 0% 50%; transform: scale(1); }
        }

        .aurora-bg {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            z-index: -1; opacity: 0; transition: opacity 1s ease;
            background: linear-gradient(217deg, var(--primary-color), rgba(255,0,0,0) 70.71%),
                        linear-gradient(127deg, #0f172a, rgba(0,255,0,0) 70.71%),
                        linear-gradient(336deg, #1e293b, rgba(0,0,255,0) 70.71%);
            background-size: 200% 200%;
        }
        [data-animation="on"] .aurora-bg { opacity: 0.6; animation: aurora 15s ease-in-out infinite; }

        body { margin: 0; font-family: 'Segoe UI', sans-serif; color: var(--text-main); height: 100vh; display: flex; overflow: hidden; background-color: var(--bg-body); transition: 0.5s ease; }

        /* --- SIDEBAR --- */
        .sidebar { width: 260px; background: rgba(0,0,0,0.3); backdrop-filter: blur(25px); border-right: 1px solid var(--glass-border); padding: 30px 20px; display: flex; flex-direction: column; z-index: 100; }
        .sidebar h2 { color: var(--primary-color); text-shadow: 0 0 15px var(--accent-glow); margin-bottom: 30px; }
        .sidebar a { display: block; color: #94a3b8; text-decoration: none; padding: 12px; border-radius: 12px; margin-bottom: 8px; transition: 0.3s; }
        .sidebar a:hover, .sidebar a.active { background: var(--glass-bg); color: white; transform: translateX(5px); border: 1px solid var(--glass-border); }

        /* --- PREMIUM HOVER CARDS --- */
        .main-content { flex: 1; padding: 40px; overflow-y: auto; display: flex; gap: 30px; }
        .card { 
            background: var(--glass-bg); backdrop-filter: blur(20px); border: 1px solid var(--glass-border); 
            border-radius: 20px; padding: 25px; margin-bottom: 15px; 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
            position: relative; overflow: hidden;
        }
        
        /* The Hover Effect */
        .card:hover { 
            transform: translateY(-5px) scale(1.02); 
            border-color: var(--primary-color); 
            box-shadow: 0 15px 30px var(--accent-glow); 
            background: rgba(255, 255, 255, 0.08);
        }

        /* Form Inputs */
        .order-input { width: 100%; margin-bottom: 12px; padding: 12px; border-radius: 12px; border: 1px solid var(--glass-border); background: rgba(0,0,0,0.2); color: white; transition: 0.3s; }
        .order-input:focus { outline: none; border-color: var(--primary-color); background: rgba(0,0,0,0.4); box-shadow: 0 0 10px var(--accent-glow); }

        .submit-btn { 
            width: 100%; background: var(--primary-color); color: white; border: none; padding: 18px; 
            border-radius: 15px; font-weight: bold; cursor: pointer; transition: 0.4s; 
            box-shadow: 0 5px 15px var(--accent-glow); 
        }
        .submit-btn:hover { transform: scale(1.05); box-shadow: 0 8px 25px var(--accent-glow); filter: brightness(1.2); }

        .settings-panel { margin-top: auto; padding-top: 20px; border-top: 1px solid var(--glass-border); }
        .set-btn { width: 100%; padding: 10px; border-radius: 10px; border: 1px solid var(--glass-border); background: var(--glass-bg); color: white; cursor: pointer; margin-bottom: 10px; font-size: 11px; transition: 0.3s; }
        .set-btn:hover { border-color: var(--primary-color); background: rgba(255,255,255,0.1); }
    </style>
</head>
<body>

<div class="aurora-bg"></div>

<div class="sidebar">
    <h2>NGA LAB</h2>
    <nav>
        <a href="?view=menu" class="<?= $view == 'menu' ? 'active' : '' ?>">🏠 Inventory</a>
        <a href="?view=my_requests" class="<?= $view == 'my_requests' ? 'active' : '' ?>">📋 My Requests</a>
        <a href="logout.php" style="color:#ef4444;">Sign Out</a>
    </nav>

    <div class="settings-panel">
        <button id="themeBtn" class="set-btn">🌙 Dark Mode</button>
        <button id="animBtn" class="set-btn">✨ Animations: On</button>
        <div style="display:flex; justify-content:space-between; align-items:center; background:var(--glass-bg); padding:10px; border-radius:12px; border:1px solid var(--glass-border);">
            <span style="font-size:10px; font-weight:bold;">Accent</span>
            <input type="color" id="colorPicker" style="border:none; width:22px; height:22px; background:none; cursor:pointer;">
        </div>
    </div>
</div>

<div class="main-content">
    <?php if ($view == 'my_requests'): ?>
        <div style="flex: 1;">
            <h2>Order History</h2>
            <?php
            $stmt = $pdo->prepare("SELECT l.*, e.item_name FROM loans l JOIN equipment e ON l.item_id = e.item_id WHERE l.user_id = ? ORDER BY l.request_date DESC");
            $stmt->execute([$user_id]);
            foreach ($stmt->fetchAll() as $r): ?>
                <div class="card">
                    <strong><?= htmlspecialchars($r['item_name']) ?></strong> (x<?= $r['quantity_requested'] ?>)<br>
                    <small style="color: #94a3b8;">Status: <?= strtoupper($r['status']) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div style="flex: 1;">
            <h2>Equipment Menu</h2>
            <form action="process_request.php" method="POST">
                <?php foreach ($pdo->query("SELECT * FROM equipment ORDER BY item_name ASC")->fetchAll() as $item): ?>
                <div class="card" style="display:flex; justify-content:space-between; align-items:center;">
                    <div><strong><?= htmlspecialchars($item['item_name']) ?></strong><br><small style="color:var(--primary-color); font-weight:bold;"><?= $item['available_quantity'] ?> in stock</small></div>
                    <div style="display:flex; gap:12px; align-items:center;">
                        <input type="number" name="qty[<?= $item['item_id'] ?>]" value="0" style="width:45px; background:rgba(0,0,0,0.3); color:white; border:1px solid var(--glass-border); border-radius:8px; text-align:center; padding:5px;">
                        <input type="checkbox" name="item_ids[]" value="<?= $item['item_id'] ?>" style="width:20px; height:20px; accent-color:var(--primary-color);">
                    </div>
                </div>
                <?php endforeach; ?>
        </div>

        <div style="width: 380px;">
            <div class="card" style="position: sticky; top: 0;">
                <h3 style="color:var(--primary-color); margin-top:0;">Request Summary</h3>
                <input type="text" name="student_name" placeholder="Full Name" class="order-input" required>
                <input type="text" name="student_grade" placeholder="Grade / Class" class="order-input" required>
                <input type="text" name="project_name" placeholder="Project Name" class="order-input" required>
                <input type="date" name="return_date" class="order-input" required min="<?= date('Y-m-d') ?>">
                <button type="submit" class="submit-btn">SUBMIT REQUEST</button>
            </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<script>
    const themeBtn = document.getElementById('themeBtn');
    const animBtn = document.getElementById('animBtn');
    const colorPicker = document.getElementById('colorPicker');
    const html = document.documentElement;

    const config = {
        theme: localStorage.getItem('pref-theme') || 'dark',
        color: localStorage.getItem('pref-color') || '#d4001d',
        animation: localStorage.getItem('pref-anim') || 'on'
    };

    function init() {
        applyTheme(config.theme);
        applyColor(config.color);
        applyAnim(config.animation);
        colorPicker.value = config.color;
    }

    themeBtn.onclick = () => applyTheme(html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
    animBtn.onclick = () => applyAnim(html.getAttribute('data-animation') === 'on' ? 'off' : 'on');
    colorPicker.oninput = (e) => applyColor(e.target.value);

    function applyTheme(t) { html.setAttribute('data-theme', t); themeBtn.innerText = t === 'dark' ? '🌙 Dark Mode' : '☀️ Light Mode'; localStorage.setItem('pref-theme', t); }
    function applyAnim(s) { html.setAttribute('data-animation', s); animBtn.innerText = s === 'on' ? '✨ Animations: On' : '✨ Animations: Off'; localStorage.setItem('pref-anim', s); }
    function applyColor(c) { 
        html.style.setProperty('--primary-color', c); 
        localStorage.setItem('pref-color', c);
        const r = parseInt(c.slice(1,3), 16), g = parseInt(c.slice(3,5), 16), b = parseInt(c.slice(5,7), 16);
        html.style.setProperty('--accent-glow', `rgba(${r},${g},${b},0.4)`);
    }

    init();
</script>
</body>
</html>