<?php
declare(strict_types=1);

/**
 * Writes the CSV upload fixtures the e2e suite uses, from a template .xlsx downloaded from the app.
 * Usage: php e2e/fixtures/make_fixtures.php <template-02.xlsx>
 * Output: e2e/fixtures/template02-valid.csv, template02-negative.csv, template02-unknown-barangay.csv
 */

require_once __DIR__ . '/../../includes/xlsx_reader.php';

$xlsx = $argv[1] ?? '';
if ($xlsx === '' || !is_file($xlsx)) {
    fwrite(STDERR, "usage: php make_fixtures.php <template-02.xlsx>\n");
    exit(2);
}

$sheets = read_xlsx_sheets($xlsx);
$sheet = reset($sheets);
if (!is_array($sheet) || $sheet === []) {
    fwrite(STDERR, "template has no sheet\n");
    exit(1);
}

const FIRST_DATA_ROW = 8;
const FIRST_DATA_COL = 2;

function write_csv(array $sheet, string $path, callable $cell): void
{
    $maxRow = max(array_keys($sheet));
    $maxCol = max(array_map(static fn (array $cells): int => max(array_keys($cells)), $sheet));
    $out = fopen($path, 'wb');
    for ($r = 1; $r <= $maxRow; $r++) {
        $line = [];
        for ($c = 1; $c <= $maxCol; $c++) {
            $line[] = $cell($r, $c, (string)($sheet[$r][$c] ?? ''));
        }
        fputcsv($out, $line, ',', '"', '\\');
    }
    fclose($out);
}

$filled = static function (int $r, int $c, string $v): string {
    if ($r >= FIRST_DATA_ROW && $c >= FIRST_DATA_COL) {
        return (string)((($r * 7 + $c * 3) % 9) + 1);
    }
    return $v;
};

write_csv($sheet, __DIR__ . '/template02-valid.csv', $filled);
write_csv($sheet, __DIR__ . '/template02-negative.csv', static function (int $r, int $c, string $v) use ($filled): string {
    return ($r === FIRST_DATA_ROW && $c === FIRST_DATA_COL) ? '-5' : $filled($r, $c, $v);
});
write_csv($sheet, __DIR__ . '/template02-unknown-barangay.csv', static function (int $r, int $c, string $v) use ($filled): string {
    return ($r === FIRST_DATA_ROW && $c === 1) ? 'Barangay Nowhere' : $filled($r, $c, $v);
});
echo "wrote 3 fixtures\n";
