<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Contracts\SystemParameterContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSystemParameterRequest;
use App\Models\SystemParameter;
use App\Models\User;
use App\Services\Admin\AdminDashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

final class AdminController extends Controller
{
    public function __construct(
        private readonly AdminDashboardService $dashboardService,
        private readonly SystemParameterContract $parameters,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', SystemParameter::class);

        $eventType = is_string($request->query('event_type')) ? $request->query('event_type') : null;
        $level = is_string($request->query('level')) ? $request->query('level') : null;
        $search = is_string($request->query('q')) ? $request->query('q') : null;

        return view('admin.index', [
            'stats' => $this->dashboardService->stats(),
            'parameters' => $this->dashboardService->parameters(),
            'eventLogs' => $this->dashboardService->eventLogs($eventType, $level, $search),
            'accessLogs' => $this->dashboardService->recentAccessLogs(),
            'eventTypes' => $this->dashboardService->distinctEventTypes(),
            'filters' => [
                'event_type' => $eventType ?? '',
                'level' => $level ?? '',
                'q' => $search ?? '',
            ],
        ]);
    }

    public function updateParameter(UpdateSystemParameterRequest $request, SystemParameter $parameter): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();

        $typedValue = $request->typedValue($parameter);

        $this->parameters->set($parameter->key, $typedValue, $admin->id);

        return redirect()
            ->route('admin.dashboard')
            ->with('success', sprintf('Parametro "%s" aggiornato con successo e cache invalidata.', $parameter->key));
    }
}
