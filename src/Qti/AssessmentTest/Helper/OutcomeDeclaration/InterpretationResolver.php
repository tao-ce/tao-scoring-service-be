<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);

namespace App\Qti\AssessmentTest\Helper\OutcomeDeclaration;

use App\Qti\AssessmentTest\Collection\ScoringScaleCollection;
use App\Qti\AssessmentTest\ScoringScale;
use App\Qti\Model\ManifestDocument;
use InvalidArgumentException;
use League\Flysystem\FilesystemException;
use League\Flysystem\FilesystemOperator;
use Psr\Log\LoggerInterface;
use qtism\data\QtiComponent;
use qtism\data\QtiComponentIterator;
use qtism\data\state\OutcomeDeclaration;

class InterpretationResolver
{
    private ManifestDocument $manifestDocument;
    private ?QtiComponent $assessmentTest = null;
    private ?FilesystemOperator $qtiCompiledPackagesStorage = null;
    private ?string $deliveryId = null;
    private ?string $locale = null;
    private ?LoggerInterface $logger = null;
    /**
     * @var array<string, string> Rubric URL indexed by interpretation identifier
     */
    private array $rubricsByInterpretation = [];


    public function __construct(?ManifestDocument $manifestDocument = null)
    {
        if (null === $manifestDocument) {
            $manifestDocument = new ManifestDocument();
        }
        $this->manifestDocument = $manifestDocument;
    }

    public function setAssessmentTest(QtiComponent $assessmentTest): void
    {
        $this->assessmentTest = $assessmentTest;
    }

    public function setQtiCompiledPackagesStorage(FilesystemOperator $qtiCompiledPackagesStorage): void
    {
        $this->qtiCompiledPackagesStorage = $qtiCompiledPackagesStorage;
    }

    public function setDeliveryId(string $deliveryId): void
    {
        $this->deliveryId = $deliveryId;
    }

    public function setLocale(?string $locale): void
    {
        $this->locale = $locale;
    }

    public function setLogger(?LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }
    public function loadManifestDocument(string $manifestXmlString): void
    {
        $this->manifestDocument->loadFromString($manifestXmlString);
    }

    public function resolveInterpretations(): ?ScoringScaleCollection
    {
        if ( $this->assessmentTest === null) {
            return null;
        }

        $scoringScales = new ScoringScaleCollection();
        $iterator = new QtiComponentIterator($this->assessmentTest, ['outcomeDeclaration']);

        /** @var OutcomeDeclaration $outcomeDeclaration */
        foreach ($iterator as $outcomeDeclaration) {
            $interpretation = $outcomeDeclaration->getInterpretation();

            // Fallback key when interpretation is empty: use the outcome identifier
            $key = !empty($interpretation)
                ? $interpretation
                : $outcomeDeclaration->getIdentifier();

            $interpretationDef = null;

            // First try to get from manifest (legacy approach) when interpretation is present
            if (!empty($interpretation)) {
                $interpretationDef = $this->manifestDocument->getInterpretation($interpretation);
            }

            // If not found in manifest (or interpretation is empty), try to load from scale JSON file
            if (!$interpretationDef) {
                $longInterpretation = $outcomeDeclaration->getLongInterpretation();
                if (!empty($longInterpretation) && $this->isScaleJsonPath($longInterpretation)) {
                    $scaleResult = $this->loadScaleFromJsonFile($longInterpretation, $key);
                    if ($scaleResult !== null) {
                        $interpretationDef = $scaleResult['definition'];

                        // Store rubric URL (if any) for later usage when building AssessmentOutcomeDeclaration
                        if (!empty($scaleResult['rubric'])) {
                            $this->rubricsByInterpretation[$key] = $scaleResult['rubric'];
                        }
                    }
                }
            }

            if ($interpretationDef) {
                // Add the scale with the resolved key:
                // - interpretation string when available
                // - outcome identifier when interpretation is empty
                $scoringScales->add(new ScoringScale($interpretationDef), $key);
            }
        }

        return $scoringScales;
    }

    public function getRubric(string $interpretation): ?string
    {
        return $this->rubricsByInterpretation[$interpretation] ?? null;
    }

