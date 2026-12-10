<?php
// includes/pricing.php

function calculate_price(PDO $pdo, string $series, int $layers, string $beads = '', string $letters = ''): float
{
    $stmt = $pdo->prepare('SELECT MIN(price) FROM products WHERE series = ? AND is_active = 1');
    $stmt->execute([$series]);
    $basePrice = $stmt->fetchColumn();

    if ($basePrice === false || $basePrice === null) {
        return 0.0;
    }

    $layerFee      = 10.00;
    $letterFee     = 0.25;
    $clampedLayers = max(3, min(12, $layers));
    $letterCount   = preg_match_all('/./us', trim($letters));

    $customization = max(0, $clampedLayers - 3) * $layerFee + (max(0, $letterCount) * $letterFee);

    return round((float)$basePrice + $customization, 2);
}
