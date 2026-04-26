<?php

declare(strict_types=1);

namespace App\Support;

final class SimplePdf
{
    private array $objects = [];
    private array $pages = [];
    private string $currentPage = '';

    public function addPage(): void
    {
        if ($this->currentPage !== '') {
            $this->pages[] = $this->currentPage;
        }

        $this->currentPage = '';
    }

    public function rect(float $x, float $y, float $w, float $h, string $rgbFill): void
    {
        [$r, $g, $b] = $this->rgb($rgbFill);
        $this->currentPage .= sprintf("%.3F %.3F %.3F rg\n", $r, $g, $b);
        $this->currentPage .= sprintf("%.3F %.3F %.3F %.3F re f\n", $x, 841.89 - $y - $h, $w, $h);
    }

    public function text(float $x, float $y, string $text, int $size = 12, string $rgb = 'FFFFFF'): void
    {
        [$r, $g, $b] = $this->rgb($rgb);
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\(', '\)'], iconv('UTF-8', 'Windows-1252//TRANSLIT', $text) ?: $text);
        $this->currentPage .= "BT\n";
        $this->currentPage .= sprintf("/F1 %d Tf\n", $size);
        $this->currentPage .= sprintf("%.3F %.3F %.3F rg\n", $r, $g, $b);
        $this->currentPage .= sprintf("1 0 0 1 %.3F %.3F Tm\n", $x, 841.89 - $y);
        $this->currentPage .= sprintf("(%s) Tj\n", $escaped);
        $this->currentPage .= "ET\n";
    }

    public function textCentered(float $y, string $text, int $size = 12, string $rgb = 'FFFFFF', float $pageWidth = 595.28): void
    {
        $length = mb_strlen($text);
        $estimatedWidth = max(48, $length * ($size * 0.29));
        $x = max(32, ($pageWidth - $estimatedWidth) / 2);

        $this->text($x, $y, $text, $size, $rgb);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, float $width = 1, string $rgb = 'FFFFFF'): void
    {
        [$r, $g, $b] = $this->rgb($rgb);
        $this->currentPage .= sprintf("%.3F %.3F %.3F RG\n", $r, $g, $b);
        $this->currentPage .= sprintf("%.3F w\n", $width);
        $this->currentPage .= sprintf("%.3F %.3F m\n", $x1, 841.89 - $y1);
        $this->currentPage .= sprintf("%.3F %.3F l\n", $x2, 841.89 - $y2);
        $this->currentPage .= "S\n";
    }

    public function save(string $path): void
    {
        if ($this->currentPage !== '') {
            $this->pages[] = $this->currentPage;
            $this->currentPage = '';
        }

        $pdf = "%PDF-1.4\n";
        $offsets = [];

        $fontObjectId = 1;
        $pagesObjectId = 2;
        $nextObjectId = 3;
        $pageObjectIds = [];
        $contentObjectIds = [];

        foreach ($this->pages as $pageContent) {
            $pageObjectIds[] = $nextObjectId++;
            $contentObjectIds[] = $nextObjectId++;
        }

        $objects = [];
        $objects[$fontObjectId] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";

        foreach ($this->pages as $index => $pageContent) {
            $contentId = $contentObjectIds[$index];
            $pageId = $pageObjectIds[$index];
            $objects[$contentId] = sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($pageContent), $pageContent);
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent %d 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 %d 0 R >> >> /Contents %d 0 R >>",
                $pagesObjectId,
                $fontObjectId,
                $contentId
            );
        }

        $kids = implode(' ', array_map(static fn ($id): string => $id . ' 0 R', $pageObjectIds));
        $objects[$pagesObjectId] = sprintf("<< /Type /Pages /Kids [%s] /Count %d >>", $kids, count($pageObjectIds));
        $catalogObjectId = $nextObjectId;
        $objects[$catalogObjectId] = sprintf("<< /Type /Catalog /Pages %d 0 R >>", $pagesObjectId);

        ksort($objects);
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n";
        $pdf .= "0 " . ($catalogObjectId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= $catalogObjectId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }

        $pdf .= "trailer\n";
        $pdf .= sprintf("<< /Size %d /Root %d 0 R >>\n", $catalogObjectId + 1, $catalogObjectId);
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

        file_put_contents($path, $pdf);
    }

    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = preg_replace('/(.)/', '$1$1', $hex) ?? $hex;
        }

        return [
            hexdec(substr($hex, 0, 2)) / 255,
            hexdec(substr($hex, 2, 2)) / 255,
            hexdec(substr($hex, 4, 2)) / 255,
        ];
    }
}
