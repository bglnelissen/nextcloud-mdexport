<?php

declare(strict_types=1);

namespace OCA\MdExport\Controller;

use OCA\MdExport\Service\ThemeRepository;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;

class ThemeController extends Controller {

    public function __construct(
        string $appName,
        IRequest $request,
        private readonly ThemeRepository $themeRepository,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    public function list(): JSONResponse {
        return new JSONResponse($this->themeRepository->listThemes());
    }

    #[NoAdminRequired]
    public function upload(string $name, string $css): JSONResponse {
        if (empty($name) || empty($css)) {
            return new JSONResponse(['error' => 'Name and CSS are required'], Http::STATUS_BAD_REQUEST);
        }
        $this->themeRepository->saveCustomTheme($name, $css);
        return new JSONResponse(['id' => 'custom:' . $name]);
    }

    #[NoAdminRequired]
    public function delete(string $name): JSONResponse {
        $this->themeRepository->deleteCustomTheme($name);
        return new JSONResponse([]);
    }
}
