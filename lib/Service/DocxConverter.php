<?php

declare(strict_types=1);

namespace OCA\MdExport\Service;

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Shared\Html as PhpWordHtml;

class DocxConverter {

    /**
     * Convert an HTML string to a DOCX binary string.
     *
     * Note: DOCX output quality is limited. Headings, fonts and basic colours
     * work well. Complex layout (multi-column, custom margins, page breaks)
     * does not. Use PDF for best results.
     */
    public function convert(string $html): string {
        $phpWord = new PhpWord();
        $section = $phpWord->addSection();

        PhpWordHtml::addHtml($section, $html, false, false);

        $tmpFile = tempnam(sys_get_temp_dir(), 'mdexport_') . '.docx';
        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $writer->save($tmpFile);

        $content = file_get_contents($tmpFile);
        unlink($tmpFile);

        return $content;
    }
}
