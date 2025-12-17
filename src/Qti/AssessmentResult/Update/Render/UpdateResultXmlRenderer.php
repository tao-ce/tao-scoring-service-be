<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Render;

use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Model\ItemResultUpdate;
use App\Qti\AssessmentResult\Update\Model\OutcomeVariableUpdate;
use App\Qti\AssessmentResult\Update\Model\TestResultUpdate;
use DateTimeInterface;
use DOMDocument;
use DOMElement;

class UpdateResultXmlRenderer
{
    public function render(AssessmentResultUpdate $assessmentResult): string
    {
        $dom = new DOMDocument('1.0', 'utf-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;

        $assessmentResultElm = $dom->createElement('assessmentResult');
        $assessmentResultElm->setAttribute('xmlns', 'http://www.imsglobal.org/xsd/imsqti_result_v2p1');
        $dom->appendChild($assessmentResultElm);

        $contextElm = $dom->createElement('context');
        $contextElm->setAttribute('sourcedId', $assessmentResult->getSourcedId());
        $assessmentResultElm->appendChild($contextElm);

        $this->appendTestResult($dom, $assessmentResultElm, $assessmentResult->getTestResult());

        foreach ($assessmentResult->getItemResults() as $itemResult) {
            $this->appendItemResult($dom, $assessmentResultElm, $itemResult);
        }

        return $dom->saveXML();
    }

    private function appendTestResult(
        DOMDocument $document,
        DOMElement $assessmentResultElm,
        ?TestResultUpdate $testResult
    ): void {
        if (null === $testResult) {
            return;
        }

        $testResultElm = $document->createElement('testResult');
        $testResultElm->setAttribute('identifier', $testResult->getIdentifier());
        $testResultElm->setAttribute('datestamp', $this->renderDatestamp($testResult->getDatestamp()));

        foreach ($testResult->getOutcomeVariables() as $outcomeVariable) {
            $this->appendOutcomeVariable($document, $testResultElm, $outcomeVariable);
        }

        $assessmentResultElm->appendChild($testResultElm);
    }

    private function appendItemResult(
        DOMDocument $document,
        DOMElement $assessmentResultElm,
        ItemResultUpdate $itemResult
    ): void {
        $itemResultElm = $document->createElement('itemResult');
        $itemResultElm->setAttribute('identifier', $itemResult->getIdentifier());
        $itemResultElm->setAttribute('datestamp', $this->renderDatestamp($itemResult->getDatestamp()));
        $itemResultElm->setAttribute('sessionStatus', $itemResult->getSessionStatus());

        foreach ($itemResult->getOutcomeVariables() as $variable) {
            $this->appendOutcomeVariable($document, $itemResultElm, $variable);
        }

        $assessmentResultElm->appendChild($itemResultElm);
    }

    private function appendOutcomeVariable(
        DOMDocument $document,
        DOMElement $assessmentResultElm,
        OutcomeVariableUpdate $outcomeVariable
    ): void {
        $outcomeVariableElm = $document->createElement('outcomeVariable');
        $outcomeVariableElm->setAttribute('identifier', $outcomeVariable->getIdentifier());
        $outcomeVariableElm->setAttribute('cardinality', $outcomeVariable->getCardinality());
        $outcomeVariableElm->setAttribute('baseType', $outcomeVariable->getBaseType());

        $valueElm = $document->createElement('value');
        $valueElm->appendChild($document->createCDATASection($outcomeVariable->getValue()));
        $outcomeVariableElm->appendChild($valueElm);

        $assessmentResultElm->appendChild($outcomeVariableElm);
    }

    private function renderDatestamp(DateTimeInterface $dateTime): string
    {
        return $dateTime->format('Y-m-d\TH:i:s.u');
    }
}
