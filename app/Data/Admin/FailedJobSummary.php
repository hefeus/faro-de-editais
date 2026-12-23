<?php

namespace App\Data\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use stdClass;

final readonly class FailedJobSummary
{
    public function __construct(
        public string $uuid,
        public string $job,
        public string $fila,
        public string $erro,
        public string $falhouEm,
    ) {}

    public static function fromRow(stdClass $row): self
    {
        $payload = json_decode($row->payload, true);
        $job = is_array($payload) && is_string($payload['displayName'] ?? null) ? $payload['displayName'] : '?';

        return new self(
            uuid: $row->uuid,
            job: class_basename($job),
            fila: $row->queue,
            erro: Str::limit(Str::before($row->exception, "\n"), 200),
            falhouEm: CarbonImmutable::parse($row->failed_at, 'UTC')->toIso8601String(),
        );
    }
}
