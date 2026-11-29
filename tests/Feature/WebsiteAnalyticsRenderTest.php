<?php

namespace Tests\Feature;

use App\Livewire\Admin\Statistics\WebsiteAnalytics;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class WebsiteAnalyticsRenderTest extends TestCase
{
    use RefreshDatabase;

    public function test_chart_renders_on_month_end_dates_without_missing_series_keys(): void
    {
        $admin = User::create([
            'nom' => 'Admin',
            'prenom' => 'Analytics',
            'email' => 'analytics-'.uniqid().'@example.test',
            'password' => 'password',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);

        $dates = ['2026-01-31', '2026-02-28', '2026-03-31', '2026-05-31', '2026-08-31', '2026-10-31', '2026-12-31'];

        try {
            foreach ($dates as $now) {
                Carbon::setTestNow(Carbon::parse($now.' 10:00:00'));

                foreach ([6, 12, 24] as $months) {
                    Livewire::test(WebsiteAnalytics::class)
                        ->set('months', $months)
                        ->assertOk();
                }
            }
        } finally {
            Carbon::setTestNow();
        }

        $this->assertTrue(true);
    }
}
