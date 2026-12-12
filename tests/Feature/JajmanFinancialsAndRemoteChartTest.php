<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Jajman;
use App\Models\JajmanBirthDetail;
use App\Services\Astrology\Calculation\CalculationWorkerLauncher;
use App\Services\Astrology\Calculation\Drivers\CalculationDriverInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class JajmanFinancialsAndRemoteChartTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;
    protected Jajman $jajman;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Pandit Sharma',
            'email' => 'pandit.sharma@example.com',
            'password' => bcrypt('password123'),
        ]);

        Role::findOrCreate('Astrologer', 'admin');
        $this->admin->assignRole('Astrologer');

        $this->jajman = Jajman::create([
            'name' => 'Ananya Verma',
            'phone' => '9876543210',
            'email' => 'ananya@example.com',
        ]);

        DB::table('professional_jajmans')->insert([
            'admin_id' => $this->admin->id,
            'jajman_id' => $this->jajman->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        JajmanBirthDetail::create([
            'jajman_id' => $this->jajman->id,
            'label' => 'Primary',
            'date_of_birth' => '1995-08-15',
            'birth_time' => '10:30:00',
            'birth_place' => 'New Delhi',
            'latitude' => 28.6139,
            'longitude' => 77.2090,
            'timezone' => 'Asia/Kolkata',
            'is_primary' => true,
        ]);
    }

    public function test_get_jajman_payments_endpoint_returns_200_with_zeroed_summary_when_empty(): void
    {
        Sanctum::actingAs($this->admin, ['*']);

        $response = $this->getJson("/api/astrologer/payments/jajmans/{$this->jajman->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.jajman_id', $this->jajman->id)
            ->assertJsonPath('data.jajman_name', 'Ananya Verma')
            ->assertJsonPath('data.total_charged', 0)
            ->assertJsonPath('data.total_received', 0)
            ->assertJsonPath('data.outstanding_balance', 0)
            ->assertJsonCount(0, 'data.transactions');
    }

    public function test_interactive_chart_uses_remote_driver_without_spawning_local_php_worker(): void
    {
        Config::set('astrology.driver', 'remote');

        $mockChart = [
            'ascendant' => ['sign_id' => 1, 'sign_name' => 'Aries', 'degree' => 14.2],
            'planets' => [],
            'houses' => [],
        ];

        $mockDriver = Mockery::mock(CalculationDriverInterface::class);
        $mockDriver->shouldReceive('calculateKundliComplete')
            ->once()
            ->andReturn($mockChart);
        $this->app->instance(CalculationDriverInterface::class, $mockDriver);

        $mockLauncher = Mockery::mock(CalculationWorkerLauncher::class);
        $mockLauncher->shouldNotReceive('launchWorkerForJob');
        $this->app->instance(CalculationWorkerLauncher::class, $mockLauncher);

        Sanctum::actingAs($this->admin, ['*']);

        $response = $this->getJson("/api/astrologer/jajmans/{$this->jajman->id}/kundli");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ascendant.sign_name', 'Aries');
    }
}
