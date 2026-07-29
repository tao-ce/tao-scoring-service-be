<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Calculation;

use App\Domain\Entity\DeliveryExecution;
use App\Qti\AssessmentResult\Loader\AssessmentResultLoaderInterface;
use App\Qti\AssessmentResult\Update\Factory\ResultUpdateFactory;
use App\Qti\AssessmentResult\Update\Model\AssessmentResultUpdate;
use App\Qti\AssessmentResult\Update\Updater\AssessmentResultItemLevelUpdater;
use App\Qti\AssessmentResult\Update\Updater\AssessmentResultTestLevelUpdater;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use League\Flysystem\FileNotFoundException;

class AssessmentResultCalculator
{
    private AssessmentTestLoaderInterface $testLoader;
    private AssessmentResultLoaderInterface $assessmentResultLoader;
    private ResultUpdateFactory $assessmentResultUpdateFactory;
    private AssessmentResultItemLevelUpdater $itemLevelVariablesUpdater;
    private AssessmentResultTestLevelUpdater $testLevelVariablesUpdater;

    public function __construct(
        AssessmentTestLoaderInterface $testLoader,
        AssessmentResultLoaderInterface $assessmentResultLoader,
        ResultUpdateFactory $assessmentResultUpdateFactory,
        AssessmentResultItemLevelUpdater $itemLevelVariablesUpdater,
        AssessmentResultTestLevelUpdater $testLevelVariablesUpdater
    ) {
        $this->testLoader = $testLoader;
        $this->assessmentResultLoader = $assessmentResultLoader;
        $this->assessmentResultUpdateFactory = $assessmentResultUpdateFactory;
        $this->itemLevelVariablesUpdater = $itemLevelVariablesUpdater;
        $this->testLevelVariablesUpdater = $testLevelVariablesUpdater;
    }

    /**
     * @throws FileNotFoundException
     */
    public function recalculateResults(DeliveryExecution $deliveryExecution, bool $isAppeal): AssessmentResultUpdate
    {
        $delivery = $deliveryExecution->getDelivery();
        $test = $this->testLoader->loadByDeliveryId($delivery->getTaoIdentifier());
        $result = $this->assessmentResultLoader->loadFromAssessmentResultPath($deliveryExecution->getAssessmentResultPath());
        $qtiResult = $result->getResult();
        $resultUpdate = $this->assessmentResultUpdateFactory->createFromAssessmentResult($qtiResult);

        if ($deliveryExecution->isItemLevelScorable()) {
            $this->itemLevelVariablesUpdater->update($deliveryExecution, $test, $result, $resultUpdate, $isAppeal);
        }

        $this->testLevelVariablesUpdater->update($deliveryExecution, $test, $qtiResult, $resultUpdate, $isAppeal);

        return $resultUpdate;
    }
}
