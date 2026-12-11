@props(['workspaceEntryOnLoad' => false])

<div class="site-entry-overlay page-intro" data-site-entry
    @if ($workspaceEntryOnLoad) data-workspace-entry-on-load @endif
    hidden aria-hidden="true">
    <div class="entry-frame">
        <div class="entry-topline">
            <span>ASTRA / ENTRY GATE</span>
            <span>APPLICATION INITIALIZATION</span>
        </div>
        <div class="entry-center">
            <span class="entry-kicker">DEFENSIVE SECURITY WORKSPACE</span>
            <span class="entry-mark">
                <span class="entry-mark-ring"></span>
                <img src="{{ asset('brand/zentrix-astra-mark.svg') }}" alt="">
            </span>
            <h1>ZENTRIX <span>ASTRA</span></h1>
            <p class="entry-description">Preparing your destination</p>
            <div class="entry-progress" aria-hidden="true"><span></span></div>
            <div class="entry-steps" aria-hidden="true">
                <span>INITIALIZING INTERFACE</span>
                <span>PREPARING WORKSPACE</span>
                <span>DESTINATION READY</span>
            </div>
            <div class="entry-workspace-sequence" data-workspace-entry-sequence aria-hidden="true" role="status" aria-live="polite">
                <span class="entry-workspace-activation">SYSTEM ACTIVATION</span>
                <div class="entry-verification">
                    <span class="entry-verification-mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24"><path d="m5 12.5 4.2 4.2L19 7" /></svg>
                    </span>
                    <span class="entry-verification-copy">
                        <strong class="entry-identity">IDENTITY VERIFIED</strong>
                        <strong class="entry-access">ACCESS GRANTED</strong>
                    </span>
                </div>
                <div class="entry-session-status">
                    <span class="entry-session-establishing">ESTABLISHING SECURE SESSION...</span>
                    <strong class="entry-session-entering">ENTERING ZENTRIX ASTRA</strong>
                </div>
            </div>
        </div>
        <div class="entry-bottomline">
            <span><i></i> PRESENTATION SEQUENCE</span>
            <span>USER INTERFACE / 01</span>
        </div>
        <span class="entry-scanline" aria-hidden="true"></span>
    </div>
</div>
