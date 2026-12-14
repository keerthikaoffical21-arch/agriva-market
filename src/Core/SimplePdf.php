<?php
namespace Agriva\Core;

/**
 * Minimal dependency-free PDF 1.4 generator for clean A4 receipts.
 */
class SimplePdf {
    private string $stream = '';

    private function esc(string $text): string {
        // Convert to ASCII-safe printable text for standard Type1 WinAnsi fonts
        $clean = preg_replace('/[^\x20-\x7E]/', ' ', $text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $clean);
    }

    public function rect(float $x, float $y, float $w, float $h, float $r, float $g, float $b, bool $fill = true): void {
        $op = $fill ? 'f' : 'S';
        $cmd = $fill ? 'rg' : 'RG';
        $this->stream .= sprintf("%.3f %.3f %.3f %s %.2f %.2f %.2f %.2f re %s\n", $r, $g, $b, $cmd, $x, $y, $w, $h, $op);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, float $r = 0.82, float $g = 0.85, float $b = 0.88): void {
        $this->stream .= sprintf("%.3f %.3f %.3f RG 0.8 w %.2f %.2f m %.2f %.2f l S\n", $r, $g, $b, $x1, $y1, $x2, $y2);
    }

    public function text(float $x, float $y, string $text, int $size = 10, string $font = 'F1', float $r = 0.1, float $g = 0.12, float $b = 0.16): void {
        $this->stream .= sprintf(
            "BT /%s %d Tf %.3f %.3f %.3f rg 1 0 0 1 %.2f %.2f Tm (%s) Tj ET\n",
            $font,
            $size,
            $r,
            $g,
            $b,
            $x,
            $y,
            $this->esc($text)
        );
    }

    public function output(string $filename): void {
        $content = $this->stream;
        $objects = [];
        $objects[1] = "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
        $objects[2] = "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
        $objects[3] = "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R /F2 6 0 R /F3 7 0 R >> >> >>\nendobj\n";
        $objects[4] = "4 0 obj\n<< /Length " . strlen($content) . " >>\nstream\n" . $content . "endstream\nendobj\n";
        $objects[5] = "5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\n";
        $objects[6] = "6 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>\nendobj\n";
        $objects[7] = "7 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>\nendobj\n";

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $obj) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $obj;
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefPos . "\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $this->esc($filename) . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;
    }
}
