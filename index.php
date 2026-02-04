<?php
session_start();
require_once 'db_connect.php';
require_once 'algorithm_functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$subject = $_GET['subject'] ?? null;

// Reset per subject change
if (!isset($_SESSION['last_subject']) || $_SESSION['last_subject'] !== $subject) {
    $_SESSION['algorithm_q'] = 0;
    $_SESSION['last_card_id'] = 0;
    $_SESSION['last_subject'] = $subject;

    // algorithm state
    unset($_SESSION['current_card']);
    unset($_SESSION['feedback']);
    unset($_SESSION['cycle_zero']);
    unset($_SESSION['cycle_partial']);
    unset($_SESSION['bootstrap_done']);
}

// -------------------------
// HANDLE POST FIRST
// -------------------------
if ($subject && $_SERVER['REQUEST_METHOD'] === 'POST') {

    // Answering a card
    if (isset($_POST['correct']) || isset($_POST['wrong'])) {
        $card_id = (int)($_POST['card_id'] ?? 0);
        $isCorrect = isset($_POST['correct']);

    
        $old_consecutive = 0;
        if (isset($_SESSION['current_card']) && (int)$_SESSION['current_card']['card_id'] === $card_id) {
            $old_consecutive = (int)($_SESSION['current_card']['consecutive_correct'] ?? 0);
        }

        // Increment question counter ONCE per answer
        $_SESSION['algorithm_q'] = ($_SESSION['algorithm_q'] ?? 0) + 1;

        $new_consecutive = updateProgress($conn, $user_id, $card_id, $isCorrect);

        $_SESSION['feedback'] = [
            'was_correct' => $isCorrect,
            'new_consecutive' => $new_consecutive,
            'old_consecutive' => $old_consecutive
        ];

     
        unset($_SESSION['current_card']);

        header("Location: index.php?subject=" . urlencode($subject));
        exit();
    }

  
    if (isset($_POST['next'])) {
        $_SESSION['algorithm_q'] = ($_SESSION['algorithm_q'] ?? 0) + 1;
        unset($_SESSION['current_card']);
        header("Location: index.php?subject=" . urlencode($subject));
        exit();
    }

    if (isset($_POST['prev'])) {
        $_SESSION['algorithm_q'] = max(0, ($_SESSION['algorithm_q'] ?? 0) - 1);
        unset($_SESSION['current_card']);
        header("Location: index.php?subject=" . urlencode($subject));
        exit();
    }
}

// -------------------------
// GET/RENDER: PICK OR REUSE CURRENT CARD
// -------------------------
$current = null;
$consecutive_correct = 0;

if ($subject) {
    if (!isset($_SESSION['current_card'])) {
        $_SESSION['current_card'] = getNextCard($conn, $user_id, $subject);
    }
    $current = $_SESSION['current_card'];

    if ($current) {
        $consecutive_correct = (int)($current['consecutive_correct'] ?? 0);
    }
}

$masteryColor = getMasteryColor($consecutive_correct);
$masteryText = getMasteryText($consecutive_correct);

$feedback = $_SESSION['feedback'] ?? null;
if ($feedback) unset($_SESSION['feedback']);
?>
<!DOCTYPE html>
<html>
<head>
<title>Flashcards</title>

<style>
body {
    font-family: Arial;
    background:#f4f6f8;
    text-align:center;
    padding:40px;
}

.top-bar {
    display:flex;
    justify-content:space-between;
    align-items:center;
}

.logout {
    background:#e53935;
    color:white;
    padding:8px 14px;
    border-radius:6px;
    text-decoration:none;
}

.subjects {
    display:flex;
    justify-content:center;
    gap:30px;
    margin-top:40px;
}

.subject-card {
    width:220px;
    height:160px;
    background:white;
    border-radius:16px;
    box-shadow:0 8px 20px rgba(0,0,0,0.15);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:22px;
    font-weight:bold;
    text-decoration:none;
    color:#333;
    transition: all 0.3s ease;
}

.subject-card:hover {
    transform: translateY(-5px);
    box-shadow:0 12px 25px rgba(0,0,0,0.2);
}

.flashcard {
    width:350px;
    height:200px;
    margin:40px auto;
    perspective:1000px;
}

.card {
    width:100%;
    height:100%;
    position:relative;
    transform-style:preserve-3d;
    transition:transform 0.6s;
}

.flashcard:hover .card {
    transform:rotateY(180deg);
}

