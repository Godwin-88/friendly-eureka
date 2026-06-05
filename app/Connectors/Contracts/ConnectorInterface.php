<?php

declare(strict_types=1);

namespace App\Connectors\Contracts;

interface ConnectorInterface
{
    public function getModuleCode(): string;
    public function getTimeoutSeconds(): int;
    public function getRetries(): int;
    public function execute(array $payload): array;
}
