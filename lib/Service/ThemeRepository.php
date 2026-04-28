<?php

declare(strict_types=1);

namespace OCA\MdExport\Service;

use OCA\MdExport\AppInfo\Application;
use OCP\Files\IAppData;
use OCP\Files\NotFoundException;

class ThemeRepository {

    // Default themes ship read-only inside the app
    private const DEFAULT_THEMES = ['minimal', 'academic', 'modern', 'print', 'dark'];

    public function __construct(
        private readonly IAppData $appData,
        private readonly string $userId,
    ) {}

    /**
     * Return all available themes: defaults + user's custom themes.
     *
     * @return array<array{id: string, label: string, custom: bool}>
     */
    public function listThemes(): array {
        $themes = [];

        foreach (self::DEFAULT_THEMES as $name) {
            $themes[] = ['id' => $name, 'label' => ucfirst($name), 'custom' => false];
        }

        foreach ($this->listCustomThemes() as $name) {
            $themes[] = ['id' => 'custom:' . $name, 'label' => $name, 'custom' => true];
        }

        return $themes;
    }

    /**
     * Return the CSS content for a given theme ID.
     */
    public function getCss(string $themeId): string {
        if (str_starts_with($themeId, 'custom:')) {
            return $this->getCustomCss(substr($themeId, 7));
        }

        return $this->getDefaultCss($themeId);
    }

    private function getDefaultCss(string $name): string {
        if (!in_array($name, self::DEFAULT_THEMES, true)) {
            throw new \InvalidArgumentException("Unknown default theme: $name");
        }

        $path = dirname(__DIR__, 2) . '/themes/' . $name . '.css';

        if (!file_exists($path)) {
            return ''; // theme file not yet created, fail gracefully
        }

        return file_get_contents($path);
    }

    private function getCustomCss(string $name): string {
        try {
            $folder = $this->getUserThemeFolder();
            $file = $folder->getFile($name . '.css');
            return $file->getContent();
        } catch (NotFoundException) {
            throw new NotFoundException("Custom theme '$name' not found");
        }
    }

    /** @return string[] */
    private function listCustomThemes(): array {
        try {
            $folder = $this->getUserThemeFolder();
            $names = [];
            foreach ($folder->getDirectoryListing() as $node) {
                if ($node instanceof \OCP\Files\File && str_ends_with($node->getName(), '.css')) {
                    $names[] = basename($node->getName(), '.css');
                }
            }
            return $names;
        } catch (NotFoundException) {
            return [];
        }
    }

    public function saveCustomTheme(string $name, string $css): void {
        $folder = $this->getUserThemeFolder(true);
        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name) . '.css';

        try {
            $file = $folder->getFile($filename);
            $file->putContent($css);
        } catch (NotFoundException) {
            $folder->newFile($filename, $css);
        }
    }

    public function deleteCustomTheme(string $name): void {
        try {
            $folder = $this->getUserThemeFolder();
            $file = $folder->getFile($name . '.css');
            $file->delete();
        } catch (NotFoundException) {
            // Already gone — ignore
        }
    }

    private function getUserThemeFolder(bool $create = false): \OCP\Files\SimpleFS\ISimpleFolder {
        $folderName = 'mdexport_themes_' . $this->userId;
        try {
            return $this->appData->getFolder($folderName);
        } catch (NotFoundException) {
            if ($create) {
                return $this->appData->newFolder($folderName);
            }
            throw new NotFoundException("Theme folder not found");
        }
    }
}
