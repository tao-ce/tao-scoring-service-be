<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Scoring\Engine;

use App\Domain\ValueObject\ResponseHandler\EngineProcessingRule;
use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentTest\AssessmentItem;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\Model\Component;
use App\Scoring\Component\ComponentIdentifiersGetter;
use App\Scoring\Engine\HblScoringEngine;
use App\Scoring\Factory\ScorableDeliveryCollectionFactoryInterface;
use App\Scoring\Factory\ScorableDeliveryExecutionCollectionFactoryInterface;
use App\Scoring\Flusher\ScoringEngineFlusherInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\state\OutcomeDeclaration;
use qtism\data\state\OutcomeDeclarationCollection;

final class HblScoringEngineTest extends TestCase
{
    /** @var ScorableDeliveryCollectionFactoryInterface|MockObject */
    private MockObject $scorableDeliveryCollectionFactoryMock;

    /** @var ScorableDeliveryExecutionCollectionFactoryInterface|MockObject */
    private MockObject $scorableDeliveryExecutionCollectionFactoryMock;

    /** @var ScoringEngineFlusherInterface|MockObject */
    private MockObject $scoringEngineFlusherMock;

    /** @var ComponentIdentifiersGetter|MockObject */
    private MockObject $componentIdentifiersGetterMock;

    private HblScoringEngine $hblScoringEngine;

    protected function setUp(): void
    {
        $this->scorableDeliveryCollectionFactoryMock = $this->createMock(ScorableDeliveryCollectionFactoryInterface::class);
        $this->scorableDeliveryExecutionCollectionFactoryMock = $this->createMock(ScorableDeliveryExecutionCollectionFactoryInterface::class);
        $this->scoringEngineFlusherMock = $this->createMock(ScoringEngineFlusherInterface::class);
        $this->componentIdentifiersGetterMock = $this->createMock(ComponentIdentifiersGetter::class);

        $this->hblScoringEngine = new HblScoringEngine(
            $this->scorableDeliveryCollectionFactoryMock,
            $this->scorableDeliveryExecutionCollectionFactoryMock,
            $this->scoringEngineFlusherMock,
            $this->componentIdentifiersGetterMock
        );
    }

    public function testGetName(): void
    {
        self::assertSame('hbl', $this->hblScoringEngine->getName());
    }

    /**
     * @dataProvider providerSupports
     */
    public function testSupports(bool $expected, Component $component): void
    {
        $this->componentIdentifiersGetterMock
            ->expects(self::once())
            ->method('getComponentIdentifiers')
            ->willReturn(['extendedTextInteraction', 'uploadInteraction']);

        $outcomeDeclarationMock = $this->createMock(OutcomeDeclaration::class);
        $outcomeDeclarationMock
            ->method('getIdentifier')
            ->willReturn('outcome-1');

        $outcomeDeclarationMock
            ->method('isScoredByExternalMachine')
            ->willReturn(true);

        $itemRef = $this->createMock(ExtendedAssessmentItemRef::class);
        $itemRef
            ->method('getOutcomeDeclarations')
            ->willReturn(new OutcomeDeclarationCollection([$outcomeDeclarationMock]));

        $assessmentItem = new AssessmentItem($itemRef);
        $assessmentItem->addComponent($component);

        self::assertSame($expected, $this->hblScoringEngine->supports($assessmentItem));
    }

    public function testValidateResponseReturnFalseWithoutComponents(): void
    {
        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('isScoredByExternalMachine')->willReturn(true);
        $assessmentItemMock
            ->expects(self::once())
            ->method('getComponents')
            ->willReturn([]);

        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);

        self::assertFalse($this->hblScoringEngine->validateResponse($assessmentItemMock, $assessmentResponseMock));
    }

    public function testValidateResponseReturnFalseWithoutIdentifiers(): void
    {
        $componentMock = $this->createMock(Component::class);
        $componentMock->method('getQtiClassName')->willReturn('extendedTextInteraction');

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('isScoredByExternalMachine')->willReturn(true);
        $assessmentItemMock
            ->expects(self::once())
            ->method('getComponents')
            ->willReturn([$componentMock]);

        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);

        self::assertFalse($this->hblScoringEngine->validateResponse($assessmentItemMock, $assessmentResponseMock));
    }

    public function testValidateResponseReturnFalseWithoutProperClassName(): void
    {
        $this->componentIdentifiersGetterMock
            ->expects(self::once())
            ->method('getComponentIdentifiers')
            ->willReturn(['extendedTextInteraction', 'uploadInteraction']);

        $componentMock = $this->createMock(Component::class);
        $componentMock->method('getQtiClassName')->willReturn('extendedTextInteractions');

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('isScoredByExternalMachine')->willReturn(true);
        $assessmentItemMock
            ->expects(self::once())
            ->method('getComponents')
            ->willReturn([$componentMock]);

        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);

        self::assertFalse($this->hblScoringEngine->validateResponse($assessmentItemMock, $assessmentResponseMock));
    }

    public function testValidateResponseReturnTrue(): void
    {
        $this->componentIdentifiersGetterMock
            ->expects(self::once())
            ->method('getComponentIdentifiers')
            ->willReturn(['extendedTextInteraction', 'uploadInteraction']);

        $interactionMock = $this->createMock(Component::class);
        $interactionMock->method('getQtiClassName')->willReturn('extendedTextInteraction');
        $interactionMock->method('getResponseIdentifier')->willReturn('RESPONSE');

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('isScoredByExternalMachine')->willReturn(true);
        $assessmentItemMock
            ->expects(self::once())
            ->method('getComponents')
            ->willReturn([$interactionMock]);

        $assessmentResponseMock = $this->createMock(AssessmentResponse::class);
        $assessmentResponseMock->method('getIdentifier')->willReturn('RESPONSE');

        self::assertTrue($this->hblScoringEngine->validateResponse($assessmentItemMock, $assessmentResponseMock));
    }

    public function testIsValidEngineProcessingRuleReturnFalse(): void
    {
        $engineProcessingRuleMock = $this->createMock(EngineProcessingRule::class);
        $engineProcessingRuleMock->method('isValueHbl')->willReturn(false);
        $engineProcessingRuleMock->method('isValueAny')->willReturn(false);

        self::assertFalse($this->hblScoringEngine->isValidEngineProcessingRule($engineProcessingRuleMock));
    }

    public function testIsValidEngineProcessingRuleReturnTrue(): void
    {
        $engineProcessingRuleMock = $this->createMock(EngineProcessingRule::class);
        $engineProcessingRuleMock->method('isValueHbl')->willReturn(true);
        $engineProcessingRuleMock->method('isValueAny')->willReturn(false);

        self::assertTrue($this->hblScoringEngine->isValidEngineProcessingRule($engineProcessingRuleMock));
    }

    public function providerSupports(): array
    {
        $componentMock = $this->createMock(Component::class);

        $extendedTextInteractionMock = $this->createMock(Component::class);
        $extendedTextInteractionMock->method('getQtiClassName')->willReturn('extendedTextInteraction');

        $uploadInteractionMock = $this->createMock(Component::class);
        $uploadInteractionMock->method('getQtiClassName')->willReturn('uploadInteraction');

        return [
            'without-text-and-upload-interaction' => [false, $componentMock],
            'with-text-interaction' => [true, $extendedTextInteractionMock],
            'with-upload-interaction' => [true, $uploadInteractionMock],
        ];
    }
}
