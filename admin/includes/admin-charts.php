<?php
/**
 * Shared, dependency-free chart helpers used across the CRM dashboard --
 * no Chart.js or any external library anywhere in this codebase. Donut
 * charts render via CSS conic-gradient(); trend lines render via an
 * inline SVG <polyline>, with these two helpers only computing the
 * numbers each needs.
 */

/** Turns COUNT(*)-per-group rows into conic-gradient segments. */
function crm_donut_segments(array $rows, int $total, array $colors, string $labelKey = 'label'): array
{
    if ($total === 0) { return []; }
    $segments = [];
    $cumulative = 0;
    foreach ($rows as $i => $row) {
        $pct = ((int) $row['c'] / $total) * 100;
        $segments[] = [
            'label' => $row[$labelKey] ?: 'Unspecified',
            'count' => (int) $row['c'],
            'pct' => round($pct, 1),
            'start' => round($cumulative, 3),
            'color' => $colors[$i % count($colors)],
        ];
        $cumulative += $pct;
    }
    return $segments;
}

/** Builds the conic-gradient() CSS value string from crm_donut_segments() output. */
function crm_conic_gradient(array $segments): string
{
    if (!$segments) { return 'var(--c-bg)'; }
    $parts = [];
    foreach ($segments as $seg) {
        $parts[] = "{$seg['color']} {$seg['start']}% " . round($seg['start'] + $seg['pct'], 3) . '%';
    }
    return 'conic-gradient(' . implode(', ', $parts) . ')';
}

/** Maps a numeric series onto SVG viewBox coordinates for a <polyline points="...">. */
function crm_sparkline_points(array $series, int $max, int $width, int $height): string
{
    $count = count($series);
    if ($count < 2) { return ''; }
    $points = [];
    foreach ($series as $i => $v) {
        $x = round($i / ($count - 1) * $width);
        $y = round($height - ($v / $max) * $height);
        $points[] = "$x,$y";
    }
    return implode(' ', $points);
}
