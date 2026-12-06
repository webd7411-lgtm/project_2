<?php
// Check datatable tables for tbody rows whose td count != th count
$files = glob('resources/views/**/*.blade.php', GLOB_BRACE);
foreach ($files as $f) {
    $src = file_get_contents($f);
    if (!preg_match_all('/<table[^>]*datatable[^>]*>/', $src, $tables)) continue;
    // crude: for each table block, compare th count with each tr's td count
    // split by table tags
    preg_match_all('/<table[^>]*>.*?<\/table>/s', $src, $blocks, PREG_SET_ORDER);
    foreach ($blocks as $b) {
        if (strpos($b[0], 'datatable') === false) continue;
        preg_match_all('/<th[^>]*>/', $b[0], $ths);
        $thCount = count($ths[0]);
        preg_match_all('/<tr[^>]*>.*?<\/tr>/s', $b[0], $trs);
        foreach ($trs[0] as $tr) {
            preg_match_all('/<td[^>]*>/', $tr, $tds);
            $tdCount = count($tds[0]);
            if ($tdCount !== $thCount && $tdCount !== 0) {
                echo "MISMATCH $f: row has $tdCount td, $thCount th\n";
            }
        }
    }
}
echo "scan done\n";
