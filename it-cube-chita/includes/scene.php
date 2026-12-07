<?php
declare(strict_types=1);

/*
 * Hand-built evening landscape for the home hero: Chita's hills (сопки) with pines,
 * a lake with reflections and the lights of the town on the shore.
 * Colours come from CSS custom properties, so one SVG serves both themes.
 */

/** Smooth closed silhouette through ridge points (Catmull-Rom → cubic Bézier), filled down to $bottom. */
function scene_ridge(array $pts, float $bottom): string
{
    $d = sprintf('M%.1f %.1f', $pts[0][0], $pts[0][1]);
    $n = count($pts);
    for ($i = 0; $i < $n - 1; $i++) {
        $p0 = $pts[max(0, $i - 1)];
        $p1 = $pts[$i];
        $p2 = $pts[$i + 1];
        $p3 = $pts[min($n - 1, $i + 2)];
        $d .= sprintf(
            ' C%.1f %.1f %.1f %.1f %.1f %.1f',
            $p1[0] + ($p2[0] - $p0[0]) / 6, $p1[1] + ($p2[1] - $p0[1]) / 6,
            $p2[0] - ($p3[0] - $p1[0]) / 6, $p2[1] - ($p3[1] - $p1[1]) / 6,
            $p2[0], $p2[1]
        );
    }
    return $d . sprintf(' L%.1f %.1f L%.1f %.1fZ', $pts[$n - 1][0], $bottom, $pts[0][0], $bottom);
}

function scene_ridge_y(array $pts, float $x): float
{
    for ($i = 0; $i < count($pts) - 1; $i++) {
        [$x1, $y1] = $pts[$i];
        [$x2, $y2] = $pts[$i + 1];
        if ($x >= $x1 && $x <= $x2) {
            $t = ($x - $x1) / ($x2 - $x1);
            $t = $t * $t * (3 - 2 * $t);
            return $y1 + ($y2 - $y1) * $t;
        }
    }
    return (float) end($pts)[1];
}

/** Three-tier fir silhouette standing on (x, y). */
function scene_pine(float $x, float $y, float $h): string
{
    $w = $h * 0.3;
    $p = [
        [0, -1], [0.55, -0.62], [0.3, -0.62], [0.8, -0.32], [0.45, -0.32], [1, 0],
        [-1, 0], [-0.45, -0.32], [-0.8, -0.32], [-0.3, -0.62], [-0.55, -0.62],
    ];
    $d = '';
    foreach ($p as $i => [$u, $v]) {
        $d .= sprintf('%s%.1f %.1f', $i ? 'L' : 'M', $x + $u * $w, $y + $v * $h);
    }
    return $d . 'Z';
}

function scene_forest(array $ridge, float $from, float $to, int $count, float $hMin, float $hMax): string
{
    $d = '';
    for ($i = 0; $i < $count; $i++) {
        $x = $from + ($to - $from) * ($i + mt_rand(0, 80) / 100) / $count;
        $d .= scene_pine($x, scene_ridge_y($ridge, $x) + 4, $hMin + ($hMax - $hMin) * mt_rand(0, 100) / 100);
    }
    return $d;
}

