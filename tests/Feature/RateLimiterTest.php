<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RateLimiterTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_rate_limiter_blocks_after_limit(): void
    {
        Route::middleware('throttle:reports')->get('/_test/reports-throttle', function () {
            return response()->json(['ok' => true]);
        });

        for ($i = 0; $i < 30; $i++) {
            $this->get('/_test/reports-throttle')->assertOk();
        }

        $this->get('/_test/reports-throttle')->assertStatus(429);
    }

    public function test_exports_rate_limiter_blocks_after_limit(): void
    {
        Route::middleware('throttle:exports')->post('/_test/exports-throttle', function () {
            return response()->json(['ok' => true]);
        });

        for ($i = 0; $i < 10; $i++) {
            $this->post('/_test/exports-throttle')->assertOk();
        }

        $this->post('/_test/exports-throttle')->assertStatus(429);
    }
}
