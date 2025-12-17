<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2022 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest;

use qtism\data\AssessmentSection;
use qtism\data\AssessmentTest as QtiAssessmentTest;
use qtism\data\processing\OutcomeProcessing;

final class AssessmentTest implements AssessmentTestInterface
{
    private const SECTION_CLASS_NAME = 'assessmentSection';

    private QtiAssessmentTest $qtiTest;

    /** @var AssessmentItemInterface[] */
    private array $items;

    /**
     * @param QtiAssessmentTest $qtiTest
     * @param AssessmentItemInterface[] $items
     */
    public function __construct(QtiAssessmentTest $qtiTest, array $items)
    {
        $this->qtiTest = $qtiTest;
        $this->addItems(...$items);
    }

    public function getId(): string
    {
        return $this->qtiTest->getIdentifier();
    }

    public function getTitle(): string
    {
        return $this->qtiTest->getTitle();
    }

    public function addItem(AssessmentItemInterface $assessmentItem): void
    {
        $this->items[$assessmentItem->getIdentifier()] = $assessmentItem;
    }

    private function addItems(AssessmentItemInterface ...$assessmentItems): void
    {
        foreach ($assessmentItems as $assessmentItem) {
            $this->addItem($assessmentItem);
        }
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getExternallyScoredItems(): array
    {
        return array_filter(
            $this->getItems(),
            static function (AssessmentItemInterface $item): bool {
                return $item->isExternallyScored();
            }
        );
    }

    public function hasExternallyScoredItem(): bool
    {
        return count($this->getExternallyScoredItems()) > 0;
    }

    public function getExternallyScoredItemIdentifiers(): array
    {
        return array_keys($this->getExternallyScoredItems());
    }

    public function getHumanScoredItems(): array
    {
        return array_filter(
            $this->getItems(),
            static function (AssessmentItemInterface $item): bool {
                return $item->isHumanScored();
            }
        );
    }

    public function hasHumanScoredItem(): bool
    {
        return count($this->getHumanScoredItems()) > 0;
    }

    public function getHumanScoredItemIdentifiers(): array
    {
        return array_keys($this->getHumanScoredItems());
    }

    public function getSections(): array
    {
        $collection = [];

        /** @var AssessmentSection $assessmentSection */
        foreach ($this->qtiTest->getComponentsByClassName(self::SECTION_CLASS_NAME) as $assessmentSection) {
            $collection[$assessmentSection->getIdentifier()] = $assessmentSection;
        }

        return $collection;
    }

    public function getOutcomeProcessing(): ?OutcomeProcessing
    {
        return $this->qtiTest->getOutcomeProcessing();
    }
}