function hero_scene(): string
{
    mt_srand(2112);
    $water = 600.0;
    $far = [[-40, 515], [90, 468], [210, 498], [330, 436], [470, 482], [600, 452], [720, 497], [860, 428], [1000, 470], [1130, 418], [1260, 466], [1380, 438], [1480, 478]];
    $hills = [[-40, 560], [140, 522], [300, 552], [460, 516], [640, 556], [800, 522], [980, 558], [1150, 524], [1320, 552], [1480, 532]];
    $shore = [[-40, 590], [120, 574], [260, 588], [420, 570], [560, 592], [720, 584], [880, 594], [1040, 578], [1200, 590], [1340, 574], [1480, 586]];
    $left = [[-40, 690], [110, 668], [250, 694], [370, 734], [470, 810]];
    $right = [[1030, 810], [1150, 726], [1290, 688], [1400, 700], [1480, 694]];
    $mirror = static fn (array $pts): array => array_map(static fn ($p) => [$p[0], 2 * $water - $p[1]], $pts);

    $stars = '';
    for ($i = 0; $i < 110; $i++) {
        $x = mt_rand(0, 1440);
        $y = (int) (pow(mt_rand(0, 1000) / 1000, 1.6) * 470);
        $r = 0.5 + mt_rand(0, 100) / 100 * (mt_rand(0, 9) ? 0.9 : 1.8);
        $class = mt_rand(0, 5) ? '' : ' class="tw" style="animation-delay:-' . mt_rand(0, 60) / 10 . 's"';
        $stars .= sprintf('<circle cx="%d" cy="%d" r="%.1f" opacity="%.2f"%s/>', $x, $y, $r, 0.35 + mt_rand(0, 65) / 100, $class);
    }

    $lights = '';
    $glints = '';
    for ($i = 0; $i < 46; $i++) {
        $x = 790 + mt_rand(0, 470);
        $y = scene_ridge_y($shore, $x) + mt_rand(2, 9);
        $lights .= sprintf('<circle cx="%d" cy="%.1f" r="%.1f"/>', $x, min($y, $water - 1), 0.9 + mt_rand(0, 12) / 10);
        if (mt_rand(0, 2)) {
            $glints .= sprintf('<rect x="%.1f" y="%d" width="1.6" height="%d" rx=".8"/>', $x - 0.8, (int) $water + 2, mt_rand(8, 30));
        }
    }

    $shimmer = '';
    for ($i = 0; $i < 46; $i++) {
        $y = $water + 8 + pow(mt_rand(0, 1000) / 1000, 1.4) * 190;
        $len = 14 + mt_rand(0, 80) * (($y - $water) / 190 + 0.4);
        $shimmer .= sprintf('<rect x="%d" y="%.1f" width="%.1f" height="1.4" rx=".7" opacity="%.2f"/>', mt_rand(0, 1400), $y, $len, 0.12 + mt_rand(0, 30) / 100);
    }

    $hillPath = scene_ridge($hills, $water + 4);
    $shorePath = scene_ridge($shore, $water + 4);
    $forest = scene_forest($shore, -20, 1460, 70, 9, 24);
    $leftForest = scene_forest($left, 0, 330, 9, 34, 70);
    $rightForest = scene_forest($right, 1150, 1440, 8, 34, 66);

    return '<svg class="hero-scene-art" viewBox="0 0 1440 800" preserveAspectRatio="xMidYMax slice" aria-hidden="true" focusable="false">'
        . '<defs>'
        . '<linearGradient id="sc-lake" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--sc-lake-a)"/><stop offset=".35" style="stop-color:var(--sc-lake-b)"/><stop offset="1" style="stop-color:var(--sc-lake-c)"/></linearGradient>'
        . '<radialGradient id="sc-moon" cx=".42" cy=".38" r=".7"><stop offset="0" style="stop-color:var(--sc-moon-a)"/><stop offset="1" style="stop-color:var(--sc-moon-b)"/></radialGradient>'
        . '<radialGradient id="sc-halo"><stop offset="0" style="stop-color:var(--sc-halo)" stop-opacity=".55"/><stop offset="1" style="stop-color:var(--sc-halo)" stop-opacity="0"/></radialGradient>'
        . '<linearGradient id="sc-fade" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#fff" stop-opacity=".9"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
        . '<mask id="sc-reflect"><rect x="0" y="' . $water . '" width="1440" height="200" fill="url(#sc-fade)"/></mask>'
        . '</defs>'
        . '<g class="sc-stars" data-depth="0.15">' . $stars . '</g>'
        . '<g class="sc-layer" data-depth="0.2"><circle cx="1215" cy="200" r="170" fill="url(#sc-halo)"/><circle class="sc-moon" cx="1215" cy="200" r="58" fill="url(#sc-moon)"/>'
        . '<path d="M1185 182a9 9 0 1 0 .1 0M1236 226a6 6 0 1 0 .1 0M1240 176a4 4 0 1 0 .1 0" style="fill:var(--sc-moon-b)" opacity=".35"/></g>'
        . '<g class="sc-layer" data-depth="0.3"><path d="' . scene_ridge($far, $water + 4) . '" style="fill:var(--sc-far)"/></g>'
        . '<g class="sc-layer" data-depth="0.45"><path d="' . $hillPath . '" style="fill:var(--sc-hills)"/></g>'
        . '<g class="sc-layer" data-depth="0.6"><path d="' . $shorePath . '" style="fill:var(--sc-shore)"/><path d="' . $forest . '" style="fill:var(--sc-shore)"/>'
        . '<g class="sc-lights" style="fill:var(--sc-light)">' . $lights . '</g></g>'
        . '<rect x="0" y="' . $water . '" width="1440" height="200" fill="url(#sc-lake)"/>'
        . '<g mask="url(#sc-reflect)" opacity=".42"><path d="' . scene_ridge($mirror($hills), $water - 4) . '" style="fill:var(--sc-hills)"/><path d="' . scene_ridge($mirror($shore), $water - 4) . '" style="fill:var(--sc-shore)"/></g>'
        . '<g class="sc-glints" style="fill:var(--sc-light)" opacity=".55">' . $glints . '</g>'
        . '<g class="sc-shimmer" style="fill:var(--sc-shimmer)">' . $shimmer . '</g>'
        . '<g class="sc-layer" data-depth="1"><path d="' . scene_ridge($left, 820) . '" style="fill:var(--sc-near)"/><path d="' . $leftForest . '" style="fill:var(--sc-near)"/>'
        . '<path d="' . scene_ridge($right, 820) . '" style="fill:var(--sc-near)"/><path d="' . $rightForest . '" style="fill:var(--sc-near)"/></g>'
        . '</svg>';
}

