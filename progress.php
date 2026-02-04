<?php
session_start();
require_once 'db_connect.php';

/* 🔐 LOGIN PROTECTION */
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* 🔹 FUNCTION TO GET TOTAL AND MASTERED CARDS */
function getProgress($conn, $user_id, $subject) {
    // Total cards
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM tbl_cards WHERE subject = ?");
    $stmt->bind_param("s", $subject);
    $stmt->execute();
    $total = (int)$stmt->get_result()->fetch_assoc()['total'];

    // Mastered cards (correct_count >= 7)
    $stmt = $conn->prepare("
        SELECT COUNT(*) AS mastered
        FROM tbl_cards c
        LEFT JOIN user_card_progress u
        ON c.card_id = u.card_id AND u.user_id = ?
        WHERE c.subject = ? AND IFNULL(u.consecutive_correct,0) >= 7
    ");
    $stmt->bind_param("is", $user_id, $subject);
    $stmt->execute();
    $mastered = (int)$stmt->get_result()->fetch_assoc()['mastered'];

    return ['mastered' => $mastered, 'total' => $total];
}

// Get data for each subject
$subjects = ['Maths', 'Physics', 'Computer Science'];
$progress = [];
foreach ($subjects as $subject) {
    $progress[$subject] = getProgress($conn, $user_id, $subject);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Flashcard Progress</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: Arial; text-align: center; padding: 40px; }
        .chart-container { 
            display: inline-block; 
            margin: 30px; 
            width: 300px; 
            vertical-align: top;
        }
        .charts-wrapper {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
            margin-top: 30px;
        }
        canvas { display: block; margin: 0 auto; }
        h1 { margin-bottom: 20px; }
    </style>
</head>
<body>
<h1>Flashcard Progress</h1>
<a href="index.php">⬅ Back to subjects</a>

<div class="charts-wrapper">
<?php foreach ($progress as $subject => $data): ?>
    <?php
        $mastered = $data['mastered'];
        $total = $data['total'];
        $remaining = max($total - $mastered, 0);
        $percentage = $total > 0 ? round(($mastered / $total) * 100, 1) : 0;
        
        if ($total > 0 && $mastered == $total) {    
            $colors = ['#2e7d32', '#4caf50'];
        } else {    
            $colors = ['#2e7d32', '#c62828'];
        }
        $canvasId = 'chart_' . str_replace(' ', '_', strtolower($subject));
    ?>
    <div class="chart-container">
        <h2><?= htmlspecialchars($subject) ?></h2>
        <canvas id="<?= $canvasId ?>" width="250" height="250"></canvas>
        <p><strong><?= $mastered ?> / <?= $total ?></strong> cards mastered</p>
        <p><?= $percentage ?>% complete</p>
    </div>
<?php endforeach; ?>
</div>

<script>
// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    // Define chart data in a JavaScript object
    const chartData = {
        <?php foreach ($progress as $subject => $data): ?>
        <?php
            $mastered = $data['mastered'];
            $total = $data['total'];
            $remaining = max($total - $mastered, 0);
            $canvasId = 'chart_' . str_replace(' ', '_', strtolower($subject));
            if ($total > 0 && $mastered == $total) {
                $colors = "['#2e7d32', '#4caf50']";
            } else {
                $colors = "['#2e7d32', '#c62828']";
            }
        ?>
        '<?= $canvasId ?>': {
            data: [<?= $mastered ?>, <?= $remaining ?>],
            colors: <?= $colors ?>
        },
        <?php endforeach; ?>
    };
    
    // Create charts
    Object.keys(chartData).forEach(canvasId => {
        const ctx = document.getElementById(canvasId).getContext('2d');
        const data = chartData[canvasId];
        
        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: ['Mastered', 'Remaining'],
                datasets: [{
                    data: data.data,
                    backgroundColor: data.colors,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: false,
                plugins: {
                    legend: { 
                        position: 'bottom',
                        labels: {
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.label || '';
                                if (label) {
                                    label += ': ';
                                }
                                label += context.raw + ' cards';
                                return label;
                            }
                        }
                    }
                }
            }
        });
    });
});
</script>

</body>
</html>
