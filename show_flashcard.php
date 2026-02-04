<?php
include 'db_connect.php';

$sql = "SELECT card_id, keyword, definition, subject, topic FROM tbl_cards";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    echo "<h2>Flashcards</h2>";
    while($row = $result->fetch_assoc()) {
        echo "<div style='margin-bottom:10px;'>
                <strong>{$row['keyword']}</strong> - {$row['definition']}<br>
                <em>{$row['subject']} / {$row['topic']}</em><br>
                Card ID: {$row['card_id']}
              </div>";
    }
} else {
    echo "No flashcards found.";
}

$conn->close();
?>
