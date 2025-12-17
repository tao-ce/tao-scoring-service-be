<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\Model\Component;
use App\Service\Assessment\AssessmentItemResponseFormat;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\data\content\interactions\TextFormat;

final class AssessmentItemResponseFormatTest extends TestCase
{
    private const FORMAT_XHTML = 2;

    private AssessmentItemResponseFormat $assessmentItemResponseFormat;

    /** @var AssessmentItemInterface|MockObject */
    private MockObject $assessmentItemMock;

    protected function setUp(): void
    {
        $this->assessmentItemResponseFormat = new AssessmentItemResponseFormat();
        $this->assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
    }

    public function testGetFormatFromItemWithoutComponents(): void
    {
        $format = $this->assessmentItemResponseFormat->getFormatFromItem(
            $this->assessmentItemMock,
            ''
        );

        self::assertNull($format);
    }

    public function testGetFormatFromItemWithoutExtendedTextInteraction(): void
    {
        $componentMock = $this->createMock(Component::class);

        $this->assessmentItemMock
            ->expects(self::once())
            ->method('getComponents')
            ->willReturn([$componentMock]);

        $format = $this->assessmentItemResponseFormat->getFormatFromItem(
            $this->assessmentItemMock,
            ''
        );

        self::assertNull($format);
    }

    public function testGetFormatFromItemReturnTextPlain(): void
    {
        $extendedTextInteractionMock = $this->createMock(Component::class);
        $extendedTextInteractionMock->method('getResponseIdentifier')->willReturn('IDENTIFIER');
        $extendedTextInteractionMock->method('getQtiClassName')->willReturn('extendedTextInteraction');

        $this->assessmentItemMock
            ->expects(self::once())
            ->method('getComponents')
            ->willReturn([$extendedTextInteractionMock]);

        $format = $this->assessmentItemResponseFormat->getFormatFromItem(
            $this->assessmentItemMock,
            'IDENTIFIER'
        );

        self::assertSame('text/plain', $format);
    }

    public function testGetFormatFromItemReturnTextHtml(): void
    {
        $extendedTextInteractionMock = $this->createMock(Component::class);
        $extendedTextInteractionMock->method('getResponseIdentifier')->willReturn('IDENTIFIER');
        $extendedTextInteractionMock->method('getQtiClassName')->willReturn('extendedTextInteraction');
        $extendedTextInteractionMock
            ->expects(self::once())
            ->method('getFormat')
            ->willReturn(TextFormat::getNameByConstant(self::FORMAT_XHTML));

        $this->assessmentItemMock
            ->expects(self::once())
            ->method('getComponents')
            ->willReturn([$extendedTextInteractionMock]);

        $format = $this->assessmentItemResponseFormat->getFormatFromItem(
            $this->assessmentItemMock,
            'IDENTIFIER'
        );

        self::assertSame('text/html', $format);
    }

    /**
     * @dataProvider providerValidateDownloadUrl
     */
    public function testValidateDownloadUrl(bool $expected, string $response): void
    {
        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getResponse')->willReturn($response);

        self::assertSame(
            $expected,
            $this->assessmentItemResponseFormat->validateDownloadUrl($assessmentResponseMock)
        );
    }

    public function providerValidateDownloadUrl(): array
    {
        return [
            'complete' => [true, 'file.pdf,download_url,http://'],
            'without-content' => [false, ',download_url,'],
            'only-file-name' => [false, 'file.pdf,download_url,'],
            'only-url' => [false, ',download_url,http://'],
            'wrong-format' => [false, 'file.pdf,download,http://'],
        ];
    }
}
