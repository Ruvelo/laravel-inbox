<?php

declare(strict_types=1);

namespace Ruvelo\Inbox\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Ruvelo\Inbox\Models\Notification;
use Ruvelo\Inbox\Tests\TestCase;

class YourLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        View::addNamespace('host', __DIR__.'/../Fixtures/views');
    }

    public function test_without_a_layout_the_pages_stand_on_their_own(): void
    {
        $this->actingAs($this->user())->get('/inbox')->assertOk()
            ->assertSee('<body class="inbox-page ruvelo-inbox">', false)
            ->assertSee('--inbox-bg: #ffffff;', false)
            ->assertSee('prefers-color-scheme', false)
            ->assertSee('Powered by')
            ->assertDontSee('ruvelo-inbox--embedded')
            ->assertDontSee('--ruvelo-', false);
    }

    public function test_inside_your_layout_between_your_header_and_footer(): void
    {
        config(['inbox.layout.view' => 'host::site']);
        $maya = $this->user();
        Notification::factory()->to($maya)->message(['title' => 'Invoice paid'])->create();

        foreach (['/inbox' => 'Invoice paid', '/inbox/preferences' => 'Notification preferences'] as $url => $text) {
            $html = $this->actingAs($maya)->get($url)->assertOk()
                ->assertSeeInOrder(["The site's header", 'ruvelo-inbox--embedded', '<style', $text, "The site's footer"], false)
                ->assertSee('var(--ruvelo-accent', false)
                ->assertSee(':where(.ruvelo-inbox) {', false)
                ->assertDontSee('Powered by')
                ->getContent();

            // It leaves your page alone: no colour scheme, no OS or class-based dark mode of its own.
            $this->assertStringNotContainsString('prefers-color-scheme', (string) $html);
            $this->assertStringNotContainsString('color-scheme', (string) $html);
            $this->assertStringNotContainsString('--inbox-bg: #ffffff;', (string) $html);
            $this->assertSame(1, substr_count((string) $html, '<style'));
        }
    }

    public function test_styles_go_in_your_head_section_when_you_name_one(): void
    {
        config(['inbox.layout.view' => 'host::site', 'inbox.layout.head_section' => 'head']);

        $html = (string) $this->actingAs($this->user())->get('/inbox')->assertOk()
            ->assertSeeInOrder(['<head>', '<style', ':where(.ruvelo-inbox)', '</head>', "The site's header", 'ruvelo-inbox--embedded'], false)
            ->getContent();

        $this->assertSame(1, substr_count($html, '<style'));
    }

    public function test_the_shared_ruvelo_settings_work_and_inbox_ones_win(): void
    {
        $this->assertSame(['view' => null, 'section' => 'content', 'head_section' => null], config('inbox.layout'));

        putenv('RUVELO_LAYOUT=layouts.app');
        putenv('RUVELO_HEAD_SECTION=head');
        putenv('INBOX_SECTION=main');
        try {
            $config = require __DIR__.'/../../config/inbox.php';
        } finally {
            putenv('RUVELO_LAYOUT');
            putenv('RUVELO_HEAD_SECTION');
            putenv('INBOX_SECTION');
        }

        $this->assertSame(['view' => 'layouts.app', 'section' => 'main', 'head_section' => 'head'], $config['layout']);
    }

    public function test_the_older_view_name_setting_works_as_before(): void
    {
        config(['inbox.layout' => 'host::app', 'inbox.section' => 'main']);

        $this->actingAs($this->user())->get('/inbox')->assertOk()
            ->assertSee('<div id="host-app">', false)
            ->assertSee('--inbox-bg: #ffffff;', false)
            ->assertSee('No notifications yet')
            ->assertDontSee('ruvelo-inbox--embedded')
            ->assertDontSee('--ruvelo-', false);
    }

    public function test_the_style_tag_carries_the_csp_nonce_inside_your_layout(): void
    {
        config(['inbox.layout.view' => 'host::site']);
        Vite::useCspNonce('n0nce');

        $this->assertStringContainsString('nonce="n0nce"', (string) $this->actingAs($this->user())->get('/inbox')->assertOk()->getContent());
    }

    public function test_the_bell_takes_your_colours_when_you_set_them(): void
    {
        $this->actingAs($this->user());

        $html = Blade::render('<x-inbox::bell />');

        $this->assertStringContainsString('--inbox-accent: var(--ruvelo-accent, #3d4eff);', $html);
        $this->assertStringContainsString('--inbox-accent: var(--ruvelo-accent, #8f9bff);', $html);
        $this->assertStringContainsString('--inbox-sans: var(--ruvelo-font, "Geist"', $html);
    }
}
