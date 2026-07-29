<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Entity;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\ValueObject\ScoringStrategy;
use DomainException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class DeliveryExecutionTest extends TestCase
{
    private const TENANT_ID = 'tenant-1';
    private const TAO_IDENTIFIER = 'taoDeliveryExecutionIdentifier';
    private const ASSESSMENT_RESULT_PATH = 'path/to/assessment/xml';
    private const TAO_TEST_TAKER_IDENTIFIER = 'taoTestTakerId';
    private const TEST_TAKER_GROUP_IDENTIFIER = 'taoTestTakerGroup';
    private const LTI_CLIENT_ID = 'ltiClientId';
    private const LTI_PLATFORM_ISSUER = 'ltiPlatformIssuer';
    private const LTI_AGS_CLAIM = ['lti' => 'ags'];
    private const LOCALE = 'locale';
    private Delivery|MockObject $deliveryMock;
    private DeliveryExecution $subject;
    protected function setUp(): void
    {
        $this->deliveryMock = $this->createMock(Delivery::class);

        $this->subject = new DeliveryExecution(
            self::TAO_IDENTIFIER,
            self::TAO_TEST_TAKER_IDENTIFIER,
            self::ASSESSMENT_RESULT_PATH,
            $this->deliveryMock,
            self::LTI_CLIENT_ID,
            self::LTI_PLATFORM_ISSUER,
            self::LTI_AGS_CLAIM,
            1,
            true,
            self::LOCALE,
        );
    }

    public function testConstructor(): void
    {
        self::assertNull($this->subject->getId());
        self::assertSame(self::TAO_IDENTIFIER, $this->subject->getTaoIdentifier());
        self::assertSame(self::TAO_TEST_TAKER_IDENTIFIER, $this->subject->getTaoTestTakerIdentifier());
        self::assertNull($this->subject->getTaoTestTakerGroupIdentifier());
        self::assertSame(self::ASSESSMENT_RESULT_PATH, $this->subject->getAssessmentResultPath());
        self::assertSame($this->deliveryMock, $this->subject->getDelivery());
        self::assertCount(0, $this->subject->getScorableItems());
        self::assertSame('pending', $this->subject->getStatus());
        self::assertSame(self::LTI_CLIENT_ID, $this->subject->getLtiClientId());
        self::assertSame(self::LTI_PLATFORM_ISSUER, $this->subject->getLtiPlatformIssuer());
        self::assertSame(self::LTI_AGS_CLAIM, $this->subject->getLtiAgsClaim());
        self::assertTrue($this->subject->isCurrent());
        self::assertSame(1, $this->subject->getAttempt());
        self::assertSame(self::LOCALE, $this->subject->getLocale());
        self::assertEquals($this->subject->getScoringStrategy(), ScoringStrategy::getDefaultScoringStrategy());
        self::assertNull($this->subject->getScoringStrategySettings());
        self::assertFalse($this->subject->isAppeal());
    }

    public function testSetAndGetTaoTestTakerGroupIdentifier(): void
    {
        $this->subject->setTaoTestTakerGroupIdentifier(self::TEST_TAKER_GROUP_IDENTIFIER);
        self::assertSame(self::TEST_TAKER_GROUP_IDENTIFIER, $this->subject->getTaoTestTakerGroupIdentifier());
    }

    public function testGetSetStatus(): void
    {
        self::assertSame('pending', $this->subject->getStatus());
        self::assertTrue($this->subject->isStatusPending());

        $this->subject->setStatus('sending');
        self::assertSame('sending', $this->subject->getStatus());

        $this->subject->setStatus('sent');
        self::assertSame('sent', $this->subject->getStatus());

        $this->subject->setStatus('calculation');
        self::assertSame('calculation', $this->subject->getStatus());

        $this->subject->setStatus('submitted');
        self::assertSame('submitted', $this->subject->getStatus());

        $this->subject->setStatus('completed');
        self::assertSame('completed', $this->subject->getStatus());

        $this->subject->setStatus('error');
        self::assertSame('error', $this->subject->getStatus());
    }

    public function testItThrowsExceptionOnAttemptToSetNonSupportedStatus(): void
    {
        $invalidStatus = 'invalid-status';

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(sprintf('%d is not allowed status value', $invalidStatus));

        $this->subject->setStatus($invalidStatus);
    }

    public function testItCanSetAndGetDelivery(): void
    {
        /** @var Delivery|MockObject $delivery */
        $delivery = $this->createMock(Delivery::class);

        $this->subject->setDelivery($delivery);

        self::assertSame($delivery, $this->subject->getDelivery());
    }

    public function testItCanAddAndGetScorableItems(): void
    {
        self::assertCount(0, $this->subject->getScorableItems());

        /** @var ScorableItem|MockObject $externalScoredItem */
        $externalScoredItem = $this->createMock(ScorableItem::class);

        $this->subject->addScorableItem($externalScoredItem);

        self::assertCount(1, $this->subject->getScorableItems());
        self::assertSame($externalScoredItem, $this->subject->getScorableItems()[0]);
    }

    public function testItCanReturnScorableItemByItemId(): void
    {
        self::assertNull($this->subject->getScorableItemById('itemId'));

        /** @var ScorableItem|MockObject $scorableItem */
        $scorableItem = $this->createMock(ScorableItem::class);
        $scorableItem
            ->method('getQtiIdentifier')
            ->willReturn('qtiIdentifier');

        $this->subject->addScorableItem($scorableItem);

        self::assertSame($scorableItem, $this->subject->getScorableItemById('qtiIdentifier'));
    }

    public function testGetScorableItems(): void
    {
        self::assertEmpty($this->subject->getScorableItems());
    }

    public function testItShowsItCompletelyScoredIfAllItemsScored(): void
    {
        self::assertTrue($this->subject->isCompletelyScored());

        /** @var ScorableItem|MockObject $scorableItem */
        $scorableItem = $this->createMock(ScorableItem::class);
        $scorableItem
            ->method('getStatus')
            ->willReturn(ScorableItem::STATUS_SCORED);

        $this->subject->addScorableItem($scorableItem);

        self::assertTrue($this->subject->isCompletelyScored());
    }

    public function testItShowItCompletelyScoredIfAllItemsScored(): void
    {
        self::assertTrue($this->subject->isCompletelyScored());

        /** @var ScorableItem|MockObject $scorableItem */
        $scorableItem = $this->createMock(ScorableItem::class);
        $scorableItem
            ->method('getStatus')
            ->willReturn(ScorableItem::STATUS_PENDING);

        $scorableItem
            ->method('getOutcomeDeclarations')
            ->willReturn([
                ['outcomeDeclaration1' => 'SCORE', 'score' => 5],
                ['outcomeDeclaration2' => 'CONTENT', 'score' => 2]
            ]);

        $this->subject->addScorableItem($scorableItem);

        self::assertFalse($this->subject->isCompletelyScored());
    }

    public function testItCanReturnTenantId(): void
    {
        $this->deliveryMock
            ->expects(self::once())
            ->method('getTenantId')
            ->willReturn(self::TENANT_ID);

        self::assertSame(self::TENANT_ID, $this->subject->getTenantId());
    }

    /**
     * @dataProvider ltiAgsSupportCheckerProvider
     */
    public function testCheckLtiAgsSupport(
        ?string $expectedExceptionMessage,
        ?string $ltiClientId,
        ?string $ltiPlatformIssuer,
        array $ltiAgsClaim = []
    ): void {
        $deliveryExecution = new DeliveryExecution(
            self::TAO_IDENTIFIER,
            self::TAO_TEST_TAKER_IDENTIFIER,
            self::ASSESSMENT_RESULT_PATH,
            $this->deliveryMock,
            $ltiClientId,
            $ltiPlatformIssuer,
            $ltiAgsClaim,
        );

        if ($expectedExceptionMessage !== null) {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage($expectedExceptionMessage);
        } else {
            $this->expectNotToPerformAssertions();
        }

        $deliveryExecution->checkLtiAgsSupport();
    }

    public function ltiAgsSupportCheckerProvider(): array
    {
        return [
            ['Missing LTI AGS claim', null, null, []],
            ['Missing `lineitem` from LTI AGS claim', null, null, ['foo' => 'bar']],
            ['Missing `scope` from LTI AGS claim', null, null, ['lineitem' => 'foo']],
            ['Missing LTI Client ID', null, null, ['lineitem' => 'foo', 'scope' => 'bar']],
            ['Missing LTI platform issuer', 'ltiClientId', null, ['lineitem' => 'foo', 'scope' => 'bar']],
            [null, 'ltiClientId', 'ltiPlatformIssuer', ['lineitem' => 'foo', 'scope' => 'bar']],
        ];
    }

    public function testGetSetAssessmentResultPath(): void
    {
        self::assertSame(self::ASSESSMENT_RESULT_PATH, $this->subject->getAssessmentResultPath());
        $this->subject->setAssessmentResultPath($newAssessmentResultPath = 'foo');
        self::assertSame($newAssessmentResultPath, $this->subject->getAssessmentResultPath());
    }

    public function testIsStatusPending(): void
    {
        self::assertTrue($this->subject->isStatusPending());
        $this->subject->setStatus(DeliveryExecution::STATUS_ERROR);
        self::assertFalse($this->subject->isStatusPending());
    }

    public function testIsStatusSent(): void
    {
        self::assertFalse($this->subject->isStatusSent());
        $this->subject->setStatus(DeliveryExecution::STATUS_SENT);
        self::assertTrue($this->subject->isStatusSent());
    }

    public function testHasSomeStatus(): void
    {
        self::assertTrue($this->subject->hasSomeStatus(
            DeliveryExecution::STATUS_PENDING,
            DeliveryExecution::STATUS_COMPLETED
        ));
        $this->subject->setStatus(DeliveryExecution::STATUS_ERROR);
        self::assertFalse($this->subject->hasSomeStatus(DeliveryExecution::STATUS_PENDING));
    }

    public function testIsStatusSending(): void
    {
        self::assertFalse($this->subject->isStatusSending());
        $this->subject->setStatus(DeliveryExecution::STATUS_SENDING);
        self::assertTrue($this->subject->isStatusSending());
    }
}
