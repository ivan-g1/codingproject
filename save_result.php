<?php
include 'db_connect.php';

// Example POST data (replace this later with actual form or JS)
$user_id = 1; // The logged-in user
$card_id = 1; // The flashcard they answered
$correct_count = 3;
$wrong_count = 1;

// Insert or update existing record
$sql = "INSERT INTO tbl_Results (user_id, card_id, correct_count, wrong_count)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            correct_count = VALUES(correct_count),
            wrong_count = VALUES(wrong_count)";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iiii", $user_id, $card_id, $correct_count, $wrong_count);

if ($stmt->execute()) {
    echo "✅ Result saved successfully.";
} else {
    echo "❌ Error: " . $conn->error;
}

$stmt->close();
$conn->close();
?> 
