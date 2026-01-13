<?php
session_start();
require 'db.php';

// 1. Security Check
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    die("Access Denied.");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $user_id = $_SESSION['user_id'];
    $s_name  = $_POST['student_name'];
    $s_grade = $_POST['student_grade'];
    $p_name  = $_POST['project_name'];
    $r_date  = $_POST['return_date'];
    
    // Arrays sent from the Marriott-style form
    $selected_items = $_POST['item_ids'] ?? []; 
    $item_quantities = $_POST['qty'] ?? []; 

    if (empty($selected_items)) {
        echo "<script>alert('Please select at least one item!'); window.history.back();</script>";
        exit();
    }

    try {
        $pdo->beginTransaction();

        // 2. Create the Project
        $p_stmt = $pdo->prepare("INSERT INTO projects (user_id, project_name) VALUES (?, ?)");
        $p_stmt->execute([$user_id, $p_name]);
        $project_id = $pdo->lastInsertId();

        // 3. Prepare Loan Statement
        $l_stmt = $pdo->prepare("INSERT INTO loans (user_id, project_id, item_id, quantity_requested, expected_return_date, student_name_input, student_grade, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')");

        // 4. Loop through only the CHECKED items
        foreach ($selected_items as $item_id) {
            // Match the quantity input to this specific item ID
            $qty = isset($item_quantities[$item_id]) ? (int)$item_quantities[$item_id] : 1;
            
            if ($qty > 0) {
                $l_stmt->execute([$user_id, $project_id, $item_id, $qty, $r_date, $s_name, $s_grade]);
            }
        }

        $pdo->commit();
        echo "<script>alert('Order Submitted Successfully!'); window.location='student_dashboard.php';</script>";
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Error processing order: " . $e->getMessage());
    }
}
?>