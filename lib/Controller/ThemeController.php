<?php

declare(strict_types=1);

namespace OCA\MdExport\Controller;

use OCA\MdExport\Service\ThemeRepository;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\OCSController;
use OCP\IRequest;

class ThemeController extends OCSController {

    public function __construct(
        string $appName,
        IRequest $request,
        private readonly ThemeRepository $themeRepository,
    ) {
        parent::__construct($appName, $request);
    }

    #[NoAdminRequired]
    public function list(): DataResponse {
        return new DataResponse($this->themeRepository->listThemes());
    }

    #[NoAdminRequired]
    public function upload(string $name, string $css): DataResponse {
        if (empty($name) || empty($css)) {
            return new DataResponse(['error' => 'Name and CSS are required'], Http::STATUS_BAD_REQUEST);
        }

        $this->themeRepository->saveCustomTheme($name, $css);
        return new DataResponse(['id' => 'custom:' . $name]);
    }

    #[NoAdminRequired]
    public function delete(string $name): DataResponse {
        $this->themeRepository->deleteCustomTheme($name);
        return new DataResponse([]);
    }
}
