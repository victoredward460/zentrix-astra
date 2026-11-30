<?php

namespace App\Http\Controllers\WebsiteAuditor;

use App\Data\ScanCheckResultData;
use App\Enums\ScanStatus;
use App\Enums\ScanType;
use App\Http\Controllers\Controller;
use App\Http\Requests\RequestDirectWebsiteAudit;
use App\Models\ScanRun;
use App\Services\SafeNavigation\UrlNormalizer;
use App\Services\Scanner\Checks\DnsConfigurationCheck;
use App\Services\Scanner\Checks\HttpsRedirectCheck;
use App\Services\Scanner\Checks\SecurityHeadersCheck;
use App\Services\Scanner\Checks\WebEndpointCheck;
use App\Services\Scanner\Exceptions\DnsLookupFailed;
use App\Services\Scanner\Exceptions\PublicTargetRejected;
use App\Services\Scanner\PublicTargetResolver;
use App\Services\Scanner\ScanResultRecorder;
use App\Services\WebsiteAuditor\WebsiteAuditChecks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class DirectWebsiteAuditController extends Controller
{
    public function store(
        RequestDirectWebsiteAudit $request,
        UrlNormalizer $normalizer,
        PublicTargetResolver $resolver,
        DnsConfigurationCheck $dnsCheck,
        WebEndpointCheck $endpointCheck,
        HttpsRedirectCheck $redirectCheck,
        SecurityHeadersCheck $headersCheck,
        WebsiteAuditChecks $websiteAuditChecks,
        ScanResultRecorder $resultRecorder,
    ): RedirectResponse {
        $url = $normalizer->normalize($request->validated('url'));
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $startedAt = now();

        try {
            $addresses = $resolver->resolve($host);
        } catch (PublicTargetRejected|DnsLookupFailed) {
            return back()->withInput()->withErrors([
                'url' => 'The hostname could not be safely resolved to public addresses.',
            ]);
        }

        sort($addresses, SORT_STRING);
        $address = $addresses[0];
        $dns = $dnsCheck->run($host, $addresses);
        $endpoints = $endpointCheck->run($host, $address);
        $results = [
            $dns,
            ...$endpoints->checkResults,
            $redirectCheck->run($host, $endpoints),
            $headersCheck->run($endpoints),
            ...$websiteAuditChecks->run($host, $address, $endpoints),
        ];

        $scanRun = DB::transaction(function () use ($request, $host, $results, $endpoints, $startedAt, $resultRecorder): ScanRun {
            $asset = $request->user()->securityAssets()->firstOrCreate(
                ['hostname' => $host],
                ['authorization_attested_at' => $startedAt],
            );
            $scanRun = $asset->scanRuns()->create([
                'user_id' => $request->user()->id,
                'scan_type' => ScanType::WebsiteAudit,
                'status' => ScanStatus::Processing,
                'requested_at' => $startedAt,
                'started_at' => $startedAt,
            ]);
            $reachable = $endpoints->hasReachableEndpoint();

            $resultRecorder->finish(
                $scanRun,
                $results,
                $reachable ? ScanStatus::Completed : ScanStatus::Failed,
                $reachable ? null : 'target_unreachable',
            );

            return $scanRun;
        });

        return back()->with('direct_audit_result', [
            'url' => $url,
            'hostname' => $host,
            'scan_run_id' => $scanRun->id,
            'status' => $scanRun->status->value,
            'checks' => array_map(
                fn ($result): array => [
                    'check_key' => $result->checkKey,
                    'outcome' => $result->outcome->value,
                    'summary' => $result->summary,
                ],
                $results,
            ),
            'findings' => array_sum(array_map(
                fn (ScanCheckResultData $result): int => count($result->findings),
                $results,
            )),
        ]);
    }
}