    private function isScaleJsonPath(string $path): bool
    {
        // Match paths where "scales/" appears at start or after any path segment,
        // followed by a single filename with .json extension (no subdirectories under scales)
        // This matches how buildScaleFilePath normalizes paths
        return preg_match('#(^|/)scales/[^/]+\.json$#', $path) === 1;
    }

    /**
     * @return array{
     *     definition: array{uri: string, label: string, domain: string, scale: array},
     *     rubric: string|null
     * }|null
     */
    private function loadScaleFromJsonFile(string $scaleJsonPath, string $interpretationIdentifier): ?array
    {
        if ($this->qtiCompiledPackagesStorage === null || $this->deliveryId === null) {
            return null;
        }

        try {
            // Build the file path: deliveryId/scales/Filename.json or deliveryId/scales/Filename.json
            $filePath = $this->buildScaleFilePath($scaleJsonPath);

            if (!$this->qtiCompiledPackagesStorage->fileExists($filePath)) {
                if ($this->logger) {
                    $this->logger->warning(
                        sprintf('Scale JSON file not found: %s', $filePath),
                        ['deliveryId' => $this->deliveryId, 'scalePath' => $scaleJsonPath]
                    );
                }
                return null;
            }

            $jsonContent = $this->qtiCompiledPackagesStorage->read($filePath);
            $scaleData = json_decode($jsonContent, true, 512, JSON_THROW_ON_ERROR);

            if (!is_array($scaleData) || !isset($scaleData['scale'])) {
                if ($this->logger) {
                    $this->logger->warning(
                        sprintf('Invalid scale JSON structure in file: %s', $filePath),
                        ['deliveryId' => $this->deliveryId, 'scalePath' => $scaleJsonPath]
                    );
                }
                return null;
            }

            $scale = $scaleData['scale'];

            // Transform the JSON structure to match ScoringScale expectations
            // JSON structure: {"rubric":"...","scale":{"uri":"...","label":"...","values":{...}}}
            // Expected structure: {"uri":"...","label":"...","domain":"...","scale":{...}}
            if (!isset($scale['uri']) || !isset($scale['label']) || !isset($scale['values'])) {
                if ($this->logger) {
                    $this->logger->warning(
                        sprintf('Missing required fields in scale JSON: %s', $filePath),
                        ['deliveryId' => $this->deliveryId, 'scalePath' => $scaleJsonPath]
                    );
                }
                return null;
            }

            return [
                'definition' => [
                    'uri' => $scale['uri'],
                    'label' => $scale['label'],
                    'domain' => 'http://www.tao.lu/Ontologies/TAO.rdf#Scale',
                    'scale' => $scale['values'],
                ],
                'rubric' => isset($scaleData['rubric']) && is_string($scaleData['rubric']) && $scaleData['rubric'] !== ''
                    ? $scaleData['rubric']
                    : null,
            ];
        } catch (FilesystemException $e) {
            if ($this->logger) {
                $this->logger->error(
                    sprintf('Failed to read scale JSON file: %s', $filePath ?? $scaleJsonPath),
                    ['deliveryId' => $this->deliveryId, 'scalePath' => $scaleJsonPath, 'exception' => $e]
                );
            }
            return null;
        } catch (\JsonException $e) {
            if ($this->logger) {
                $this->logger->error(
                    sprintf('Failed to parse scale JSON file: %s', $filePath ?? $scaleJsonPath),
                    ['deliveryId' => $this->deliveryId, 'scalePath' => $scaleJsonPath, 'exception' => $e]
                );
            }
            return null;
        }
    }

    private function buildScaleFilePath(string $scaleJsonPath): string
    {
        // Remove any leading path components like "tests/.../scales/" and keep only "scales/Filename.json"
        $normalizedPath = $scaleJsonPath;
        if (str_contains($scaleJsonPath, '/scales/')) {
            $parts = explode('/scales/', $scaleJsonPath);
            $normalizedPath = 'scales/' . end($parts);
        }

        return sprintf('%s/%s', $this->deliveryId, $normalizedPath);
    }
}
