<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Tests\Unit\Qti\AssessmentResult\Factory;

use App\Qti\AssessmentResult\Factory\AssessmentResultComponentFactory;
use PHPUnit\Framework\TestCase;
use qtism\data\results\AssessmentResult;
use qtism\data\storage\xml\XmlStorageException;

class AssessmentResultComponentFactoryTest extends TestCase
{
    /** @var AssessmentResultComponentFactory */
    private $subject;

    protected function setUp(): void
    {
        $this->subject = new AssessmentResultComponentFactory();
    }

    public function testItCreatesAssessmentResultObjectFromXmlString(): void
    {
        $xmlString = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<assessmentResult><context/></assessmentResult>';

        $result = $this->subject->createFromXmlString($xmlString);

        self::assertInstanceOf(AssessmentResult::class, $result);
    }

    public function testItFailsIfInvalidXmlStringGiven(): void
    {
        $this->expectException(XmlStorageException::class);

        $xmlString = 'invalid-xml';
        $this->subject->createFromXmlString($xmlString);

    }
}
