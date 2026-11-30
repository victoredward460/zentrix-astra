@extends('layouts.app')

@section('title', 'Astra Command Centre')

@section('workspace')
    <div class="workspace-content dashboard-content">
        <header class="workspace-heading dashboard-heading">
            <div>
                <p class="eyebrow">WORKSPACE <span aria-hidden="true">/</span> ASTRA COMMAND CENTRE</p>
                <h1>Astra Command Centre</h1>
                <p class="workspace-intro">Security overview for {{ $user->name }}, using saved records available to your account.</p>
            </div>
            <div class="workspace-actions">
                <a class="button button-outline button-small" href="{{ route('profile.edit') }}">Account profile</a>
                @if ($platformFeatures['scanner']['enabled'] || $user->isAdministrator())
                    <a class="button button-primary button-small" href="{{ route('scanner.assets.index') }}">
                        Open scanner
                        <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" /></svg>
                    </a>
                @endif
            </div>
        </header>

        <x-panel class="readiness-panel dashboard-system-panel">
            <div class="readiness-copy">
                <span class="readiness-symbol" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M4 5h16v14H4z" /><path d="M8 9h8M8 13h5" /></svg>
                </span>
                <div>
                    <h2>Database connectivity</h2>
                    <p>Platform readiness only; this does not represent a security assessment.</p>
                </div>
            </div>
            <div class="readiness-result">
                <x-loading-state id="database-health-loading" label="Checking connection" />
                <span class="health-result" id="database-health-ready" hidden>
                    <span class="health-dot"></span>
                    <span>Connected</span>
                </span>
                <x-error-state
                    id="database-health-failed"
                    title="Connection unavailable"
                    description="The platform could not confirm database readiness."
                    hidden
                />
                <span class="sr-only" id="database-health-announcement" aria-live="polite"></span>
            </div>
        </x-panel>

        <x-panel class="dashboard-posture-panel">
            <div class="dashboard-posture-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M12 3 20 6v6c0 4.2-3.2 7.3-8 9-4.8-1.7-8-4.8-8-9V6l8-3Z" /><path d="M12 8v4m0 3h.01" /></svg>
            </div>
            <div class="dashboard-posture-copy">
                <p class="eyebrow">SECURITY STATUS</p>
                @if (($dashboard->metrics?->completedScans ?? 0) > 0)
                    <h2>Assessment records available</h2>
                    <p>Completed assessment records are available below. They are limited observations, not a complete security rating or assurance that the systems are secure.</p>
                @elseif (($dashboard->metrics?->activeAssessments ?? 0) > 0)
                    <h2>Assessment in progress</h2>
                    <p>There are no completed assessments yet. Refresh the relevant report for updates; no clean result is implied.</p>
                @elseif (($dashboard->metrics?->failedAssessments ?? 0) > 0)
                    <h2>No completed assessment data</h2>
                    <p>Some assessments failed before completion. Review their reports; failures are not counted as successful assessments.</p>
                @else
                    <h2>No assessment data yet</h2>
                    <p>No security posture or score is reported because no assessments have produced records for this account. This is not a clean bill of health.</p>
                @endif
            </div>
            <x-status-badge tone="muted">
                @if (($dashboard->metrics?->completedScans ?? 0) > 0)
                    Recorded data
                @elseif (($dashboard->metrics?->activeAssessments ?? 0) > 0)
                    In progress
                @else
                    Not assessed
                @endif
            </x-status-badge>
        </x-panel>

        <section class="dashboard-section" aria-labelledby="activity-summary-heading">
            <div class="dashboard-section-heading">
                <div>
                    <p class="eyebrow">ACTIVITY</p>
                    <h2 id="activity-summary-heading">Assessment summary</h2>
                </div>
                @if ($dashboard->metrics === null)
                    <x-status-badge tone="muted">No assessment records</x-status-badge>
                @endif
            </div>
            <div class="dashboard-metrics-grid">
                @php
                    $summaryMetrics = [
                        [
                            'label' => 'Completed URL scans',
                            'value' => $dashboard->metrics?->completedUrlScans,
                            'note' => number_format($dashboard->metrics?->urlScans ?? 0).' total · '.number_format($dashboard->metrics?->failedUrlScans ?? 0).' failed',
                        ],
                        [
                            'label' => 'Completed website audits',
                            'value' => $dashboard->metrics?->completedWebsiteAudits,
                            'note' => number_format($dashboard->metrics?->websiteAudits ?? 0).' total · '.number_format($dashboard->metrics?->failedWebsiteAudits ?? 0).' failed',
                        ],
                        [
                            'label' => 'File checks completed',
                            'value' => $dashboard->metrics?->completedFileChecks,
                            'note' => number_format($dashboard->metrics?->fileChecks ?? 0).' records · '.number_format($dashboard->metrics?->failedFileChecks ?? 0).' failed',
                        ],
                        ['label' => 'Active assessments', 'value' => $dashboard->metrics?->activeAssessments, 'note' => 'Queued or running'],
                        ['label' => 'Failed assessments', 'value' => $dashboard->metrics?->failedAssessments, 'note' => 'Not counted as completed'],
                        ['label' => 'Open findings', 'value' => $dashboard->metrics?->openFindings, 'note' => 'Recorded evidence to review'],
                    ];
                @endphp
                @foreach ($summaryMetrics as $metric)
                    <x-panel class="dashboard-metric-card">
                        <span class="dashboard-metric-label">{{ $metric['label'] }}</span>
                        <strong class="dashboard-metric-value">
                            {{ $metric['value'] === null ? '—' : number_format($metric['value']) }}
                        </strong>
                        <span class="dashboard-metric-note">
                            {{ $metric['value'] === null ? 'Not available yet' : $metric['note'] }}
                        </span>
                    </x-panel>
                @endforeach
            </div>
        </section>

        <div class="dashboard-panels-grid">
            <x-panel class="dashboard-data-panel" aria-labelledby="findings-heading">
                <div class="dashboard-panel-heading">
                    <div>
                        <p class="eyebrow">REVIEW</p>
                        <h2 id="findings-heading">Recent security findings</h2>
                    </div>
                    <x-status-badge tone="muted">
                        {{ $dashboard->metrics === null && $dashboard->recentFindings->isEmpty() ? 'Unavailable' : $dashboard->recentFindings->count().' records' }}
                    </x-status-badge>
                </div>
                <div class="dashboard-severity-summary" aria-label="Open findings by severity">
                    @foreach (['high' => 'High', 'medium' => 'Medium', 'low' => 'Low', 'informational' => 'Informational'] as $severity => $label)
                        <span><strong>{{ $label }}</strong>{{ number_format($dashboard->metrics?->openFindingsBySeverity[$severity] ?? 0) }}</span>
                    @endforeach
                </div>
                @if ($dashboard->recentFindings->isEmpty())
                    <x-empty-state
                        title="No findings to review"
                        description="Findings will appear here only after an authorized assessment records evidence. No findings have been recorded for your account."
                    />
                @else
                    <div class="dashboard-record-list">
                        @foreach ($dashboard->recentFindings as $finding)
                            <article class="dashboard-finding-row">
                                <div>
                                    <h3>{{ $finding->title }}</h3>
                                    <p>{{ $finding->verificationState }} · {{ $finding->recordedAt->format('M j, Y H:i') }}</p>
                                </div>
                                <x-status-badge tone="muted">{{ $finding->severity }}</x-status-badge>
                            </article>
                        @endforeach
                    </div>
                @endif
            </x-panel>

            <x-panel class="dashboard-data-panel dashboard-trend-panel" aria-labelledby="trend-heading">
                <div class="dashboard-panel-heading">
                    <div>
                        <p class="eyebrow">SAVED CHECK RESULTS</p>
                        <h2 id="trend-heading">Assessment outcomes</h2>
                    </div>
                    <x-status-badge tone="muted">
                        {{ array_sum($dashboard->metrics?->checkOutcomes ?? []) }} checks
                    </x-status-badge>
                </div>
                @if (array_sum($dashboard->metrics?->checkOutcomes ?? []) === 0)
                    <x-empty-state
                        title="No check outcomes recorded"
                        description="Outcome summaries appear here only for checks saved by your account's assessments."
                    />
                @else
                    <dl class="dashboard-outcome-grid">
                        @foreach (['passed' => 'Passed', 'finding' => 'Findings', 'inconclusive' => 'Inconclusive', 'blocked' => 'Blocked', 'error' => 'Errors'] as $outcome => $label)
                            <div class="dashboard-outcome-card">
                                <dt>{{ $label }}</dt>
                                <dd>{{ number_format($dashboard->metrics->checkOutcomes[$outcome] ?? 0) }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </x-panel>
        </div>

        <div class="dashboard-panels-grid dashboard-history-grid">
            <x-panel class="dashboard-data-panel" aria-labelledby="scan-history-heading">
                <div class="dashboard-panel-heading">
                    <div>
                        <p class="eyebrow">HISTORY</p>
                        <h2 id="scan-history-heading">Latest scan results</h2>
                    </div>
                    <x-status-badge tone="muted">
                        {{ $dashboard->metrics === null && $dashboard->scanHistory->isEmpty() ? 'Unavailable' : $dashboard->scanHistory->count().' records' }}
                    </x-status-badge>
                </div>
                @if ($dashboard->scanHistory->isEmpty())
                    <x-empty-state
                        title="Your scan history is empty"
                        description="No scans have been recorded for your account. Register and verify a hostname you are authorized to assess in the scanner."
                    />
                @else
                    <div class="dashboard-table-scroll">
                        <table class="dashboard-table">
                            <caption class="sr-only">Recent account-owned security scans</caption>
                            <thead>
                                <tr><th scope="col">Module / target</th><th scope="col">Status</th><th scope="col">Started</th><th scope="col">Findings</th></tr>
                            </thead>
                            <tbody>
                                @foreach ($dashboard->scanHistory as $scan)
                                    <tr>
                                        <td>
                                            <a class="dashboard-scan-link" href="{{ $scan->reportUrl }}">{{ $scan->module }}</a>
                                            <span>{{ $scan->target }}</span>
                                        </td>
                                        <td>{{ $scan->status }}</td>
                                        <td><time datetime="{{ $scan->startedAt->toIso8601String() }}">{{ $scan->startedAt->format('M j, Y H:i') }}</time></td>
                                        <td>{{ number_format($scan->findingCount) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>

            <x-panel class="dashboard-data-panel" aria-labelledby="timeline-heading">
                <div class="dashboard-panel-heading">
                    <div>
                        <p class="eyebrow">TIMELINE</p>
                        <h2 id="timeline-heading">Recent activity</h2>
                    </div>
                </div>
                @if ($dashboard->activityTimeline->isEmpty())
                    <x-empty-state
                        title="No security activity recorded"
                        description="Security events will be listed here when supported modules write real activity records."
                    />
                @else
                    <ol class="dashboard-timeline">
                        @foreach ($dashboard->activityTimeline as $activity)
                            <li>
                                <span class="dashboard-timeline-marker" aria-hidden="true"></span>
                                <div>
                                    <h3>{{ $activity->title }}</h3>
                                    <p>{{ $activity->description }}</p>
                                    <time datetime="{{ $activity->occurredAt->toIso8601String() }}">{{ $activity->occurredAt->format('M j, Y H:i') }}</time>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </x-panel>
        </div>

        <section class="dashboard-section" id="module-availability" aria-labelledby="quick-access-heading">
            <div class="dashboard-section-heading">
                <div>
                    <p class="eyebrow">QUICK ACCESS</p>
                    <h2 id="quick-access-heading">Available workspace links</h2>
                </div>
                <a class="text-link" href="{{ route('home') }}#modules">
                    View module roadmap
                    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M4 10h11m-4-4 4 4-4 4" /></svg>
                </a>
            </div>
            <div class="dashboard-quick-grid">
                @if ($platformFeatures['scanner']['enabled'] || $user->isAdministrator())
                    <a class="dashboard-quick-card" href="{{ route('scanner.assets.index') }}">
                        <span class="dashboard-quick-mark" aria-hidden="true">01</span>
                        <span><strong>Security scanner</strong><small>Verify an authorized hostname</small></span>
                        <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                    </a>
                @endif
                @if ($platformFeatures['website-auditor']['enabled'] || $user->isAdministrator())
                    <a class="dashboard-quick-card" href="{{ route('website-auditor.index') }}">
                        <span class="dashboard-quick-mark" aria-hidden="true">02</span>
                        <span><strong>Website auditor</strong><small>Review a verified website</small></span>
                        <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                    </a>
                @endif
                @if ($platformFeatures['file-check']['enabled'] || $user->isAdministrator())
                    <a class="dashboard-quick-card" href="{{ route('file-check.index') }}">
                        <span class="dashboard-quick-mark" aria-hidden="true">03</span>
                        <span><strong>File Check</strong><small>Record private file metadata</small></span>
                        <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                    </a>
                @endif
                <a class="dashboard-quick-card" href="{{ route('profile.edit') }}">
                    <span class="dashboard-quick-mark" aria-hidden="true">04</span>
                    <span><strong>Account profile</strong><small>Manage your account details</small></span>
                    <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                </a>
                @if ($platformFeatures['academy']['enabled'] || $user->isAdministrator())
                    <a class="dashboard-quick-card" href="{{ route('academy.index') }}">
                        <span class="dashboard-quick-mark" aria-hidden="true">05</span>
                        <span><strong>Cybersecurity Academy</strong><small>Learn and track your progress</small></span>
                        <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                    </a>
                @endif
                @if ($platformFeatures['ai-agent']['enabled'] || $user->isAdministrator())
                    <a class="dashboard-quick-card" href="{{ route('agent.index') }}">
                        <span class="dashboard-quick-mark" aria-hidden="true">06</span>
                        <span>
                            <strong>AI Agent</strong>
                            <small>
                                {{ $aiIntegrationConfigured ? 'Configuration present · not live-tested' : 'OpenRouter setup required' }}
                                · {{ $aiModels[$aiModel] ?? $aiModel }}
                            </small>
                        </span>
                        <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                    </a>
                @endif
                <a class="dashboard-quick-card" href="{{ route('home') }}#modules">
                    <span class="dashboard-quick-mark" aria-hidden="true">07</span>
                    <span><strong>Module roadmap</strong><small>Review planned capabilities</small></span>
                    <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                </a>
                @if ($user->isAdministrator())
                    <a class="dashboard-quick-card" href="{{ route('safe-navigation.index') }}">
                        <span class="dashboard-quick-mark" aria-hidden="true">09</span>
                        <span><strong>Safe Navigation</strong><small>Administrator URL reputation workspace</small></span>
                        <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                    </a>
                    <a class="dashboard-quick-card" href="{{ route('admin.users.index') }}">
                        <span class="dashboard-quick-mark" aria-hidden="true">08</span>
                        <span><strong>User management</strong><small>Administrator access</small></span>
                        <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                    </a>
                    <a class="dashboard-quick-card" href="{{ route('admin.dashboard') }}">
                        <span class="dashboard-quick-mark" aria-hidden="true">10</span>
                        <span><strong>Platform administration</strong><small>Operational dashboard and activity</small></span>
                        <span class="dashboard-quick-arrow" aria-hidden="true">→</span>
                    </a>
                @endif
            </div>
            @if ($dashboard->accountCreatedAt)
                <p class="dashboard-account-note">Workspace member since {{ $dashboard->accountCreatedAt->format('F Y') }}.</p>
            @endif
        </section>
    </div>
@endsection
