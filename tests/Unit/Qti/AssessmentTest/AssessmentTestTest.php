<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest;

use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\AssessmentOutcomeDeclaration;
use App\Qti\AssessmentTest\AssessmentTest;
use App\Qti\AssessmentTest\Collection\ScoringScaleCollection;
use App\Qti\AssessmentTest\Helper\OutcomeDeclaration\InterpretationResolver;
use App\Qti\AssessmentTest\ScoringScale;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\common\enums\BaseType;
use qtism\common\enums\Cardinality;
use qtism\data\AssessmentSection;
use qtism\data\AssessmentSectionCollection;
use qtism\data\AssessmentTest as QtiAssessmentTest;
use qtism\data\processing\OutcomeProcessing;
use qtism\data\state\ExternalScored;
use qtism\data\state\OutcomeDeclaration;
use qtism\data\state\OutcomeDeclarationCollection;
use qtism\data\TestPart;
use qtism\data\TestPartCollection;

final class AssessmentTestTest extends TestCase
{
    public InterpretationResolver|MockObject $resolver;

    public function setUp(): void
    {
        $this->resolver = $this->createMock(InterpretationResolver::class);
    }

    public function testGetTestId(): void
    {
        $qtiTest = new QtiAssessmentTest('test-id', 'Test-title');

        self::assertEquals('test-id', (new AssessmentTest($qtiTest, $this->resolver, []))->getId());
    }

    public function testGetTitle(): void
    {
        $qtiTest = new QtiAssessmentTest('test-id', 'My Test Title');

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertSame('My Test Title', $subject->getTitle());
    }

    public function testGetIdentifier(): void
    {
        $qtiTest = new QtiAssessmentTest('test-identifier', 'Test Title');

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertSame('test-identifier', $subject->getIdentifier());
    }

    public function testGetItems(): void
    {
        $firstItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstItemMock->method('getIdentifier')->willReturn('item-1');

        $secondItemMock = $this->createMock(AssessmentItemInterface::class);
        $secondItemMock->method('getIdentifier')->willReturn('item-2');

        $qtiTest = $this->createMock(QtiAssessmentTest::class);

        $items = (new AssessmentTest($qtiTest, $this->resolver, [$firstItemMock, $secondItemMock]))->getItems();

        self::assertCount(2, $items);
        self::assertArrayHasKey('item-1', $items);
        self::assertInstanceOf(AssessmentItemInterface::class, $items['item-1']);
    }

    public function testGetExternallyScoredItems(): void
    {
        $firstItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstItemMock->method('getIdentifier')->willReturn('item-1');
        $firstItemMock->method('isExternallyScored')->willReturn(false);

        $secondItemMock = $this->createMock(AssessmentItemInterface::class);
        $secondItemMock->method('getIdentifier')->willReturn('item-2');
        $secondItemMock->method('isExternallyScored')->willReturn(true);

        $qtiTest = $this->createMock(QtiAssessmentTest::class);

        $subject = new AssessmentTest($qtiTest, $this->resolver, [$firstItemMock, $secondItemMock]);
        $items = $subject->getExternallyScoredItems();

        self::assertCount(1, $items);
        self::assertTrue($subject->hasExternallyScoredItem());
        self::assertArrayHasKey('item-2', $items);
        self::assertEquals(['item-2'], $subject->getExternallyScoredItemIdentifiers());
    }

    public function testHasExternallyScoredItemReturnsFalseWhenNoExternallyScoredItems(): void
    {
        $itemMock = $this->createMock(AssessmentItemInterface::class);
        $itemMock->method('getIdentifier')->willReturn('item-1');
        $itemMock->method('isExternallyScored')->willReturn(false);

        $qtiTest = $this->createMock(QtiAssessmentTest::class);

        $subject = new AssessmentTest($qtiTest, $this->resolver, [$itemMock]);

        self::assertFalse($subject->hasExternallyScoredItem());
        self::assertEmpty($subject->getExternallyScoredItemIdentifiers());
    }

    public function testGetHumanScoredItems(): void
    {
        $firstItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstItemMock->method('getIdentifier')->willReturn('item-1');
        $firstItemMock->method('isHumanScored')->willReturn(false);

        $secondItemMock = $this->createMock(AssessmentItemInterface::class);
        $secondItemMock->method('getIdentifier')->willReturn('item-2');
        $secondItemMock->method('isHumanScored')->willReturn(true);

        $qtiTest = $this->createMock(QtiAssessmentTest::class);

        $subject = new AssessmentTest($qtiTest, $this->resolver, [$firstItemMock, $secondItemMock]);
        $items = $subject->getHumanScoredItems();

        self::assertCount(1, $items);
        self::assertArrayHasKey('item-2', $items);
        self::assertTrue($subject->hasHumanScoredItem());
        self::assertEquals(['item-2'], $subject->getHumanScoredItemIdentifiers());
    }

