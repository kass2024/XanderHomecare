<?php

namespace App\Support;

/**
 * Small dependency-free PDF writer for admin reports.
 * Uses the built-in Helvetica fonts with WinAnsi encoding.
 */
class PdfReport
{
    private const PAGE_WIDTH = 595.28;
    private const PAGE_HEIGHT = 841.89;
    private const MARGIN = 36.0;

    private array $pages = [];
    private array $ops = [];
    private float $width;
    private float $height;
    private float $y = 0.0;
    private string $title;
    private string $subtitle;
    private string $color;
    private string $generated;

    public function __construct(string $title, string $subtitle = '', string $orientation = 'P', string $color = '#132a56')
    {
        $this->title = $title;
        $this->subtitle = $subtitle;
        $this->color = $this->normalizeColor($color);
        $this->generated = now()->format('M j, Y g:i A');
        $landscape = strtoupper($orientation) === 'L';
        $this->width = $landscape ? self::PAGE_HEIGHT : self::PAGE_WIDTH;
        $this->height = $landscape ? self::PAGE_WIDTH : self::PAGE_HEIGHT;
        $this->addPage();
    }

    public function heading(string $text): void
    {
        $this->ensure(24);
        $this->y -= 6;
        $this->text($this->margin(), $this->y, $text, 11.0, true, $this->color);
        $this->y -= 6;
        $this->line($this->margin(), $this->y, $this->width - $this->margin(), $this->y, '#d8dce5', 0.6);
        $this->y -= 12;
    }

    public function paragraph(string $text, float $size = 9.0, bool $muted = true): void
    {
        $lines = $this->wrap($text, $this->contentWidth(), $size);
        foreach ($lines as $line) {
            $this->ensure(14);
            $this->text($this->margin(), $this->y, $line, $size, false, $muted ? '#5b6475' : '#1e2848');
            $this->y -= $size * 1.45;
        }
        $this->y -= 4;
    }

    public function keyValues(array $pairs): void
    {
        $labelWidth = min(190.0, $this->contentWidth() * 0.34);
        foreach ($pairs as $label => $value) {
            $value = $this->stringify($value);
            $lines = $this->wrap($value, $this->contentWidth() - $labelWidth - 8, 9.0);
            $lines = $lines ?: [''];
            $height = max(1, count($lines)) * 12.5 + 3;
            $this->ensure($height);
            $this->text($this->margin(), $this->y, $this->stringify($label), 9.0, true, '#1e2848');
            foreach ($lines as $i => $line) {
                $this->text($this->margin() + $labelWidth, $this->y - ($i * 12.5), $line, 9.0, false, '#1e2848');
            }
            $this->y -= $height;
        }
        $this->y -= 6;
    }

    public function table(array $headers, iterable $rows, array $weights = []): void
    {
        $headers = array_values(array_map(fn ($h) => $this->stringify($h), $headers));
        $count = count($headers);
        if ($count === 0) {
            return;
        }
        $widths = $this->columnWidths($count, $weights);
        $this->tableHeader($headers, $widths);
        $index = 0;
        $rendered = 0;
        foreach ($rows as $row) {
            $row = array_values((array) $row);
            $cells = [];
            $maxLines = 1;
            for ($i = 0; $i < $count; $i++) {
                $value = $this->stringify($row[$i] ?? '');
                $lines = $this->wrap($value, max(10.0, $widths[$i] - 8), 8.2);
                $lines = $lines ?: [''];
                $cells[$i] = $lines;
                $maxLines = max($maxLines, count($lines));
            }
            $rowHeight = $maxLines * 10.2 + 7;
            if ($this->y - $rowHeight < self::MARGIN + 26) {
                $this->addPage();
                $this->tableHeader($headers, $widths);
            }
            if ($index % 2 === 1) {
                $this->rect($this->margin(), $this->y - $rowHeight + 2, $this->contentWidth(), $rowHeight, '#f5f7fa');
            }
            $x = $this->margin();
            foreach ($cells as $i => $lines) {
                $top = $this->y - 8.5;
                foreach ($lines as $lineIndex => $line) {
                    $this->text($x + 4, $top - ($lineIndex * 10.2), $line, 8.2, false, '#1e2848');
                }
                $x += $widths[$i];
            }
            $this->y -= $rowHeight;
            $this->line($this->margin(), $this->y + 2, $this->width - $this->margin(), $this->y + 2, '#e3e7ee', 0.4);
            $index++;
            $rendered++;
        }
        if ($rendered === 0) {
            $this->ensure(24);
            $this->text($this->margin(), $this->y - 12, 'No records found.', 9.0, false, '#5b6475');
            $this->y -= 24;
        }
        $this->y -= 8;
    }

