<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Model;

use App\Qti\AssessmentResult\Update\Model\ResultProcessingState;
use PHPUnit\Framework\TestCase;
use qtism\common\collections\IdentifierCollection;
use qtism\common\enums\BaseType;
use qtism\common\enums\Cardinality;
use qtism\data\AssessmentItemRefCollection;
use qtism\data\AssessmentSection;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\SectionPartCollection;
use qtism\data\state\Weight;
use qtism\runtime\common\OutcomeVariable;
use qtism\runtime\common\VariableIdentifier;
use qtism\runtime\tests\AssessmentItemSession;
use qtism\runtime\tests\AssessmentItemSessionCollection;
use stdClass;

class ResultProcessingStateTest extends TestCase
{
    private const WEIGHT_ID = 'WEIGHT';
    private const WEIGHT_VALUE = 1;

    /** @var OutcomeVariable[] */
    private $stateVariables;

    /** @var AssessmentSection[] */
    private $sections;

    /** @var ExtendedAssessmentItemRef[] */
    private $itemRefs;

    /** @var ResultProcessingState */
    private $subject;

    protected function setUp(): void
    {
        $this->stateVariables = [
            'var-1' => new OutcomeVariable('var-1', Cardinality::SINGLE, BaseType::STRING),
            'var-2' => new OutcomeVariable('var-2', Cardinality::SINGLE, BaseType::FLOAT),
            'var-3' => new OutcomeVariable('var-3', Cardinality::SINGLE, BaseType::BOOLEAN),
        ];

        // Only item-1 will contain weight object
        $itemWithWeight = new ExtendedAssessmentItemRef('item-1', 'item', new IdentifierCollection(['A']));
        $itemWithWeight->getWeights()->attach(new Weight(self::WEIGHT_ID, self::WEIGHT_VALUE));

        $this->itemRefs = [
            'item-1' => $itemWithWeight,
            'item-2' => new ExtendedAssessmentItemRef('item-2', 'item', new IdentifierCollection(['B', 'C'])),
            'item-3' => new ExtendedAssessmentItemRef('item-3', 'item', new IdentifierCollection(['C', 'D'])),
        ];

        $this->sections = [
            'sec-1' => $this->createSection('sec-1', $this->itemRefs['item-1']),
            'sec-2' => $this->createSection('sec-2', $this->itemRefs['item-2']),
            'sec-3' => $this->createSection('sec-3', $this->itemRefs['item-3']),
        ];

        $this->subject = new ResultProcessingState($this->stateVariables, $this->sections, $this->itemRefs);
    }

    /**
     * @dataProvider itemTestSubsetsDataProvider
     */
    public function testItReturnsItemSubset(
        string $sectionId,
        array $includeCategories = [],
        array $excludeCategories = [],
        array $expectedItemIds = []
    ): void {
        $includeCategories = $includeCategories ? new IdentifierCollection($includeCategories) : null;
        $excludeCategories = $excludeCategories ? new IdentifierCollection($excludeCategories) : null;

        $expectedItems = array_map(
            function (string $itemId) {
                return $this->itemRefs[$itemId];
            },
            $expectedItemIds
        );

        // find by section ID
        self::assertEquals(
            new AssessmentItemRefCollection($expectedItems),
            $this->subject->getItemSubset($sectionId, $includeCategories, $excludeCategories)
        );
    }

    public function itemTestSubsetsDataProvider(): array
    {
        return [
            'sec-1' => ['sec-1', [], [], ['item-1']],
            'sec-2' => ['sec-2', [], [], ['item-2']],
            'inc-A' => ['', ['A'], [], ['item-1']],
            'inc-B' => ['', ['B'], [], ['item-2']],
            'inc-C' => ['', ['C'], [], ['item-2', 'item-3']],
            'inc-D' => ['', ['D'], [], ['item-3']],
            'sec-2-inc-C' => ['sec-2', ['C'], [], ['item-2']],
            'sec-2-inc-D' => ['sec-2', ['D'], [], []],
            'sec-2-exc-A' => ['sec-2', [], ['A'], ['item-2']],
            'sec-2-exc-B' => ['sec-2', [], ['B'], []],
            'sec-2-exc-C' => ['sec-2', [], ['C'], []],
            'sec-2-exc-B-C' => ['sec-2', [], ['B', 'C'], []],
            'sec-3-exc-B' => ['sec-3', [], ['B'], ['item-3']],
            'exc-D' => ['', [], ['D'], ['item-1', 'item-2']],
        ];
    }

    public function testItCanAddAndReturnItemSession(): void
    {
        $emptySession = $this->subject->getAssessmentItemSessions('item-x');
        self::assertCount(0, $emptySession);

        $sessionMock = $this->createMock(AssessmentItemSession::class);
        $this->subject->addAssessmentItemSession('item-x', $sessionMock);
        self::assertEquals(
            new AssessmentItemSessionCollection([$sessionMock]),
            $this->subject->getAssessmentItemSessions('item-x')
        );
    }

    /**
     * @param string|VariableIdentifier $identifier
     * @dataProvider weightIdentifierDataProvider
     */
    public function testItReturnsWeightObjectOrFalse($identifier, bool $shouldFind): void
    {
        if (!$shouldFind) {
            self::assertFalse($this->subject->getWeight($identifier));
            return;
        }

        $foundWeight = $this->subject->getWeight($identifier);
        self::assertSame(self::WEIGHT_ID, $foundWeight->getIdentifier());
        self::assertSame(self::WEIGHT_VALUE, $foundWeight->getValue());
    }

    public function weightIdentifierDataProvider(): array
    {
        return [
            'valid-plain-string' => ['item-1.WEIGHT', true],
            'valid-variable-object' => [new VariableIdentifier('item-1.WEIGHT'), true],
            'invalid-item-without-weight' => ['item-2.WEIGHT', false],
            'invalid-non-string' => [1, false],
            'invalid-null-value' => [null, false],
            'invalid-object' => [new stdClass(), false],
            'invalid-bool' => [true, false],
            'invalid-without-dot' => ['identifier-without-dot', false]
        ];
    }

    private function createSection(string $id, ExtendedAssessmentItemRef $itemRef): AssessmentSection
    {
        $section = new AssessmentSection($id, $id, true);
        $section->setSectionParts(new SectionPartCollection([$itemRef]));

        return $section;
    }
}
