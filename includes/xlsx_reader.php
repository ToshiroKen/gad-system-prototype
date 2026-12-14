<?php
declare(strict_types=1);

/**
 * Pure-PHP XLSX & CSV Reader
 * Works with ext-zip if available, and falls back to a built-in ZIP+zlib reader
 * so standardized Excel uploads work on any PHP 8+ environment.
 */

class SimpleZipReader
{
    private string $data;
    /** @var array<string, array{method:int, compSize:int, uncompSize:int, offset:int}> */
    private array $entries = [];

    public function __construct(string $filePath)
    {
        $raw = @file_get_contents($filePath);
        if ($raw === false || strlen($raw) < 22) {
            throw new RuntimeException('Unable to read XLSX archive file.');
        }
        $this->data = $raw;
        $this->parseCentralDirectory();
    }

    private function parseCentralDirectory(): void
    {
        $len = strlen($this->data);
        $searchStart = max(0, $len - 65557);
        $eocdPos = strrpos(substr($this->data, $searchStart), "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            throw new RuntimeException('Invalid XLSX file: ZIP End of Central Directory not found.');
        }
        $eocdPos += $searchStart;
        $eocd = unpack('vsig1/vsig2/vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($this->data, $eocdPos, 22));
        $offset = $eocd['cdOffset'];
        $total = $eocd['totalEntries'];

        for ($i = 0; $i < $total; $i++) {
            if (substr($this->data, $offset, 4) !== "\x50\x4b\x01\x02") {
                break;
            }
            $hdr = unpack(
                'Vsig/vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdisk/vintAttr/VextAttr/VlocalOffset',
                substr($this->data, $offset, 46)
            );
            $name = substr($this->data, $offset + 46, $hdr['nameLen']);
            $this->entries[$name] = [
                'method'     => $hdr['method'],
                'compSize'   => $hdr['compSize'],
                'uncompSize' => $hdr['uncompSize'],
                'offset'     => $hdr['localOffset'],
            ];
            $offset += 46 + $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];
        }
    }

    public function getFromName(string $name): ?string
    {
        if (!isset($this->entries[$name])) {
            return null;
        }
        $entry = $this->entries[$name];
        $locOff = $entry['offset'];
        if (substr($this->data, $locOff, 4) !== "\x50\x4b\x03\x04") {
            return null;
        }
        $loc = unpack('Vsig/vver/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen', substr($this->data, $locOff, 30));
        $dataStart = $locOff + 30 + $loc['nameLen'] + $loc['extraLen'];
        $payload = substr($this->data, $dataStart, $entry['compSize']);

        if ($entry['method'] === 0) {
            return $payload;
        }
        if ($entry['method'] === 8) {
            $out = @gzinflate($payload);
            return $out !== false ? $out : null;
        }
        return null;
    }
}

function xlsx_col_to_index(string $letters): int
{
    $letters = strtoupper($letters);
    $index = 0;
    $len = strlen($letters);
    for ($i = 0; $i < $len; $i++) {
        $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
    }
    return $index;
}

/**
 * Reads an XLSX file and returns ['sheets' => [sheetName => [rowIdx => [colIdx => value]]]]
 * Row and column indices are 1-based to match Excel coordinates.
 */
