<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\ReportRun;
use App\Services\ReportData;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    public function __construct(private ReportData $reportData) {}

    public function download(Request $request): Response
    {
        $data = $this->reportData->forRequest($request);
        $reportRun = ReportRun::query()->create([
            'user_id' => $request->user()?->getKey(),
            'period' => $data['period'],
            'reference_date' => $data['date']->toDateString(),
            'period_start' => $data['start']->toDateString(),
            'period_end' => $data['end']->toDateString(),
            'metrics' => $data['metrics'],
            'breakdown' => $data['dailyRows'],
        ]);
        AuditLog::query()->create([
            'user_id' => $request->user()?->getKey(),
            'action' => 'generated',
            'auditable_type' => ReportRun::class,
            'auditable_id' => (string) $reportRun->getKey(),
            'subject_label' => ucfirst($data['period']).' report',
            'metadata' => [
                'metrics' => $data['metrics'],
                'period_start' => $data['start']->toDateString(),
                'period_end' => $data['end']->toDateString(),
            ],
        ]);

        return response($this->makePdf($data), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="nap-monitoring-'.$data['period'].'-'.$data['date']->format('Y-m-d').'.pdf"',
        ]);
    }

    /** @param array<string, mixed> $data */
    private function makePdf(array $data): string
    {
        $rowChunks = array_chunk($data['dailyRows'], 20);
        $pageStreams = [];

        foreach ($rowChunks as $pageIndex => $rows) {
            $stream = '';
            $isFirstPage = $pageIndex === 0;
            $this->drawPdfRect($stream, 0, 666, 612, 126, 0.05, 0.23, 0.29);
            $this->drawPdfText($stream, 46, 744, 'NAP MONITORING', 25, true, 1, 1, 1);
            $this->drawPdfText($stream, 46, 713, strtoupper($data['title']), 16, true, 1, 1, 1);
            $this->drawPdfText($stream, 46, 691, 'Reporting period: '.$data['rangeLabel'], 10, false, 0.82, 0.91, 0.93);
            $this->drawPdfText($stream, 450, 691, 'Generated '.now()->format('M j, Y'), 8, false, 0.82, 0.91, 0.93);

            if ($isFirstPage) {
                $labels = [
                    'SUBSCRIBERS' => $data['metrics']['subscribers'],
                    'OLTs' => $data['metrics']['olts'],
                    'LCPs' => $data['metrics']['lcps'],
                    'NAPs' => $data['metrics']['naps'],
                ];
                $cardWidth = 123;
                foreach (array_values($labels) as $index => $value) {
                    $x = 46 + ($index * 131);
                    $this->drawPdfRect($stream, $x, 581, $cardWidth, 66, 0.94, 0.97, 0.98);
                    $this->drawPdfText($stream, $x + 12, 626, array_keys($labels)[$index], 8, true, 0.31, 0.42, 0.46);
                    $this->drawPdfText($stream, $x + 12, 596, (string) $value, 22, true, 0.05, 0.23, 0.29);
                }
                $tableTop = 551;
            } else {
                $this->drawPdfText($stream, 46, 632, 'Report breakdown · continued', 10, false, 0.36, 0.43, 0.48);
                $tableTop = 607;
            }

            $stream .= $this->drawBreakdownTable($rows, $data['rowLabel'], $tableTop);
            $pageStreams[] = $stream;
        }

        $activityStream = '';
        $lastPageIndex = array_key_last($pageStreams);
        $lastRowsCount = count($rowChunks[$lastPageIndex] ?? []);
        $shouldUseSeparateActivityPage = count($rowChunks) === 1 && $lastRowsCount > 12;
        $activityTop = $lastPageIndex === 0 ? 551 - 44 - ($lastRowsCount * 18) : 607 - 44 - ($lastRowsCount * 18);
        $activityCount = min(18, count($data['activities']));
        $activityNeedsOwnPage = $activityCount > 0 && ($shouldUseSeparateActivityPage || ($activityTop - 22 - ($activityCount * 17)) < 55);

        if ($activityNeedsOwnPage) {
            $this->drawPdfRect($activityStream, 0, 690, 612, 102, 0.05, 0.23, 0.29);
            $this->drawPdfText($activityStream, 46, 748, 'NAP MONITORING', 23, true, 1, 1, 1);
            $this->drawPdfText($activityStream, 46, 718, 'REPORT ACTIVITY', 14, true, 1, 1, 1);
            $activityTop = 670;
        }

        if (count($data['activities']) > 0) {
            $this->drawPdfText($activityStream, 46, $activityTop, 'RECENT ACTIVITY', 12, true, 0.05, 0.23, 0.29);
            $activityTop -= 22;
            $this->drawPdfLine($activityStream, 46, $activityTop + 11, 566, $activityTop + 11, 0.78, 0.84, 0.87, 1);

            foreach (array_slice($data['activities'], 0, 18) as $activity) {
                $activityText = $activity['date'].'  ·  '.$activity['description'].'  ·  '.$activity['user'];
                $this->drawPdfText($activityStream, 48, $activityTop - 4, $this->fitPdfText($activityText, 102), 8, false, 0.20, 0.28, 0.32);
                $activityTop -= 17;
            }
        }

        if ($activityStream !== '') {
            if ($activityNeedsOwnPage) {
                $pageStreams[] = $activityStream;
            } else {
                $pageStreams[$lastPageIndex] .= $activityStream;
            }
        }

        foreach ($pageStreams as $pageIndex => &$stream) {
            $this->drawPdfLine($stream, 46, 38, 566, 38, 0.83, 0.87, 0.89, 0.7);
            $this->drawPdfText($stream, 46, 23, 'NAP Monitoring · '.$data['rangeLabel'], 7, false, 0.42, 0.50, 0.54);
            $this->drawPdfText($stream, 520, 23, 'Page '.($pageIndex + 1).' of '.count($pageStreams), 7, false, 0.42, 0.50, 0.54);
        }
        unset($stream);

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $pageReferences = [];

        foreach ($pageStreams as $index => $stream) {
            $pageObjectId = 5 + ($index * 2);
            $contentObjectId = $pageObjectId + 1;
            $pageReferences[] = $pageObjectId.' 0 R';
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.$contentObjectId.' 0 R >>';
            $objects[] = '<< /Length '.strlen($stream).">>\nstream\n".$stream.'endstream';
        }

        $objects[1] = '<< /Type /Pages /Kids ['.implode(' ', $pageReferences).'] /Count '.count($pageStreams).' >>';
        $pdf = "%PDF-1.4\n%NAP\n";
        $offsets = [0];
        foreach ($objects as $index => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($index + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach (array_slice($offsets, 1) as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1).' /Root 1 0 R >>'."\nstartxref\n".$xrefOffset."\n%%EOF";

        return $pdf;
    }

    private function drawBreakdownTable(array $rows, string $rowLabel, int $top): string
    {
        $stream = '';
        $this->drawPdfText($stream, 46, $top, strtoupper($rowLabel).' BREAKDOWN', 12, true, 0.05, 0.23, 0.29);
        $headerY = $top - 31;
        $this->drawPdfRect($stream, 46, $headerY, 520, 23, 0.05, 0.23, 0.29);
        $this->drawPdfText($stream, 56, $headerY + 8, 'PERIOD', 8, true, 1, 1, 1);
        $this->drawPdfText($stream, 324, $headerY + 8, 'SUBSCRIBERS', 8, true, 1, 1, 1);
        $this->drawPdfText($stream, 405, $headerY + 8, 'OLTs', 8, true, 1, 1, 1);
        $this->drawPdfText($stream, 462, $headerY + 8, 'LCPs', 8, true, 1, 1, 1);
        $this->drawPdfText($stream, 521, $headerY + 8, 'NAPs', 8, true, 1, 1, 1);

        foreach ($rows as $index => $row) {
            $rowY = $headerY - 18 - ($index * 18);
            if ($index % 2 === 0) {
                $this->drawPdfRect($stream, 46, $rowY - 5, 520, 18, 0.96, 0.98, 0.985);
            }
            $this->drawPdfText($stream, 56, $rowY, $this->fitPdfText((string) $row['label'], 34), 8, false, 0.16, 0.24, 0.28);
            $this->drawPdfText($stream, 344, $rowY, (string) $row['subscribers'], 8, false, 0.16, 0.24, 0.28);
            $this->drawPdfText($stream, 414, $rowY, (string) $row['olts'], 8, false, 0.16, 0.24, 0.28);
            $this->drawPdfText($stream, 474, $rowY, (string) $row['lcps'], 8, false, 0.16, 0.24, 0.28);
            $this->drawPdfText($stream, 532, $rowY, (string) $row['naps'], 8, false, 0.16, 0.24, 0.28);
        }

        return $stream;
    }

    private function drawPdfText(string &$stream, int $x, int $y, string $text, int $size, bool $bold, float $red, float $green, float $blue): void
    {
        $encodedText = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        $escapedText = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $encodedText === false ? '' : $encodedText);
        $font = $bold ? 'F2' : 'F1';
        $stream .= sprintf("q %.3F %.3F %.3F rg BT /%s %d Tf %d %d Td (%s) Tj ET Q\n", $red, $green, $blue, $font, $size, $x, $y, $escapedText);
    }

    private function drawPdfRect(string &$stream, int $x, int $y, int $width, int $height, float $red, float $green, float $blue): void
    {
        $stream .= sprintf("q %.3F %.3F %.3F rg %d %d %d %d re f Q\n", $red, $green, $blue, $x, $y, $width, $height);
    }

    private function drawPdfLine(string &$stream, int $x1, int $y1, int $x2, int $y2, float $red, float $green, float $blue, float $width): void
    {
        $stream .= sprintf("q %.3F %.3F %.3F RG %.2F w %d %d m %d %d l S Q\n", $red, $green, $blue, $width, $x1, $y1, $x2, $y2);
    }

    private function fitPdfText(string $text, int $maximumCharacters): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);

        return mb_strlen($text) > $maximumCharacters
            ? mb_substr($text, 0, $maximumCharacters - 1).'…'
            : $text;
    }
}
