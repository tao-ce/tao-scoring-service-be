<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentResult\Factory\AssessmentResponseFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use League\Flysystem\FilesystemOperator;

class AssessmentResponseCreator
{
    private const BUCKET_KEY = 'bucketPath';
    private const FILENAME_KEY = 'fileName';
    private const PATTERN = '/^(?<' . self::FILENAME_KEY . '>[^,]+).*bucket_path,(?<' . self::BUCKET_KEY . '>[^,]+)/';

    private AssessmentItemResponseFormat $assessmentItemResponseFormat;
    private AssessmentResponseFactory $assessmentResponseFactory;
    private FilesystemOperator $deliveryExecutionUploadsStorage;

    public function __construct(
        AssessmentResponseFactory $assessmentResponseFactory,
        FilesystemOperator $deliveryExecutionUploadsStorage,
        AssessmentItemResponseFormat $assessmentItemResponseFormat,
    ) {
        $this->assessmentResponseFactory = $assessmentResponseFactory;
        $this->deliveryExecutionUploadsStorage = $deliveryExecutionUploadsStorage;
        $this->assessmentItemResponseFormat = $assessmentItemResponseFormat;
    }

    public function createResponseFrom(
        AssessmentItemInterface $item,
        AssessmentResponse $response
    ): ?AssessmentResponse {
        if ($this->assessmentItemResponseFormat->validateDownloadUrl($response)) {
            return $this->createResponseFromDownloadUrl($response);
        }

        $format = $this->assessmentItemResponseFormat->getFormatFromItem($item, $response->getIdentifier());
        if ($format) {
            return $this->createResponseWithFormat($response, $format);
        }

        return null;
    }

    private function createResponseFromDownloadUrl(AssessmentResponse $response): ?AssessmentResponse
    {
        $matches = [];
        $value = $response->getResponse();
        preg_match(self::PATTERN, $value, $matches);

        if (!array_key_exists(self::BUCKET_KEY, $matches)) {
            return null;
        }

        $bucketPath = $matches[self::BUCKET_KEY];
        $fileName = $matches[self::FILENAME_KEY];

        $mimeType = $this->deliveryExecutionUploadsStorage->mimeType($bucketPath);

        return $this->assessmentResponseFactory->createFileResponse(
            $response->getIdentifier(),
            $fileName,
            $mimeType,
            $bucketPath
        );
    }

    private function createResponseWithFormat(AssessmentResponse $response, string $format): AssessmentResponse
    {
        return $this->assessmentResponseFactory->createResponseEncode(
            $response->getIdentifier(),
            $format,
            $response->getResponse()
        );
    }
}
