<?php

declare(strict_types=1);

namespace OCA\MdExport\Service;

use Mpdf\Mpdf;

class PdfConverter {

    // Cache the wkhtmltopdf binary path for the lifetime of this request
    private static ?string $wkhtmltopdfPath = null;
    private static bool $wkhtmltopdfChecked = false;

    /**
     * Convert an HTML string to a PDF binary string.
     * Uses wkhtmltopdf if available, falls back to mPDF.
     */
    public function convert(string $html): string {
        $wk = $this->findWkhtmltopdf();
        if ($wk !== null) {
            return $this->convertWithWkhtmltopdf($wk, $html);
        }
        return $this->convertWithMpdf($html);
    }

    private function convertWithWkhtmltopdf(string $binary, string $html): string {
        $inputFile = tempnam(sys_get_temp_dir(), 'mdexport_in_') . '.html';
        $outputFile = tempnam(sys_get_temp_dir(), 'mdexport_out_') . '.pdf';

        try {
            file_put_contents($inputFile, $html);

            $cmd = escapeshellcmd($binary)
                . ' --quiet'
                . ' --encoding utf-8'
                . ' --enable-local-file-access'
                . ' ' . escapeshellarg($inputFile)
                . ' ' . escapeshellarg($outputFile);

            exec($cmd, $output, $exitCode);

            if ($exitCode !== 0 || !file_exists($outputFile)) {
                throw new \RuntimeException('wkhtmltopdf failed with exit code ' . $exitCode);
            }

            return file_get_contents($outputFile);
        } finally {
            @unlink($inputFile);
            @unlink($outputFile);
        }
    }

    private function convertWithMpdf(string $html): string {
        $tmpDir = sys_get_temp_dir() . '/mpdf';
        if (!is_dir($tmpDir)) {
            mkdir($tmpDir, 0755, true);
        }

        $mpdf = new Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_top'    => 20,
            'margin_bottom' => 20,
            'margin_left'   => 20,
            'margin_right'  => 20,
            'tempDir'       => $tmpDir,
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }

    private function findWkhtmltopdf(): ?string {
        if (self::$wkhtmltopdfChecked) {
            return self::$wkhtmltopdfPath;
        }

        self::$wkhtmltopdfChecked = true;

        // Check common locations and PATH
        $candidates = ['wkhtmltopdf', '/usr/bin/wkhtmltopdf', '/usr/local/bin/wkhtmltopdf'];
        foreach ($candidates as $candidate) {
            $path = trim((string) shell_exec('which ' . escapeshellarg($candidate) . ' 2>/dev/null'));
            if ($path !== '' && is_executable($path)) {
                self::$wkhtmltopdfPath = $path;
                return $path;
            }
        }

        return null;
    }
}
