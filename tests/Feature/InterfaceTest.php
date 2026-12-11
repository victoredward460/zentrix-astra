<?php

namespace Tests\Feature;

use App\Enums\FindingVerificationState;
use App\Enums\ScanCheckOutcome;
use App\Enums\ScanStatus;
use App\Enums\ScanType;
use App\Enums\SecurityFindingSeverity;
use App\Enums\SecurityFindingState;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_public_landing_page_presents_the_platform_preview(): void
    {
        $landingPage = $this->get('/');

        $landingPage
            ->assertOk()
            ->assertSee('Security work')
            ->assertSee('site-entry-overlay', false)
            ->assertSee('INITIALIZING INTERFACE')
            ->assertSee('Install App')
            ->assertSee('manifest.webmanifest')
            ->assertSee('Passive scanning requires verified ownership and authorization.')
            ->assertSee('ADMIN ONLY / AVAILABLE')
            ->assertSee('ADMIN ONLY / PROVIDER-DEPENDENT')
            ->assertSee('FREE ROUTE · AVAILABILITY VARIES')
            ->assertSee('Security Scanner')
            ->assertSee('Defensive security, made deliberate.')
            ->assertSee('<script src="https://cdn.botpress.cloud/webchat/v5.0/inject.js"></script>', false)
            ->assertSee('<script src="https://files.bpcontent.cloud/2026/11/23/14/20261123142808-B5ROGMH5.js" defer></script>', false);

        $this->assertSame(
            1,
            substr_count($landingPage->getContent(), 'https://cdn.botpress.cloud/webchat/v5.0/inject.js'),
        );
        $this->assertSame(
            1,
            substr_count($landingPage->getContent(), 'https://files.bpcontent.cloud/2026/11/23/14/20261123142808-B5ROGMH5.js'),
        );

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('<script src="https://cdn.botpress.cloud/webchat/v5.0/inject.js"></script>', false);
    }

    public function test_authenticated_home_has_repeatable_workspace_entry_links(): void
    {
        $user = User::factory()->create();

        $home = $this->actingAs($user)->get(route('home'));

        $home
            ->assertOk()
            ->assertSee('data-site-entry', false)
            ->assertSee('data-identity-overlay', false)
            ->assertSee('data-workspace-entry', false)
            ->assertSee('SYSTEM ACTIVATION')
            ->assertSee('IDENTITY VERIFIED')
            ->assertSee('ACCESS GRANTED');
        $home
            ->assertSee('ESTABLISHING SECURE SESSION...')
            ->assertSee('ENTERING ZENTRIX ASTRA');

        $this->assertSame(2, substr_count($home->getContent(), 'data-workspace-entry>'));
        $this->assertSame(
            2,
            substr_count($home->getContent(), 'href="'.route('dashboard').'" data-workspace-entry'),
        );
        $this->assertStringNotContainsString('data-identity-transition', $home->getContent());
    }

    public function test_dashboard_has_scoped_empty_states_and_links_only_to_available_modules(): void
    {
        $user = User::factory()->create(['name' => 'Primary Account']);
        User::factory()->create(['name' => 'Other Private Account']);

        $dashboard = $this->actingAs($user)->get('/dashboard');
        $dashboard
            ->assertOk()
            ->assertSee('Astra Command Centre')
            ->assertSee('Security overview for Primary Account')
            ->assertSee($user->created_at->format('F Y'))
            ->assertDontSee('Other Private Account')
            ->assertSee('Not assessed')
            ->assertSee('Completed URL scans')
            ->assertSee('File checks completed')
            ->assertSee('0 records')
            ->assertSee('No findings to review')
            ->assertSee('Your scan history is empty')
            ->assertSee('No check outcomes recorded')
            ->assertSee('database-health-loading')
            ->assertSee('Install App')
            ->assertSee('Connection unavailable')
            ->assertSee('aria-controls="app-sidebar"', false)
            ->assertSee('<script src="https://cdn.botpress.cloud/webchat/v5.0/inject.js"></script>', false)
            ->assertSee(route('scanner.assets.index'), false)
            ->assertSee(route('file-check.index'), false)
            ->assertSee('File Check')
            ->assertDontSee('href="/safe-navigation"', false)
            ->assertDontSee('href="/admin/users"', false);
    }

    public function test_dashboard_metrics_and_outcomes_are_scoped_and_distinguish_assessment_types_and_statuses(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $asset = $user->securityAssets()->create([
            'hostname' => 'owned.example.test',
            'authorization_attested_at' => now(),
        ]);
        $otherAsset = $otherUser->securityAssets()->create([
            'hostname' => 'private.example.test',
            'authorization_attested_at' => now(),
        ]);

        $createRun = function (User $owner, $ownedAsset, ScanType $type, ScanStatus $status) {
            return $owner->scanRuns()->create([
                'security_asset_id' => $ownedAsset->id,
                'scan_type' => $type,
                'status' => $status,
                'requested_at' => now(),
                'started_at' => $status === ScanStatus::Queued ? null : now(),
                'finished_at' => in_array($status, [ScanStatus::Completed, ScanStatus::Failed], true) ? now() : null,
            ]);
        };
        $completedUrlScan = $createRun($user, $asset, ScanType::SecurityScanner, ScanStatus::Completed);
        $failedUrlScan = $createRun($user, $asset, ScanType::SecurityScanner, ScanStatus::Failed);
        $completedWebsiteAudit = $createRun($user, $asset, ScanType::WebsiteAudit, ScanStatus::Completed);
        $createRun($user, $asset, ScanType::WebsiteAudit, ScanStatus::Queued);
        $otherUserScan = $createRun($otherUser, $otherAsset, ScanType::SecurityScanner, ScanStatus::Completed);

        $completedUrlScan->checkResults()->create([
            'check_key' => 'owned_pass',
            'outcome' => ScanCheckOutcome::Passed,
            'summary' => 'Completed check.',
        ]);
        $completedUrlScan->checkResults()->create([
            'check_key' => 'owned_finding',
            'outcome' => ScanCheckOutcome::Finding,
            'summary' => 'Observed finding.',
        ]);
        $completedWebsiteAudit->checkResults()->create([
            'check_key' => 'owned_inconclusive',
            'outcome' => ScanCheckOutcome::Inconclusive,
            'summary' => 'Incomplete check.',
        ]);
        $otherUserScan->checkResults()->create([
            'check_key' => 'other_pass',
            'outcome' => ScanCheckOutcome::Passed,
            'summary' => 'Another account check.',
        ]);
        $completedWebsiteAudit->findings()->create([
            'user_id' => $user->id,
            'rule_key' => 'owned_high_finding',
            'title' => 'Owned finding',
            'description' => 'An account-owned finding.',
            'severity' => SecurityFindingSeverity::High,
            'verification_state' => FindingVerificationState::Unverified,
            'state' => SecurityFindingState::Open,
            'evidence' => ['observed' => true],
            'detected_at' => now(),
        ]);
        $otherUserScan->findings()->create([
            'user_id' => $otherUser->id,
            'rule_key' => 'other_high_finding',
            'title' => 'Private finding',
            'description' => 'Another account finding.',
            'severity' => SecurityFindingSeverity::High,
            'verification_state' => FindingVerificationState::Unverified,
            'state' => SecurityFindingState::Open,
            'evidence' => ['observed' => true],
            'detected_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('scanner.runs.show', $completedUrlScan), false)
            ->assertSee(route('website-auditor.runs.show', $completedWebsiteAudit), false)
            ->assertDontSee('private.example.test')
            ->assertDontSee('Private finding');

        $metrics = app(DashboardService::class)->forUser($user)->metrics;
        $this->assertSame(2, $metrics->completedScans);
        $this->assertSame(1, $metrics->activeAssessments);
        $this->assertSame(1, $metrics->failedAssessments);
        $this->assertSame(2, $metrics->urlScans);
        $this->assertSame(1, $metrics->completedUrlScans);
        $this->assertSame(1, $metrics->failedUrlScans);
        $this->assertSame(2, $metrics->websiteAudits);
        $this->assertSame(1, $metrics->completedWebsiteAudits);
        $this->assertSame(1, $metrics->openFindings);
        $this->assertSame(1, $metrics->openFindingsBySeverity['high']);
        $this->assertSame(1, $metrics->checkOutcomes['passed']);
        $this->assertSame(1, $metrics->checkOutcomes['finding']);
        $this->assertSame(1, $metrics->checkOutcomes['inconclusive']);
    }
}
