<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Exception;

use App\Domain\Entity\Delivery;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use Exception;
use Throwable;

class AssessmentTestProcessorException extends Exception
{
    public static function fromProcess(Delivery $delivery, Throwable $exception): self
    {
        $errorMessage = sprintf(
            '[T:%s] Unable to flush scoring engines: %s',
            $delivery->getTenantId(),
            $exception->getMessage()
        );

        return new self($errorMessage);
    }

    public static function fromGetItems(Delivery $delivery, Throwable $exception): self
    {
        $errorMessage = sprintf(
            '[T:%s] Unable to extract items from the delivery `%s`: %s',
            $delivery->getTenantId(),
            $delivery->getTaoIdentifier(),
            $exception->getMessage()
        );

        return new self($errorMessage);
    }

    public static function fromPrepareItemForSendingToScoringEngine(AssessmentItemInterface $item, Delivery $delivery, Throwable $previous): self
    {
        $errorMessage = sprintf(
            '[T:%s] Error during processing item `%s` of delivery `%s`: %s',
            $delivery->getTenantId(),
            $item->getIdentifier(),
            $delivery->getTaoIdentifier(),
            $previous->getMessage()
        );

        return new self($errorMessage, $previous->getCode(), $previous);
    }

    public static function fromPrepareTestForSendingToScoringEngine(AssessmentTestInterface $test, Delivery $delivery, Throwable $previous): self
    {
        $errorMessage = sprintf(
            '[T:%s] Error during processing test `%s` of delivery `%s`: %s',
            $delivery->getTenantId(),
            $test->getIdentifier(),
            $delivery->getTaoIdentifier(),
            $previous->getMessage()
        );

        return new self($errorMessage, $previous->getCode(), $previous);
    }
}
