<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\View;
use Tests\TestCase;

class A11yWidgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_a11y_widget_is_rendered_statically_with_default_position_and_userway_is_absent(): void
    {
        View::share('site_settings', []);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('cdn.jsdelivr.net/gh/kalamangna/a11y-sinjaikab', false);
        $response->assertSee('data-position="bottom-left"', false);
        $response->assertSee('data-lang="id"', false);
        $response->assertDontSee('data-color=', false);
        $response->assertDontSee('cdn.userway.org', false);
        $response->assertDontSee('loadUserWay', false);
    }

    public function test_a11y_widget_ignores_legacy_disable_setting_and_stays_static(): void
    {
        Setting::create([
            'key' => 'enable_a11y_widget',
            'value' => '0',
        ]);
        Setting::create([
            'key' => 'a11y_widget_position',
            'value' => 'bottom-right',
        ]);
        View::share('site_settings', Setting::pluck('value', 'key')->all());

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('cdn.jsdelivr.net/gh/kalamangna/a11y-sinjaikab', false);
        $response->assertSee('data-position="bottom-left"', false);
        $response->assertDontSee('data-position="bottom-right"', false);
    }
}
