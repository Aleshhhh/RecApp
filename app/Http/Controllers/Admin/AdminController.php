<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Contracts\SystemParameterContract;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ArchiveCourseRequest;
use App\Http\Requests\Admin\IndexAdminLogsRequest;
use App\Http\Requests\Admin\RestoreCourseRequest;
use App\Http\Requests\Admin\UpdateSystemParameterRequest;
use App\Models\Course;
use App\Models\SystemParameter;
use App\Services\Admin\AdminDashboardService;
use App\Services\Admin\CourseArchiveService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AdminController extends Controller
{
    public function __construct(
        private readonly AdminDashboardService $dashboardService,
        private readonly SystemParameterContract $parameters,
        private readonly CourseArchiveService $courseArchiveService,
    ) {}

    public function index(IndexAdminLogsRequest $request): View
    {
        $rawEventType = $request->validated('event_type');
        $rawLevel = $request->validated('level');
        $rawSearch = $request->validated('q');

        $eventType = is_string($rawEventType) ? $rawEventType : null;
        $level = is_string($rawLevel) ? $rawLevel : null;
        $search = is_string($rawSearch) ? $rawSearch : null;
        $rawCourseSearch = $request->validated('course_q');
        $courseSearch = is_string($rawCourseSearch) ? $rawCourseSearch : null;

        return view('admin.index', [
            'stats' => $this->dashboardService->stats(),
            'parameters' => $this->dashboardService->parameters(),
            'courses' => $this->dashboardService->courses($courseSearch),
            'courseSearch' => $courseSearch ?? '',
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

    public function archiveCourse(ArchiveCourseRequest $request, Course $course): RedirectResponse|JsonResponse
    {
        $admin = $this->authenticatedUser($request);
        $rawReason = $request->validated('reason');
        $reason = is_string($rawReason) ? $rawReason : null;

        $archive = $this->courseArchiveService->archive($admin, $course, $reason);

        if ($request->expectsJson()) {
            return response()->json([
                'course_id' => $course->id,
                'archived' => true,
                'archived_at' => $archive->archived_at->toIso8601String(),
                'reason' => $archive->reason,
            ], 201);
        }

        return redirect($this->courseListUrl($request))
            ->with('success', sprintf('Insegnamento "%s" archiviato in sola lettura storica.', $course->name));
    }

    public function restoreCourse(RestoreCourseRequest $request, Course $course): RedirectResponse|JsonResponse
    {
        $admin = $this->authenticatedUser($request);

        $this->courseArchiveService->restore($admin, $course);

        if ($request->expectsJson()) {
            return response()->json([
                'course_id' => $course->id,
                'archived' => false,
            ]);
        }

        return redirect($this->courseListUrl($request))
            ->with('success', sprintf('Insegnamento "%s" ripristinato e nuovamente attivo.', $course->name));
    }

    /** Same page and search of the course list the admin acted from. */
    private function courseListUrl(Request $request): string
    {
        return route('admin.dashboard', $request->only(['course_q', 'courses_page'])).'#insegnamenti';
    }
}
