<?php

namespace App\Support;

use App\Models\SiteSetting;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminExport
{
    public const FORMATS = ['pdf', 'xlsx', 'csv'];

    public static function download(
        string $format,
        string $basename,
        string $title,
        string $subtitle,
        array $headers,
        iterable $rows,
        array $weights = [],
        string $sheet = 'Data',
        string $orientation = 'L',
        array $meta = []
    ): Response|StreamedResponse {
        $basename = Str::slug($basename) ?: 'xander-care-report';
        $date = now()->format('Y-m-d');
        $filename = $basename.'-'.$date.'.'.$format;

        if ($format === 'csv') {
            return self::csv($filename, $headers, $rows);
        }

        $rows = is_array($rows) ? $rows : iterator_to_array($rows, false);

        if ($format === 'xlsx') {
            return self::xlsx($filename, $sheet, $headers, $rows, $meta);
        }

        return self::pdf($filename, $title, $subtitle, $headers, $rows, $weights, $orientation, $meta);
    }

    public static function csv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map([self::class, 'csvSafe'], $headers), escape: '');
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'csvSafe'], array_values((array) $row)), escape: '');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function xlsx(string $filename, string $sheet, array $headers, array $rows, array $meta = []): Response
    {
        $book = new XlsxWorkbook;
        if ($meta !== []) {
            $summary = [['Report', 'Value']];
            foreach ($meta as $label => $value) {
                $summary[] = [$label, $value];
            }
            $book->sheet('Summary', $summary, [0]);
        }
        $book->sheet($sheet, [$headers, ...$rows], [0]);

        return response()->download($book->save(), $filename)->deleteFileAfterSend();
    }

    public static function pdf(
        string $filename,
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
        array $weights = [],
        string $orientation = 'L',
        array $meta = []
    ): Response {
        $report = new PdfReport($title, $subtitle, $orientation, self::brandColor());
        if ($meta !== []) {
            $report->keyValues($meta);
        }
        $report->table($headers, $rows, $weights);

        return response($report->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public static function csvSafe(mixed $value): string
    {
        if ($value instanceof \Carbon\CarbonInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_array($value)) {
            $value = implode(', ', array_map(fn ($v) => self::csvSafe($v), $value));
        }
        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private static function brandColor(): string
    {
        try {
            return SiteSetting::current()->themeColor();
        } catch (Throwable) {
            return '#132a56';
        }
    }
}
