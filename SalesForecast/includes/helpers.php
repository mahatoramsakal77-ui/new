<?php

// =====================================================
// Small Generic Helpers
// =====================================================

/**
 * Build a status badge HTML span.
 */
function statusBadge($status)
{
    $status = $status ?: "N/A";
    $class = strtolower(str_replace(" ", "-", $status));

    return "<span class='status {$class}'>" . htmlspecialchars($status) . "</span>";
}

/**
 * Build pagination info text ("Showing 1 to 5 of 20 entries").
 */
function showingEntriesText($start, $end, $total)
{
    if ($total == 0) {
        return "No entries found";
    }

    return "Showing {$start} to {$end} of {$total} entries";
}

/**
 * Truncate text to a given length with ellipsis.
 */
function truncate($text, $length = 60)
{
    $text = trim((string) $text);

    if (strlen($text) <= $length) {
        return $text;
    }

    return substr($text, 0, $length) . "...";
}

/**
 * Simple average-growth based forecast for the next period.
 * Accepts an array of historical numeric values (oldest -> newest)
 * and returns a predicted next value.
 */
function projectNextValue(array $history)
{
    $history = array_values(array_filter($history, function ($v) {
        return $v !== null;
    }));

    $count = count($history);

    if ($count == 0) {
        return 0;
    }

    if ($count == 1) {
        return $history[0];
    }

    $growthRates = [];

    for ($i = 1; $i < $count; $i++) {
        if ($history[$i - 1] > 0) {
            $growthRates[] = ($history[$i] - $history[$i - 1]) / $history[$i - 1];
        }
    }

    $avgGrowth = count($growthRates) > 0
        ? array_sum($growthRates) / count($growthRates)
        : 0;

    // Clamp growth to a sane range so a single spike doesn't distort things
    $avgGrowth = max(-0.5, min($avgGrowth, 0.5));

    $lastValue = end($history);

    return round($lastValue * (1 + $avgGrowth), 2);
}

?>
