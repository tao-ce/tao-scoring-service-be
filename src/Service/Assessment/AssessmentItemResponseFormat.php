<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\Model\Component;
use qtism\data\content\interactions\ExtendedTextInteraction;
use qtism\data\content\interactions\TextFormat;

class AssessmentItemResponseFormat
{
    private const DOWNLOAD_URL_REGEX = '/([^\s\,]+)(,download_url,)([^\s\,]+)/';
    private const FORMAT_HTML = 'text/html';
    private const FORMAT_TEXT = 'text/plain';

    public function validateDownloadUrl(AssessmentResponse $response): bool
    {
        return (bool) preg_match(self::DOWNLOAD_URL_REGEX, $response->getResponse());
    }

    public function getFormatFromItem(AssessmentItemInterface $item, string $responseIdentifier): ?string
    {
        /** @var Component|ExtendedTextInteraction $component */
        foreach ($item->getComponents() as $component) {
            if ($this->validateComponent($component, $responseIdentifier)) {
                return $this->getFormatFromComponent($component);
            }
        }

        return null;
    }

    private function validateComponent(Component $component, string $responseIdentifier): bool
    {
        if ($component->getQtiClassName() == 'extendedTextInteraction') {
            return $responseIdentifier === $component->getResponseIdentifier();
        }

        return false;
    }

    private function getFormatFromComponent(Component $component): ?string
    {
        if (TextFormat::XHTML === TextFormat::getConstantByName($component->getFormat())) {
            return self::FORMAT_HTML;
        }

        return self::FORMAT_TEXT;
    }
}
