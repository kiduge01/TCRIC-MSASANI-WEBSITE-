<?php
/** Draws a QR code as an SVG picture, on this server. Follows ISO/IEC 18004: bytes, error correction level M, versions 1 to 10 (up to 213 characters). */
declare(strict_types=1);

function qr_svg(string $text): string
{
    $eccLen = [1 => 10, 16, 26, 18, 24, 16, 18, 22, 22, 26]; // check bytes in each block, by version
    $blocks = [1 => 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];
    $aligns = [1 => [], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];

    // The smallest version that holds the text
    for ($v = 1; ; $v++) {
        if ($v > 10) {
            return '';
        }
        $n = count($aligns[$v]);
        $raw = intdiv((16 * $v + 128) * $v + 64 - ($n ? (25 * $n - 10) * $n - 55 : 0) - ($v >= 7 ? 36 : 0), 8);
        $room = $raw - $eccLen[$v] * $blocks[$v];
        $lenBits = $v < 10 ? 8 : 16;
        if (4 + $lenBits + 8 * strlen($text) <= 8 * $room) {
            break;
        }
    }

    // Data bytes: mode, length, text, end mark, padding
    $bits = '0100' . str_pad(decbin(strlen($text)), $lenBits, '0', STR_PAD_LEFT);
    foreach (str_split($text) as $c) {
        $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    }
    $bits .= str_repeat('0', min(4, 8 * $room - strlen($bits)));
    $bits = str_pad($bits, (int) ceil(strlen($bits) / 8) * 8, '0');
    $data = array_map('bindec', str_split($bits, 8));
    for ($p = 0xEC; count($data) < $room; $p ^= 0xEC ^ 0x11) {
        $data[] = $p;
    }

    // Reed-Solomon check bytes for each block
    $mul = static function (int $a, int $b): int {
        for ($r = 0, $i = 7; $i >= 0; $i--) {
            $r = ($r << 1) ^ (($r >> 7) * 0x11D);
            $r ^= (($b >> $i) & 1) * $a;
        }
        return $r;
    };
    $deg = $eccLen[$v];
    $gen = array_fill(0, $deg, 0);
    $gen[$deg - 1] = 1;
    for ($i = 0, $root = 1; $i < $deg; $i++, $root = $mul($root, 2)) {
        for ($j = 0; $j < $deg; $j++) {
            $gen[$j] = $mul($gen[$j], $root) ^ ($gen[$j + 1] ?? 0);
        }
    }
    $short = $blocks[$v] - $raw % $blocks[$v];
    $size = intdiv($raw, $blocks[$v]) - $deg;
    $parts = $checks = [];
    for ($i = 0, $at = 0; $i < $blocks[$v]; $i++) {
        $len = $size + ($i < $short ? 0 : 1);
        $parts[] = $block = array_slice($data, $at, $len);
        $at += $len;
        $rem = array_fill(0, $deg, 0);
        foreach ($block as $b) {
            $f = $b ^ array_shift($rem);
            $rem[] = 0;
            foreach ($gen as $j => $g) {
                $rem[$j] ^= $mul($g, $f);
            }
        }
        $checks[] = $rem;
    }
    $all = '';
    foreach ([[$parts, $size + 1], [$checks, $deg]] as [$set, $max]) {
        for ($j = 0; $j < $max; $j++) {
            foreach ($set as $block) {
                $all .= isset($block[$j]) ? str_pad(decbin($block[$j]), 8, '0', STR_PAD_LEFT) : '';
            }
        }
    }

    // Fixed patterns. $fix marks squares that hold no data.
    $w = 4 * $v + 17;
    $m = $fix = array_fill(0, $w, array_fill(0, $w, 0));
    $put = static function (int $x, int $y, int $on) use (&$m, &$fix, $w): void {
        if ($x >= 0 && $y >= 0 && $x < $w && $y < $w) {
            $m[$y][$x] = $on;
            $fix[$y][$x] = 1;
        }
    };
    for ($i = 0; $i < $w; $i++) {
        $put(6, $i, 1 - $i % 2);
        $put($i, 6, 1 - $i % 2);
    }
    foreach ([[3, 3], [$w - 4, 3], [3, $w - 4]] as [$cx, $cy]) {
        for ($y = -4; $y <= 4; $y++) {
            for ($x = -4; $x <= 4; $x++) {
                $d = max(abs($x), abs($y));
                $put($cx + $x, $cy + $y, $d !== 2 && $d !== 4 ? 1 : 0);
            }
        }
    }
    $last = count($aligns[$v]) - 1;
    foreach ($aligns[$v] as $a => $cx) {
        foreach ($aligns[$v] as $b => $cy) {
            if (($a === 0 && ($b === 0 || $b === $last)) || ($a === $last && $b === 0)) {
                continue; // a corner square is there already
            }
            for ($y = -2; $y <= 2; $y++) {
                for ($x = -2; $x <= 2; $x++) {
                    $put($cx + $x, $cy + $y, max(abs($x), abs($y)) !== 1 ? 1 : 0);
                }
            }
        }
    }
    if ($v >= 7) {
        for ($rem = $v, $i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        for ($i = 0, $info = $v << 12 | $rem; $i < 18; $i++) {
            $put($w - 11 + $i % 3, intdiv($i, 3), $info >> $i & 1);
            $put(intdiv($i, 3), $w - 11 + $i % 3, $info >> $i & 1);
        }
    }
    $format = static function (int $mask) use ($put, $w): void {
        for ($rem = $mask, $i = 0; $i < 10; $i++) { // level M is written as 00 in front of the mask number
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $f = ($mask << 10 | $rem) ^ 0x5412;
        for ($i = 0; $i < 15; $i++) {
            $on = $f >> $i & 1;
            $i < 6 ? $put(8, $i, $on) : ($i < 8 ? $put(8, $i + 1, $on) : $put($i === 8 ? 7 : 14 - $i, 8, $on));
            $i < 8 ? $put($w - 1 - $i, 8, $on) : $put(8, $w - 15 + $i, $on);
        }
        $put(8, $w - 8, 1);
    };
    $format(0);

    // Data, in two-wide columns from the right, up and down
    for ($i = 0, $right = $w - 1; $right >= 1; $right -= 2) {
        $right = $right === 6 ? 5 : $right;
        for ($k = 0; $k < $w; $k++) {
            $y = (($right + 1) & 2) === 0 ? $w - 1 - $k : $k;
            foreach ([$right, $right - 1] as $x) {
                if (!$fix[$y][$x]) {
                    $m[$y][$x] = (int) ($all[$i++] ?? 0);
                }
            }
        }
    }

    // Of the eight masks, keep the one that is easiest to scan
    $rules = [
        static fn($x, $y) => ($x + $y) % 2, static fn($x, $y) => $y % 2, static fn($x, $y) => $x % 3, static fn($x, $y) => ($x + $y) % 3,
        static fn($x, $y) => (intdiv($x, 3) + intdiv($y, 2)) % 2, static fn($x, $y) => $x * $y % 2 + $x * $y % 3,
        static fn($x, $y) => ($x * $y % 2 + $x * $y % 3) % 2, static fn($x, $y) => (($x + $y) % 2 + $x * $y % 3) % 2,
    ];
    $plain = $m;
    $best = PHP_INT_MAX;
    $pick = [];
    foreach ($rules as $mask => $rule) {
        $m = $plain;
        $format($mask);
        for ($y = 0; $y < $w; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if (!$fix[$y][$x] && $rule($x, $y) === 0) {
                    $m[$y][$x] ^= 1;
                }
            }
        }
        $rows = array_map('implode', $m);
        $cols = array_map(static fn($x) => implode('', array_column($m, $x)), array_keys($m));
        $bad = 0;
        foreach ([...$rows, ...$cols] as $line) {
            preg_match_all('/0{5,}|1{5,}/', $line, $runs);
            foreach ($runs[0] as $run) {
                $bad += strlen($run) - 2;
            }
            $bad += 40 * preg_match_all('/(?=00001011101|10111010000)/', $line);
        }
        for ($y = 1; $y < $w; $y++) {
            for ($x = 1; $x < $w; $x++) {
                $bad += in_array($m[$y][$x] + $m[$y - 1][$x] + $m[$y][$x - 1] + $m[$y - 1][$x - 1], [0, 4], true) ? 3 : 0;
            }
        }
        $bad += 10 * (int) floor(abs(substr_count(implode('', $rows), '1') * 100 / ($w * $w) - 50) / 5);
        if ($bad < $best) {
            $best = $bad;
            $pick = $rows;
        }
    }

    $path = '';
    foreach ($pick as $y => $row) {
        preg_match_all('/1+/', $row, $runs, PREG_OFFSET_CAPTURE);
        foreach ($runs[0] as [$run, $x]) {
            $path .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h' . strlen($run) . 'v1h-' . strlen($run) . 'z';
        }
    }
    $full = $w + 8; // four empty squares on every side, which scanners need
    return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 $full $full\" shape-rendering=\"crispEdges\"><path fill=\"#fff\" d=\"M0 0h{$full}v{$full}H0z\"/><path d=\"$path\"/></svg>";
}
