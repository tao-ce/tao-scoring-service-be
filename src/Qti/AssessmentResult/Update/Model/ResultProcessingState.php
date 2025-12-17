<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentResult\Update\Model;

use qtism\common\collections\IdentifierCollection;
use qtism\data\AssessmentItemRef;
use qtism\data\AssessmentItemRefCollection;
use qtism\data\AssessmentSection;
use qtism\data\ExtendedAssessmentItemRef;
use qtism\data\state\Weight;
use qtism\runtime\common\State;
use qtism\runtime\common\VariableIdentifier;
use qtism\runtime\tests\AssessmentItemSession;
use qtism\runtime\tests\AssessmentItemSessionCollection;

class ResultProcessingState extends State
{
    /** @var ExtendedAssessmentItemRef[] */
    private $testItemRefs;

    /** @var ExtendedAssessmentItemRef[][] */
    private $sectionBasedMap = [];

    /** @var ExtendedAssessmentItemRef[][] */
    private $categoryBasedMap = [];

    /** @var AssessmentItemSession[] */
    private $itemSessionRegistry = [];

    public function __construct(array $stateVariables, array $assessmentSections, array $assessmentItemRefs)
    {
        parent::__construct($stateVariables);

        $this->prepareSectionBasedMap($assessmentSections);

        $this->testItemRefs = $assessmentItemRefs;
        $this->prepareCategoryBasedMap();
    }

    public function getItemSubset(
        $sectionIdentifier = '',
        IdentifierCollection $includeCategories = null,
        IdentifierCollection $excludeCategories = null
    ): AssessmentItemRefCollection {
        $itemSubset = $this->testItemRefs;


        if (!empty($sectionIdentifier)) {
            $sectionBasedItems = $this->sectionBasedMap[$sectionIdentifier] ?? [];
            $itemSubset = array_intersect($itemSubset, $sectionBasedItems);
        }

        if ($includeCategories !== null) {
            $itemsWithCategories = array_filter(
                $this->categoryBasedMap,
                static function ($category) use ($includeCategories) {
                    return in_array($category, $includeCategories->getArrayCopy(), true);
                },
                ARRAY_FILTER_USE_KEY
            );

            $itemSubset = array_intersect($itemSubset, array_merge([], ...array_values($itemsWithCategories)));
        }

        if ($excludeCategories !== null) {
            $itemsToExclude = array_filter(
                $this->categoryBasedMap,
                static function ($category) use ($excludeCategories) {
                    return in_array($category, $excludeCategories->getArrayCopy(), true);
                },
                ARRAY_FILTER_USE_KEY
            );

            $itemSubset = array_diff($itemSubset, array_merge([], ...array_values($itemsToExclude)));
        }

        return new AssessmentItemRefCollection($itemSubset);
    }

    public function getAssessmentItemSessions(string $targetItemId): AssessmentItemSessionCollection
    {
        $sessions = new AssessmentItemSessionCollection();

        if (isset($this->itemSessionRegistry[$targetItemId])) {
            $sessions->attach($this->itemSessionRegistry[$targetItemId]);
        }

        return $sessions;
    }

    public function addAssessmentItemSession(string $itemId, AssessmentItemSession $itemSession): self
    {
        $this->itemSessionRegistry[$itemId] = $itemSession;

        return $this;
    }

    /**
     * @param string|VariableIdentifier $identifier
     * @return bool|Weight
     */
    public function getWeight($identifier)
    {
        if ($identifier instanceof VariableIdentifier) {
            $identifier = $identifier->getIdentifier();
        }

        if (!is_string($identifier) || strpos($identifier, '.') === false) {
            return false;
        }

        [$itemId, $weightId] = explode('.', $identifier, 2);

        $item = $this->testItemRefs[$itemId] ?? null;

        if (null === $item) {
            return false;
        }

        /** @var Weight $weight */
        foreach ($item->getWeights() as $weight) {
            if ($weight->getIdentifier() === $weightId) {
                return $weight;
            }
        }

        return false;
    }

    /**
     * @param AssessmentSection[] $sections
     */
    private function prepareSectionBasedMap(array $sections): void
    {
        foreach ($sections as $sectionId => $section) {
            $itemRefs = [];

            foreach ($section->getSectionParts() as $sectionPart) {
                if ($sectionPart instanceof AssessmentItemRef) {
                    $itemRefs[] = $sectionPart;
                }
            }

            $this->sectionBasedMap[$sectionId] = $itemRefs;
        }
    }

    private function prepareCategoryBasedMap(): void
    {
        foreach ($this->testItemRefs as $assessmentItem) {
            foreach ($assessmentItem->getCategories() as $category) {
                if (!isset($this->categoryBasedMap[$category])) {
                    $this->categoryBasedMap[$category] = [];
                }
                $this->categoryBasedMap[$category][] = $assessmentItem;
            }
        }
    }
}
