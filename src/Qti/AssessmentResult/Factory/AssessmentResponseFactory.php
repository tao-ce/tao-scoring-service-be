<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Factory;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use qtism\data\results\ItemResult;

class AssessmentResponseFactory
{
    private AssessmentResultComponentNavigator $assessmentResultComponentNavigator;

    public function __construct(AssessmentResultComponentNavigator $assessmentResultComponentNavigator)
    {
        $this->assessmentResultComponentNavigator = $assessmentResultComponentNavigator;
    }

    public function createResponseEncode(
        string $identifier,
        string $format,
        string $content
    ): AssessmentResponse {
        return $this->create(
            $identifier,
            sprintf('%s,base64,%s', $format, base64_encode($content))
        );
    }

    public function createFileResponse(
        string $identifier,
        string $fileName,
        string $mimeType,
        string $filePath
    ): AssessmentResponse {
        $metadata = $fileName ? sprintf('%s,%s', $fileName, $mimeType) : $mimeType;
        return $this->create(
            $identifier,
            sprintf('%s,bucket_path,%s', $metadata, $filePath)
        );
    }

    private function create(string $identifier, string $response): AssessmentResponse
    {
        return new AssessmentResponse($identifier, $response);
    }


    /**
     * @return AssessmentResponse[]
     */
    public function createFromItemResult(ItemResult $itemResult): array
    {
        $variables = $this->assessmentResultComponentNavigator->findAllItemResultResponseVariables($itemResult);

        $responses = [];
        foreach ($variables as $identifier => $variable) {
            $responses[] = $this->create(
                $identifier,
                $this->assessmentResultComponentNavigator->getResponseVariableStringValue($variable)
            );
        }

        return $responses;
    }
}