function read_xlsx_sheets(string $filePath): array
{
    $reader = null;
    $useZipArchive = class_exists('ZipArchive');
    if ($useZipArchive) {
        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Cannot open XLSX file with ZipArchive.');
        }
        $getEntry = fn(string $name): ?string => ($s = $zip->getFromName($name)) === false ? null : $s;
    } else {
        $reader = new SimpleZipReader($filePath);
        $getEntry = fn(string $name): ?string => $reader->getFromName($name);
    }

    try {
        $workbookXml = $getEntry('xl/workbook.xml');
        $relsXml = $getEntry('xl/_rels/workbook.xml.rels');
        if ($workbookXml === null || $relsXml === null) {
            throw new RuntimeException('Invalid XLSX structure: missing workbook.xml or rels.');
        }

        // Parse shared strings
        $sharedStrings = [];
        $ssXml = $getEntry('xl/sharedStrings.xml');
        if ($ssXml !== null) {
            $ss = @simplexml_load_string($ssXml);
            if ($ss !== false) {
                $ss->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
                foreach ($ss->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } else {
                        $txt = '';
                        foreach ($si->r as $run) {
                            $txt .= (string)$run->t;
                        }
                        $sharedStrings[] = $txt;
                    }
                }
            }
        }

        // Map rId -> target path
        $relMap = [];
        $rels = @simplexml_load_string($relsXml);
        if ($rels !== false) {
            foreach ($rels->Relationship as $rel) {
                $id = (string)$rel['Id'];
                $target = ltrim((string)$rel['Target'], '/');
                if (!str_starts_with($target, 'xl/')) {
                    $target = 'xl/' . $target;
                }
                $relMap[$id] = $target;
            }
        }

        // Parse workbook sheets
        $wb = @simplexml_load_string($workbookXml);
        if ($wb === false) {
            throw new RuntimeException('Unable to parse xl/workbook.xml.');
        }

        $sheets = [];
        foreach ($wb->sheets->sheet as $sheetNode) {
            $sheetName = (string)$sheetNode['name'];
            $attrs = $sheetNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rId = (string)$attrs['id'];
            $sheetPath = $relMap[$rId] ?? null;
            if ($sheetPath === null) {
                continue;
            }
            $sheetXml = $getEntry($sheetPath);
            if ($sheetXml === null) {
                continue;
            }
            $sx = @simplexml_load_string($sheetXml);
            if ($sx === false) {
                continue;
            }

            $rows = [];
            if (isset($sx->sheetData->row)) {
                foreach ($sx->sheetData->row as $rowNode) {
                    $rIdx = (int)$rowNode['r'];
                    $rowCells = [];
                    foreach ($rowNode->c as $cNode) {
                        $ref = (string)$cNode['r'];
                        if (!preg_match('/^([A-Z]+)(\d+)$/i', $ref, $m)) {
                            continue;
                        }
                        $cIdx = xlsx_col_to_index($m[1]);
                        $type = (string)$cNode['t'];
                        $val = null;

                        if ($type === 's') {
                            $ssIdx = (int)$cNode->v;
                            $val = $sharedStrings[$ssIdx] ?? '';
                        } elseif ($type === 'inlineStr') {
                            if (isset($cNode->is->t)) {
                                $val = (string)$cNode->is->t;
                            } else {
                                $t = '';
                                foreach ($cNode->is->r as $r) {
                                    $t .= (string)$r->t;
                                }
                                $val = $t;
                            }
                        } elseif ($type === 'str' || $type === 'b' || $type === 'e') {
                            $val = (string)$cNode->v;
                        } elseif (isset($cNode->v)) {
                            $rawV = (string)$cNode->v;
                            $val = is_numeric($rawV) ? (str_contains($rawV, '.') ? (float)$rawV : (int)$rawV) : $rawV;
                        }
                        if ($val !== null && $val !== '') {
                            $rowCells[$cIdx] = $val;
                        }
                    }
                    if (!empty($rowCells)) {
                        $rows[$rIdx] = $rowCells;
                    }
                }
            }
            $sheets[$sheetName] = $rows;
        }

        return $sheets;
    } finally {
        if ($useZipArchive && isset($zip)) {
            $zip->close();
        }
    }
}

/**
 * Reads a CSV file into 1-based [rowIdx => [colIdx => value]] matrix.
 */
function read_csv_sheet(string $filePath): array
{
    $handle = fopen($filePath, 'rb');
    if ($handle === false) {
        throw new RuntimeException('Unable to open CSV file.');
    }
    $rows = [];
    $rIdx = 1;
    // Strip UTF-8 BOM if present
    $first = fgets($handle);
    if ($first !== false) {
        $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
        rewind($handle);
    }
    while (($data = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
        $rowCells = [];
        foreach ($data as $i => $val) {
            $v = trim((string)$val);
            if ($v !== '') {
                $rowCells[$i + 1] = $v;
            }
        }
        if (!empty($rowCells)) {
            $rows[$rIdx] = $rowCells;
        }
        $rIdx++;
    }
    fclose($handle);
    return $rows;
}
