<?php

namespace Tests\Unit;

use App\Support\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function test_it_preserves_safe_rich_text_markup(): void
    {
        $html = '<p><strong>Pengumuman</strong> resmi <a href="https://sinjaikab.go.id" target="_blank">Portal Sinjai</a></p><ul><li>Item 1</li></ul>';

        $sanitized = HtmlSanitizer::sanitize($html);

        $this->assertStringContainsString('<strong>Pengumuman</strong>', $sanitized);
        $this->assertStringContainsString('href="https://sinjaikab.go.id"', $sanitized);
        $this->assertStringContainsString('<ul><li>Item 1</li></ul>', $sanitized);
    }

    public function test_it_strips_scripts_event_handlers_and_javascript_urls(): void
    {
        $dirty = '<p>Teks aman</p><script>alert(1)</script><img src="x" onerror="alert(2)"><a href="javascript:alert(3)">Klik</a>';

        $sanitized = HtmlSanitizer::sanitize($dirty);

        $this->assertStringContainsString('Teks aman', $sanitized);
        $this->assertStringNotContainsString('<script', $sanitized);
        $this->assertStringNotContainsString('onerror', $sanitized);
        $this->assertStringNotContainsString('javascript:', $sanitized);
    }
}
