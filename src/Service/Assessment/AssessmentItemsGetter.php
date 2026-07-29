<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Service\Assessment;

use App\Domain\Exception\AssessmentItemGetterException;
use App\Domain\Exception\AssessmentResultGetterException;
use App\Qti\AssessmentTest\Collection\AssessmentItemCollection;
use App\Qti\AssessmentTest\Collection\AssessmentOutcomeDeclarationCollection;
use App\Qti\AssessmentTest\Loader\AssessmentTestLoaderInterface;
use App\Qti\AssessmentResult\AssessmentItemResponse;
use App\Qti\AssessmentResult\AssessmentResponse;
use App\Qti\AssessmentResult\AssessmentResultInterface;
use App\Qti\AssessmentResult\Collection\AssessmentItemResponseCollection;
use App\Qti\AssessmentTest\AssessmentItem;
use App\Qti\AssessmentTest\AssessmentTestInterface;
use Psr\Log\LoggerInterface;
use Throwable;

class AssessmentItemsGetter
{
    private AssessmentTestLoaderInterface $assessmentTestLoader;
    private AssessmentResultGetter $assessmentResultGetter;
    private AssessmentItemsFilter $assessmentItemsFilter;
    private AssessmentItemsResponsesAdder $assessmentItemsResponsesAdder;
    private LoggerInterface $logger;

    public function __construct(
        AssessmentTestLoaderInterface $assessmentTestLoader,
        AssessmentResultGetter $assessmentResultGetter,
        AssessmentItemsFilter $assessmentItemsFilter,
        AssessmentItemsResponsesAdder $assessmentItemsResponsesAdder,
        LoggerInterface $logger
    ) {
        $this->assessmentTestLoader = $assessmentTestLoader;
        $this->assessmentResultGetter = $assessmentResultGetter;
        $this->assessmentItemsFilter = $assessmentItemsFilter;
        $this->assessmentItemsResponsesAdder = $assessmentItemsResponsesAdder;
        $this->logger = $logger;
    }

    /**
     * @throws AssessmentItemGetterException
     */
    public function getScorableItems(
        string $taoDeliveryId,
        string $tenantId,
        string $assessmentResultPath,
        ?string $locale,
    ): AssessmentItemCollection {
        try {
            $assessmentTest = $this->assessmentTestLoader->loadByDeliveryIdAndLocale($taoDeliveryId, $locale);
            $assessmentResults = $this->assessmentResultGetter->getResults($tenantId, $assessmentResultPath);
            $itemCollection = $this->assessmentItemsFilter->filterFromTest($assessmentTest, $assessmentResults);
            $this->logItemsExtracted($taoDeliveryId, $tenantId, $itemCollection);
        } catch (AssessmentResultGetterException $assessmentResultGetterException) {
            throw $assessmentResultGetterException;
        } catch (Throwable $exception) {
            $errorMessage = $this->getErrorMessage($taoDeliveryId, $tenantId, $exception);
            $this->logger->error($errorMessage);

            throw AssessmentItemGetterException::fromUnableGetItems($tenantId, $taoDeliveryId, $exception);
        }

        return $this->assessmentItemsResponsesAdder->addResponsesToItems(
            $this->getResponses($assessmentTest, $assessmentResults),
            $itemCollection
        );
    }

    public function getScorableOutcomeDeclarations(
        string $taoDeliveryId,
        ?string $locale,
    ): ?AssessmentOutcomeDeclarationCollection {
        $assessmentTest = $this->assessmentTestLoader->loadByDeliveryIdAndLocale($taoDeliveryId, $locale);

        return $assessmentTest->getOutcomeDeclarations();
    }

    /**
     * @param AssessmentTestInterface $assessmentTest
     * @param AssessmentResultInterface $assessmentResults
     * @return AssessmentItemResponseCollection
     */
    private function getResponses(
        AssessmentTestInterface $assessmentTest,
        AssessmentResultInterface $assessmentResults
    ): AssessmentItemResponseCollection {
        $responses = [];
        $responseIdentifiers = array_map(
            static function (AssessmentItem $assessmentItem): array {
                return $assessmentItem->getItemRef()->getResponseDeclarations()->getKeys();
            },
            $assessmentTest->getItems()
        );

        foreach ($assessmentResults->getResponses()->getItemResponses() as $item => $response) {
            if (!isset($responseIdentifiers[$item])) {
                continue;
            }

            $itemResponseIdentifiers = $responseIdentifiers[$item];

            $itemResponses = array_filter(
                $response->getResponses()->getResponses(),
                static function (AssessmentResponse $response) use ($itemResponseIdentifiers): bool {
                    return in_array($response->getIdentifier(), $itemResponseIdentifiers);
                }
            );

            if (!$itemResponses) {
                continue;
            }

            $responses[] = new AssessmentItemResponse($item, $itemResponses);
        }

        return new AssessmentItemResponseCollection(...$responses);
    }

    private function getErrorMessage(string $taoDeliveryId, string $tenantId, Throwable $throwable): string
    {
        return sprintf(
            '[T:%s] Error during loading QTI test of delivery `%s`: %s',
            $tenantId,
            $taoDeliveryId,
            $throwable->getMessage()
        );
    }

    private function logItemsExtracted(
        string $taoDeliveryId,
        string $tenantId,
        AssessmentItemCollection $assessmentItemCollection
    ): void {
        $this->logger->debug(
            sprintf(
                '[T:%s] %d items for external scoring have been extracted from delivery `%s`',
                $tenantId,
                $assessmentItemCollection->count(),
                $taoDeliveryId
            )
        );
    }
}