    public function testHasHumanScoredItemReturnsFalseWhenNoHumanScoredItems(): void
    {
        $itemMock = $this->createMock(AssessmentItemInterface::class);
        $itemMock->method('getIdentifier')->willReturn('item-1');
        $itemMock->method('isHumanScored')->willReturn(false);

        $qtiTest = $this->createMock(QtiAssessmentTest::class);

        $subject = new AssessmentTest($qtiTest, $this->resolver, [$itemMock]);

        self::assertFalse($subject->hasHumanScoredItem());
        self::assertEmpty($subject->getHumanScoredItemIdentifiers());
    }

    public function testAddItem(): void
    {
        $firstItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstItemMock->method('getIdentifier')->willReturn('item-1');

        $qtiAssessmentTestMock = $this->createMock(QtiAssessmentTest::class);

        $assessmentItemMock = $this->createMock(AssessmentItemInterface::class);
        $assessmentItemMock->method('getIdentifier')->willReturn('item-1');

        $assessmentTest = new AssessmentTest($qtiAssessmentTestMock, $this->resolver, [$firstItemMock]);
        $assessmentTest->addItem($assessmentItemMock);

        self::assertCount(1, $assessmentTest->getItems());
    }

    public function testAddItemWithDifferentIdentifier(): void
    {
        $firstItemMock = $this->createMock(AssessmentItemInterface::class);
        $firstItemMock->method('getIdentifier')->willReturn('item-1');

        $qtiAssessmentTestMock = $this->createMock(QtiAssessmentTest::class);

        $newItemMock = $this->createMock(AssessmentItemInterface::class);
        $newItemMock->method('getIdentifier')->willReturn('item-2');

        $assessmentTest = new AssessmentTest($qtiAssessmentTestMock, $this->resolver, [$firstItemMock]);
        $assessmentTest->addItem($newItemMock);

        self::assertCount(2, $assessmentTest->getItems());
        self::assertArrayHasKey('item-1', $assessmentTest->getItems());
        self::assertArrayHasKey('item-2', $assessmentTest->getItems());
    }

    public function testGetSections(): void
    {
        $section1 = new AssessmentSection('section-1', 'Section 1', true);
        $section2 = new AssessmentSection('section-2', 'Section 2', true);

        $testPart = new TestPart('testPart-1', new AssessmentSectionCollection([$section1, $section2]));
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title', new TestPartCollection([$testPart]));

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $sections = $subject->getSections();

        self::assertCount(2, $sections);
        self::assertArrayHasKey('section-1', $sections);
        self::assertArrayHasKey('section-2', $sections);
        self::assertSame('Section 1', $sections['section-1']->getTitle());
    }

    public function testGetSectionsReturnsEmptyArrayWhenNoSections(): void
    {
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertEmpty($subject->getSections());
    }

    public function testGetOutcomeProcessing(): void
    {
        $outcomeProcessing = new OutcomeProcessing();
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeProcessing($outcomeProcessing);

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertSame($outcomeProcessing, $subject->getOutcomeProcessing());
    }

    public function testGetOutcomeProcessingReturnsNullWhenNotSet(): void
    {
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertNull($subject->getOutcomeProcessing());
    }

    public function testGetOutcomeDeclarations(): void
    {
        $outcomeDeclaration = new OutcomeDeclaration('SCORE', BaseType::FLOAT, Cardinality::SINGLE);
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->resolver->method('resolveInterpretations')
            ->willReturn(new ScoringScaleCollection());

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $outcomeDeclarations = $subject->getOutcomeDeclarations();

        self::assertNotNull($outcomeDeclarations);
        self::assertCount(1, $outcomeDeclarations);
    }

    public function testHasOutcomeDeclarations(): void
    {
        $outcomeDeclaration = new OutcomeDeclaration('SCORE', BaseType::FLOAT, Cardinality::SINGLE);
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->resolver->method('resolveInterpretations')
            ->willReturn(new ScoringScaleCollection());

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertTrue($subject->hasOutcomeDeclarations());
    }

