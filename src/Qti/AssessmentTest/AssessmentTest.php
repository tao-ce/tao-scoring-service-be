<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest;

use App\Qti\AssessmentTest\Collection\AssessmentOutcomeDeclarationCollection;
use App\Qti\AssessmentTest\Helper\OutcomeDeclaration\InterpretationResolver;
use qtism\data\AssessmentSection;
use qtism\data\AssessmentTest as QtiAssessmentTest;
use qtism\data\processing\OutcomeProcessing;
use qtism\data\state\OutcomeDeclaration;

final class AssessmentTest implements AssessmentTestInterface
{
    private const SECTION_CLASS_NAME = 'assessmentSection';

    /** @var AssessmentItemInterface[] */
    private array $items = [];

    private AssessmentOutcomeDeclarationCollection $outcomeDeclarations;
    private ?string $locale = null;

    public function __construct(
        private QtiAssessmentTest $qtiTest,
        private InterpretationResolver $interpretationResolver,
        array $items
    ) {
        $this->outcomeDeclarations = new AssessmentOutcomeDeclarationCollection();

        $this->interpretationResolver->setAssessmentTest($qtiTest);
        $scoringScaleCollection = $this->interpretationResolver->resolveInterpretations();
        $outcomeDeclarations = $qtiTest->getOutcomeDeclarations();

        /** @var OutcomeDeclaration $outcomeDeclaration */
        foreach ($outcomeDeclarations as $outcomeDeclaration) {
            $assessmentOutcomeDeclaration = AssessmentOutcomeDeclaration::fromQtiOutcomeDeclaration($outcomeDeclaration);

            // Use interpretation if available, otherwise fallback to outcome identifier
            // This matches the key used in InterpretationResolver::resolveInterpretations()
            $lookupKey = !empty($outcomeDeclaration->getInterpretation())
                ? $outcomeDeclaration->getInterpretation()
                : $outcomeDeclaration->getIdentifier();

            $scoringScale = $scoringScaleCollection->get($lookupKey);
            if (null !== $scoringScale) {
                $assessmentOutcomeDeclaration->setScoringScale($scoringScale);
            }

            $rubric = $this->interpretationResolver->getRubric($lookupKey);
            if ($rubric !== null && $rubric !== '') {
                $assessmentOutcomeDeclaration->setLongInterpretation($rubric);
            }

            $this->outcomeDeclarations->addItem($assessmentOutcomeDeclaration);
        }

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

    public function getOutcomeDeclarations(): ?AssessmentOutcomeDeclarationCollection
    {
        return $this->outcomeDeclarations;
    }

    public function hasOutcomeDeclarations(): bool
    {
        return $this->outcomeDeclarations->count() > 0;
    }

    public function isHumanScored(): bool
    {
        /** @var AssessmentOutcomeDeclaration $outcomeDeclaration */
        foreach ($this->outcomeDeclarations->getItems() as $outcomeDeclaration) {
            if ($outcomeDeclaration->isScoredByHuman()) {
                return true;
            }
        }

        return false;
    }

    public function getHumanScoredOutcomeDeclarations(): array
    {
        $outcomeDeclarations = [];

        /** @var AssessmentOutcomeDeclaration $outcomeDeclaration */
        foreach ($this->outcomeDeclarations->getItems()  as $outcomeDeclaration) {
            if ($outcomeDeclaration->isScoredByHuman()) {
                $outcomeDeclarations[$outcomeDeclaration->getIdentifier()] = $outcomeDeclaration;
            }
        }

        return $outcomeDeclarations;
    }

    public function addOutcomeDeclaration(AssessmentOutcomeDeclaration $outcomeDeclaration): void
    {
        $this->outcomeDeclarations->addItem($outcomeDeclaration);
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function setLocale(?string $locale): void
    {
        $this->locale = $locale;
    }

    public function getIdentifier(): string
    {
        return $this->qtiTest->getIdentifier();
    }
}
