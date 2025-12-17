<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentTest\Factory;

use App\Qti\AssessmentTest\Factory\AssessmentTestFactory;
use PHPUnit\Framework\TestCase;

final class AssessmentTestFactoryTest extends TestCase
{
    private AssessmentTestFactory $assessmentTestFactory;

    protected function setUp(): void
    {
        $this->assessmentTestFactory = new AssessmentTestFactory();
    }

    public function testCreateFromXmlString(): void
    {
        $assessmentTest = $this->assessmentTestFactory->createFromXmlString($this->getTestXmlString());

        self::assertSame('Test2', $assessmentTest->getId());
        self::assertCount(1, $assessmentTest->getItems());
    }

    private function getTestXmlString(): string
    {
        return <<<EOF
            <assessmentTest xmlns="http://www.imsglobal.org/xsd/imsqti_v2p2" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" identifier="Test2" title="Test 2" toolName="tao" toolVersion="3.4.0-sprint139" xsi:schemaLocation="http://www.imsglobal.org/xsd/imsqti_v2p2 http://www.taotesting.com/xsd/qticompact_v2p2.xsd">
                <testPart identifier="testPart-1" navigationMode="linear" submissionMode="individual">
                    <itemSessionControl maxAttempts="0" showFeedback="false" allowReview="true" showSolution="false" allowComment="false" allowSkipping="true" validateResponses="false"/>
                    <assessmentSection identifier="assessmentSection-1" required="true" fixed="false" title="Section 1" visible="true" keepTogether="true">
                        <itemSessionControl maxAttempts="0" showFeedback="false" allowReview="true" showSolution="false" allowComment="false" allowSkipping="true" validateResponses="false"/>
                        <timeLimits allowLateSubmission="false"/>
                        <assessmentItemRef identifier="item-1" required="false" fixed="false" href="../../items/i61fcec90dfdcd1031a7936a4b66ba22/qti.xml" category="x-tao-option-markReview x-tao-scoring-math" adaptive="false" timeDependent="false" title="MANUAL" label="Manual Item">
                            <itemSessionControl maxAttempts="0" showFeedback="false" allowReview="true" showSolution="false" allowComment="false" allowSkipping="true" validateResponses="false"/>
                            <timeLimits allowLateSubmission="false"/>
                            <responseDeclaration identifier="RESPONSE" cardinality="single" baseType="string"/>
                            <outcomeDeclaration identifier="SCORE" cardinality="single" baseType="float" normalMaximum="0"/>
                            <outcomeDeclaration identifier="GRAMMAR" cardinality="single" baseType="float" interpretation="Grammer" normalMaximum="5" normalMinimum="0" externalScored="human"/>
                            <outcomeDeclaration identifier="VOCABULARY" cardinality="single" baseType="float" interpretation="Vocabulary" normalMaximum="5" normalMinimum="0" externalScored="human"/>
                            <outcomeDeclaration identifier="STYLE" cardinality="single" baseType="float" interpretation="Style" normalMaximum="5" normalMinimum="0" externalScored="human"/>
                            <outcomeDeclaration identifier="MAXSCORE" cardinality="single" baseType="float">
                                <defaultValue>
                                    <value>15</value>
                                </defaultValue>
                            </outcomeDeclaration>
                            <responseProcessing template="http://www.imsglobal.org/question/qti_v2p2/rptemplates/match_correct"/>
                            <responseValidityConstraint responseIdentifier="RESPONSE" minConstraint="0" maxConstraint="0"/>
                        </assessmentItemRef>
                    </assessmentSection>
                </testPart>
                <outcomeProcessing/>
            </assessmentTest>
        EOF;
    }
}
