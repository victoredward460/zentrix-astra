<?php

namespace App\Services;

use App\Data\DashboardActivity;
use App\Data\DashboardFinding;
use App\Data\DashboardMetrics;
use App\Data\DashboardScan;
use App\Data\DashboardSnapshot;
use App\Enums\FileCheckStatus;
use App\Enums\ScanCheckOutcome;
use App\Enums\ScanStatus;
use App\Enums\ScanType;
use App\Enums\SecurityFindingSeverity;
use App\Enums\SecurityFindingState;
use App\Models\FileCheck;
use App\Models\ScanCheckResult;
use App\Models\ScanRun;
use App\Models\User;

class DashboardService
{
    public function forUser(User $user): DashboardSnapshot
    {
        $scanQuery = $user->scanRuns()->with('securityAsset')->withCount('findings');
        $scanRecords = (clone $scanQuery)->latest()->limit(8)->get();
        $fileCheckRecords = $user->fileChecks()->latest()->limit(8)->get();
        $recentFindings = $user->securityFindings()
            ->latest('detected_at')
            ->limit(8)
            ->get()
            ->map(fn ($finding) => new DashboardFinding(
                title: $finding->title,
                severity: str($finding->severity->value)->headline()->toString(),
                verificationState: str($finding->verification_state->value)->headline()->toString(),
                recordedAt: $finding->detected_at->toImmutable(),
            ));

        $scanActivity = $scanRecords
            ->map(fn (ScanRun $scanRun) => new DashboardActivity(
                title: str($scanRun->scan_type === ScanType::WebsiteAudit ? 'Website audit' : 'Passive scan')
                    ->append(' ')
                    ->append(str($scanRun->status->value)->headline()->lower())
                    ->toString(),
                description: 'Assessment for '.$scanRun->securityAsset->hostname.'.',
                occurredAt: ($scanRun->finished_at ?? $scanRun->started_at ?? $scanRun->requested_at)->toImmutable(),
            ));
        $fileActivity = $fileCheckRecords->map(fn (FileCheck $fileCheck) => new DashboardActivity(
            title: 'File Check '.str($fileCheck->status->value)->headline()->lower(),
            description: 'Metadata/hash record for '.$fileCheck->original_name.'; no malware analysis was performed.',
            occurredAt: ($fileCheck->processed_at ?? $fileCheck->created_at)->toImmutable(),
        ));
        $timeline = $scanActivity
            ->concat($fileActivity)
            ->sortByDesc(fn (DashboardActivity $activity) => $activity->occurredAt)
            ->take(8)
            ->values();

        $scanHistory = $scanRecords->map(fn (ScanRun $scanRun) => new DashboardScan(
            reportUrl: route(
                $scanRun->scan_type === ScanType::WebsiteAudit ? 'website-auditor.runs.show' : 'scanner.runs.show',
                $scanRun,
            ),
            module: $scanRun->scan_type === ScanType::WebsiteAudit ? 'Website auditor' : 'Security scanner',
            target: $scanRun->securityAsset->hostname,
            status: str($scanRun->status->value)->headline()->toString(),
            startedAt: ($scanRun->started_at ?? $scanRun->requested_at)->toImmutable(),
            finishedAt: $scanRun->finished_at?->toImmutable(),
            findingCount: $scanRun->findings_count,
        ));
        $checkOutcomes = array_fill_keys(
            array_map(fn (ScanCheckOutcome $outcome): string => $outcome->value, ScanCheckOutcome::cases()),
            0,
        );
        ScanCheckResult::query()
            ->whereHas('scanRun', fn ($query) => $query->where('user_id', $user->getKey()))
            ->selectRaw('outcome, COUNT(*) AS aggregate')
            ->groupBy('outcome')
            ->pluck('aggregate', 'outcome')
            ->each(function (mixed $count, string $outcome) use (&$checkOutcomes): void {
                if (array_key_exists($outcome, $checkOutcomes)) {
                    $checkOutcomes[$outcome] = (int) $count;
                }
            });
        $activeStatuses = [
            ScanStatus::Requested->value,
            ScanStatus::Queued->value,
            ScanStatus::Processing->value,
        ];
        $openFindings = $user->securityFindings()->where('state', SecurityFindingState::Open->value);
        $openFindingCount = (clone $openFindings)->count();
        $findingSeverityCounts = (clone $openFindings)
            ->selectRaw('severity, COUNT(*) AS aggregate')
            ->groupBy('severity')
            ->pluck('aggregate', 'severity');
        $openFindingsBySeverity = array_fill_keys(
            array_map(fn (SecurityFindingSeverity $severity): string => $severity->value, SecurityFindingSeverity::cases()),
            0,
        );
        foreach ($findingSeverityCounts as $severity => $count) {
            if (array_key_exists($severity, $openFindingsBySeverity)) {
                $openFindingsBySeverity[$severity] = (int) $count;
            }
        }

        return new DashboardSnapshot(
            accountCreatedAt: $user->created_at?->toImmutable(),
            metrics: new DashboardMetrics(
                completedScans: $user->scanRuns()->where('status', ScanStatus::Completed->value)->count(),
                activeAssessments: $user->scanRuns()->whereIn('status', $activeStatuses)->count(),
                failedAssessments: $user->scanRuns()->where('status', ScanStatus::Failed->value)->count(),
                openFindings: $openFindingCount,
                fileChecks: $user->fileChecks()->count(),
                completedFileChecks: $user->fileChecks()->where('status', FileCheckStatus::Completed->value)->count(),
                failedFileChecks: $user->fileChecks()->where('status', FileCheckStatus::Failed->value)->count(),
                urlScans: $user->scanRuns()->where('scan_type', ScanType::SecurityScanner->value)->count(),
                completedUrlScans: $user->scanRuns()
                    ->where('scan_type', ScanType::SecurityScanner->value)
                    ->where('status', ScanStatus::Completed->value)
                    ->count(),
                failedUrlScans: $user->scanRuns()
                    ->where('scan_type', ScanType::SecurityScanner->value)
                    ->where('status', ScanStatus::Failed->value)
                    ->count(),
                websiteAudits: $user->scanRuns()->where('scan_type', ScanType::WebsiteAudit->value)->count(),
                completedWebsiteAudits: $user->scanRuns()
                    ->where('scan_type', ScanType::WebsiteAudit->value)
                    ->where('status', ScanStatus::Completed->value)
                    ->count(),
                failedWebsiteAudits: $user->scanRuns()
                    ->where('scan_type', ScanType::WebsiteAudit->value)
                    ->where('status', ScanStatus::Failed->value)
                    ->count(),
                checkOutcomes: $checkOutcomes,
                openFindingsBySeverity: $openFindingsBySeverity,
            ),
            recentFindings: $recentFindings,
            scanHistory: $scanHistory,
            activityTimeline: $timeline,
        );
    }
}
