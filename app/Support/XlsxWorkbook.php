<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Minimal XLSX writer. Strings are always stored as text, never as formulas.
 */
class XlsxWorkbook
{
    private array $sheets = [];

    public function sheet(string $name, array $rows, array $headerRows = [0]): void
    {
        $this->sheets[mb_substr($name, 0, 31)] = [$rows, $headerRows];
    }

    public function save(): string
    {
        $files = [];

        $types = $entries = $rels = '';
        $i = 0;
        foreach ($this->sheets as $name => [$rows, $headers]) {
            $i++;
            $types .= '<Override PartName="/xl/worksheets/sheet'.$i.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $entries .= '<sheet name="'.$this->xml($name).'" sheetId="'.$i.'" r:id="rId'.$i.'"/>';
            $rels .= '<Relationship Id="rId'.$i.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$i.'.xml"/>';
            $files["xl/worksheets/sheet$i.xml"] = $this->worksheet($rows, $headers);
        }

        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $files['[Content_Types].xml'] = $head.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'.$types.'</Types>';
        $files['_rels/.rels'] = $head.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $files['xl/workbook.xml'] = $head.'<workbook xmlns="'.$main.'" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'.$entries.'</sheets></workbook>';
        $files['xl/_rels/workbook.xml.rels'] = $head.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'.$rels.'<Relationship Id="rId'.($i + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        $files['xl/styles.xml'] = $head.'<styleSheet xmlns="'.$main.'"><numFmts count="1"><numFmt numFmtId="164" formatCode="yyyy-mm-dd hh:mm"/></numFmts>'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF132A56"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="9" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/></cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, $this->zip(['[Content_Types].xml' => $files['[Content_Types].xml']] + $files));

        return $path;
    }

    private function zip(array $files): string
    {
        $data = $directory = '';
        foreach ($files as $name => $content) {
            $compressed = gzdeflate($content, 6);
            $meta = pack('vvvvvVVVvv', 20, 0, 8, 0, 0x21, crc32($content), strlen($compressed), strlen($content), strlen($name), 0);
            $directory .= pack('Vv', 0x02014b50, 20).$meta.pack('vvvVV', 0, 0, 0, 0, strlen($data)).$name;
            $data .= pack('V', 0x04034b50).$meta.$name.$compressed;
        }
        $count = count($files);

        return $data.$directory.pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($directory), strlen($data), 0);
    }

    public static function percent(?float $value): array|string
    {
        return $value === null ? 'n.a.' : ['percent' => $value];
    }

    private function worksheet(array $rows, array $headers): string
    {
        $widths = [];
        $body = '';
        foreach (array_values($rows) as $r => $row) {
            $cells = '';
            foreach (array_values($row) as $c => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                $ref = $this->column($c).($r + 1);
                $style = in_array($r, $headers, true) ? ' s="1"' : '';
                if ($value instanceof CarbonInterface) {
                    $serial = ($value->getTimestamp() + $value->getOffset()) / 86400 + 25569;
                    $cells .= '<c r="'.$ref.'" s="2"><v>'.number_format($serial, 8, '.', '').'</v></c>';
                    $length = 17;
                } elseif (is_array($value)) {
                    $cells .= '<c r="'.$ref.'" s="3"><v>'.round($value['percent'], 4).'</v></c>';
                    $length = 6;
                } elseif (is_int($value) || is_float($value)) {
                    $cells .= '<c r="'.$ref.'"'.$style.'><v>'.$value.'</v></c>';
                    $length = strlen((string) $value);
                } else {
                    $value = (string) $value;
                    $cells .= '<c r="'.$ref.'" t="inlineStr"'.$style.'><is><t xml:space="preserve">'.$this->xml($value).'</t></is></c>';
                    $length = mb_strlen($value);
                }
                $widths[$c] = min(48, max($widths[$c] ?? 10, $length + 2));
            }
            $body .= '<row r="'.($r + 1).'">'.$cells.'</row>';
        }
        ksort($widths);
        $cols = '';
        foreach ($widths as $c => $w) {
            $cols .= '<col min="'.($c + 1).'" max="'.($c + 1).'" width="'.$w.'" customWidth="1"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .($cols ? '<cols>'.$cols.'</cols>' : '').'<sheetData>'.$body.'</sheetData></worksheet>';
    }

    private function column(int $index): string
    {
        $name = '';
        for ($index++; $index > 0; $index = intdiv($index - 1, 26)) {
            $name = chr(65 + ($index - 1) % 26).$name;
        }

        return $name;
    }

    private function xml(string $value): string
    {
        return htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '', ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
