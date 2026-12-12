<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Jajman;
use App\Models\JajmanBirthDetail;
use App\Models\JajmanKundliReport;
use App\Services\Astrology\Calculation\Drivers\CalculationDriverInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PdfReportsGenerationAndDeleteTest extends TestCase
{
    use RefreshDatabase;

    protected Admin $admin;
    protected Admin $otherAdmin;
    protected Jajman $jajman;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Admin::create([
            'name' => 'Pandit Sharma',
            'email' => 'pandit.pdf@example.com',
            'password' => bcrypt('password123'),
        ]);

        $this->otherAdmin = Admin::create([
            'name' => 'Other Pandit',
            'email' => 'other.pdf@example.com',
            'password' => bcrypt('password123'),
        ]);

        Role::findOrCreate('Astrologer', 'admin');
        $this->admin->assignRole('Astrologer');
        $this->otherAdmin->assignRole('Astrologer');

        $this->jajman = Jajman::create([
            'name' => 'Kavita Joshi',
            'phone' => '9876543210',
            'email' => 'kavita@example.com',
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
            'date_of_birth' => '1992-05-10',
            'birth_time' => '08:45:00',
            'birth_place' => 'Varanasi',
            'latitude' => 25.3176,
            'longitude' => 82.9739,
            'timezone' => 'Asia/Kolkata',
            'is_primary' => true,
        ]);

        Config::set('astrology.driver', 'remote');
        Storage::fake('local');
    }

    public function test_free_hindi_kundli_pdf_generates_via_remote_driver_and_dompdf_fallback(): void
    {
        $mockDriver = Mockery::mock(CalculationDriverInterface::class);
        $mockDriver->shouldReceive('calculateKundliComplete')
            ->once()
            ->andReturn([
                'ascendant' => [
                    'status' => 'confirmed',
                    'rasi' => ['name' => 'Gemini', 'hindi' => 'मिथुन', 'id' => 3],
                    'sign_name' => 'Gemini',
                    'degree' => 12.5,
                ],
                'planets' => [
                    'Sun' => ['name' => 'Sun', 'rasi' => ['name' => 'Aries', 'hindi' => 'मेष'], 'rasi_id' => 1, 'degree' => 26.1, 'nakshatra' => ['name' => 'Bharani', 'hindi' => 'भरणी'], 'house' => 11],
                    'Moon' => ['name' => 'Moon', 'rasi' => ['name' => 'Leo', 'hindi' => 'सिंह'], 'rasi_id' => 5, 'degree' => 14.3, 'nakshatra' => ['name' => 'Purva Phalguni', 'hindi' => 'पूर्वा फाल्गुनी'], 'house' => 3],
                ],
                'houses' => [
                    1 => ['house_number' => 1, 'rasi_id' => 3, 'rasi' => ['name' => 'Gemini', 'hindi' => 'मिथुन'], 'planets' => []],
                    11 => ['house_number' => 11, 'rasi_id' => 1, 'rasi' => ['name' => 'Aries', 'hindi' => 'मेष'], 'planets' => []],
                ],
                'metadata' => ['birth_time_precision' => 'verified'],
            ]);
        $this->app->instance(CalculationDriverInterface::class, $mockDriver);
        app(\App\Services\Astrology\Calculation\Handlers\KundliCalculationHandler::class)->setDriver($mockDriver);

        Sanctum::actingAs($this->admin, ['*']);

        $res = $this->postJson("/api/astrologer/jajmans/{$this->jajman->id}/kundli/reports", [
            'language' => 'hi',
            'tier' => 'free',
            'report_type' => 'basic',
            'title' => 'Janam Kundli - Kavita Joshi',
        ]);

        $this->assertSame(201, $res->status(), (string) $res->getContent());
        $res->assertJsonPath('success', true)
            ->assertJsonPath('data.language', 'hi')
            ->assertJsonPath('data.tier', 'free');
    }

    public function test_hindi_panchang_pdf_generates_for_both_free_and_detailed_tiers(): void
    {
        $mockDriver = Mockery::mock(CalculationDriverInterface::class);
        $mockDriver->shouldReceive('calculateDailyPanchang')
            ->twice()
            ->andReturn([
                'date' => '2026-12-12',
                'panchanga' => [
                    'tithi' => ['name' => 'Shukla Tritiya', 'hindi' => 'शुक्ल तृतीया', 'end_time' => '18:20'],
                    'nakshatra' => ['name' => 'Shravana', 'hindi' => 'श्रवण', 'end_time' => '21:10'],
                    'yoga' => ['name' => 'Siddha', 'hindi' => 'सिद्ध'],
                    'karana' => ['name' => 'Taitila', 'hindi' => 'तैतिल'],
                    'vara' => ['name' => 'Saturday', 'hindi' => 'शनिवार'],
                ],
                'sun' => ['sunrise' => '06:55', 'sunset' => '17:20'],
            ]);
        $this->app->instance(CalculationDriverInterface::class, $mockDriver);
        app(\App\Services\Astrology\Calculation\Handlers\KundliCalculationHandler::class)->setDriver($mockDriver);

        Sanctum::actingAs($this->admin, ['*']);

        foreach (['free', 'detailed'] as $tier) {
            $res = $this->postJson("/api/astrologer/jajmans/{$this->jajman->id}/panchang/reports", [
                'language' => 'hi',
                'tier' => $tier,
                'target_date' => '2026-12-12',
            ]);

            $res->assertCreated()
                ->assertJsonPath('success', true)
                ->assertJsonPath('data.language', 'hi')
                ->assertJsonPath('data.tier', $tier);
        }
    }

    public function test_daily_insights_pdf_generates_for_en_and_hi_and_both_tiers(): void
    {
        $mockDriver = Mockery::mock(CalculationDriverInterface::class);
        $mockDriver->shouldReceive('calculatePersonalizedInsights')
            ->times(4)
            ->withArgs(function (array $payload) {
                return !empty($payload['date_of_birth']) && !empty($payload['birth_time_precision']);
            })
            ->andReturn([
                'metadata' => [
                    'birth_time_precision' => 'verified',
                    'target_date' => '2026-12-12',
                ],
                'birth_chart_reference' => [
                    'moon_sign' => ['status' => 'confirmed', 'id' => 5, 'name' => 'Leo'],
                    'nakshatra' => ['status' => 'confirmed', 'id' => 11, 'name' => 'Purva Phalguni'],
                ],
                'current_transits' => ['planets' => []],
            ]);
        $this->app->instance(CalculationDriverInterface::class, $mockDriver);
        app(\App\Services\Astrology\Calculation\Handlers\KundliCalculationHandler::class)->setDriver($mockDriver);

        Sanctum::actingAs($this->admin, ['*']);

        foreach (['en', 'hi'] as $lang) {
            foreach (['free', 'detailed'] as $tier) {
                $res = $this->postJson("/api/astrologer/jajmans/{$this->jajman->id}/daily-insights/reports", [
                    'language' => $lang,
                    'tier' => $tier,
                    'target_date' => '2026-12-12',
                ]);

                $res->assertCreated()
                    ->assertJsonPath('success', true)
                    ->assertJsonPath('data.language', $lang)
                    ->assertJsonPath('data.tier', $tier);
            }
        }
    }

    public function test_delete_report_endpoint_deletes_owned_report_and_blocks_unauthorized(): void
    {
        $filePath = "kundli_reports/{$this->admin->id}/{$this->jajman->id}/test.pdf";
        Storage::disk('local')->put($filePath, '%PDF-1.4 dummy');

        $report = JajmanKundliReport::create([
            'admin_id' => $this->admin->id,
            'jajman_id' => $this->jajman->id,
            'report_type' => 'basic',
            'report_category' => JajmanKundliReport::CATEGORY_KUNDLI,
            'tier' => 'free',
            'language' => 'en',
            'title' => 'Test Report',
            'person_name' => $this->jajman->name,
            'file_disk' => 'local',
            'file_path' => $filePath,
            'file_size_bytes' => 14,
            'birth_snapshot' => ['name' => $this->jajman->name],
        ]);

        // Another astrologer cannot delete this report
        Sanctum::actingAs($this->otherAdmin, ['*']);
        $this->deleteJson("/api/astrologer/reports/{$report->id}")->assertNotFound();
        Storage::disk('local')->assertExists($filePath);

        // Owner astrologer deletes the report and stored PDF
        Sanctum::actingAs($this->admin, ['*']);
        $this->deleteJson("/api/astrologer/reports/{$report->id}")
            ->assertOk()
            ->assertJsonPath('success', true);

        Storage::disk('local')->assertMissing($filePath);
        $this->assertDatabaseMissing('jajman_kundli_reports', ['id' => $report->id]);
    }

    public function test_jajman_profile_update_endpoint_updates_overview_fields(): void
    {
        Sanctum::actingAs($this->admin, ['*']);

        $res = $this->putJson("/api/astrologer/jajmans/{$this->jajman->id}", [
            'name' => 'Kavita Sharma',
            'phone' => '9988776655',
            'email' => 'kavita.sharma@example.com',
            'city' => 'Haridwar',
            'gender' => 'female',
        ]);

        $res->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Kavita Sharma')
            ->assertJsonPath('data.phone', '9988776655')
            ->assertJsonPath('data.city', 'Haridwar')
            ->assertJsonPath('data.gender', 'female');
    }
}
