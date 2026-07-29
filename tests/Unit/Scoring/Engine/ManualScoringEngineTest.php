<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Engine;

use App\Domain\Entity\Delivery;
use App\Domain\Entity\DeliveryExecution;
use App\Domain\Entity\ScorableItem;
use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentTest\AssessmentItem;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Scoring\Engine\ManualScoringEngine;
use App\Scoring\Engine\ScoringEngine;
use App\Scoring\Factory\ScorableDeliveryCollectionFactoryInterface;
use App\Scoring\Factory\ScorableDeliveryExecutionCollectionFactoryInterface;
use App\Scoring\Flusher\ScoringEngineFlusher;
use App\Scoring\Model\ScorableDeliveryCollection;
use App\Scoring\Model\ScorableDeliveryExecutionCollection;
use OAT\Library\GraderMessengerBridge\Interface\ScoringEngineNameInterface;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateDeliveryCommand;
use OAT\Library\GraderMessengerBridge\Message\Command\CreateResponsesCommand;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use qtism\common\collections\IdentifierCollection;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\state\OutcomeDeclaration;
use qtism\data\state\OutcomeDeclarationCollection;
use ReflectionProperty;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class ManualScoringEngineTest extends TestCase
{
    private const LOCALE = 'locale_1';
    private ScorableDeliveryCollectionFactoryInterface $scorableDeliveryCollectionFactoryMock;
    private ScorableDeliveryExecutionCollectionFactoryInterface $scorableDeliveryExecutionCollectionFactoryMock;
    private Delivery $deliveryMock;
    private ScorableItem $scorableItemMock;
    private DeliveryExecution $deliveryExecutionMock;
    private MessageBusInterface $messageBusMock;
    private ManualScoringEngine $subject;

    protected function setUp(): void
    {
        $this->scorableDeliveryCollectionFactoryMock =
            $this->createMock(ScorableDeliveryCollectionFactoryInterface::class);
        $this->scorableDeliveryExecutionCollectionFactoryMock =
            $this->createMock(ScorableDeliveryExecutionCollectionFactoryInterface::class);
        $this->deliveryMock = $this->createMock(Delivery::class);
        $this->scorableItemMock = $this->createMock(ScorableItem::class);
        $this->deliveryExecutionMock = $this->createMock(DeliveryExecution::class);
        $this->messageBusMock = $this->createMock(MessageBusInterface::class);

        $this->deliveryMock
            ->method('getTenantId')
            ->willReturn('tenantId');

        $this->deliveryExecutionMock
            ->method('getTenantId')
            ->willReturn('tenantId');

        $this->subject = new ManualScoringEngine(
            $this->scorableDeliveryCollectionFactoryMock,
            $this->scorableDeliveryExecutionCollectionFactoryMock,
            new ScoringEngineFlusher(
                $this->messageBusMock,
                $this->createMock(LoggerInterface::class),
                ScoringEngineNameInterface::NAME_MANUAL
            ),
        );
    }

    public function testDeliver(): void
    {
        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('foo');
        $itemRefMock
            ->expects(self::once())
            ->method('getCategories')
            ->willReturn(
                new IdentifierCollection([
                    'category1',
                    'category2',
                    'category3',
                ])
            );
        $itemRefMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(
                new OutcomeDeclarationCollection([
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier1',
                        'interpretation1',
                        'longInterpretation1',
                        -1,
                        1
                    ),
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier2',
                        'interpretation2',
                        'longInterpretation2',
                        -2,
                        2
                    ),
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier3',
                        'interpretation3',
                        'longInterpretation3',
                        -3,
                        3
                    ),
                ])
            );

        $collectionMock = $this->createMock(ScorableDeliveryCollection::class);
        $collectionMock
            ->expects(self::once())
            ->method('addItem')
            ->with([
                'qtiIdentifier' => 'foo',
                'title' => null,
                'outcomeDeclarations' => [
                    [
                        'qtiIdentifier' => 'qtiIdentifier1',
                        'interpretation' => 'interpretation1',
                        'longInterpretation' => 'longInterpretation1',
                        'normalMinimum' => -1,
                        'normalMaximum' => 1,
                    ],
                    [
                        'qtiIdentifier' => 'qtiIdentifier2',
                        'interpretation' => 'interpretation2',
                        'longInterpretation' => 'longInterpretation2',
                        'normalMinimum' => -2,
                        'normalMaximum' => 2,
                    ],
                    [
                        'qtiIdentifier' => 'qtiIdentifier3',
                        'interpretation' => 'interpretation3',
                        'longInterpretation' => 'longInterpretation3',
                        'normalMinimum' => -3,
                        'normalMaximum' => 3,
                    ],
                ],
                'categories' => [
                    'category1',
                    'category2',
                    'category3',
                ],
                'locale' => null
            ]);

        $this->scorableDeliveryCollectionFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($this->deliveryMock)
            ->willReturn($collectionMock);

        $this->subject->deliver($this->deliveryMock, new AssessmentItem($itemRefMock));
    }

    public function testDeliverWithLocale(): void
    {
        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('foo');
        $itemRefMock
            ->expects(self::once())
            ->method('getCategories')
            ->willReturn(
                new IdentifierCollection([
                    'category1',
                    'category2',
                    'category3',
                ])
            );
        $itemRefMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(
                new OutcomeDeclarationCollection([
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier1',
                        'interpretation1',
                        'longInterpretation1',
                        -1,
                        1
                    ),
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier2',
                        'interpretation2',
                        'longInterpretation2',
                        -2,
                        2
                    ),
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier3',
                        'interpretation3',
                        'longInterpretation3',
                        -3,
                        3
                    ),
                ])
            );

        $collectionMock = $this->createMock(ScorableDeliveryCollection::class);
        $collectionMock
            ->expects(self::once())
            ->method('addItem')
            ->with([
                'qtiIdentifier' => 'foo',
                'title' => null,
                'outcomeDeclarations' => [
                    [
                        'qtiIdentifier' => 'qtiIdentifier1',
                        'interpretation' => 'interpretation1',
                        'longInterpretation' => 'longInterpretation1',
                        'normalMinimum' => -1,
                        'normalMaximum' => 1,
                    ],
                    [
                        'qtiIdentifier' => 'qtiIdentifier2',
                        'interpretation' => 'interpretation2',
                        'longInterpretation' => 'longInterpretation2',
                        'normalMinimum' => -2,
                        'normalMaximum' => 2,
                    ],
                    [
                        'qtiIdentifier' => 'qtiIdentifier3',
                        'interpretation' => 'interpretation3',
                        'longInterpretation' => 'longInterpretation3',
                        'normalMinimum' => -3,
                        'normalMaximum' => 3,
                    ],
                ],
                'categories' => [
                    'category1',
                    'category2',
                    'category3',
                ],
                'locale' => self::LOCALE
            ]);

        $this->scorableDeliveryCollectionFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($this->deliveryMock)
            ->willReturn($collectionMock);

        $this->subject->deliver($this->deliveryMock, new AssessmentItem($itemRefMock, self::LOCALE));
    }

    public function testDeliverWithLocaleFallbackToDeliveryLocale(): void
    {
        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('foo');
        $itemRefMock
            ->expects(self::once())
            ->method('getCategories')
            ->willReturn(
                new IdentifierCollection([
                    'category1',
                    'category2',
                    'category3',
                ])
            );
        $itemRefMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(
                new OutcomeDeclarationCollection([
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier1',
                        'interpretation1',
                        'longInterpretation1',
                        -1,
                        1
                    ),
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier2',
                        'interpretation2',
                        'longInterpretation2',
                        -2,
                        2
                    ),
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier3',
                        'interpretation3',
                        'longInterpretation3',
                        -3,
                        3
                    ),
                ])
            );

        $collectionMock = $this->createMock(ScorableDeliveryCollection::class);
        $collectionMock
            ->expects(self::once())
            ->method('addItem')
            ->with([
                'qtiIdentifier' => 'foo',
                'title' => null,
                'outcomeDeclarations' => [
                    [
                        'qtiIdentifier' => 'qtiIdentifier1',
                        'interpretation' => 'interpretation1',
                        'longInterpretation' => 'longInterpretation1',
                        'normalMinimum' => -1,
                        'normalMaximum' => 1,
                    ],
                    [
                        'qtiIdentifier' => 'qtiIdentifier2',
                        'interpretation' => 'interpretation2',
                        'longInterpretation' => 'longInterpretation2',
                        'normalMinimum' => -2,
                        'normalMaximum' => 2,
                    ],
                    [
                        'qtiIdentifier' => 'qtiIdentifier3',
                        'interpretation' => 'interpretation3',
                        'longInterpretation' => 'longInterpretation3',
                        'normalMinimum' => -3,
                        'normalMaximum' => 3,
                    ],
                ],
                'categories' => [
                    'category1',
                    'category2',
                    'category3',
                ],
                'locale' => self::LOCALE
            ]);

        $this->scorableDeliveryCollectionFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($this->deliveryMock)
            ->willReturn($collectionMock);

        $this->deliveryMock
            ->expects(self::once())
            ->method('getDefaultLocale')
            ->willReturn(self::LOCALE);

        $this->subject->deliver($this->deliveryMock, new AssessmentItem($itemRefMock, null));
    }

    public function testScore(): void
    {
        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('foo');

        $collectionMock = $this->createMock(ScorableDeliveryExecutionCollection::class);
        $collectionMock
            ->expects(self::once())
            ->method('addQtiIdentifier')
            ->with('foo');

        $collectionMock
            ->expects(self::once())
            ->method('addScorableItem')
            ->with($this->scorableItemMock);

        $this->scorableDeliveryExecutionCollectionFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($this->deliveryExecutionMock)
            ->willReturn($collectionMock);

        $this->subject->score(
            $this->deliveryExecutionMock,
            new AssessmentItem($itemRefMock),
            $this->scorableItemMock
        );
    }

    public function testDeliverOnExistingCollection(): void
    {
        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::exactly(2))
            ->method('getIdentifier')
            ->willReturn('foo');
        $itemRefMock
            ->expects(self::exactly(2))
            ->method('getCategories')
            ->willReturn(
                new IdentifierCollection([
                    'category1',
                    'category2',
                    'category3',
                ])
            );
        $itemRefMock
            ->expects(self::exactly(2))
            ->method('getOutcomeDeclarations')
            ->willReturn(
                new OutcomeDeclarationCollection([
                    $this->createOutcomeDeclarationMock(
                        'qtiIdentifier',
                        'interpretation',
                        'longInterpretation',
                        1,
                        2
                    ),
                ])
            );

        $collectionMock = $this->createMock(ScorableDeliveryCollection::class);
        $collectionMock
            ->expects(self::once())
            ->method('getDelivery')
            ->willReturn($this->deliveryMock);
        $collectionMock
            ->expects(self::exactly(2))
            ->method('addItem')
            ->with([
                'qtiIdentifier' => 'foo',
                'title' => null,
                'outcomeDeclarations' => [
                    [
                        'qtiIdentifier' => 'qtiIdentifier',
                        'interpretation' => 'interpretation',
                        'longInterpretation' => 'longInterpretation',
                        'normalMinimum' => 1,
                        'normalMaximum' => 2,
                    ],
                ],
                'categories' => [
                    'category1',
                    'category2',
                    'category3',
                ],
                'locale' => null
            ]);

        $this->scorableDeliveryCollectionFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($this->deliveryMock)
            ->willReturn($collectionMock);

        $this->subject->deliver($this->deliveryMock, new AssessmentItem($itemRefMock));
        $this->subject->deliver($this->deliveryMock, new AssessmentItem($itemRefMock));
    }

    public function testScoreOnExistingCollection(): void
    {
        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::exactly(2))
            ->method('getIdentifier')
            ->willReturn('foo');

        $collectionMock = $this->createMock(ScorableDeliveryExecutionCollection::class);
        $collectionMock
            ->expects(self::once())
            ->method('getDeliveryExecution')
            ->willReturn($this->deliveryExecutionMock);
        $collectionMock
            ->expects(self::exactly(2))
            ->method('addQtiIdentifier')
            ->with('foo');

        $collectionMock
            ->expects(self::exactly(2))
            ->method('addScorableItem')
            ->with($this->scorableItemMock);

        $this->scorableDeliveryExecutionCollectionFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($this->deliveryExecutionMock)
            ->willReturn($collectionMock);

        $this->subject->score(
            $this->deliveryExecutionMock,
            new AssessmentItem($itemRefMock),
            $this->scorableItemMock
        );

        $this->subject->score(
            $this->deliveryExecutionMock,
            new AssessmentItem($itemRefMock),
            $this->scorableItemMock
        );
    }

    public function testFlushDeliveries(): void
    {
        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('foo');
        $itemRefMock
            ->expects(self::once())
            ->method('getCategories')
            ->willReturn(
                new IdentifierCollection([
                    'category1',
                    'category2',
                    'category3',
                ])
            );
        $itemRefMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection([
                $this->createOutcomeDeclarationMock('qtiIdentifier1', 'interpretation1', 'longInterpretation1', -1, 1),
                $this->createOutcomeDeclarationMock('qtiIdentifier2', 'interpretation2', 'longInterpretation2', -2, 2),
                $this->createOutcomeDeclarationMock('qtiIdentifier3', 'interpretation3', 'longInterpretation3', -3, 3),
            ]));

        $collectionMock = $this->createMock(ScorableDeliveryCollection::class);
        $collectionMock
            ->expects(self::once())
            ->method('getDelivery')
            ->willReturn($this->deliveryMock);
        $collectionMock
            ->expects(self::once())
            ->method('addItem')
            ->with(
                $item = [
                    'qtiIdentifier' => 'foo',
                    'title' => null,
                    'outcomeDeclarations' => [
                        [
                            'qtiIdentifier' => 'qtiIdentifier1',
                            'interpretation' => 'interpretation1',
                            'longInterpretation' => 'longInterpretation1',
                            'normalMinimum' => -1,
                            'normalMaximum' => 1,
                        ],
                        [
                            'qtiIdentifier' => 'qtiIdentifier2',
                            'interpretation' => 'interpretation2',
                            'longInterpretation' => 'longInterpretation2',
                            'normalMinimum' => -2,
                            'normalMaximum' => 2,
                        ],
                        [
                            'qtiIdentifier' => 'qtiIdentifier3',
                            'interpretation' => 'interpretation3',
                            'longInterpretation' => 'longInterpretation3',
                            'normalMinimum' => -3,
                            'normalMaximum' => 3,
                        ],
                    ],
                    'categories' => [
                        'category1',
                        'category2',
                        'category3',
                    ],
                    'locale' => null
                ]
            );
        $collectionMock
            ->expects(self::once())
            ->method('getItems')
            ->willReturn([$item]);

        $this->scorableDeliveryCollectionFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($this->deliveryMock)
            ->willReturn($collectionMock);

        $command = new CreateDeliveryCommand(
            $this->deliveryMock->getTenantId(),
            $this->deliveryMock->getTaoIdentifier(),
            $this->deliveryMock->getTestTitle(),
            $this->deliveryMock->getTestQtiIdentifier(),
            $this->deliveryMock->getReceivedAtTimestamp(),
            [[$item]],
            [],
            ScoringEngineNameInterface::NAME_MANUAL
        );

        $this->messageBusMock->expects(self::exactly(1))
            ->method('dispatch')
            ->withConsecutive(
                [self::isInstanceOf(CreateDeliveryCommand::class)]
            )
            ->willReturn(new Envelope($command));


        $this->subject->deliver($this->deliveryMock, new AssessmentItem($itemRefMock));
        $this->subject->flushDeliveries();

        $reflection = new ReflectionProperty(ScoringEngine::class, 'deliveryCollections');
        $reflection->setAccessible(true);

        self::assertEmpty($reflection->getValue($this->subject));
    }

    public function testFlushResponses(): void
    {
        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::once())
            ->method('getIdentifier')
            ->willReturn('foo');

        $collectionMock = $this->createMock(ScorableDeliveryExecutionCollection::class);
        $collectionMock
            ->expects(self::once())
            ->method('getDeliveryExecution')
            ->willReturn($this->deliveryExecutionMock);
        $collectionMock
            ->expects(self::once())
            ->method('addQtiIdentifier')
            ->with('foo');
        $collectionMock
            ->expects(self::once())
            ->method('addScorableItem')
            ->with($this->scorableItemMock);

        $this->scorableDeliveryExecutionCollectionFactoryMock
            ->expects(self::once())
            ->method('create')
            ->with($this->deliveryExecutionMock)
           ->willReturn($collectionMock);

        $command = new CreateResponsesCommand(
            $this->deliveryExecutionMock->getTenantId(),
            $this->deliveryExecutionMock->getDelivery()->getTaoIdentifier(),
            $this->deliveryExecutionMock->getDelivery()->getTaoIdentifier(),
            $this->deliveryExecutionMock->getTaoTestTakerIdentifier(),
            ScoringEngineNameInterface::NAME_MANUAL,
            $this->deliveryExecutionMock->getTaoTestTakerGroupIdentifier(),
            [[$this->scorableItemMock]],
            [],
            0
        );

        $this->messageBusMock->expects(self::exactly(1))
            ->method('dispatch')
            ->withConsecutive(
                [self::isInstanceOf(CreateResponsesCommand::class)]
            )
            ->willReturn(new Envelope($command));

            $this->subject->score(
                $this->deliveryExecutionMock,
                new AssessmentItem($itemRefMock),
                $this->scorableItemMock
            );

            $this->subject->flushResponses();

            $reflection = new ReflectionProperty(ScoringEngine::class, 'deliveryExecutionCollections');
            $reflection->setAccessible(true);

            self::assertEmpty($reflection->getValue($this->subject));
    }

    public function testSupports(): void
    {
        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock
            ->expects(self::once())
            ->method('isScoredByHuman')
            ->willReturn(true);

        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection([$outcomeDeclarationMock]));

        self::assertTrue($this->subject->supports(new AssessmentItem($itemRefMock)));
    }

    public function testNotSupports(): void
    {
        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock
            ->expects(self::once())
            ->method('isScoredByHuman')
            ->willReturn(false);

        $itemRefMock = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRefMock
            ->expects(self::once())
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection([$outcomeDeclarationMock]));

        self::assertFalse($this->subject->supports(new AssessmentItem($itemRefMock)));
    }

    public function testValidateResponseAlwaysReturnTrue(): void
    {
        self::assertTrue(
            $this->subject->validateResponse(
                $this->createMock(AssessmentItemInterface::class),
                $this->createMock(AssessmentResponse::class)
            )
        );
    }

    public function testIsValidEngineProcessingRuleReturnFalse(): void
    {
        $engineProcessingRuleMock = $this->createMock(EngineProcessingRule::class);
        $engineProcessingRuleMock->method('isValueManual')->willReturn(false);
        $engineProcessingRuleMock->method('isValueAny')->willReturn(false);

        self::assertFalse($this->subject->isValidEngineProcessingRule($engineProcessingRuleMock));
    }

    public function testIsValidEngineProcessingRuleReturnTrue(): void
    {
        $engineProcessingRuleMock = $this->createMock(EngineProcessingRule::class);
        $engineProcessingRuleMock->method('isValueManual')->willReturn(true);
        $engineProcessingRuleMock->method('isValueAny')->willReturn(false);

        self::assertTrue($this->subject->isValidEngineProcessingRule($engineProcessingRuleMock));
    }

    /**
     * @return OutcomeDeclaration|MockObject
     */
    private function createOutcomeDeclarationMock(
        string $identifier,
        string $interpretation,
        string $longInterpretation,
        int $normalMinimum,
        int $normalMaximum
    ): OutcomeDeclaration {
        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock
            ->method('getIdentifier')
            ->willReturn($identifier);
        $outcomeDeclarationMock
            ->method('getInterpretation')
            ->willReturn($interpretation);
        $outcomeDeclarationMock
            ->method('getLongInterpretation')
            ->willReturn($longInterpretation);
        $outcomeDeclarationMock
            ->method('getNormalMinimum')
            ->willReturn($normalMinimum);
        $outcomeDeclarationMock
            ->method('getNormalMaximum')
            ->willReturn($normalMaximum);
        $outcomeDeclarationMock
            ->method('isScoredByHuman')
            ->willReturn(true);

        return $outcomeDeclarationMock;
    }
}