    public function testHasOutcomeDeclarationsReturnsFalseWhenEmpty(): void
    {
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertFalse($subject->hasOutcomeDeclarations());
    }

    public function testIsHumanScoredReturnsTrueWhenHasHumanScoredOutcomes(): void
    {
        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setExternalScored(ExternalScored::HUMAN);

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->resolver->method('resolveInterpretations')
            ->willReturn(new ScoringScaleCollection());

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertTrue($subject->isHumanScored());
    }

    public function testIsHumanScoredReturnsFalseWhenNoHumanScoredOutcomes(): void
    {
        $outcomeDeclaration = new OutcomeDeclaration('SCORE', BaseType::FLOAT, Cardinality::SINGLE);

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $this->resolver->method('resolveInterpretations')
            ->willReturn(new ScoringScaleCollection());

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertFalse($subject->isHumanScored());
    }

    public function testIsHumanScoredReturnsFalseWhenNoOutcomeDeclarations(): void
    {
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertFalse($subject->isHumanScored());
    }

    public function testGetHumanScoredOutcomeDeclarations(): void
    {
        $humanScoredOutcome = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $humanScoredOutcome->setExternalScored(ExternalScored::HUMAN);

        $normalOutcome = new OutcomeDeclaration('SCORE', BaseType::FLOAT, Cardinality::SINGLE);

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([
            $humanScoredOutcome,
            $normalOutcome,
        ]));

        $this->resolver->method('resolveInterpretations')
            ->willReturn(new ScoringScaleCollection());

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $humanScoredDeclarations = $subject->getHumanScoredOutcomeDeclarations();

