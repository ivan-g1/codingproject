<?php
include 'db_connect.php';

$sql = "
SELECT 
    u.name AS user_name,
    c.keyword AS flashcard,
    r.correct_count,
    r.wrong_count
FROM tbl_Results r
JOIN tbl_users u ON r.user_id = u.user_id
JOIN tbl_cards c ON r.card_id = c.card_id
ORDER BY u.name, c.keyword;
";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    echo "<h2>User Results</h2>";
    while($row = $result->fetch_assoc()) {
        echo "<div>
                <strong>{$row['user_name']}</strong> answered <em>{$row['flashcard']}</em><br>
                ✅ Correct: {$row['correct_count']} | ❌ Wrong: {$row['wrong_count']}
              </div><hr>";
    }
} else {
    echo "No results yet.";
}

$conn->close();
?>
