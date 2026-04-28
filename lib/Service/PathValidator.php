<?php

declare(strict_types=1);

namespace OCA\MdExport\Service;

use OCP\Files\IRootFolder;
use OCP\Files\NotFoundException;

class PathValidator {

    public function __construct(
        private readonly IRootFolder $rootFolder,
        private readonly string $userId,
    ) {}

    /**
     * Resolve a file by ID and verify it belongs to the current user.
     * Never accepts raw paths — always validates via file ID.
     *
     * @throws NotFoundException
     */
    public function getFileById(int $fileId): \OCP\Files\File {
        $userFolder = $this->rootFolder->getUserFolder($this->userId);
        $nodes = $userFolder->getById($fileId);

        if (empty($nodes)) {
            throw new NotFoundException("File $fileId not found in user folder");
        }

        $node = $nodes[0];

        if (!($node instanceof \OCP\Files\File)) {
            throw new NotFoundException("Node $fileId is not a file");
        }

        return $node;
    }

    /**
     * Resolve an output path and verify it is within the user's folder.
     *
     * @throws \InvalidArgumentException on path traversal attempt
     * @throws NotFoundException
     */
    public function resolveOutputFolder(string $outputPath): \OCP\Files\Folder {
        $userFolder = $this->rootFolder->getUserFolder($this->userId);

        // Normalise and reject traversal attempts
        $clean = '/' . trim($outputPath, '/');
        if (str_contains($clean, '..')) {
            throw new \InvalidArgumentException('Path traversal detected');
        }

        try {
            $node = $userFolder->get($clean);
        } catch (NotFoundException) {
            // Create the folder if it does not exist
            $node = $userFolder->newFolder($clean);
        }

        if (!($node instanceof \OCP\Files\Folder)) {
            throw new \InvalidArgumentException('Output path is not a folder');
        }

        return $node;
    }
}
