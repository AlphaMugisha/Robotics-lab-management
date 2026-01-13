<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php"); exit();
}

// Get the specific loan details
if (!isset($_GET['loan_id'])) {
    header("Location: teacher_dashboard.php"); exit();
}

$loan_id = $_GET['loan_id'];
$stmt = $pdo->prepare("SELECT l.*, e.item_name FROM loans l JOIN equipment e ON l.item_id = e.item_id WHERE l.loan_id = ?");
$stmt->execute([$loan_id]);
$loan = $stmt->fetch();

if (!$loan) { die("Request not found."); }

// Final Approval Logic
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $due_date = $_POST['due_date'];

    // Subtract stock
    $pdo->prepare("UPDATE equipment SET available_quantity = available_quantity - ? WHERE item_id = ?")
        ->execute([$loan['quantity_requested'], $loan['item_id']]);

    // Update loan status and due date
    $pdo->prepare("UPDATE loans SET status = 'issued', due_date = ? WHERE loan_id = ?")
        ->execute([$due_date, $loan_id]);

    header("Location: teacher_dashboard.php?view=requests");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Set Deadline | RoboLab</title>
    <style>
        :root { --marriott-red: #d4001d; --dark-navy: #0f172a; --light-bg: #f8fafc; }
        body { font-family: 'Segoe UI', sans-serif; background: var(--light-bg); display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        
        .deadline-card {
            background: white; padding: 40px; border-radius: 24px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1); width: 100%; max-width: 450px;
            text-align: center; border: 1px solid #e2e8f0;
            animation: fadeInUp 0.5s ease;
        }

        @keyframes fadeInUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        .item-info { background: #fdf2f2; padding: 20px; border-radius: 15px; margin-bottom: 25px; border-left: 5px solid var(--marriott-red); text-align: left; }
        
        label { display: block; font-weight: bold; margin-bottom: 10px; color: #64748b; font-size: 14px; text-transform: uppercase; }
        
        .date-input { width: 100%; padding: 15px; border-radius: 12px; border: 2px solid #f1f5f9; font-size: 16px; margin-bottom: 25px; transition: 0.3s; box-sizing: border-box; }
        .date-input:focus { border-color: var(--marriott-red); outline: none; box-shadow: 0 0 10px rgba(212, 0, 29, 0.1); }

        .btn-container { display: flex; gap: 10px; }
        .btn { flex: 1; padding: 15px; border-radius: 12px; font-weight: bold; cursor: pointer; border: none; transition: 0.3s; text-decoration: none; font-size: 14px; }
        .btn-confirm { background: var(--marriott-red); color: white; }
        .btn-cancel { background: #f1f5f9; color: #64748b; }
        .btn:hover { transform: translateY(-2px); opacity: 0.9; }
    </style>
</head>
<body>

<div class="deadline-card">
    <h2 style="margin-top:0;">Set Return Deadline</h2>
    <p style="color: #64748b; margin-bottom: 25px;">Please specify when the student must return the materials.</p>

    <div class="item-info">
        <div style="font-size: 12px; color: #b91c1c; font-weight: bold;">ORDER FOR: <?= htmlspecialchars($loan['student_name_input']) ?></div>
        <div style="font-size: 18px; font-weight: bold; margin-top: 5px;">
            <?= htmlspecialchars($loan['item_name']) ?> <span style="color: #64748b;">(x<?= $loan['quantity_requested'] ?>)</span>
        </div>
    </div>

    <form method="POST">
        <label>Return Due Date</label>
        <input type="date" name="due_date" class="date-input" required min="<?= date('Y-m-d') ?>">
        
        <div class="btn-container">
            <a href="teacher_dashboard.php" class="btn btn-cancel">Cancel</a>
            <button type="submit" class="btn btn-confirm">Confirm Approval</button>
        </div>
    </form>
</div>

</body>
</html>