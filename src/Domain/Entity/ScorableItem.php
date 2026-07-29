<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2020-2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Domain\Entity;

class ScorableItem extends AbstractScorableElement
{
    private string $qtiIdentifier;
    private ?array $response = null;

    public function __construct(string $qtiIdentifier)
    {
        $this->qtiIdentifier = $qtiIdentifier;

        parent::__construct();
    }

    public function getQtiIdentifier(): string
    {
        return $this->qtiIdentifier;
    }

    public function getResponse(): ?array
    {
        return $this->response;
    }

    public function setResponse(?array $response): self
    {
        $this->response = $response;

        return $this;
    }

    public function addScorableElementSchedule(ScorableElementSchedule $scorableElementSchedule): self
    {
        $this->scorableElementSchedules->add($scorableElementSchedule);
        $scorableElementSchedule->setScorableItem($this);

        return $this;
    }
}