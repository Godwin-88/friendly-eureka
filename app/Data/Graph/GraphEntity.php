<?php

declare(strict_types=1);

namespace App\Data\Graph;

class GraphEntity
{
    public function __construct(
        public string $label,       // e.g., "Person", "Phone"
        public string $uniqueKey,    // e.g., "national_id"
        public string $uniqueValue,  // e.g., The HASHED value
        public array $properties = [] // Additional metadata for the node
    ) {}
}
