<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\DemoCatalogService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PrototypeController extends Controller
{
    public function __construct(
        private readonly DemoCatalogService $catalog,
    ) {}

    public function login(): View
    {
        return view('identity.login', [
            'demoEmail' => $this->catalog->defaultDemoEmail(),
            'demoPassword' => DemoCatalogService::DEMO_PASSWORD,
        ]);
    }

    public function register(): View
    {
        return view('identity.register', [
            'universities' => $this->catalog->universities(),
            'degrees' => $this->catalog->degrees(),
        ]);
    }

    public function resetPassword(): View
    {
        return view('identity.reset-password');
    }

    public function profile(): View
    {
        return view('identity.profile');
    }

    public function settings(): View
    {
        return view('identity.settings');
    }

    public function dashboard(): View
    {
        return view('study-plans.dashboard', [
            'subjects' => $this->catalog->subjects(),
        ]);
    }

    public function subjects(): View
    {
        return view('materials.subjects', [
            'subjects' => $this->catalog->subjects(),
        ]);
    }

    public function subject(string $id, ?string $tab = null): View
    {
        $subject = $this->catalog->subjectById($id);
        $activeTab = $tab ?? '';
        $validTabs = array_column($this->catalog->subjectTabs(), 'key');

        if ($subject === null || ! in_array($activeTab, $validTabs, true)) {
            return view('errors.404');
        }

        return view('materials.subject', [
            'subject' => $subject,
            'activeTab' => $activeTab,
            'subjectTabs' => $this->catalog->subjectTabs(),
            'subjects' => $this->catalog->subjects(),
        ]);
    }

    public function materials(): View
    {
        return view('materials.index', [
            'subjects' => $this->catalog->subjects(),
        ]);
    }

    public function planCreate(): View
    {
        return view('study-plans.editor', [
            'subjects' => $this->catalog->subjects(),
        ]);
    }

    public function planShow(string $id): View
    {
        return view('study-plans.player', [
            'planId' => $id,
        ]);
    }

    public function threadCreate(): View
    {
        return view('community.create', [
            'subjects' => $this->catalog->subjects(),
        ]);
    }

    public function threadShow(string $id): View
    {
        return view('community.show', [
            'threadId' => $id,
        ]);
    }

    public function leaderboard(): View
    {
        return view('gamification.leaderboard', [
            'subjects' => $this->catalog->subjects(),
        ]);
    }

    public function notFound(): Response
    {
        return response()->view('errors.404', [], 404);
    }

    public function handleDemoPost(Request $request): RedirectResponse
    {
        return back()->with('success', 'Richiesta demo ricevuta e verificata (CSRF + Honeypot).');
    }
}
