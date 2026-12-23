<?php

namespace App\Data\Admin;

final readonly class QueueMetrics
{
    /**
     * @param  list<FailedJobSummary>  $falhasRecentes
     */
    public function __construct(
        public int $pendentes,
        public int $falhos,
        public array $falhasRecentes,
    ) {}
}