.front, .back {
    position:absolute;
    width:100%;
    height:100%;
    backface-visibility:hidden;
    background:white;
    border-radius:12px;
    box-shadow:0 4px 10px rgba(0,0,0,0.15);
    padding:30px;
    display:flex;
    align-items:center;
    justify-content:center;
}

.back {
    transform:rotateY(180deg);
}

button {
    padding:10px 15px;
    margin:10px;
    border:none;
    border-radius:6px;
    color:white;
    cursor:pointer;
    font-weight:bold;
}

.mastery-badge {
    padding: 8px 15px;
    border-radius: 20px;
    color: white;
    font-weight: bold;
    margin: 20px auto;
    display: inline-block;
    box-shadow: 0 3px 6px rgba(0,0,0,0.1);
}

.feedback-box {
    padding: 12px 20px;
    border-radius: 8px;
    margin: 15px auto;
    font-weight: bold;
    max-width: 350px;
    border: 2px solid;
}

.feedback-correct {
    background: #d4edda;
    color: #155724;
    border-color: #c3e6cb;
}

.feedback-incorrect {
    background: #f8d7da;
    color: #721c24;
    border-color: #f5c6cb;
}

.algorithm-info {
    background: #e3f2fd;
    padding: 8px 15px;
    border-radius: 20px;
    margin: 10px auto;
    display: inline-block;
    font-size: 14px;
    color: #1565c0;
}
</style>
</head>

<body>

<div class="top-bar">
    <h1>Welcome, <?= htmlspecialchars($_SESSION['name']) ?></h1>
    <a class="logout" href="logout.php">Logout</a>
</div>

<?php if (!$subject): ?>

<h2>Pick a subject</h2>

<div class="subjects">
    <a href="index.php?subject=Maths" class="subject-card">Maths</a>
    <a href="index.php?subject=Physics" class="subject-card">Physics</a>
    <a href="index.php?subject=Computer%20Science" class="subject-card">Computer Science</a>
</div>

<?php elseif ($current): ?>

<h2><?= htmlspecialchars($subject) ?> Flashcards</h2>

<?php if ($feedback): ?>
    <div class="feedback-box <?= $feedback['was_correct'] ? 'feedback-correct' : 'feedback-incorrect'; ?>">
        <?= $feedback['was_correct'] ? '✅ Correct!' : '❌ Incorrect' ?>
        <br>
        <?php
            if ($feedback['old_consecutive'] >= 1 && $feedback['old_consecutive'] < 7) {
                echo "Streak: {$feedback['old_consecutive']} → {$feedback['new_consecutive']}";
            } elseif ($feedback['old_consecutive'] >= 7) {
                echo "Mastered streak: {$feedback['old_consecutive']} → {$feedback['new_consecutive']}";
            } else {
                echo "New streak: {$feedback['new_consecutive']}";
            }
        ?>
    </div>
<?php endif; ?>

<div class="mastery-badge" style="background: <?= $masteryColor ?>">
    <?= $masteryText ?> (<?= (int)$consecutive_correct ?> in a row)
</div>

<div class="algorithm-info">
    <?php
        $question_num = (int)($_SESSION['algorithm_q'] ?? 0);
        if (($question_num + 1) % 3 == 0) {
            echo "📌 Focus slot: Weak card (every 3rd question)";
        } else {
            echo "🔄 Mixed review";
        }
    ?>
</div>

<div class="flashcard">
    <div class="card">
        <div class="front">
            <h2><?= htmlspecialchars($current['keyword']) ?></h2>
        </div>
        <div class="back">
            <p><?= htmlspecialchars($current['definition']) ?></p>
        </div>
    </div>
</div>

<a href="progress.php">
    <button style="background:#7b1fa2;">📊 View Progress Charts</button>
</a>

<form method="POST">
    <input type="hidden" name="card_id" value="<?= (int)$current['card_id'] ?>">

    <button name="prev" style="background:#777;">⬅ Prev</button>
    <button name="correct" style="background:#2e7d32;">✅ Correct</button>
    <button name="wrong" style="background:#c62828;">❌ Wrong</button>
    <button name="next" style="background:#1976d2;">Next ➡</button>
</form>

<p>Question #<?= (int)(($_SESSION['algorithm_q'] ?? 0) + 1) ?></p>
<p><a href="index.php">⬅ Back to subjects</a></p>

<?php else: ?>

<p>No flashcards found for <?= htmlspecialchars($subject) ?>.</p>
<a href="index.php">⬅ Back to subjects</a>

<?php endif; ?>

</body>
</html>
