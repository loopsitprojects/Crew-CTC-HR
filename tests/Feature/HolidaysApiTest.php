<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HolidaysApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_lists_holidays_for_a_year_with_their_names(): void
    {
        DB::table('holidays')->insert([
            ['date' => '2026-12-25', 'title' => 'Christmas Day', 'type' => 'Public'],
            ['date' => '2026-01-14', 'title' => 'Tamil Thai Pongal Day', 'type' => 'Gazette'],
            ['date' => '2027-01-03', 'title' => 'Duruthu Full Moon Poya Day', 'type' => 'Poya'],
        ]);

        $response = $this->getJson('/api/holidays?year=2026')->assertOk();

        $response->assertJsonPath('status', 'ok')
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.name', 'Tamil Thai Pongal Day')
            ->assertJsonPath('data.0.type', 'Gazette')
            ->assertJsonPath('data.1.name', 'Christmas Day');
        $this->assertStringStartsWith('2026-12-25', $response->json('data.1.date'));
    }
}
