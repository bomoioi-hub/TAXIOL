<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use Database\Seeders\VehicleCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_is_public(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Perjalanan cepat dan aman');
    }

    public function test_statistics_show_placeholder_when_no_data(): void
    {
        $this->get('/')->assertSee('Belum ada data');
    }

    public function test_statistics_use_admin_override_when_set(): void
    {
        SystemSetting::putValue('stats.trips_override', '1500');

        $this->get('/')->assertSee('1.500');
    }

    public function test_only_active_categories_are_listed(): void
    {
        \App\Models\VehicleCategory::create([
            'code' => 'aktif_uji',
            'name' => 'Armada Aktif Uji',
            'capacity_min' => 1,
            'capacity_max' => 4,
            'base_fare' => 18000,
            'is_active' => true,
            'sort_order' => 1,
        ]);

        \App\Models\VehicleCategory::create([
            'code' => 'nonaktif_uji',
            'name' => 'Armada Nonaktif Uji',
            'capacity_min' => 1,
            'capacity_max' => 4,
            'base_fare' => 18000,
            'is_active' => false,
            'sort_order' => 2,
        ]);

        $this->get('/')
            ->assertSee('Armada Aktif Uji')
            ->assertDontSee('Armada Nonaktif Uji');
    }
}
