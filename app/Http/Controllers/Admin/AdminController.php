<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Contracts\SystemParameterContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexAdminLogsRequest;
use App\Http\Requests\Admin\UpdateSystemParameterRequest;
use App\Models\SystemParameter;
use App\Services\Admin\AdminDashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class AdminController extends Controller
{
    public function __construct(
        private readonly AdminDashboardService $dashboardService,
        private readonly SystemParameterContract $parameters,
    ) {}

    public function index(IndexAdminLogsRequest $request): View
    {
        $rawEventType = $request->validated('event_type');
        $rawLevel = $request->validated('level');
        $rawSearch = $request->validated('q');

        $eventType = is_string($rawEventType) ? $rawEventType : null;
        $level = is_string($rawLevel) ? $rawLevel : null;
        $search = is_string($rawSearch) ? $rawSearch : null;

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
        $admin = $this->authenticatedUser($request);

        $typedValue = $request->typedValue($parameter);

        $this->parameters->set($parameter->key, $typedValue, $admin->id);

        return redirect()
            ->route('admin.dashboard')
            ->with('success', sprintf('Parametro "%s" aggiornato con successo e cache invalidata.', $parameter->key));
    }
}
