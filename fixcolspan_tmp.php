<?php
// Convert <tr><td colspan="N" ...>msg</td></tr> to a row with N <td> cells (msg in last)
$files = [
 'resources/views/barcode/search.blade.php',
 'resources/views/brands/index.blade.php',
 'resources/views/categories/index.blade.php',
 'resources/views/customers/index.blade.php',
 'resources/views/expenses/index.blade.php',
 'resources/views/products/index.blade.php',
 'resources/views/purchases/index.blade.php',
 'resources/views/reports/expenses.blade.php',
 'resources/views/reports/purchases.blade.php',
 'resources/views/reports/sales.blade.php',
 'resources/views/returns/sales.blade.php',
 'resources/views/returns/purchases.blade.php',
 'resources/views/sales/index.blade.php',
 'resources/views/suppliers/index.blade.php',
];

foreach ($files as $f) {
    $src = file_get_contents($f);
    $new = preg_replace_callback(
        '/<tr><td colspan="(\d+)"([^>]*)>(.*?)<\/td><\/tr>/s',
        function ($m) {
            $n = (int)$m[1];
            $attrs = $m[2];
            $msg = trim($m[3]);
            $row = '<tr>';
            for ($i = 0; $i < $n; $i++) {
                if ($i === $n - 1) {
                    $row .= '<td' . ($attrs !== '' ? ' ' . $attrs : '') . '>' . $msg . '</td>';
                } else {
                    $row .= '<td' . ($attrs !== '' ? ' ' . $attrs : '') . '></td>';
                }
            }
            $row .= '</tr>';
            return $row;
        },
        $src
    );
    if ($new !== $src) {
        file_put_contents($f, $new);
        echo "fixed $f\n";
    }
}
echo "done\n";
