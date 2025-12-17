<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Assessment;

use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\Collection\AssessmentItemResponseCollection;
use App\Qti\AssessmentResult\Factory\AssessmentItemResponseFactory;
use App\Qti\AssessmentTest\AssessmentItemInterface;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;

class AssessmentItemsResponsesAdder
{
    private AssessmentItemResponseFactory $assessmentItemResponseFactory;
    private AssessmentItemResponseValidator $assessmentItemResponseValidator;
    private AssessmentResponseCreator $assessmentResponseCreator;

    public function __construct(
        AssessmentItemResponseFactory $assessmentItemResponseFactory,
        AssessmentItemResponseValidator $assessmentItemResponseValidator,
        AssessmentResponseCreator $assessmentResponseCreator
    ) {
        $this->assessmentItemResponseFactory = $assessmentItemResponseFactory;
        $this->assessmentItemResponseValidator = $assessmentItemResponseValidator;
        $this->assessmentResponseCreator = $assessmentResponseCreator;
    }

    public function addResponsesToItems(
        AssessmentItemResponseCollection $itemResponseCollection,
        AssessmentItemCollection $itemCollection
    ): AssessmentItemCollection {
        $assessmentItemCollection = new AssessmentItemCollection();
        $items = $itemCollection->getItems();
        foreach ($items as $item) {
            $this->addResponses($itemResponseCollection, $item);
            $assessmentItemCollection->addItem($item);
        }

        return $assessmentItemCollection;
    }

    private function addResponses(
        AssessmentItemResponseCollection $itemResponseCollection,
        AssessmentItemInterface $item
    ): void {
        $itemResponse = $itemResponseCollection->getByIdentifier($item->getIdentifier());
        if ($itemResponse) {
            $item->setItemResponse(
                $this->createItemResponse($item, $itemResponse)
            );
        }
    }

    private function createItemResponse(
        AssessmentItemInterface $item,
        AssessmentItemResponse $itemResponse
    ): AssessmentItemResponse {
        $responses = [];
        $responsesFromItemResponse = $itemResponse->getResponses()->getResponses();
        foreach ($responsesFromItemResponse as $response) {
            if ($this->assessmentItemResponseValidator->validate($item, $response)) {
                $responses[] = $this->assessmentResponseCreator->createResponseFrom($item, $response) ?? $response;
            }
        }

        return $this->assessmentItemResponseFactory->createFrom($itemResponse->getIdentifier(), $responses);
    }
}
