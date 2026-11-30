<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AI\AgentChatProvider;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardService $dashboardService,
        AgentChatProvider $agentChatProvider,
    ): View {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return view('dashboard', [
            'dashboard' => $dashboardService->forUser($user),
            'aiIntegrationConfigured' => $agentChatProvider->isConfigured(),
            'aiModel' => $user->aiModel(),
            'aiModels' => (array) config('ai.openrouter.models', []),
            'user' => $user,
        ]);
    }
}
