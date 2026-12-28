<?php

declare(strict_types=1);

use App\Enums\GamificationEventType;
use App\Models\Badge;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\User;
use App\Models\UserBadge;
use App\Models\UserEventCounter;
use App\Services\Gamification\LeaderboardService;
use Database\Seeders\BadgeSeeder;
use Database\Seeders\DailyMissionTemplateSeeder;
use Database\Seeders\SystemParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();
    $this->seed(SystemParameterSeeder::class);
    $this->seed(BadgeSeeder::class);
});

test('every badge of the catalogue has its 3D drawing and its photographs', function (): void {
    $drawings = (string) file_get_contents(resource_path('js/badges/pins.js'));
    $slugs = Badge::query()->pluck('slug');

    expect($slugs)->toHaveCount(13);

    foreach ($slugs as $slug) {
        expect($drawings)->toMatch("/^ {4}'?{$slug}'?: /m");

        foreach (['', '-small', '-raw'] as $variant) {
            expect(public_path("images/badges/{$slug}{$variant}.webp"))->toBeFile();
        }
    }
});

test('the board links each badge to its 3D model and leaves the ones to win unpainted', function (): void {
    $student = User::factory()->create();
    $won = Badge::query()->where('slug', 'tutor')->firstOrFail();
    UserBadge::factory()->create(['user_id' => $student->id, 'badge_id' => $won->id, 'notified_at' => now()]);
    Badge::factory()->create(['slug' => 'senza-disegno', 'name' => 'Senza disegno']);

    $this->actingAs($student)->get(route('gamification.badges'))->assertOk()
        ->assertSee('href="#tutor"', false)
        ->assertSee('images/badges/tutor.webp', false)
        ->assertDontSee('images/badges/tutor-raw.webp', false)
        ->assertSee('images/badges/archivista-raw.webp', false)
        // Nobody has drawn this one yet: its icon stands in for the photograph.
        ->assertSee('Senza disegno')
        ->assertDontSee('images/badges/senza-disegno', false)
        ->assertDontSee('href="#senza-disegno"', false);

    $this->actingAs($student)->get(route('identity.profile'))->assertOk()
        ->assertSee('href="'.route('gamification.badges').'#tutor"', false);
});

test('the medals carry the name of who won them, or how much is missing', function (): void {
    $student = User::factory()->create(['name' => 'Giulia D\'Amico']);
    UserBadge::factory()->create([
        'user_id' => $student->id,
        'badge_id' => Badge::query()->where('slug', 'tutor')->value('id'),
        'awarded_at' => '2026-12-27 23:30:00',
        'notified_at' => now(),
    ]);
    $medals = static function (string $html): array {
        preg_match_all('/data-pin="([^"]+)"/', $html, $found);

        return array_column(array_map(static fn (string $data): array => json_decode(html_entity_decode($data, ENT_QUOTES), true, flags: JSON_THROW_ON_ERROR), $found[1]), null, 'slug');
    };

    $board = $medals((string) $this->actingAs($student)->get(route('gamification.badges'))->assertOk()->getContent());

    expect($board)->toHaveCount(13)
        ->and($board['tutor'])->toBe(['slug' => 'tutor', 'raw' => false, 'spins' => 1, 'engraving' => ['Tutor', 'Giulia D\'Amico', '27/12/2026']])
        ->and($board['archivista'])->toBe(['slug' => 'archivista', 'raw' => true, 'spins' => 0, 'engraving' => ['Archivista', 'Da sbloccare', '0 di 10']])
        ->and($medals((string) $this->get(route('home'))->assertOk()->getContent()))->toHaveCount(5);
});

test('a badge just won is announced with its picture on the next page', function (): void {
    $student = User::factory()->create(['last_login_date' => now('Europe/Rome')->toDateString()]);
    $course = Course::factory()->create();
    CourseEnrollment::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

    $this->actingAs($student)->followingRedirects()->post(route('community.store'), [
        'course_id' => $course->id,
        'title' => 'Come si calcola il rango?',
        'body' => 'Non capisco come si riduce la matrice.',
    ])->assertOk()
        ->assertSee('Nuovo badge sbloccato!')
        ->assertSee('Curioso (+10 pt)')
        ->assertSee('images/badges/curioso.webp', false)
        ->assertSee('href="'.route('gamification.badges').'#curioso"', false);
});

test('the dashboard points to the badge that is closest to being won', function (): void {
    $this->seed(DailyMissionTemplateSeeder::class);
    $student = User::factory()->create();
    UserEventCounter::factory()->create(['user_id' => $student->id, 'event_type' => GamificationEventType::ReplyPublished, 'count' => 4]);

    $this->actingAs($student)->get(route('dashboard'))->assertOk()
        ->assertSee('Prossimo badge: Collaboratore')
        ->assertSee('4 di 5')
        ->assertSee('href="'.route('gamification.badges').'#collaboratore"', false);
});

test('the leaderboard shows the hardest badges first', function (): void {
    $student = User::factory()->create(['total_points' => 500]);
    foreach (['primo-passo', 'tutor', 'costanza-100'] as $slug) {
        UserBadge::factory()->create(['user_id' => $student->id, 'badge_id' => Badge::query()->where('slug', $slug)->value('id')]);
    }

    expect(array_column(app(LeaderboardService::class)->generalLeaderboard()[0]['badges'], 'slug'))
        ->toBe(['costanza-100', 'tutor', 'primo-passo']);
});