        self::assertCount(1, $humanScoredDeclarations);
        self::assertArrayHasKey('GRAMMAR', $humanScoredDeclarations);
    }

    public function testGetHumanScoredOutcomeDeclarationsReturnsEmptyWhenNone(): void
    {
        $normalOutcome = new OutcomeDeclaration('SCORE', BaseType::FLOAT, Cardinality::SINGLE);

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$normalOutcome]));

        $this->resolver->method('resolveInterpretations')
            ->willReturn(new ScoringScaleCollection());

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertEmpty($subject->getHumanScoredOutcomeDeclarations());
    }

    public function testAddOutcomeDeclaration(): void
    {
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertFalse($subject->hasOutcomeDeclarations());

        $qtiOutcomeDeclaration = new OutcomeDeclaration('CUSTOM_SCORE', BaseType::FLOAT, Cardinality::SINGLE);
        $assessmentOutcomeDeclaration = AssessmentOutcomeDeclaration::fromQtiOutcomeDeclaration($qtiOutcomeDeclaration);

        $subject->addOutcomeDeclaration($assessmentOutcomeDeclaration);

        self::assertTrue($subject->hasOutcomeDeclarations());
        self::assertCount(1, $subject->getOutcomeDeclarations());
    }

    public function testGetAndSetLocale(): void
    {
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertNull($subject->getLocale());

        $subject->setLocale('en-US');

        self::assertSame('en-US', $subject->getLocale());
    }

    public function testSetLocaleToNull(): void
    {
        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);
        $subject->setLocale('fr-FR');
        $subject->setLocale(null);

        self::assertNull($subject->getLocale());
    }

    public function testConstructorSetsUpScoringScalesFromResolver(): void
    {
        $interpretationUri = 'https://example.com/scale/grammar';
        $scoringScaleData = [
            'uri' => $interpretationUri,
            'label' => 'Grammar Scale',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Poor', '2' => 'Good'],
        ];

        $scoringScale = new ScoringScale($scoringScaleData);
        $scoringScaleCollection = new ScoringScaleCollection();
        $scoringScaleCollection->add($scoringScale, $interpretationUri);

        $this->resolver->method('resolveInterpretations')
            ->willReturn($scoringScaleCollection);

        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretationUri);

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $outcomeDeclarations = $subject->getOutcomeDeclarations();
        self::assertCount(1, $outcomeDeclarations);

        $items = $outcomeDeclarations->getItems();
        $firstDeclaration = reset($items);
        self::assertNotNull($firstDeclaration->getScoringScale());
        self::assertSame('Grammar Scale', $firstDeclaration->getScoringScale()->getLabel());
    }

    public function testConstructorSetsUpRubricFromResolver(): void
    {
        $interpretationUri = 'https://example.com/scale/grammar';
        $rubricUrl = 'https://example.com/rubric/grammar';

        $scoringScaleData = [
            'uri' => $interpretationUri,
            'label' => 'Grammar Scale',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Poor', '2' => 'Good'],
        ];

        $scoringScale = new ScoringScale($scoringScaleData);
        $scoringScaleCollection = new ScoringScaleCollection();
        $scoringScaleCollection->add($scoringScale, $interpretationUri);

        $this->resolver->method('resolveInterpretations')
            ->willReturn($scoringScaleCollection);
        $this->resolver->method('getRubric')
            ->with($interpretationUri)
            ->willReturn($rubricUrl);

        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretationUri);

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $outcomeDeclarations = $subject->getOutcomeDeclarations();
        $items = $outcomeDeclarations->getItems();
        $firstDeclaration = reset($items);

        self::assertSame($rubricUrl, $firstDeclaration->getLongInterpretation());
    }

    public function testConstructorHandlesEmptyRubric(): void
    {
        $interpretationUri = 'https://example.com/scale/grammar';

        $scoringScaleData = [
            'uri' => $interpretationUri,
            'label' => 'Grammar Scale',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Poor', '2' => 'Good'],
        ];

        $scoringScale = new ScoringScale($scoringScaleData);
        $scoringScaleCollection = new ScoringScaleCollection();
        $scoringScaleCollection->add($scoringScale, $interpretationUri);

        $this->resolver->method('resolveInterpretations')
            ->willReturn($scoringScaleCollection);
        $this->resolver->method('getRubric')
            ->with($interpretationUri)
            ->willReturn('');

        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretationUri);

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $outcomeDeclarations = $subject->getOutcomeDeclarations();
        $items = $outcomeDeclarations->getItems();
        $firstDeclaration = reset($items);

        self::assertSame('', $firstDeclaration->getLongInterpretation());
    }

    public function testConstructorHandlesNullRubric(): void
    {
        $interpretationUri = 'https://example.com/scale/grammar';

        $scoringScaleData = [
            'uri' => $interpretationUri,
            'label' => 'Grammar Scale',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Poor', '2' => 'Good'],
        ];

        $scoringScale = new ScoringScale($scoringScaleData);
        $scoringScaleCollection = new ScoringScaleCollection();
        $scoringScaleCollection->add($scoringScale, $interpretationUri);

        $this->resolver->method('resolveInterpretations')
            ->willReturn($scoringScaleCollection);
        $this->resolver->method('getRubric')
            ->with($interpretationUri)
            ->willReturn(null);

        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation($interpretationUri);

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $outcomeDeclarations = $subject->getOutcomeDeclarations();
        $items = $outcomeDeclarations->getItems();
        $firstDeclaration = reset($items);

        self::assertSame('', $firstDeclaration->getLongInterpretation());
    }

    public function testConstructorHandlesNoMatchingScoringScale(): void
    {
        $scoringScaleCollection = new ScoringScaleCollection();

        $this->resolver->method('resolveInterpretations')
            ->willReturn($scoringScaleCollection);

        $outcomeDeclaration = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation('https://example.com/unknown-scale');

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $outcomeDeclarations = $subject->getOutcomeDeclarations();
        $items = $outcomeDeclarations->getItems();
        $firstDeclaration = reset($items);

        self::assertNull($firstDeclaration->getScoringScale());
    }

    public function testMultipleHumanScoredOutcomeDeclarations(): void
    {
        $humanScored1 = new OutcomeDeclaration('GRAMMAR', BaseType::FLOAT, Cardinality::SINGLE);
        $humanScored1->setExternalScored(ExternalScored::HUMAN);

        $humanScored2 = new OutcomeDeclaration('VOCABULARY', BaseType::FLOAT, Cardinality::SINGLE);
        $humanScored2->setExternalScored(ExternalScored::HUMAN);

        $machineScored = new OutcomeDeclaration('TOTAL', BaseType::FLOAT, Cardinality::SINGLE);
        $machineScored->setExternalScored(ExternalScored::EXTERNAL_MACHINE);

        $normalOutcome = new OutcomeDeclaration('SCORE', BaseType::FLOAT, Cardinality::SINGLE);

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([
            $humanScored1,
            $humanScored2,
            $machineScored,
            $normalOutcome,
        ]));

        $this->resolver->method('resolveInterpretations')
            ->willReturn(new ScoringScaleCollection());

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        self::assertTrue($subject->isHumanScored());

        $humanScoredDeclarations = $subject->getHumanScoredOutcomeDeclarations();
        self::assertCount(2, $humanScoredDeclarations);
        self::assertArrayHasKey('GRAMMAR', $humanScoredDeclarations);
        self::assertArrayHasKey('VOCABULARY', $humanScoredDeclarations);
        self::assertArrayNotHasKey('TOTAL', $humanScoredDeclarations);
        self::assertArrayNotHasKey('SCORE', $humanScoredDeclarations);
    }

    public function testConstructorUsesOutcomeIdentifierAsKeyWhenInterpretationIsEmpty(): void
    {
        $outcomeIdentifier = 'GRAMMAR';
        $rubricUrl = 'https://example.com/rubric/grammar';

        $scoringScaleData = [
            'uri' => 'https://example.com/scale/grammar-uri',
            'label' => 'Grammar Scale By Identifier',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Poor', '2' => 'Good'],
        ];

        $scoringScale = new ScoringScale($scoringScaleData);
        $scoringScaleCollection = new ScoringScaleCollection();
        $scoringScaleCollection->add($scoringScale, $outcomeIdentifier);

        $this->resolver->method('resolveInterpretations')
            ->willReturn($scoringScaleCollection);
        $this->resolver->method('getRubric')
            ->with($outcomeIdentifier)
            ->willReturn($rubricUrl);

        $outcomeDeclaration = new OutcomeDeclaration($outcomeIdentifier, BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation('');

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $outcomeDeclarations = $subject->getOutcomeDeclarations();
        $items = $outcomeDeclarations->getItems();
        $firstDeclaration = reset($items);

        self::assertNotNull($firstDeclaration->getScoringScale());
        self::assertSame('Grammar Scale By Identifier', $firstDeclaration->getScoringScale()->getLabel());
        self::assertSame($rubricUrl, $firstDeclaration->getLongInterpretation());
    }

    public function testConstructorWithEmptyInterpretationHandlesEmptyRubric(): void
    {
        $outcomeIdentifier = 'GRAMMAR';

        $scoringScaleData = [
            'uri' => 'https://example.com/scale/grammar-uri',
            'label' => 'Grammar Scale By Identifier',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Poor', '2' => 'Good'],
        ];

        $scoringScale = new ScoringScale($scoringScaleData);
        $scoringScaleCollection = new ScoringScaleCollection();
        $scoringScaleCollection->add($scoringScale, $outcomeIdentifier);

        $this->resolver->method('resolveInterpretations')
            ->willReturn($scoringScaleCollection);
        $this->resolver->method('getRubric')
            ->with($outcomeIdentifier)
            ->willReturn('');

        $outcomeDeclaration = new OutcomeDeclaration($outcomeIdentifier, BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation('');

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $outcomeDeclarations = $subject->getOutcomeDeclarations();
        $items = $outcomeDeclarations->getItems();
        $firstDeclaration = reset($items);

        self::assertSame('', $firstDeclaration->getLongInterpretation());
    }

    public function testConstructorWithEmptyInterpretationHandlesNullRubric(): void
    {
        $outcomeIdentifier = 'GRAMMAR';

        $scoringScaleData = [
            'uri' => 'https://example.com/scale/grammar-uri',
            'label' => 'Grammar Scale By Identifier',
            'domain' => 'https://www.tao.lu/Ontologies/TAO.rdf#Scale',
            'scale' => ['1' => 'Poor', '2' => 'Good'],
        ];

        $scoringScale = new ScoringScale($scoringScaleData);
        $scoringScaleCollection = new ScoringScaleCollection();
        $scoringScaleCollection->add($scoringScale, $outcomeIdentifier);

        $this->resolver->method('resolveInterpretations')
            ->willReturn($scoringScaleCollection);
        $this->resolver->method('getRubric')
            ->with($outcomeIdentifier)
            ->willReturn(null);

        $outcomeDeclaration = new OutcomeDeclaration($outcomeIdentifier, BaseType::FLOAT, Cardinality::SINGLE);
        $outcomeDeclaration->setInterpretation('');

        $qtiTest = new QtiAssessmentTest('test-1', 'Test Title');
        $qtiTest->setOutcomeDeclarations(new OutcomeDeclarationCollection([$outcomeDeclaration]));

        $subject = new AssessmentTest($qtiTest, $this->resolver, []);

        $outcomeDeclarations = $subject->getOutcomeDeclarations();
        $items = $outcomeDeclarations->getItems();
        $firstDeclaration = reset($items);

        self::assertSame('', $firstDeclaration->getLongInterpretation());
    }
}
