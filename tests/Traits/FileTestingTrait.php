<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Traits;

use League\Flysystem\FilesystemOperator;
use Symfony\Component\DependencyInjection\ContainerInterface;

trait FileTestingTrait
{
    private FilesystemOperator $testXmlStorage;
    private FilesystemOperator $resultXmlStorage;
    private string $resourcesDir;

    protected function setUpFileTesting(ContainerInterface $container, string $resourcesDir): void
    {
        $this->testXmlStorage = $container->get('qti_compiled_packages.storage');
        $this->resultXmlStorage = $container->get('qti_delivery_result_xmls.storage');
        $this->resourcesDir = realpath($resourcesDir);
    }

    protected function addCompilePackage(string $taoDeliveryId): void
    {
        $this->addDirectoryFiles(
            sprintf('%s/compiled-packages/%s', $this->resourcesDir, $taoDeliveryId),
            $taoDeliveryId
        );
    }

    private function addDirectoryFiles(string $directoryPath, string $taoDeliveryId): void
    {
        $directory = dir($directoryPath);
        while (false !== ($entry = $directory->read())) {
            $this->addFile($entry, $directoryPath, $taoDeliveryId);
        }
    }

    private function addFile(string $filename, string $directoryPath, string $taoDeliveryId): void
    {
        if ($filename === '.' || $filename === '..') {
            return;
        }

        $filePath = sprintf('%s/%s', $directoryPath, $filename);
        if (is_dir($filePath)) {
            $this->addDirectoryFiles($filePath, sprintf('%s/%s', $taoDeliveryId, $filename));
            return;
        }

        $this->testXmlStorage->write(
            sprintf('%s/%s', $taoDeliveryId, $filename),
            file_get_contents($filePath)
        );
    }

    private function addResultPackage(string $resultFilePath): void
    {
        $resultsPath = sprintf('%s/result/%s', $this->resourcesDir, $resultFilePath);

        $this->resultXmlStorage->write(
            $resultFilePath,
            file_get_contents($resultsPath)
        );
    }
}