    public function output(): string
    {
        $this->pages[] = $this->ops;
        $pageCount = count($this->pages);

        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kids = [];
        $next = 5;
        foreach ($this->pages as $number => $ops) {
            $pageId = $next++;
            $contentId = $next++;
            $kids[] = $pageId.' 0 R';
            $stream = implode("\n", $ops)."\n".$this->footer($number + 1, $pageCount);
            $objects[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$this->num($this->width).' '.$this->num($this->height).'] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= 'xref'."\n0 ".($max + 1)."\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= 'trailer'."\n<< /Size ".($max + 1).' /Root 1 0 R >>'."\nstartxref\n".$xref."\n%%EOF";

        return $pdf;
    }

    private function addPage(): void
    {
        if ($this->ops !== []) {
            $this->pages[] = $this->ops;
        }
        $this->ops = [];
        $top = $this->height - self::MARGIN;
        $this->text($this->margin(), $top - 8, $this->title, 14.0, true, $this->color);
        $this->text($this->width - $this->margin() - $this->textWidth('Generated '.$this->generated, 8.0), $top - 7, 'Generated '.$this->generated, 8.0, false, '#5b6475');
        if ($this->subtitle !== '') {
            $this->text($this->margin(), $top - 23, $this->subtitle, 8.5, false, '#5b6475');
        }
        $this->line($this->margin(), $top - 32, $this->width - $this->margin(), $top - 32, $this->color, 0.8);
        $this->y = $top - 46;
    }

    private function footer(int $page, int $total): string
    {
        $label = 'Xander Care  ·  Page '.$page.' of '.$total;
        $y = self::MARGIN - 12;
        $ops = [];
        $ops[] = $this->colorOps('#9aa3b2', false);
        $ops[] = '0.5 w';
        $ops[] = $this->num($this->margin()).' '.$this->num($y + 12).' m '.$this->num($this->width - $this->margin()).' '.$this->num($y + 12).' l S';
        $ops[] = 'BT /F1 7.5 Tf '.$this->num($this->margin()).' '.$this->num($y).' Td ('.$this->escape($label).') Tj ET';

        return implode("\n", $ops);
    }

    private function tableHeader(array $headers, array $widths): void
    {
        $height = 20.0;
        $this->ensure($height + 20);
        $this->rect($this->margin(), $this->y - $height + 2, $this->contentWidth(), $height, $this->color);
        $x = $this->margin();
        foreach ($headers as $i => $header) {
            $lines = $this->wrap($header, max(10.0, $widths[$i] - 8), 8.2);
            $this->text($x + 4, $this->y - 12, $lines[0] ?? '', 8.2, true, '#ffffff');
            $x += $widths[$i];
        }
        $this->y -= $height;
    }

    private function columnWidths(int $count, array $weights): array
    {
        $total = $this->contentWidth();
        $weights = array_values($weights);
        if (count($weights) !== $count) {
            $weights = array_fill(0, $count, 1.0);
        }
        $weights = array_map(fn ($w) => max(0.15, (float) $w), $weights);
        $sum = array_sum($weights);
        $widths = array_map(fn ($w) => $total * ($w / $sum), $weights);
        $min = min(42.0, $total / max(1, $count));
        foreach ($widths as $i => $w) {
            if ($w < $min) {
                $widths[$i] = $min;
            }
        }
        $scale = $total / array_sum($widths);

        return array_map(fn ($w) => $w * $scale, $widths);
    }

    private function ensure(float $height): void
    {
        if ($this->y - $height < self::MARGIN + 18) {
            $this->addPage();
        }
    }

    private function margin(): float
    {
        return self::MARGIN;
    }

    private function contentWidth(): float
    {
        return $this->width - (self::MARGIN * 2);
    }

    private function text(float $x, float $y, string $text, float $size, bool $bold, string $color): void
    {
        if ($text === '') {
            return;
        }
        $font = $bold ? 'F2' : 'F1';
        $this->ops[] = $this->colorOps($color, false);
        $this->ops[] = 'BT /'.$font.' '.$this->num($size).' Tf '.$this->num($x).' '.$this->num($y).' Td ('.$this->escape($text).') Tj ET';
    }

    private function rect(float $x, float $y, float $w, float $h, string $color): void
    {
        $this->ops[] = $this->colorOps($color, false);
        $this->ops[] = $this->num($x).' '.$this->num($y).' '.$this->num($w).' '.$this->num($h).' re f';
    }

    private function line(float $x1, float $y1, float $x2, float $y2, string $color, float $width): void
    {
        $this->ops[] = $this->colorOps($color, true);
        $this->ops[] = $this->num($width).' w';
        $this->ops[] = $this->num($x1).' '.$this->num($y1).' m '.$this->num($x2).' '.$this->num($y2).' l S';
    }

    private function colorOps(string $hex, bool $stroke): string
    {
        [$r, $g, $b] = $this->rgb($hex);

        return $this->num($r).' '.$this->num($g).' '.$this->num($b).' '.($stroke ? 'RG' : 'rg');
    }

    private function rgb(string $hex): array
    {
        $hex = ltrim($this->normalizeColor($hex), '#');

        return [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];
    }

    private function normalizeColor(string $color): string
    {
        $color = trim($color);
        if (preg_match('/^#?([0-9a-fA-F]{6})$/', $color, $m)) {
            return '#'.strtolower($m[1]);
        }

        return '#132a56';
    }

    private function wrap(string $text, float $width, float $size): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        if ($text === '') {
            return [];
        }
        $lines = [];
        $current = '';
        $maxChars = max(4, (int) floor($width / ($size * 0.5)));
        foreach (preg_split('/\s+/u', $text) as $word) {
            if ($word === '') {
                continue;
            }
            while (mb_strlen($word) > $maxChars) {
                if ($current !== '') {
                    $lines[] = $current;
                    $current = '';
                }
                $lines[] = mb_substr($word, 0, $maxChars);
                $word = mb_substr($word, $maxChars);
            }
            $candidate = $current === '' ? $word : $current.' '.$word;
            if (mb_strlen($candidate) <= $maxChars) {
                $current = $candidate;
            } else {
                if ($current !== '') {
                    $lines[] = $current;
                }
                $current = $word;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines;
    }

    private function textWidth(string $text, float $size): float
    {
        return mb_strlen($text) * $size * 0.5;
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if ($value instanceof \Carbon\CarbonInterface) {
            return $value->format('Y-m-d H:i');
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            return implode(', ', array_map(fn ($v) => $this->stringify($v), $value));
        }

        return (string) $value;
    }

    private function escape(string $text): string
    {
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($encoded === false) {
            $encoded = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }
        $encoded = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $encoded) ?? '';

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encoded);
    }

    private function num(float $value): string
    {
        return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
    }
}
