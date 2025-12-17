<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Exception;

use Exception;
use qtism\data\AssessmentItem;
use Throwable;

class QtiAssessmentItemException extends Exception
{
    public static function fromCreateXmlString(string $xmlString, Throwable $throwable): self
    {
        return new self(
            sprintf('Unable to create the xml from a string: %s', $xmlString),
            $throwable->getCode(),
            $throwable
        );
    }

    public static function fromDocumentNotInstance(): self
    {
        return new self(
            sprintf('Document Component is not an instance of %s', AssessmentItem::class)
        );
    }
}
