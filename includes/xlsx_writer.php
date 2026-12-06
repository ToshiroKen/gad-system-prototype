<?php
declare(strict_types=1);

/**
 * Pure-PHP XLSX Generator
 * Generates genuine .xlsx workbooks using ZipArchive or built-in ZIP+zlib writer.
 */

function xlsx_index_to_col(int $index): string
{
    $letters = '';
    while ($index > 0) {
        $mod = ($index - 1) % 26;
        $letters = chr(65 + $mod) . $letters;
        $index = intdiv($index - 1, 26);
    }
    return $letters;
}

function xlsx_xml_escape(string $str): string
{
    return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * Minimal pure-PHP uncompressed/deflated ZIP archive builder.
 */
function build_zip_binary(array $files): string
{
    $localData = '';
    $centralDir = '';
    $offset = 0;
    $count = 0;

    foreach ($files as $name => $content) {
        $nameLen = strlen($name);
        $uncompSize = strlen($content);
        $crc = crc32($content);
        $compressed = gzdeflate($content, 6);
        $compSize = strlen($compressed);

        $localHeader = pack(
            'VvvvvvVVVvv',
            0x04034b50, // local file header signature
            20,         // version needed
            0,          // general purpose bit flag
            8,          // compression method: deflate
            0,          // last mod time
            0x5421,     // last mod date
            $crc,
            $compSize,
            $uncompSize,
            $nameLen,
            0           // extra field len
        );
        $localData .= $localHeader . $name . $compressed;

        $centralHeader = pack(
            'VvvvvvvVVVvvvvvVV',
            0x02014b50, // central file header signature
            20,         // version made by
            20,         // version needed
            0,          // flags
            8,          // deflate
            0,          // mod time
            0x5421,     // mod date
            $crc,
            $compSize,
            $uncompSize,
            $nameLen,
            0,          // extra len
            0,          // comment len
            0,          // disk start
            0,          // internal attr
            0,          // external attr
            $offset
        );
        $centralDir .= $centralHeader . $name;
        $offset += strlen($localHeader) + $nameLen + $compSize;
        $count++;
    }

    $cdSize = strlen($centralDir);
    $eocd = pack(
        'VvvvvVVv',
        0x06054b50,
        0,
        0,
        $count,
        $count,
        $cdSize,
        $offset,
        0
    );

    return $localData . $centralDir . $eocd;
}

/**
 * Generates an .xlsx binary from an array of sheets:
 * $sheets = [
 *   ['name' => 'Sheet1', 'rows' => [ [cell1, cell2, ...], ... ], 'header_rows' => 2]
 * ]
 */
function generate_xlsx_binary(array $sheets): string
{
    $contentTypesSheets = '';
    $workbookSheets = '';
    $workbookRels = '';
    $files = [];

    foreach ($sheets as $idx => $sheet) {
        $num = $idx + 1;
        $sheetName = mb_substr((string)$sheet['name'], 0, 31, 'UTF-8');
        $sheetName = preg_replace('/[\\\\\/\?\*\[\]:]/', '-', $sheetName);
        $headerRows = (int)($sheet['header_rows'] ?? 1);

        $contentTypesSheets .= '<Override PartName="/xl/worksheets/sheet' . $num . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        $workbookSheets .= '<sheet name="' . xlsx_xml_escape($sheetName) . '" sheetId="' . $num . '" r:id="rId' . $num . '"/>';
        $workbookRels .= '<Relationship Id="rId' . $num . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $num . '.xml"/>';

        $rowsXml = '';
        foreach ($sheet['rows'] as $rIdx => $row) {
            $rNum = $rIdx + 1;
            $styleId = ($rNum <= $headerRows) ? ' s="1"' : '';
            $cellsXml = '';
            foreach ($row as $cIdx => $val) {
                if ($val === null || $val === '') {
                    continue;
                }
                $ref = xlsx_index_to_col($cIdx + 1) . $rNum;
                if (is_int($val) || is_float($val)) {
                    $cellsXml .= '<c r="' . $ref . '"' . $styleId . '><v>' . $val . '</v></c>';
                } else {
                    $cellsXml .= '<c r="' . $ref . '" t="inlineStr"' . $styleId . '><is><t>' . xlsx_xml_escape((string)$val) . '</t></is></c>';
                }
            }
            $rowsXml .= '<row r="' . $rNum . '">' . $cellsXml . '</row>';
        }

        $files["xl/worksheets/sheet{$num}.xml"] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }

    $styleRelIdx = count($sheets) + 1;
    $workbookRels .= '<Relationship Id="rId' . $styleRelIdx . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

    $files['[Content_Types].xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
        . $contentTypesSheets
        . '</Types>';

    $files['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';

    $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets>' . $workbookSheets . '</sheets>'
        . '</workbook>';

    $files['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . $workbookRels
        . '</Relationships>';

    $files['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
        . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0F3D5E"/></patternFill></fill></fills>'
        . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
        . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
        . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
        . '</styleSheet>';

    return build_zip_binary($files);
}
