<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Factory;

use App\Qti\AssessmentTest\AssessmentItemInterface;
use League\Flysystem\FileNotFoundException;
use League\Flysystem\FilesystemOperator;

final class QtiAssessmentItemFactory implements QtiAssessmentItemFactoryInterface
{
    private FilesystemOperator $qtiCompiledPackagesStorage;

    public function __construct(
        FilesystemOperator $qtiCompiledPackagesStorage
    ) {
        $this->qtiCompiledPackagesStorage = $qtiCompiledPackagesStorage;
    }

    /**
     * @throws FileNotFoundException
     */
    public function createFromItemFile(AssessmentItemInterface $item, string $deliveryId): array
    {
        $filePathItem = sprintf('%s/%s', $deliveryId, $item->getItemRef()->getHref());
        $qtiItemString = $this->qtiCompiledPackagesStorage->read($filePathItem);

        return json_decode($qtiItemString, true);
    }
}
