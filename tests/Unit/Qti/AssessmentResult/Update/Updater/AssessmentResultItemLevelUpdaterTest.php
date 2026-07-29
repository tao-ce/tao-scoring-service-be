<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Updater;

use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableElementSubmission;
use App\Domain\Entity\ScorableItem;
use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Update\Exception\UpdateAssessmentResultException;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Updater\AssessmentResultItemLevelUpdater;
use App\Qti\AssessmentResult\Update\Updater\AssessmentResultOutcomeVariableUpdater;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\data\results\AssessmentResult as QtiAssessmentResult;
use qtism\data\results\ItemResult;

class AssessmentResultItemLevelUpdaterTest extends TestCase
{
    /** @var MockObject|AssessmentResultComponentNavigator */
    private MockObject $resultComponentNavigatorMock;

    /** @var MockObject|AssessmentResultOutcomeVariableUpdater */
    private MockObject $resultOutcomeVariableUpdaterMock;

    private AssessmentResultItemLevelUpdater $subject;

    protected function setUp(): void
    {
        $this->resultComponentNavigatorMock = $this->createMock(AssessmentResultComponentNavigator::class);
        $this->resultOutcomeVariableUpdaterMock = $this->createMock(AssessmentResultOutcomeVariableUpdater::class);

        $this->subject = new AssessmentResultItemLevelUpdater(
            $this->resultComponentNavigatorMock,
            $this->resultOutcomeVariableUpdaterMock
        );
    }

    public function testItUpdatesResultProperly(): void
    {
        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $testMock = $this->createMock(AssessmentTestInterface::class);
        $resultUpdateMock = $this->createMock(AssessmentResultUpdate::class);
        $qtiResultMock = $this->createMock(QtiAssessmentResult::class);

        $resultMock = $this->createMock(AssessmentResultInterface::class);
        $resultMock->method('getResult')->willReturn($qtiResultMock);
        $resultMock
            ->expects(self::exactly(3))
            ->method('hasItemResponse')
            ->withConsecutive(
                ['item-1'], ['item-2'], ['item-3']
            )
            ->willReturn(true);
        
        $firstItem = $this->createMock(AssessmentItemInterface::class);
        $firstItem->method('getIdentifier')->willReturn('item-1');
        $firstItem->method('isHumanScored')->willReturn(true);

        $secondItem = $this->createMock(AssessmentItemInterface::class);
        $secondItem->method('getIdentifier')->willReturn('item-2');
        $secondItem->method('isHumanScored')->willReturn(true);

        $thirdItem = $this->createMock(AssessmentItemInterface::class);
        $thirdItem->method('getIdentifier')->willReturn('item-3');
        $thirdItem->method('isHumanScored')->willReturn(true);

        $items = [$firstItem, $secondItem, $thirdItem];

        $testMock
            ->expects(self::once())
            ->method('getExternallyScoredItems')
            ->willReturn($items);

        $scorableItemSubmissionMock = $this->createMock(ScorableElementSubmission::class);
        $scorableItemSubmissionMock->method('getScorerId')->willReturn('scorerId');

        $scorableItemsSubmissionsMock = $this->createMock(ArrayCollection::class);
        $scorableItemsSubmissionsMock->method('toArray')->willReturn([$scorableItemSubmissionMock]);
        $scorableItemsSubmissionsMock->method('first')->willReturn($scorableItemSubmissionMock);

        $scorableItemMock = $this->createMock(ScorableItem::class);
        $scorableItemMock->method('getScorableElementSubmissions')->willReturn($scorableItemsSubmissionsMock);

        $deliveryExecutionMock
            ->expects(self::exactly(count($items)))
            ->method('getScorableItemById')
            ->willReturn($scorableItemMock);

        $itemResultMock = $this->createMock(ItemResult::class);

        $this->resultComponentNavigatorMock
            ->expects(self::exactly(count($items)))
            ->method('findItemResultById')
            ->willReturn($itemResultMock);

        $this->resultComponentNavigatorMock
            ->expects(self::exactly(count($items)))
            ->method('getItemId');

        $outcomeDeclarations = [
            ['outcomeDeclarationId' => 'one', 'score' => 1],
            ['outcomeDeclarationId' => 'two', 'score' => 2],
            ['outcomeDeclarationId' => 'three', 'score' => 3],
        ];

        $scorableItemMock
            ->expects(self::exactly(count($items)))
            ->method('getOutcomeDeclarations')
            ->willReturn($outcomeDeclarations);

        // call for each variable of each item
        $this->resultOutcomeVariableUpdaterMock
            ->expects(self::exactly(count($items) * count($outcomeDeclarations)))
            ->method('replaceVariableValue');

        // call once per item to calculate item total score
        $this->resultOutcomeVariableUpdaterMock
            ->expects(self::exactly(count($items)))
            ->method('addValueToVariable')
            ->with('SCORE', 6); // sum of scores

        $this->subject->update($deliveryExecutionMock, $testMock, $resultMock, $resultUpdateMock);
    }

