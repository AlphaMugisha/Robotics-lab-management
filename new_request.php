<?php
session_start();
require 'db.php';

// 1. Security Check: Must be a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// 2. Critical Fix: Verify if the user ID in the session actually exists in the DB
$checkUser = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ?");
$checkUser->execute([$user_id]);
if (!$checkUser->fetch()) {
    // If the database was reset, the old session ID is invalid. Force logout to fix.
    session_destroy();
    header("Location: login.php?error=invalid_session");
    exit();
}

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo->beginTransaction();

        $s_name = $_POST['student_name'];
        $s_grade = $_POST['student_grade'];
        $p_name = $_POST['project_name'];
        $p_desc = $_POST['project_description'];
        $r_date = $_POST['return_date'];

        // Create the Project entry
        $p_stmt = $pdo->prepare("INSERT INTO projects (user_id, project_name, project_description) VALUES (?, ?, ?)");
        $p_stmt->execute([$user_id, $p_name, $p_desc]);
        $project_id = $pdo->lastInsertId();

        // Loop through and insert each requested item
        $l_stmt = $pdo->prepare("INSERT INTO loans (user_id, project_id, item_id, quantity_requested, expected_return_date, student_name_input, student_grade, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");
        
        foreach ($_POST['items'] as $idx => $item_id) {
            $qty = $_POST['quantities'][$idx];
            if (!empty($item_id) && $qty > 0) {
                $l_stmt->execute([$user_id, $project_id, $item_id, $qty, $r_date, $s_name, $s_grade]);
            }
        }

        $pdo->commit();
        echo "<script>alert('Success! Request sent to teacher.'); window.location='student_dashboard.php';</script>";
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Fatal Error: " . $e->getMessage());
    }
}

// Fetch available equipment for the dropdown
$equipment = $pdo->query("SELECT * FROM equipment WHERE available_quantity > 0 ORDER BY item_name ASC")->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Borrow Equipment | RoboLab</title>
    <style>
        :root { --primary: #2563eb; --dark: #0f172a; }
        body { font-family: 'Segoe UI', sans-serif; background: #f1f5f9; margin: 0; display: flex; }
        .sidebar { width: 250px; height: 100vh; background: var(--dark); color: white; padding: 20px; position: fixed; }
        .main { margin-left: 250px; padding: 40px; width: 100%; }
        .container { max-width: 700px; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .row { display: flex; gap: 10px; margin-bottom: 15px; }
        input, select, textarea { width: 100%; padding: 12px; border: 1px solid #cbd5e1; border-radius: 8px; box-sizing: border-box; }
        label { font-weight: bold; color: #334155; display: block; margin-bottom: 5px; }
        .btn { background: var(--primary); color: white; border: none; padding: 12px 20px; border-radius: 8px; cursor: pointer; font-weight: bold; width: 100%; }
        .btn-add { background: #10b981; width: auto; margin-bottom: 20px; }
        .item-row { background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px dashed #cbd5e1; margin-bottom: 10px; }
    </style>
</head>
<body>

<div class="sidebar">
    <h2>🤖 RoboLab</h2>
    <p style="color: #94a3b8;">Student Portal</p>
    <hr style="border:0.5px solid #1e293b; margin: 20px 0;">
    <a href="student_dashboard.php" style="color: white; text-decoration: none;">🏠 Dashboard</a>
</div>

<div class="main">
    <div class="container">
        <h2>Request Materials</h2>
        <form method="POST" id="requestForm">
            <div class="row">
                <div style="flex:1;">
                    <label>Your Name</label>
                    <input type="text" name="student_name" placeholder="Full Name" required>
                </div>
                <div style="flex:1;">
                    <label>Grade / Class</label>
                    <input type="text" name="student_grade" placeholder="e.g. Grade 10-B" required>
                </div>
            </div>

            <label>Project Name</label>
            <input type="text" name="project_name" placeholder="e.g. Line Follower Robot" required>
            
            <label>Project Description</label>
            <textarea name="project_description" rows="2" placeholder="Describe what you are building..."></textarea>

            <label>Select Materials</label>
            <div id="item-list">
                <div class="row item-row">
                    <select name="items[]" required style="flex:3;">
                        <option value="">-- Choose Equipment --</option>
                        <?php foreach ($equipment as $e): ?>
                            <option value="<?= $e['item_id'] ?>"><?= htmlspecialchars($e['item_name']) ?> (<?= $e['available_quantity'] ?> left)</option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="quantities[]" value="1" min="1" style="flex:1;">
                </div>
            </div>
            
            <button type="button" class="btn btn-add" onclick="addItem()">+ Add More Items</button>

            <label>Expected Return Date</label>
            <input type="date" name="return_date" min="<?= date('Y-m-d') ?>" required>
            
            <button type="submit" class="btn" style="margin-top:20px;">Submit Request to Teacher</button>
        </form>
    </div>
</div>

<script>
function addItem() {
    const container = document.getElementById('item-list');
    const firstRow = container.querySelector('.item-row');
    const newRow = firstRow.cloneNode(true);
    newRow.querySelector('select').selectedIndex = 0;
    newRow.querySelector('input').value = 1;
    container.appendChild(newRow);
}
</script>

</body>
</html>