<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Update\Factory;

use App\Qti\AssessmentResult\Component\AssessmentResultComponentNavigator;
use App\Qti\AssessmentResult\Update\Factory\ResultProcessingItemSessionFactory;
use App\Qti\AssessmentResult\Update\Factory\StateVariableFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\results\ItemResult;
use qtism\data\results\ResultOutcomeVariable;
use qtism\runtime\common\OutcomeVariable;

class ResultProcessingItemSessionFactoryTest extends TestCase
{
    /** @var AssessmentResultComponentNavigator|MockObject */
    private $resultComponentNavigatorMock;

    /** @var StateVariableFactory|MockObject */
    private $stateVariablesFactoryMock;

    /** @var ResultProcessingItemSessionFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->resultComponentNavigatorMock = $this->createMock(AssessmentResultComponentNavigator::class);
        $this->stateVariablesFactoryMock = $this->createMock(StateVariableFactory::class);

        $this->subject = new ResultProcessingItemSessionFactory(
            $this->resultComponentNavigatorMock,
            $this->stateVariablesFactoryMock
        );
    }

    public function testItCreatesItemSession(): void
    {
        $itemResultMock = $this->createMock(ItemResult::class);

        $itemResultVariables = array_map(
            function (): ResultOutcomeVariable {
                return $this->createMock(ResultOutcomeVariable::class);
            },
            range(1, 10)
        );

        $this->resultComponentNavigatorMock
            ->expects(self::once())
            ->method('findAllItemResultOutcomeVariables')
            ->with($itemResultMock)
            ->willReturn($itemResultVariables);

        $this->stateVariablesFactoryMock
            ->expects(self::exactly(count($itemResultVariables)))
            ->method('createFromResultOutcomeVariable')
            ->with(self::isInstanceOf(ResultOutcomeVariable::class))
            ->willReturn($this->createMock(OutcomeVariable::class));


        $this->subject->createItemSession(
            new ExtendedAssessmentItemRef('identifier', 'href'),
            $itemResultMock
        );
    }
}
