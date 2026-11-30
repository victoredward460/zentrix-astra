<?php

namespace App\Services\Scanner;

use App\Data\ScanCheckResultData;
use App\Enums\FindingVerificationState;
use App\Enums\ScanStatus;
use App\Enums\SecurityFindingState;
use App\Models\ScanRun;
use Illuminate\Support\Facades\DB;

class ScanResultRecorder
{
    /**
     * @param  list<ScanCheckResultData>  $results
     */
    public function finish(ScanRun $scanRun, array $results, ScanStatus $status, ?string $failureCode): void
    {
        DB::transaction(function () use ($scanRun, $results, $status, $failureCode): void {
            foreach ($results as $result) {
                $scanRun->checkResults()->create([
                    'check_key' => $result->checkKey,
                    'outcome' => $result->outcome,
                    'summary' => $result->summary,
                    'evidence' => $result->evidence,
                ]);

                foreach ($result->findings as $finding) {
                    $scanRun->findings()->create([
                        'user_id' => $scanRun->user_id,
                        'rule_key' => $finding->ruleKey,
                        'title' => $finding->title,
                        'description' => $finding->description,
                        'recommended_action' => $finding->recommendedAction,
                        'severity' => $finding->severity,
                        'verification_state' => FindingVerificationState::Unverified,
                        'state' => SecurityFindingState::Open,
                        'evidence' => $finding->evidence,
                        'detected_at' => now(),
                    ]);
                }
            }

            $scanRun->forceFill([
                'status' => $status,
                'failure_code' => $failureCode,
                'finished_at' => now(),
            ])->save();
        });
    }
}
