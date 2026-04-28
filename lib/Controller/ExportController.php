<?php

declare(strict_types=1);

namespace OCA\MdExport\Controller;

use OCA\MdExport\Service\DocxConverter;
use OCA\MdExport\Service\HtmlRenderer;
use OCA\MdExport\Service\PathValidator;
use OCA\MdExport\Service\PdfConverter;
use OCA\MdExport\Service\ThemeRepository;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\Files\NotFoundException;
use OCP\IRequest;

class ExportController extends Controller {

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

    #[NoAdminRequired]
    public function export(int $fileId, string $format, string $themeId, string $outputPath): JSONResponse {
        if (!in_array($format, ['pdf', 'docx'], true)) {
            return new JSONResponse(['error' => 'Invalid format'], Http::STATUS_BAD_REQUEST);
        }

        try {
            $sourceFile = $this->pathValidator->getFileById($fileId);
            $outputFolder = $this->pathValidator->resolveOutputFolder($outputPath);
        } catch (NotFoundException $e) {
            return new JSONResponse(['error' => $e->getMessage()], Http::STATUS_NOT_FOUND);
        } catch (\InvalidArgumentException $e) {
            return new JSONResponse(['error' => $e->getMessage()], Http::STATUS_BAD_REQUEST);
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
            return new JSONResponse(['error' => 'Conversion failed: ' . $e->getMessage()], Http::STATUS_INTERNAL_SERVER_ERROR);
        }

        $overwritten = false;
        try {
            $existing = $outputFolder->get($outputName);
            $existing->putContent($content);
            $overwritten = true;
        } catch (NotFoundException) {
            $outputFolder->newFile($outputName, $content);
        }

        return new JSONResponse([
            'outputPath' => rtrim($outputPath, '/') . '/' . $outputName,
            'overwritten' => $overwritten,
        ]);
    }
}
