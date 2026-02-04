<?php
// algorithm.php
// REQUIRED with: require_once 'algorithm.php';
// session_start() must already be called in index.php

/* =========================================================
   MASTERY HELPERS (USED BY index.php)
   ========================================================= */

function getMasteryColor(int $streak): string {
    if ($streak >= 7) return '#116c74';   // Mastered
    if ($streak >= 1) return '#ff9800';   // Partial
    return '#f44336';                     // Not mastered
}

function getMasteryText(int $streak): string {
    if ($streak >= 7) return 'Mastered';
    if ($streak >= 1) return 'Partially Mastered';
    return 'Not Mastered';
}

/* =========================================================
   UPDATE USER PROGRESS
   RETURNS NEW STREAK (IMPORTANT)
   ========================================================= */

function updateProgress(mysqli $conn, int $user_id, int $card_id, bool $correct): int {

    $stmt = $conn->prepare("
        SELECT consecutive_correct
        FROM user_card_progress
        WHERE user_id = ? AND card_id = ?
    ");
    $stmt->bind_param("ii", $user_id, $card_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        // Existing record
        $newStreak = $correct ? ($row['consecutive_correct'] + 1) : 0;

        $update = $conn->prepare("
            UPDATE user_card_progress
            SET consecutive_correct = ?
            WHERE user_id = ? AND card_id = ?
        ");
        $update->bind_param("iii", $newStreak, $user_id, $card_id);
        $update->execute();
    } else {
        // New record
        $newStreak = $correct ? 1 : 0;

        $insert = $conn->prepare("
            INSERT INTO user_card_progress (user_id, card_id, consecutive_correct)
            VALUES (?, ?, ?)
        ");
        $insert->bind_param("iii", $user_id, $card_id, $newStreak);
        $insert->execute();
    }

    return $newStreak;
}

/* =========================================================
   CORE ALGORITHM – GET NEXT CARD
   ========================================================= */

function getNextCard(mysqli $conn, int $user_id, string $subject): ?array {

    // Reset algorithm state on subject change
    if (!isset($_SESSION['current_subject']) || $_SESSION['current_subject'] !== $subject) {
        $_SESSION['current_subject'] = $subject;
        $_SESSION['algorithm_q'] = 0;
        $_SESSION['last_card_id'] = 0;
        $_SESSION['cycle_zero'] = [];
        $_SESSION['cycle_partial'] = [];
        $_SESSION['bootstrap_done'] = false;
    }

    $q_num   = (int)($_SESSION['algorithm_q'] ?? 0);
    $last_id = (int)($_SESSION['last_card_id'] ?? 0);

    // Pull cards + progress
    $stmt = $conn->prepare("
        SELECT c.card_id, c.keyword, c.definition,
               IFNULL(u.consecutive_correct, 0) AS consecutive_correct
        FROM tbl_cards c
        LEFT JOIN user_card_progress u
          ON c.card_id = u.card_id AND u.user_id = ?
        WHERE c.subject = ?
    ");
    $stmt->bind_param("is", $user_id, $subject);
    $stmt->execute();
    $result = $stmt->get_result();

    $zero = [];
    $partial = [];
    $mastered = [];

    while ($row = $result->fetch_assoc()) {
        $streak = (int)$row['consecutive_correct'];

        if ($streak === 0) {
            $zero[] = $row;
        } elseif ($streak <= 6) {
            $partial[] = $row;
        } else {
            $mastered[] = $row;
        }
    }

    if (empty($zero) && empty($partial) && empty($mastered)) {
        return null;
    }

    // Helper: pick card with cycle protection
    $pickFromGroup = function(array $cards, string $cycleKey) use ($last_id) {
        if (empty($cards)) return null;

        $cycle = $_SESSION[$cycleKey] ?? [];

        $unshown = array_values(array_filter($cards, function($c) use ($cycle) {
            return !in_array((int)$c['card_id'], $cycle, true);
        }));

        if (empty($unshown)) {
            $_SESSION[$cycleKey] = [];
            $unshown = $cards;
        }

        $available = array_values(array_filter(
            $unshown,
            fn($c) => (int)$c['card_id'] !== $last_id
        ));
        if (empty($available)) $available = $unshown;

        $selected = $available[array_rand($available)];
        $_SESSION[$cycleKey][] = (int)$selected['card_id'];

        return $selected;
    };

    /* ================= BOOTSTRAP PHASE =================
       Show ALL zero-streak cards at least once
       =================================================== */

    if (!$_SESSION['bootstrap_done']) {
        if (!empty($zero)) {
            $card = $pickFromGroup($zero, 'cycle_zero');
            if ($card) {
                $_SESSION['last_card_id'] = (int)$card['card_id'];
                $_SESSION['algorithm_q']++;
                return $card;
            }
        }
        $_SESSION['bootstrap_done'] = true;
    }

    /* ================= NORMAL SCHEDULING ================= */

    // Every 3rd question → zero cards (if any)
    if ((($q_num + 1) % 3) === 0 && !empty($zero)) {
        $card = $pickFromGroup($zero, 'cycle_zero');
        if ($card) {
            $_SESSION['last_card_id'] = (int)$card['card_id'];
            $_SESSION['algorithm_q']++;
            return $card;
        }
    }

    // Otherwise partial cards
    if (!empty($partial)) {
        $card = $pickFromGroup($partial, 'cycle_partial');
        if ($card) {
            $_SESSION['last_card_id'] = (int)$card['card_id'];
            $_SESSION['algorithm_q']++;
            return $card;
        }
    }

    // Fallback to zero
    if (!empty($zero)) {
        $card = $pickFromGroup($zero, 'cycle_zero');
        if ($card) {
            $_SESSION['last_card_id'] = (int)$card['card_id'];
            $_SESSION['algorithm_q']++;
            return $card;
        }
    }

    // Finally mastered (no spam)
    if (!empty($mastered)) {
        $available = array_values(array_filter(
            $mastered,
            fn($c) => (int)$c['card_id'] !== $last_id
        ));
        if (empty($available)) $available = $mastered;

        $card = $available[array_rand($available)];
        $_SESSION['last_card_id'] = (int)$card['card_id'];
        $_SESSION['algorithm_q']++;
        return $card;
    }

    return null;
}