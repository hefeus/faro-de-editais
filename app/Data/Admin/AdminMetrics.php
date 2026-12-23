<?php

namespace App\Data\Admin;

final readonly class AdminMetrics
{
    public function __construct(
        public UserMetrics $usuarios,
        public SyncMetrics $sync,
        public AlertMetrics $alertas,
        public QueueMetrics $filas,
    ) {}
}
