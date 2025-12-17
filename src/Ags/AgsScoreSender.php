<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2022-2023 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Ags;

use App\Domain\Entity\DeliveryExecution;
use Doctrine\ORM\NonUniqueResultException;
use InvalidArgumentException;
use OAT\Library\EnvironmentManagementLtiClient\Client\LtiAgsClientInterface;
use OAT\Library\EnvironmentManagementLtiClient\Exception\LtiAgsClientException;
use OAT\Library\Lti1p3Ags\Factory\Score\ScoreFactory;
use OAT\Library\Lti1p3Ags\Model\Score\ScoreInterface;
use OAT\Library\Lti1p3Ags\Service\Score\ScoreServiceInterface;
use OAT\Library\Lti1p3Ags\Voter\ScopePermissionVoter;
use OAT\Library\Lti1p3Core\Message\Payload\Claim\AgsClaim;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;

class AgsScoreSender
{
    public function __construct(
        private LtiAgsClientInterface $ltiAgsClient,
        private ScoreFactory $scoreFactory,
        private RegistrationRepositoryInterface $registrationRepository,
        private LoggerInterface $logger,
    ) {}

    /**
     * @throws NonUniqueResultException
     */
    public function send(DeliveryExecution $deliveryExecution, ?float $totalScore = 0.0, ?float $maxScore = 0.0): void
    {
        try {
            $deliveryExecution->checkLtiAgsSupport();
        } catch (RuntimeException $exception) {
            throw new RuntimeException(
                sprintf(
                    '[%s] AGS score publication failed: %s',
                    $deliveryExecution->getId() ?? $deliveryExecution->getTaoIdentifier(),
                    $exception->getMessage(),
                ),
                0,
                $exception,
            );
        }

        $agsClaim = AgsClaim::denormalize($deliveryExecution->getLtiAgsClaim());

        if (!ScopePermissionVoter::canWriteScore($agsClaim->getScopes())) {
            $this->logger->debug(sprintf(
                '[%s] AGS score publication skipped: Missing scope: %s',
                $deliveryExecution->getId() ?? $deliveryExecution->getTaoIdentifier(),
                ScoreServiceInterface::AUTHORIZATION_SCOPE_SCORE,
            ));

            return;
        }

        $registration = $this->registrationRepository->findByPlatformIssuer(
            $deliveryExecution->getLtiPlatformIssuer(),
            $deliveryExecution->getLtiClientId(),
        );

        if ($registration === null) {
            throw new InvalidArgumentException(sprintf(
                '[%s] LTI AGS score publication failed, because registration not found with platform issuer %s and client id %s',
                $deliveryExecution->getId() ?? $deliveryExecution->getTaoIdentifier(),
                $deliveryExecution->getLtiPlatformIssuer(),
                $deliveryExecution->getLtiClientId(),
            ));
        }

        try {
            $this->ltiAgsClient->publishScore(
                $registration->getIdentifier(),
                $this->createScore($deliveryExecution, $totalScore, $maxScore),
                $agsClaim->getLineItemUrl(),
            );
        } catch (LtiAgsClientException $exception) {
            $errorMessage = sprintf(
                '[%s] LTI AGS score publication failed: %s',
                $deliveryExecution->getId() ?? $deliveryExecution->getTaoIdentifier(),
                $exception->getMessage(),
            );

            $this->logger->error($errorMessage);

            throw new RuntimeException($errorMessage, $exception->getCode(), $exception);
        }

        $this->logger->info(sprintf(
            '[%s] LTI AGS score publication was successful',
            $deliveryExecution->getId() ?? $deliveryExecution->getTaoIdentifier(),
        ));
    }

    private function createScore(DeliveryExecution $deliveryExecution, ?float $totalScore, ?float $maxScore): ScoreInterface
    {
        return $this->scoreFactory->create([
            'userId' => $deliveryExecution->getTaoTestTakerIdentifier(),
            'activityProgress' => ScoreInterface::ACTIVITY_PROGRESS_STATUS_COMPLETED,
            'gradingProgress' => $this->resolveGradingProgress($deliveryExecution),
            'scoreGiven' => $totalScore,
            'scoreMaximum' => $maxScore,
        ]);
    }

    private function resolveGradingProgress(DeliveryExecution $deliveryExecution): string
    {
        if (!$deliveryExecution->getDelivery()->isEligible('manual')) {
            return ScoreInterface::GRADING_PROGRESS_STATUS_FULLY_GRADED;
        }

        switch ($deliveryExecution->getStatus()) {
            case DeliveryExecution::STATUS_ERROR:
                return ScoreInterface::GRADING_PROGRESS_STATUS_FAILED;
            case DeliveryExecution::STATUS_COMPLETED:
            case DeliveryExecution::STATUS_SUBMITTED:
                return ScoreInterface::GRADING_PROGRESS_STATUS_FULLY_GRADED;
            default:
                return ScoreInterface::GRADING_PROGRESS_STATUS_PENDING_MANUAL;
        }
    }
}
