<?php

// SPDX-FileCopyrightText: 2012-2026 Open Assessment Technologies S.A.
// Copyright (C) 2025 (original work) Open Assessment Technologies SA;
//
// SPDX-License-Identifier: AGPL-3.0-only OR LicenseRef-TAO-Commercial-License

declare(strict_types=1);
namespace App\Qti\Model;

use DOMDocument;
use DOMElement;
use DOMXPath;

class ManifestDocument
{
    private DOMDocument $domDocument;

    /**
     * The extracted interpretation definitions.
     *
     * @var array
     */
    private array $interpretations = [];

    public function __construct(?DOMDocument $domDocument = null)
    {
        if (null === $domDocument) {
            $domDocument = new DOMDocument('1.0', 'UTF-8');
        }
        $domDocument->resolveExternals = false;
        $domDocument->substituteEntities = false;
        $domDocument->validateOnParse = false;

        $this->domDocument = $domDocument;
    }

    public function loadFromString(string $xmlString): void
    {
        $this->domDocument->loadXML($xmlString);
        $this->extractInterpretations();
    }

    /**
     * Get a specific interpretation by URI.
     *
     * @param string $uri
     * @return array|null
     */
    public function getInterpretation(string $uri): ?array
    {
        return $this->interpretations[$uri] ?? null;
    }

    private function extractInterpretations(): void
    {
        $this->interpretations = [];

        // Look for LOM metadata with custom properties.
        $xpath = new DOMXPath($this->domDocument);
        $xpath->registerNamespace('imsmd', 'http://ltsc.ieee.org/xsd/LOM');
        $xpath->registerNamespace('imscp', 'http://www.imsglobal.org/xsd/imscp_v1p1');

        // Find all custom properties in the metadata.
        $properties = $xpath->query('//imsmd:lom/imsmd:metaMetadata/imscp:extension/imscp:customProperties/imscp:property');
        foreach ($properties as $property) {
            $this->extractInterpretationFromProperty($property);
        }
    }

    private function extractInterpretationFromProperty(DOMElement $property): void
    {
        $uri   = $this->getElementText($property, 'imscp:uri');
        $label = $this->getElementText($property, 'imscp:label');
        $domain= $this->getElementText($property, 'imscp:domain');
        $scale = $this->getElementText($property, 'imscp:scale');

        // Check if this property represents an interpretation.
        if ($uri && $scale) {
            $data = json_decode($scale, true);
            if (is_array($data)) {
                $this->interpretations[$uri] = [
                    'uri' => $uri,
                    'label' => $label,
                    'domain' => $domain,
                    'scale' => $data
                ];
            }
        }
    }

    private function getElementText(DOMElement $parent, string $childQName): ?string
    {
        $xpath = new DOMXPath($parent->ownerDocument);
        $xpath->registerNamespace('imsmd', 'http://ltsc.ieee.org/xsd/LOM');
        $xpath->registerNamespace('imscp', 'http://www.imsglobal.org/xsd/imscp_v1p1');

        $node = $xpath->query('./' . $childQName, $parent)->item(0);

        return $node ? trim($node->textContent) : null;
    }
}
