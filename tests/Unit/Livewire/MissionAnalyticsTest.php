<?php

namespace Tests\Unit\Livewire;

use Carbon\Carbon;
use Livewire\Livewire;
use Tests\Unit\UnitTestCase;
use App\Livewire\Portal\Missions\Analytics;

class MissionAnalyticsTest extends UnitTestCase
{
    public function test_predefined_periods_update_the_analysis_date_range(): void
    {
        Carbon::setTestNow('2026-11-06 10:00:00');

        Livewire::test(Analytics::class)
            ->set('period', 'quarter')
            ->assertSet('start_date', '2026-10-01')
            ->assertSet('end_date', '2026-12-31')
            ->set('period', 'semester')
            ->assertSet('start_date', '2026-07-01')
            ->assertSet('end_date', '2026-12-31');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }
}