    public function testItThrowsExceptionOnDeliveryExecutionDoesNotHaveScoresForItem(): void
    {
        $this->expectException(UpdateAssessmentResultException::class);
        $this->expectExceptionMessage(sprintf('Scorable item with ID "item-1" is not found'));

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $testMock = $this->createMock(AssessmentTestInterface::class);
        $resultUpdateMock = $this->createMock(AssessmentResultUpdate::class);
        $qtiResultMock = $this->createMock(QtiAssessmentResult::class);

        $resultMock = $this->createMock(AssessmentResultInterface::class);
        $resultMock->method('getResult')->willReturn($qtiResultMock);
        $resultMock
            ->expects(self::once())
            ->method('hasItemResponse')
            ->willReturn(true);

        $firstItem = $this->createMock(AssessmentItemInterface::class);
        $firstItem->method('getIdentifier')->willReturn('item-1');
        $firstItem->method('isHumanScored')->willReturn(true);

        $items = [$firstItem];

        $testMock
            ->expects(self::once())
            ->method('getExternallyScoredItems')
            ->willReturn($items);

        $scorableItemMock = $this->createMock(ScorableItem::class);

        $deliveryExecutionMock
            ->expects(self::exactly(count($items)))
            ->method('getScorableItemById')
            ->willReturn(null);

        $this->resultComponentNavigatorMock
            ->expects(self::never())
            ->method('findItemResultById');

        $this->resultComponentNavigatorMock
            ->expects(self::never())
            ->method('getItemId');

        $scorableItemMock
            ->expects(self::never())
            ->method('getOutcomeDeclarations');

        $this->resultOutcomeVariableUpdaterMock
            ->expects(self::never())
            ->method('replaceVariableValue');

        $this->resultOutcomeVariableUpdaterMock
            ->expects(self::never())
            ->method('addValueToVariable');

        $this->subject->update($deliveryExecutionMock, $testMock, $resultMock, $resultUpdateMock);
    }

    public function testItThrowsExceptionOnResultDoesNotHaveTargetItem(): void
    {
        $this->expectException(UpdateAssessmentResultException::class);
        $this->expectExceptionMessage(sprintf('Item result with ID "item-1" is not found'));

        $deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $testMock = $this->createMock(AssessmentTestInterface::class);
        $resultUpdateMock = $this->createMock(AssessmentResultUpdate::class);
        $qtiResultMock = $this->createMock(QtiAssessmentResult::class);

        $resultMock = $this->createMock(AssessmentResultInterface::class);
        $resultMock->method('getResult')->willReturn($qtiResultMock);
        $resultMock
            ->expects(self::once())
            ->method('hasItemResponse')
            ->willReturn(true);

        $firstItem = $this->createMock(AssessmentItemInterface::class);
        $firstItem->method('getIdentifier')->willReturn('item-1');
        $firstItem->method('isHumanScored')->willReturn(true);

        $items = [$firstItem];

        $testMock
            ->expects(self::once())
            ->method('getExternallyScoredItems')
            ->willReturn($items);

        $scorableItemMock = $this->createMock(ScorableItem::class);

        $deliveryExecutionMock
            ->expects(self::exactly(count($items)))
            ->method('getScorableItemById')
            ->willReturn($scorableItemMock);

        $this->resultComponentNavigatorMock
            ->expects(self::exactly(count($items)))
            ->method('findItemResultById')
            ->willReturn(null);

        $this->resultComponentNavigatorMock
            ->expects(self::never())
            ->method('getItemId');

        $scorableItemMock
            ->expects(self::never())
            ->method('getOutcomeDeclarations');

        $this->resultOutcomeVariableUpdaterMock
            ->expects(self::never())
            ->method('replaceVariableValue');

        $this->resultOutcomeVariableUpdaterMock
            ->expects(self::never())
            ->method('addValueToVariable');

        $this->subject->update($deliveryExecutionMock, $testMock, $resultMock, $resultUpdateMock);
    }
}
