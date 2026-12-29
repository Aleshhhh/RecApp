<?php

declare(strict_types=1);

use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Material;
use App\Models\StudyPlan;
use App\Models\Thread;
use App\Models\User;
use App\Support\Tutorial;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('every section has the video that explains it', function (): void {
    $this->seed([SystemParameterSeeder::class, BadgeSeeder::class]);

    foreach (['home', 'identity.login', 'identity.register', 'identity.reset-password'] as $page) {
        $this->get(route($page))->assertOk()->assertSee('/videos/access.mp4?v=', false)->assertSee('/videos/showcase.mp4?v=', false);
    }

    $student = User::factory()->create();
    $course = Course::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
    $of = ['course_id' => $course->id, 'author_id' => $student->id];

    foreach ([
        'dashboard' => [route('dashboard')],
        'subjects' => [route('materials.subjects')],
        'subject' => [route('materials.subject', $course)],
        'plans' => [route('study-plans.index'), route('study-plans.reviews.index', StudyPlan::factory()->create($of))],
        'plan-editor' => [route('study-plans.create')],
        'plan-player' => [route('study-plans.show', StudyPlan::factory()->create($of))],
        'materials' => [route('materials.index'), route('materials.reviews.index', Material::factory()->create($of))],
        'community' => [route('community.index'), route('community.create'), route('community.show', Thread::factory()->create($of))],
        'leaderboard' => [route('gamification.leaderboard')],
        'badges' => [route('gamification.badges')],
        'profile' => [route('identity.profile')],
        'settings' => [route('identity.settings')],
    ] as $video => $pages) {
        foreach ($pages as $page) {
            $this->actingAs($student)->get($page)->assertOk()->assertSee("/videos/{$video}.mp4?v=", false);
        }
    }

    $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'))->assertOk()->assertSee('/videos/admin.mp4?v=', false);
});

test('every video comes with its cover, captions, chapters and text', function (): void {
    expect(Tutorial::all())->toHaveCount(15);

    foreach (Tutorial::all() as $key => $tutorial) {
        foreach (['.mp4', '.webp', '-small.webp'] as $ending) {
            expect(public_path("videos/{$key}{$ending}"))->toBeFile();
        }

        $starts = array_column($tutorial['chapters'], 'at');
        $inOrder = $starts;
        sort($inOrder);
        expect($starts[0])->toEqual(0)
            ->and($starts)->toBe($inOrder)
            ->and(end($starts))->toBeLessThan($tutorial['seconds']);

        $captions = (string) file_get_contents(public_path("videos/{$key}.vtt"));
        expect($captions)->toStartWith("WEBVTT\n\n");

        $end = 0.0;
        $titles = [];
        foreach (array_slice(explode("\n\n", trim($captions)), 1) as $cue) {
            expect(preg_match('/^00:(\d\d):(\d\d\.\d{3}) --> 00:(\d\d):(\d\d\.\d{3})\n(.{1,80})$/u', $cue, $part))->toBe(1, $cue);
            $start = $part[1] * 60 + $part[2];
            expect($start)->toBeGreaterThanOrEqual($end);
            $end = $part[3] * 60 + $part[4];
            expect($end)->toBeGreaterThan($start)->toBeLessThanOrEqual($tutorial['seconds'] + 1);

            $chapter = count(array_filter($starts, static fn (float|int $at): bool => $at <= $start)) - 1;
            $titles[$chapter] ??= $part[5];
        }

        // The page writes the text of a chapter without its first caption, which is the title.
        expect($titles)->toBe([$tutorial['title'], ...array_slice(array_column($tutorial['chapters'], 'title'), 1)]);
    }
});
