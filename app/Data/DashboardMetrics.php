<?php

namespace App\Data;

final readonly class DashboardMetrics
{
    public function __construct(
        public int $completedScans,
        public int $activeAssessments,
        public int $failedAssessments,
        public int $openFindings,
        public int $fileChecks,
        public int $completedFileChecks,
        public int $failedFileChecks,
        public int $urlScans,
        public int $completedUrlScans,
        public int $failedUrlScans,
        public int $websiteAudits,
        public int $completedWebsiteAudits,
        public int $failedWebsiteAudits,
        /** @var array<string, int> */
        public array $checkOutcomes,
        /** @var array<string, int> */
        public array $openFindingsBySeverity,
    ) {}
}
