<?php

declare(strict_types=1);

namespace OCA\MdExport\Service;

use Mpdf\Mpdf;
use Mpdf\Config\ConfigVariables;
use Mpdf\Config\FontVariables;

class PdfConverter {

    /**
     * Convert an HTML string to a PDF binary string.
     */
    public function convert(string $html): string {
        $mpdf = new Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_top'    => 20,
            'margin_bottom' => 20,
            'margin_left'   => 20,
            'margin_right'  => 20,
            // Write temp files to NC's data dir temp space
            'tempDir'       => sys_get_temp_dir() . '/mpdf',
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S'); // 'S' = return as string
    }
}
