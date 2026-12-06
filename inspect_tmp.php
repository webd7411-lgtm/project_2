<?php
$files = glob('resources/views/**/*.blade.php', GLOB_BRACE);
foreach ($files as $f) {
    $src = file_get_contents($f);
    if (!preg_match_all('/<table[^>]*datatable[^>]*>/', $src)) continue;
    if (!preg_match_all('/<table[^>]*datatable[^>]*>.*?<\/table>/s', $src, $blocks, PREG_SET_ORDER)) continue;
    foreach ($blocks as $b) {
        if (!preg_match('/<thead>(.*?)<\/thead>/s', $b[0], $th) || !preg_match('/<tbody>(.*?)<\/tbody>/s', $b[0], $tb)) continue;
        preg_match_all('/<th[^>]*>/', $th[1], $thArr);
        $thCount = count($thArr[0]);
        preg_match_all('/<tr[^>]*>.*?<\/tr>/s', $tb[1], $trs, PREG_SET_ORDER);
        foreach ($trs as $tr) {
            preg_match_all('/<td[^>]*>/', $tr[0], $tds);
            $tdCount = count($tds[0]);
            if ($tdCount !== $thCount) {
                echo "MISMATCH $f: row td=$tdCount th=$thCount\n  " . trim(preg_replace('/\s+/', ' ', $tr[0])) . "\n";
            }
        }
    }
}
echo "scan done\n";
