<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2021 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Serializer\Normalizer;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\ResponseHandler;
use App\Serializer\Normalizer\ResponseHandlerNormalizer;
use PHPUnit\Framework\TestCase;

class ResponseHandlerNormalizerTest extends TestCase
{
    private const PROCESSING_RULES = [['engine' => 'manual']];

    /** @var ResponseHandlerNormalizer */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new ResponseHandlerNormalizer();
    }

    public function testItCanNormalizeDefaultResponseHandlerProperly(): void
    {
        $responseHandler = $this->createMock(ResponseHandler::class);
        $responseHandler->method('getId')->willReturn(1);
        $responseHandler->method('getProcessingRules')->willReturn(self::PROCESSING_RULES);

        self::assertSame(
            [
                'id' => 1,
                'deliveryId' => '*',
                'processingRules' => self::PROCESSING_RULES
            ],
            $this->subject->normalize($responseHandler)
        );
    }

    public function testItCanNormalizeDeliveryBasedResponseHandlerProperly(): void
    {
        $deliveryMock = $this->createMock(Delivery::class);
        $deliveryMock->method('getTaoIdentifier')->willReturn('delivery-id');

        $responseHandler = $this->createMock(ResponseHandler::class);
        $responseHandler->method('getId')->willReturn(1);
        $responseHandler->method('getDelivery')->willReturn($deliveryMock);
        $responseHandler->method('getProcessingRules')->willReturn(self::PROCESSING_RULES);

        self::assertSame(
            [
                'id' => 1,
                'deliveryId' => 'delivery-id',
                'processingRules' => self::PROCESSING_RULES
            ],
            $this->subject->normalize($responseHandler)
        );
    }
}
