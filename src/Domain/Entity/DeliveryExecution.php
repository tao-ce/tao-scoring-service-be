<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

use App\Domain\Collection\ScorableItems;
use App\Domain\ValueObject\ScoringStrategy;
use Doctrine\Common\Collections\Collection;
use DomainException;
use RuntimeException;

class DeliveryExecution implements EntityInterface
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SENDING = 'sending';
    public const STATUS_SENT = 'sent';
    public const STATUS_CALCULATION = 'calculation';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_ERROR = 'error';

    private ?int $id = null;
    private int $attempt;
    private bool$current;
    private ?string $taoTestTakerGroupIdentifier = null;
    private string $status;
    private Collection $scorableItems;
    private ?ScorableTest $scorableTest = null;
    private ?string $scoringStrategy = null;
    private ?array $scoringStrategySettings = null;
    private bool $appeal = false;
    private bool $isAdministrative = false;


    public function __construct(
        private readonly string $taoIdentifier,
        private readonly ?string $taoTestTakerIdentifier,
        private string $assessmentResultPath,
        private Delivery $delivery,
        private ?string $ltiClientId = null,
        private ?string $ltiPlatformIssuer = null,
        private ?array $ltiAgsClaim = [],
        ?int $attempt = 1,
        ?bool$current = true,
        private readonly ?string $locale = null,
        private readonly bool $isItemLevelScorable = true,
        private readonly bool $isTestLevelScorable = false,
    ) {
        $this->status = self::STATUS_PENDING;
        $this->scorableItems = new ScorableItems();
        $this->attempt = $attempt ?? 1;
        $this->current = $current ?? true;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTaoIdentifier(): string
    {
        return $this->taoIdentifier;
    }

    public function getAttempt(): int
    {
        return $this->attempt;
    }

    public function isCurrent(): bool
    {
        return $this->current;
    }

    public function setCurrent(bool $current): self
    {
        $this->current = $current;

        return $this;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function getTaoTestTakerIdentifier(): string
    {
        return $this->taoTestTakerIdentifier;
    }

    public function getTaoTestTakerGroupIdentifier(): ?string
    {
        return $this->taoTestTakerGroupIdentifier;
    }

    public function setTaoTestTakerGroupIdentifier(string $taoTestTakerGroupIdentifier = null): self
    {
        $this->taoTestTakerGroupIdentifier = $taoTestTakerGroupIdentifier;

        return $this;
    }

    public function getAssessmentResultPath(): string
    {
        return $this->assessmentResultPath;
    }

    public function setAssessmentResultPath(string $assessmentResultPath): self
    {
        $this->assessmentResultPath = $assessmentResultPath;

        return $this;
    }

    public function getLtiClientId(): ?string
    {
        return $this->ltiClientId;
    }

    public function setLtiClientId(?string $ltiClientId): self
    {
        $this->ltiClientId = $ltiClientId;

        return $this;
    }

    public function getLtiPlatformIssuer(): ?string
    {
        return $this->ltiPlatformIssuer;
    }

    public function setLtiPlatformIssuer(?string $ltiPlatformIssuer): self
    {
        $this->ltiPlatformIssuer = $ltiPlatformIssuer;

        return $this;
    }

    public function getLtiAgsClaim(): ?array
    {
        return $this->ltiAgsClaim;
    }

    public function setLtiAgsClaim(?array $ltiAgsClaim): self
    {
        $this->ltiAgsClaim = $ltiAgsClaim;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function isStatusPending(): bool
    {
        return $this->isStatus(self::STATUS_PENDING);
    }

    public function isStatusSending(): bool
    {
        return $this->isStatus(self::STATUS_SENDING);
    }

    public function isStatusSent(): bool
    {
        return $this->isStatus(self::STATUS_SENT);
    }

    public function isStatusCalculating(): bool
    {
        return $this->isStatus(self::STATUS_CALCULATION);
    }

    private function isStatus(string $status): bool
    {
        return $status === $this->status;
    }

    public function hasSomeStatus(string ...$statuses): bool
    {
        foreach ($statuses as $status) {
            if ($status === $this->status) {
                return true;
            }
        }

        return false;
    }

    /**
     * @throws DomainException
     */
    public function setStatus(string $status): self
    {
        if (!in_array($status, self::availableStatuses(), true)) {
            throw new DomainException(sprintf('%d is not allowed status value', $status));
        }

        $this->status = $status;

        return $this;
    }

    public function getDelivery(): Delivery
    {
        return $this->delivery;
    }

    public function setDelivery(Delivery $delivery): self
    {
        $this->delivery = $delivery;

        return $this;
    }

    public function addScorableItem(ScorableItem $externalScoredItem): self
    {
        $this->scorableItems->add($externalScoredItem);
        $externalScoredItem->setDeliveryExecution($this);

        return $this;
    }

    public function getScorableItemById(string $itemId): ?ScorableItem
    {
        /** @var ScorableItem $scorableItem */
        foreach ($this->scorableItems as $scorableItem) {
            if ($scorableItem->getQtiIdentifier() === $itemId) {
                return $scorableItem;
            }
        }

        return null;
    }

    public function getScorableItems(): ScorableItems
    {
        if (!$this->scorableItems instanceof ScorableItems) {
            $this->scorableItems = new ScorableItems($this->scorableItems->toArray());
        }

        return $this->scorableItems;
    }

    public function isCompletelyScored(): bool
    {
        /** @var ScorableItem $scorableItem */
        foreach ($this->scorableItems as $scorableItem) {

            // checking outcome declarations is the way to omit HBL items that are not scorable and do not change the status
            if (
                !$this->isAppeal() &&
                $scorableItem->getStatus() !== ScorableItem::STATUS_SCORED &&
                !empty($scorableItem->getOutcomeDeclarations()))
            {
                return false;
            }

            if (
                $this->isAppeal() &&
                $scorableItem->getStatus() !== ScorableItem::STATUS_APPEAL_SCORED &&
                !empty($scorableItem->getAppealOutcomeDeclarations()))
            {
                return false;
            }
        }

        if ($this->scorableTest) {
            if (
                (!$this->isAppeal() && $this->scorableTest->getStatus() !== ScorableTest::STATUS_SCORED) ||
                ($this->isAppeal() && $this->scorableTest->getStatus() !== ScorableTest::STATUS_APPEAL_SCORED)
            ) {
                return false;
            }
        }

        return true;
    }

    public function getTenantId(): string
    {
        return $this->getDelivery()->getTenantId();
    }

    public function getScoringStrategy(): ScoringStrategy
    {
        if (!$this->scoringStrategy) {
            return ScoringStrategy::getDefaultScoringStrategy();
        }

        return ScoringStrategy::fromString($this->scoringStrategy);
    }

    public function setScoringStrategy(string $scoringStrategy): self
    {
        $this->scoringStrategy = $scoringStrategy;

        return $this;
    }

    public function getScoringStrategySettings(): ?array
    {
        return $this->scoringStrategySettings;
    }

    public function setScoringStrategySettings(?array $scoringStrategySettings): self
    {
        $this->scoringStrategySettings = $scoringStrategySettings;

        return $this;
    }

    public function isTestLevelScorable(): bool
    {
        return $this->isTestLevelScorable;
    }

    public function isItemLevelScorable(): bool
    {
        return $this->isItemLevelScorable;
    }

    public function getScorableTest(): ?ScorableTest
    {
        return $this->scorableTest;
    }

    public function setScorableTest(?ScorableTest $scorableTest): void
    {
        $this->scorableTest = $scorableTest;
        $scorableTest->setDeliveryExecution($this);
    }

    public function isAppeal(): bool
    {
        return $this->appeal;
    }

    public function setAppeal(bool $appeal): self
    {
        $this->appeal = $appeal;

        return $this;
    }

    public function isAdministrative(): bool
    {
        return $this->isAdministrative;
    }

    public function setIsAdministrative(bool $isAdministrative): self
    {
        $this->isAdministrative = $isAdministrative;

        return $this;
    }

    public function checkLtiAgsSupport(): void
    {
        if (empty($this->ltiAgsClaim)) {
            throw new RuntimeException('Missing LTI AGS claim');
        }

        if (!array_key_exists('lineitem', $this->ltiAgsClaim)) {
            throw new RuntimeException('Missing `lineitem` from LTI AGS claim');
        }

        if (!array_key_exists('scope', $this->ltiAgsClaim)) {
            throw new RuntimeException('Missing `scope` from LTI AGS claim');
        }

        if (is_null($this->ltiClientId)) {
            throw new RuntimeException('Missing LTI Client ID');
        }

        if (is_null($this->ltiPlatformIssuer)) {
            throw new RuntimeException('Missing LTI platform issuer');
        }
    }

    /**
     * @return string[]
     */
    private static function availableStatuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_SENDING,
            self::STATUS_SENT,
            self::STATUS_CALCULATION,
            self::STATUS_SUBMITTED,
            self::STATUS_COMPLETED,
            self::STATUS_ERROR,
        ];
    }
}
