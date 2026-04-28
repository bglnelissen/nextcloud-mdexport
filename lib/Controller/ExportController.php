<?php

declare(strict_types=1);

namespace OCA\MdExport\Controller;

use OCA\MdExport\Service\DocxConverter;
use OCA\MdExport\Service\HtmlRenderer;
use OCA\MdExport\Service\PathValidator;
use OCA\MdExport\Service\PdfConverter;
use OCA\MdExport\Service\ThemeRepository;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\Files\NotFoundException;
use OCP\IRequest;

class ExportController extends OCSController {

    public function __construct(
        string $appName,
        IRequest $request,
        private readonly PathValidator $pathValidator,
        private readonly HtmlRenderer $htmlRenderer,
        private readonly PdfConverter $pdfConverter,
        private readonly DocxConverter $docxConverter,
        private readonly ThemeRepository $themeRepository,
    ) {
        parent::__construct($appName, $request);
    }

    /**
     * Export a Markdown file to PDF or DOCX.
     *
     * @param int    $fileId     NC file ID of the source .md file
     * @param string $format     'pdf' or 'docx'
     * @param string $themeId    Theme ID (e.g. 'minimal' or 'custom:mytheme')
     * @param string $outputPath Path to output folder within user storage
     */
    #[NoAdminRequired]
    public function export(int $fileId, string $format, string $themeId, string $outputPath): DataResponse {
        if (!in_array($format, ['pdf', 'docx'], true)) {
            return new DataResponse(['error' => 'Invalid format'], Http::STATUS_BAD_REQUEST);
        }

        try {
            $sourceFile = $this->pathValidator->getFileById($fileId);
            $outputFolder = $this->pathValidator->resolveOutputFolder($outputPath);
        } catch (NotFoundException $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_NOT_FOUND);
        } catch (\InvalidArgumentException $e) {
            return new DataResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
        }

        $markdown = $sourceFile->getContent();
        $css = $this->themeRepository->getCss($themeId);
        $html = $this->htmlRenderer->render($markdown, $css);

        $baseName = pathinfo($sourceFile->getName(), PATHINFO_FILENAME);
        $outputName = $baseName . '.' . $format;

        try {
            if ($format === 'pdf') {
                $content = $this->pdfConverter->convert($html);
            } else {
                $content = $this->docxConverter->convert($html);
            }
        } catch (\Exception $e) {
            return new DataResponse(['error' => 'Conversion failed: ' . $e->getMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
        }

        // Write output file — overwrite if it already exists
        try {
            $existing = $outputFolder->get($outputName);
            $existing->putContent($content);
        } catch (NotFoundException) {
            $outputFolder->newFile($outputName, $content);
        }

        return new DataResponse(['outputPath' => $outputPath . '/' . $outputName]);
    }
}
