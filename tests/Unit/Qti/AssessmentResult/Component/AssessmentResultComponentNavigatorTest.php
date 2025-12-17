<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Component;

use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use Carbon\Carbon;
use DateTimeInterface;
use PHPUnit\Framework\TestCase;
use qtism\common\datatypes\QtiDatatype;
use qtism\common\datatypes\QtiFloat;
use qtism\common\datatypes\QtiIdentifier;
use qtism\common\datatypes\QtiString;
use qtism\common\enums\Cardinality;
use qtism\data\results\AssessmentResult;
use qtism\data\results\CandidateResponse;
use qtism\data\results\Context;
use qtism\data\results\ItemResult;
use qtism\data\results\ItemResultCollection;
use qtism\data\results\ItemVariableCollection;
use qtism\data\results\ResultOutcomeVariable;
use qtism\data\results\ResultResponseVariable;
use qtism\data\results\ResultTemplateVariable;
use qtism\data\results\SessionStatus;
use qtism\data\results\TestResult;
use qtism\data\state\Value;
use qtism\data\state\ValueCollection;

class AssessmentResultComponentNavigatorTest extends TestCase
{
    private const IDENTIFIERS = ['one', 'two', 'three', 'four'];

    /** @var AssessmentResultComponentNavigator */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new AssessmentResultComponentNavigator();
    }

    public function testItCanFindAllResultOutcomeVariables(): void
    {
        $testVariableIds = array_merge(
            self::IDENTIFIERS,
            ['leave-fullscreen-prohibited-one', 'focus-lost-prohibited-two']
        );

        $assessmentResult = $this->createAssessmentResult($testVariableIds);
        $excludingTraceVariables = $this->subject->findAllResultOutcomeVariables($assessmentResult);
        self::assertCount(count(self::IDENTIFIERS), $excludingTraceVariables);

        $includingTraceVariable = $this->subject->findAllResultOutcomeVariables($assessmentResult, false);
        self::assertCount(count($testVariableIds), $includingTraceVariable);
    }

    public function testItIgnoresVariablesExceptOutcomeResult(): void
    {
        $assessmentResult = $this->createAssessmentResult(self::IDENTIFIERS);

        // add different types of variables
        foreach (self::IDENTIFIERS as $identifier) {
            $responseVariable = new ResultResponseVariable(new QtiIdentifier($identifier), Cardinality::SINGLE, new CandidateResponse());
            $assessmentResult->getTestResult()->getItemVariables()->attach($responseVariable);

            $templateVariable = new ResultTemplateVariable(new QtiIdentifier($identifier), Cardinality::SINGLE);
            $assessmentResult->getTestResult()->getItemVariables()->attach($templateVariable);
        }

        // ensure result itself contains all 12 variables
        self::assertCount(12, $assessmentResult->getTestResult()->getItemVariables());

        // ... but our subject returns only instances of ResultOutcomeVariable
        $foundVariables = $this->subject->findAllResultOutcomeVariables($assessmentResult);
        self::assertCount(count(self::IDENTIFIERS), $foundVariables);
        foreach ($foundVariables as $foundVariable) {
            self::assertInstanceOf(ResultOutcomeVariable::class, $foundVariable);
        }
    }

    public function testItDoesNotFailIfAssessmentResultDoesNotHaveTestResultVariables(): void
    {
        $assessmentResult = new AssessmentResult(new Context());
        $assessmentResult->setTestResult($this->createTestResult('test-result', []));

        $excludingTraceVariables = $this->subject->findAllResultOutcomeVariables($assessmentResult);
        self::assertCount(0, $excludingTraceVariables);
    }

    public function testItCanFindAllItemResults(): void
    {
        $assessmentResult = $this->createAssessmentResult([], self::IDENTIFIERS);
        $itemResults = $this->subject->findAllItemResults($assessmentResult);
        self::assertCount(count(self::IDENTIFIERS), $itemResults);
    }

    public function testItCanFindItemResultById(): void
    {
        $testResult = $this->createAssessmentResult([], self::IDENTIFIERS);

        foreach (self::IDENTIFIERS as $identifier) {
            self::assertInstanceOf(ItemResult::class, $this->subject->findItemResultById($identifier, $testResult));
        }

        self::assertNull($this->subject->findItemResultById('non-existing', $testResult));
    }

    public function testItReturnsItemResultWithLatestDatestampOnIdentifierDuplicates(): void
    {
        $identifier = 'one';
        Carbon::setTestNow(Carbon::now());
        $newerDatestamp = Carbon::now()->addHour();

        $assessmentResult = $this->createAssessmentResult();

        $assessmentResult->getItemResults()->attach($this->createItemResult($identifier));
        $foundItem = $this->subject->findItemResultById($identifier, $assessmentResult);
        self::assertEquals(Carbon::getTestNow(), $foundItem->getDatestamp());

        $newerItemResultOne = $this->createItemResult($identifier, [], $newerDatestamp);
        $assessmentResult->getItemResults()->attach($newerItemResultOne);
        $foundItem = $this->subject->findItemResultById($identifier, $assessmentResult);
        self::assertEquals($newerDatestamp, $foundItem->getDatestamp());
    }

    public function testItCanFindAllItemResultOutcomeVariables(): void
    {
        $itemResult = $this->createItemResult('item-x', self::IDENTIFIERS);

        $allVariables = $this->subject->findAllItemResultOutcomeVariables($itemResult);
        self::assertCount(count(self::IDENTIFIERS), $allVariables);

        foreach ($allVariables as $variable) {
            $identifier = $this->subject->getVariableId($variable);
            self::assertContains($identifier, self::IDENTIFIERS);
        }
    }

    public function testItCanFindAllItemResultResponseVariables(): void
    {
        $itemResult = $this->createItemResult('item-x', self::IDENTIFIERS);

        $allVariables = $this->subject->findAllItemResultResponseVariables($itemResult);
        self::assertCount(1, $allVariables);

        $identifier = $this->subject->getVariableId($allVariables['RESPONSE']);
        self::assertSame('RESPONSE', $identifier);
    }

    public function testItCanFindItemResultOutcomeVariableById(): void
    {
        $itemResult = $this->createItemResult('item-x', self::IDENTIFIERS);

        foreach (self::IDENTIFIERS as $expected) {
            $variable = $this->subject->findResultOutcomeVariableById($expected, $itemResult);
            self::assertInstanceOf(ResultOutcomeVariable::class, $variable);
            self::assertSame($expected, $this->subject->getVariableId($variable));
        }

        self::assertNull($this->subject->findResultOutcomeVariableById('non-existing', $itemResult));
    }

    public function testItCanGetItemResultIdentifier(): void
    {
        $expected = 'item-identifier';
        $itemResult = $this->createItemResult($expected);

        self::assertSame($expected, $this->subject->getItemId($itemResult));
    }

    public function testItCanReturnVariableIdentifier(): void
    {
        $expected = 'variable-identifier';
        $variable = $this->createResultOutcomeVariable($expected);

        self::assertSame($expected, $this->subject->getVariableId($variable));
    }

    public function testItCanGetOutcomeVariableStringValue(): void
    {
        $expectedPairs = [
            '1.1' => new QtiFloat(1.1),
            'hello' => new QtiString('hello'),
            'identifier' => new QtiIdentifier('identifier'),
        ];

        foreach ($expectedPairs as $stringValue => $qtiValueObject) {
            $variable = $this->createResultOutcomeVariable('some-identifier', $qtiValueObject);
            self::assertSame($stringValue, $this->subject->getOutcomeVariableStringValue($variable));
        }

        $emptyVariable = $this->createResultOutcomeVariable('empty-variable');
        self::assertSame('', $this->subject->getOutcomeVariableStringValue($emptyVariable));
    }

    public function testItCanGetResponseVariableStringValue(): void
    {
        $emptyVariable = $this->createResultResponseVariable('empty-variable');
        self::assertSame('', $this->subject->getResponseVariableStringValue($emptyVariable));
    }

    private function createAssessmentResult(array $testVariableIds = [], array $itemResultIds = []): AssessmentResult
    {
        $assessmentResult = new AssessmentResult(new Context());
        $assessmentResult->setTestResult($this->createTestResult('test-result', $testVariableIds));

        $assessmentResult->setItemResults(new ItemResultCollection());
        foreach ($itemResultIds as $itemResultId) {
            $itemResult = $this->createItemResult($itemResultId);
            $assessmentResult->getItemResults()->attach($itemResult);
        }

        return $assessmentResult;
    }

    private function createTestResult(
        string $identifier,
        array $variableIdentifiers = [],
        DateTimeInterface $datestamp = null
    ): TestResult {
        $qtiIdentifier = new QtiIdentifier($identifier);

        $testResult = new TestResult($qtiIdentifier, $datestamp ?? Carbon::now()->toDateTime());

        if (count($variableIdentifiers) < 1) {
            return $testResult;
        }

        $testResult->setItemVariables(new ItemVariableCollection());

        // add one instance of each variable
        foreach ($variableIdentifiers as $variableId) {
            $outcomeVariable = $this->createResultOutcomeVariable($variableId);
            $testResult->getItemVariables()->attach($outcomeVariable);
        }

        return $testResult;
    }

    private function createItemResult(
        string $identifier,
        array $variableIdentifiers = [],
        DateTimeInterface $datestamp = null
    ): ItemResult {
        $itemResult = new ItemResult(
            new QtiIdentifier($identifier),
            $datestamp ?? Carbon::now()->toDateTime(),
            SessionStatus::STATUS_FINAL
        );

        $itemResult->setItemVariables(new ItemVariableCollection());
        $itemVariables = $itemResult->getItemVariables();

        // add one instance of each variable
        foreach ($variableIdentifiers as $variableId) {
            $outcomeVariable = $this->createResultOutcomeVariable($variableId);
            $itemVariables->attach($outcomeVariable);
        }

        $responseVariable = $this->createResultResponseVariable('RESPONSE');
        $itemVariables->attach($responseVariable);

        return $itemResult;
    }

    private function createResultOutcomeVariable(string $identifier, QtiDatatype $value = null): ResultOutcomeVariable
    {
        $qtiIdentifier = new QtiIdentifier($identifier);

        $variable = new ResultOutcomeVariable($qtiIdentifier, Cardinality::SINGLE);

        if (null !== $value) {
            $variable->setValues(new ValueCollection([new Value($value)]));
        }

        return $variable;
    }

    private function createResultResponseVariable(string $identifier, QtiDatatype $value = null): ResultResponseVariable
    {
        $candidateResponse = new CandidateResponse();

        if (null !== $value) {
            $candidateResponse->setValues(new ValueCollection([new Value($value)]));
        }

        return new ResultResponseVariable(
            new QtiIdentifier($identifier),
            Cardinality::SINGLE,
            $candidateResponse
        );
    }
}
