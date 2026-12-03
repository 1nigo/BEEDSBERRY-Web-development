<?php
// includes/pricing.php

function calculate_price(PDO $pdo, string $series, int $layers, string $beads, string $letters = ''): float
{
    $stmt = $pdo->prepare('SELECT * FROM series WHERE LOWER(name) = LOWER(?) OR LOWER(slug) = LOWER(?) LIMIT 1');
    $stmt->execute([trim($series), trim($series)]);
    $s = $stmt->fetch();

    $bStmt = $pdo->prepare('SELECT extra_price FROM bead_types WHERE LOWER(name) = LOWER(?) LIMIT 1');
    $bStmt->execute([trim($beads)]);
    $b = $bStmt->fetch();

    if (!$s || !$b) {
        return 0.00;
    }

    if ($layers <= 3)      $base = (float)$s['base_3_price'];
    elseif ($layers === 4) $base = (float)$s['base_4_price'];
    elseif ($layers === 5) $base = (float)$s['base_5_price'];
    else                   $base = (float)$s['base_5_price'] + (($layers - 5) * (float)$s['extra_layer_price']);

    $letterTotal = mb_strlen(trim($letters)) * (float)$s['letter_price'];

    return round($base + (float)$b['extra_price'] + $letterTotal, 2);
}