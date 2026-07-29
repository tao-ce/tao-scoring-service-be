<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest;

use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use App\Qti\AssessmentTest\Factory\AssessmentTestFactoryInterface;
use App\Qti\AssessmentTest\Factory\QtiAssessmentItemFactoryInterface;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoader;
use App\Qti\AssessmentTest\Search\QtiComponentSearchInterface;
use App\Qti\Model\Component;
use App\Scoring\Component\ComponentIdentifiersGetter;
use Exception;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class AssessmentTestLoaderTest extends TestCase
{
    private const LOCALE = 'locale_1';
    private const TEST_XML_FILENAME = 'compact-test.xml';
    private const MANIFEST_XML_FILENAME = 'imsmanifest.xml';
    private const PATH_LOCALE = '__locale';
    private const DELIVERY_ID = 'delivery-id-123';
    private FilesystemOperator|MockObject $storageMock;
    private QtiAssessmentItemFactoryInterface|MockObject $qtiAssessmentItemFactoryMock;
    private QtiComponentSearchInterface|MockObject $qtiComponentSearchMock;
    private LoggerInterface|MockObject $loggerMock;
    private AssessmentTestFactoryInterface|MockObject $assessmentTestFactoryMock;
    private ComponentIdentifiersGetter|MockObject $componentIdentifiersGetterMock;
    private AssessmentTestLoader $subject;

    protected function setUp(): void
    {
        $this->storageMock = $this->createMock(FilesystemOperator::class);
        $this->assessmentTestFactoryMock = $this->createMock(AssessmentTestFactoryInterface::class);
        $this->qtiAssessmentItemFactoryMock = $this->createMock(QtiAssessmentItemFactoryInterface::class);
        $this->qtiComponentSearchMock = $this->createMock(QtiComponentSearchInterface::class);
        $this->componentIdentifiersGetterMock = $this->createMock(ComponentIdentifiersGetter::class);
        $this->loggerMock = $this->createMock(LoggerInterface::class);

        $this->subject = new AssessmentTestLoader(
            $this->storageMock,
            $this->assessmentTestFactoryMock,
            $this->qtiAssessmentItemFactoryMock,
            $this->qtiComponentSearchMock,
            $this->componentIdentifiersGetterMock,
            $this->loggerMock
        );
    }

    /**
     * @throws FilesystemException
     */
    public function testLoadByDeliveryIdAndLogTheException(): void
    {
        $testPathWithoutLocale = sprintf(
            '%s/%s',
            self::DELIVERY_ID,
            self::TEST_XML_FILENAME
        );
        $manifestPathWithoutLocale = sprintf(
            '%s/%s',
            self::DELIVERY_ID,
            self::MANIFEST_XML_FILENAME
        );

        $this->storageMock
            ->expects(self::atLeastOnce())
            ->method('read')
            ->withConsecutive(
                [$testPathWithoutLocale],
                [$manifestPathWithoutLocale]
            )
            ->willReturn('xmlContent');

        $itemMock = $this->createMock(AssessmentItemInterface::class);

        $testMock = $this->createMock(AssessmentTestInterface::class);
        $testMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$itemMock]);
        $testMock
            ->expects(self::once())
            ->method('addItem');

        $this->qtiAssessmentItemFactoryMock
            ->expects(self::once())
            ->method('createFromItemFile')
            ->willThrowException(new Exception('Error'));

        $this->loggerMock
            ->expects(self::once())
            ->method('info')
            ->with('Attempt to add the component failed: Error', []);

        $this->assessmentTestFactoryMock
            ->expects(self::once())
            ->method('createFromXmlString')
            ->with('xmlContent')
            ->willReturn($testMock);

        self::assertSame($testMock, $this->subject->loadByDeliveryId(self::DELIVERY_ID));
    }

    /**
     * @throws FilesystemException
     */
    public function testLoadByDeliveryId(): void
    {
        $testPathWithoutLocale = sprintf(
            '%s/%s',
            self::DELIVERY_ID,
            self::TEST_XML_FILENAME
        );
        $manifestPathWithoutLocale = sprintf(
            '%s/%s',
            self::DELIVERY_ID,
            self::MANIFEST_XML_FILENAME
        );

        $this
            ->storageMock
            ->expects(self::atLeastOnce())
            ->method('read')
            ->withConsecutive(
                [$testPathWithoutLocale],
                [$manifestPathWithoutLocale]
            )
            ->willReturn('xmlContent');

        $itemMock = $this->createMock(AssessmentItemInterface::class);
        $itemMock
            ->expects(self::once())
            ->method('addComponent');

        $assessmentTestStub = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestStub
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$itemMock]);
        $assessmentTestStub
            ->expects(self::once())
            ->method('addItem');

        $assessmentItemMock = ['data' => [ 'body' => ['elements' => []]]];

        $this->componentIdentifiersGetterMock
            ->expects(self::once())
            ->method('getComponentIdentifiers')
            ->willReturn(['extendedTextInteraction', 'uploadInteraction']);

        $this->qtiComponentSearchMock
            ->expects(self::exactly(2))
            ->method('searchByClassName')
            ->withConsecutive([['elements' => []], 'extendedTextInteraction'], [['elements' => []], 'uploadInteraction'])
            ->willReturnOnConsecutiveCalls([], [$this->createMock(Component::class)]);

        $this->qtiAssessmentItemFactoryMock
            ->expects(self::once())
            ->method('createFromItemFile')
            ->willReturn($assessmentItemMock);

        $this->assessmentTestFactoryMock
            ->expects(self::once())
            ->method('createFromXmlString')
            ->with('xmlContent')
            ->willReturn($assessmentTestStub);

        self::assertSame($assessmentTestStub, $this->subject->loadByDeliveryId(self::DELIVERY_ID));
    }

    /**
     * @throws FilesystemException
     */
    public function testLoadByDeliveryIdAndLocaleWithLocale(): void
    {
        $testPathWithoutLocale = sprintf(
            '%s/%s/%s/%s',
            self::DELIVERY_ID,
            self::PATH_LOCALE,
            self::LOCALE,
            self::TEST_XML_FILENAME
        );
        $manifestPathWithoutLocale = sprintf(
            '%s/%s/%s/%s',
            self::DELIVERY_ID,
            self::PATH_LOCALE,
            self::LOCALE,
            self::MANIFEST_XML_FILENAME
        );

        $this
            ->storageMock
            ->expects(self::atLeastOnce())
            ->method('read')
            ->withConsecutive(
                [$testPathWithoutLocale],
                [$manifestPathWithoutLocale]
            )
            ->willReturn('xmlContent');

        $itemMock = $this->createMock(AssessmentItemInterface::class);
        $itemMock
            ->expects(self::once())
            ->method('addComponent');

        $assessmentTestStub = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestStub
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$itemMock]);
        $assessmentTestStub
            ->expects(self::once())
            ->method('addItem');

        $assessmentItemMock = ['data' => [ 'body' => ['elements' => []]]];

        $this->componentIdentifiersGetterMock
            ->expects(self::once())
            ->method('getComponentIdentifiers')
            ->willReturn(['extendedTextInteraction', 'uploadInteraction']);

        $this->qtiComponentSearchMock
            ->expects(self::exactly(2))
            ->method('searchByClassName')
            ->withConsecutive([['elements' => []], 'extendedTextInteraction'], [['elements' => []], 'uploadInteraction'])
            ->willReturnOnConsecutiveCalls([], [$this->createMock(Component::class)]);

        $this->qtiAssessmentItemFactoryMock
            ->expects(self::once())
            ->method('createFromItemFile')
            ->willReturn($assessmentItemMock);

        $this->assessmentTestFactoryMock
            ->expects(self::once())
            ->method('createFromXmlString')
            ->with('xmlContent')
            ->willReturn($assessmentTestStub);

        self::assertSame(
            $assessmentTestStub,
            $this->subject->loadByDeliveryIdAndLocale(self::DELIVERY_ID, self::LOCALE)
        );
    }

    /**
     * @throws FilesystemException
     */
    public function testLoadByDeliveryIdAndLocaleWithLocaleAndLogException(): void
    {
        $testPathWithoutLocale = sprintf(
            '%s/%s/%s/%s',
            self::DELIVERY_ID,
            self::PATH_LOCALE,
            self::LOCALE,
            self::TEST_XML_FILENAME
        );
        $manifestPathWithoutLocale = sprintf(
            '%s/%s/%s/%s',
            self::DELIVERY_ID,
            self::PATH_LOCALE,
            self::LOCALE,
            self::MANIFEST_XML_FILENAME
        );

        $this
            ->storageMock
            ->expects(self::atLeastOnce())
            ->method('read')
            ->withConsecutive(
                [$testPathWithoutLocale],
                [$manifestPathWithoutLocale]
            )
            ->willReturn('xmlContent');

        $itemMock = $this->createMock(AssessmentItemInterface::class);

        $testMock = $this->createMock(AssessmentTestInterface::class);
        $testMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$itemMock]);
        $testMock
            ->expects(self::once())
            ->method('addItem');

        $this->qtiAssessmentItemFactoryMock
            ->expects(self::once())
            ->method('createFromItemFile')
            ->willThrowException(new Exception('Error'));

        $this->loggerMock
            ->expects(self::once())
            ->method('info')
            ->with('Attempt to add the component failed: Error', []);

        $this->assessmentTestFactoryMock
            ->expects(self::once())
            ->method('createFromXmlString')
            ->with('xmlContent')
            ->willReturn($testMock);

        self::assertSame($testMock, $this->subject->loadByDeliveryIdAndLocale(self::DELIVERY_ID, self::LOCALE));
    }

    /**
     * @throws FilesystemException
     */
    public function testLoadByDeliveryIdAndLocaleWithoutLocale(): void
    {
        $testPathWithoutLocale = sprintf(
            '%s/%s',
            self::DELIVERY_ID,
            self::TEST_XML_FILENAME

        );
        $manifestPathWithoutLocale = sprintf(
            '%s/%s',
            self::DELIVERY_ID,
            self::MANIFEST_XML_FILENAME
        );

        $this
            ->storageMock
            ->expects(self::atLeastOnce())
            ->method('read')
            ->withConsecutive(
                [$testPathWithoutLocale],
                [$manifestPathWithoutLocale]
            )
            ->willReturn('xmlContent');

        $itemMock = $this->createMock(AssessmentItemInterface::class);
        $itemMock
            ->expects(self::once())
            ->method('addComponent');

        $assessmentTestStub = $this->createMock(AssessmentTestInterface::class);
        $assessmentTestStub
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$itemMock]);
        $assessmentTestStub
            ->expects(self::once())
            ->method('addItem');

        $assessmentItemMock = ['data' => [ 'body' => ['elements' => []]]];

        $this->componentIdentifiersGetterMock
            ->expects(self::once())
            ->method('getComponentIdentifiers')
            ->willReturn(['extendedTextInteraction', 'uploadInteraction']);

        $this->qtiComponentSearchMock
            ->expects(self::exactly(2))
            ->method('searchByClassName')
            ->withConsecutive([['elements' => []], 'extendedTextInteraction'], [['elements' => []], 'uploadInteraction'])
            ->willReturnOnConsecutiveCalls([], [$this->createMock(Component::class)]);

        $this->qtiAssessmentItemFactoryMock
            ->expects(self::once())
            ->method('createFromItemFile')
            ->willReturn($assessmentItemMock);

        $this->assessmentTestFactoryMock
            ->expects(self::once())
            ->method('createFromXmlString')
            ->with('xmlContent')
            ->willReturn($assessmentTestStub);

        self::assertSame(
            $assessmentTestStub,
            $this->subject->loadByDeliveryIdAndLocale(self::DELIVERY_ID, null)
        );
    }
}
