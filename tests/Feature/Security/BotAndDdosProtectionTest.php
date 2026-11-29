<?php

use App\Events\SuspiciousTrafficDetected;
use App\Models\System\ActivityLog;
use App\Models\System\BlockedIp;
use App\Models\System\PublicVisitLog;
use App\Settings\SecuritySettings;
use Illuminate\Support\Facades\Event;

test('blocks known bot and scraper user agents on public routes', function (string $userAgent) {
    $this
        ->withHeaders(['User-Agent' => $userAgent])
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
        ->get(route('home'))
        ->assertForbidden();

    expect(
        PublicVisitLog::query()
            ->where('ip_address', '203.0.113.10')
            ->where('is_blocked', true)
            ->where('block_reason', 'bot_user_agent')
            ->exists(),
    )->toBeTrue();

    expect(
        ActivityLog::query()
            ->where('log_name', 'security')
            ->exists(),
    )->toBeTrue();
})->with([
    'curl/8.4.0',
    'python-requests/2.31.0',
    'Scrapy/2.11.0',
    'Googlebot/2.1',
    'HeadlessChrome/120.0.0.0',
]);

test('blocks requests with empty user agent when anti bot protection is enabled', function () {
    $this
        ->withHeaders(['User-Agent' => ''])
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])
        ->get(route('home'))
        ->assertForbidden();

    expect(
        PublicVisitLog::query()
            ->where('ip_address', '203.0.113.20')
            ->where('block_reason', 'empty_user_agent')
            ->exists(),
    )->toBeTrue();
});

test('blocks requests carrying suspicious automation headers', function () {
    Event::fake([SuspiciousTrafficDetected::class]);

    $this
        ->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
            'X-Scrapy' => 'true',
        ])
        ->withServerVariables(['REMOTE_ADDR' => '203.0.113.30'])
        ->get(route('home'))
        ->assertForbidden();

    Event::assertDispatched(SuspiciousTrafficDetected::class);
});

test('throttles burst ddos traffic and auto bans offending ip', function () {
    $settings = app(SecuritySettings::class);
    $settings->burst_limit_per_10s = 3;
    $settings->save();

    $headers = ['User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/537.36'];
    $server = ['REMOTE_ADDR' => '203.0.113.40'];

    for ($i = 0; $i < 3; $i++) {
        $this
            ->withoutVite()
            ->withHeaders($headers)
            ->withServerVariables($server)
            ->get(route('home'))
            ->assertOk();
    }

    $this
        ->withHeaders($headers)
        ->withServerVariables($server)
        ->get(route('home'))
        ->assertStatus(429);

    expect(
        BlockedIp::query()
            ->where('ip_address', '203.0.113.40')
            ->where('reason', 'ddos_burst')
            ->exists(),
    )->toBeTrue();

    $this
        ->withHeaders($headers)
        ->withServerVariables($server)
        ->get(route('home'))
        ->assertForbidden();
});
