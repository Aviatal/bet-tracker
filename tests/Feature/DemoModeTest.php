<?php

use App\Models\Slip;
use App\Models\User;
use App\Repositories\StatsRepository;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

function enableDemo(): User
{
    config(['demo.enabled' => true]);
    test()->seed(DemoSeeder::class);

    return User::query()->where('email', config('demo.email'))->firstOrFail();
}

test('demo login is unavailable outside demo mode', function () {
    $this->post(route('demoLogin'))->assertNotFound();
    $this->assertGuest();
});

test('visitor can log in to the demo with one click', function () {
    $user = enableDemo();

    $this->post(route('demoLogin'))->assertRedirect(route('dashboard', absolute: false));
    $this->assertAuthenticatedAs($user);
    $this->get(route('dashboard'))->assertOk()->assertSee('Wersja demo');
});

test('demo data gives the dashboard something to show', function () {
    enableDemo();

    expect(Slip::query()->count())->toBe(60)
        ->and(Slip::query()->where('status', 'pending')->count())->toBe(5);

    $stats = app(StatsRepository::class)->all();

    expect((float) $stats['profit'])->toBeGreaterThan(0)
        ->and((float) $stats['total_profit'])->toBeGreaterThan(0);
});

test('shared demo account cannot be changed', function () {
    $user = enableDemo();
    $this->actingAs($user);

    $this->patch(route('profile.update'), ['name' => 'X', 'email' => 'x@example.com'])->assertForbidden();
    $this->put(route('user-password.update'))->assertForbidden();
    $this->delete(route('profile.destroy'))->assertForbidden();
    $this->post(route('two-factor.enable'))->assertForbidden();

    expect($user->fresh()->email)->toBe(config('demo.email'));
});

test('demo sends no mail and calls no external api', function () {
    Mail::fake();
    Http::fake();
    $this->actingAs(enableDemo());

    $data = $this->post(route('analyzeBetScreenshot'), [
        'screenshot' => UploadedFile::fake()->image('slip.png'),
    ])->assertOk()->json();

    $events = array_map(fn (array $bet) => $bet + ['event_date' => now()->toDateTimeString(), 'is_live' => false], $data['bets']);

    $this->post(route('storeSlip'), ['events' => $events, 'odds' => $data['odds'], 'stake' => $data['stake']])
        ->assertRedirect(route('dashboard'));

    expect(Slip::query()->count())->toBe(61);
    Mail::assertNothingSent();
    Http::assertNothingSent();
});

test('demo reset refuses to touch a database that may be real', function () {
    $this->artisan('demo:reset')->assertFailed();

    config(['demo.enabled' => true]);
    $user = User::factory()->create();

    $this->artisan('demo:reset')->assertFailed();
    expect($user->fresh())->not->toBeNull();
});