/** Floating island the robot stands on. */
function hero_island(): string
{
    mt_srand(77);
    $trees = scene_pine(52, 40, 34) . scene_pine(74, 44, 24) . scene_pine(338, 38, 30) . scene_pine(318, 44, 18);
    return '<svg class="island" viewBox="0 0 400 210" aria-hidden="true" focusable="false">'
        . '<defs><linearGradient id="is-rock" x1="0" y1="0" x2="0" y2="1"><stop offset="0" style="stop-color:var(--is-rock-a)"/><stop offset="1" style="stop-color:var(--is-rock-b)" stop-opacity=".0"/></linearGradient>'
        . '<linearGradient id="is-top" x1="0" y1="0" x2="1" y2="0"><stop offset="0" style="stop-color:var(--is-top-a)"/><stop offset="1" style="stop-color:var(--is-top-b)"/></linearGradient></defs>'
        . '<path d="M10 46C40 70 70 78 96 96 116 110 120 140 140 150 160 160 170 196 200 206 226 196 236 170 258 158 284 142 290 112 312 98 340 80 372 70 390 46Z" fill="url(#is-rock)"/>'
        . '<path d="M120 120l8 34M276 124l-6 26M200 150v34" style="stroke:var(--is-rock-a)" stroke-width="3" stroke-linecap="round" opacity=".6"/>'
        . '<ellipse cx="200" cy="46" rx="192" ry="30" fill="url(#is-top)"/>'
        . '<ellipse cx="200" cy="42" rx="180" ry="22" fill="none" style="stroke:var(--is-rim)" stroke-width="1.5" opacity=".7"/>'
        . '<path d="' . $trees . '" style="fill:var(--is-tree)"/>'
        . '</svg>';
}
