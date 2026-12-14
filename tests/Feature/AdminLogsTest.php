<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->originalStorage = storage_path();
    $this->logStorage = sys_get_temp_dir().'/northline-test-logs-'.Str::random(12);
    File::ensureDirectoryExists($this->logStorage.'/logs');
    app()->useStoragePath($this->logStorage);
});

afterEach(function () {
    app()->useStoragePath($this->originalStorage);
    File::deleteDirectory($this->logStorage);
});

test('an administrator can see Laravel daily logs and filter by date and level', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    config(['logging.channels.daily.path' => storage_path('logs/laravel.log')]);
    Log::channel('daily')->info('Application ready');
    Log::channel('daily')->error('Checkout error <script>example</script> Bearer PRIVATEKEY', ['password' => 'private-password']);
    File::put(storage_path('logs/laravel-2024-06-01.log'), "[2024-06-01 09:00:00] local.WARNING: Historical warning\n");
    File::put(storage_path('logs/laravel.log'), "[2024-05-01 09:00:00] local.ERROR: Legacy error\n");

    $date = date('Y-m-d');
    $this->actingAs($admin)->get(route('admin.settings.logs', ['date' => $date, 'level' => 'error']))
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('Checkout error &lt;script&gt;example&lt;/script&gt;', false)
        ->assertSee('[redacted authorization]')
        ->assertDontSee('PRIVATEKEY')
        ->assertDontSee('private-password')
        ->assertDontSee('Application ready');

    $this->get(route('admin.settings.logs', ['date' => '2024-06-01']))
        ->assertOk()->assertSee('Historical warning')->assertDontSee('Checkout error');
    $this->get(route('admin.settings.logs', ['date' => 'legacy']))
        ->assertOk()->assertSee('Legacy error');
});

test('log viewer rejects unsupported log paths and only administrators can access it', function () {
    $this->get(route('admin.settings.logs'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.settings.logs'))->assertForbidden();

    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    File::put(storage_path('logs/unrelated.log'), 'not a Laravel log');

    $this->actingAs($admin)->get(route('admin.settings.logs', ['date' => '../unrelated.log']))->assertNotFound();
    $this->get(route('admin.settings.logs', ['level' => ['error']]))->assertNotFound();
    $this->get(route('admin.settings.logs'))->assertOk()->assertSee('No Laravel log files yet.');
});

test('log pagination preserves the selected date and searches only displayed summaries', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    $lines = collect(range(1, 16))
        ->map(fn (int $number): string => sprintf("[2024-06-01 09:00:%02d] local.WARNING: Job event %02d token=PRIVATEKEY\n", $number, $number))
        ->implode('');
    File::put(storage_path('logs/laravel-2024-06-01.log'), $lines);
    File::put(storage_path('logs/laravel-2024-06-02.log'), "[2024-06-02 09:00:00] local.INFO: Other day\n");

    $filters = ['date' => '2024-06-01', 'level' => 'warning', 'q' => 'job', 'sort' => 'oldest'];
    $this->actingAs($admin)
        ->get(route('admin.settings.logs', $filters))
        ->assertOk()
        ->assertSee('Job event 01')
        ->assertDontSee('Job event 16')
        ->assertSee(route('admin.settings.logs', $filters + ['page' => 2]));

    $this->get(route('admin.settings.logs', $filters + ['page' => 2]))
        ->assertOk()
        ->assertSee('Job event 16')
        ->assertDontSee('Job event 15');

    $this->get(route('admin.settings.logs', ['date' => '2024-06-01', 'q' => 'PRIVATEKEY']))
        ->assertOk()
        ->assertSee('No matching entries in the recent log.');
});
