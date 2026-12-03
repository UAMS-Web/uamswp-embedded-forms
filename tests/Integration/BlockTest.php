<?php

/**
 * The Embedded Form block inside a real WordPress: registration, rendering
 * through the block parser, and the scripts it loads.
 *
 * @see includes/Block.php
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms\Tests\Integration;

use UAMSWeb\EmbeddedForms\Block;
use UAMSWeb\EmbeddedForms\Settings;
use UAMSWeb\EmbeddedForms\Tests\Support\IntegrationTestCase;
use WP_Block_Type_Registry;

final class BlockTest extends IntegrationTestCase
{
    public function set_up(): void
    {
        parent::set_up();

        update_site_option(Settings::OPTION, ['https://forms.example.org']);
    }

    public function test_the_block_and_its_scripts_are_registered(): void
    {
        $this->assertTrue(WP_Block_Type_Registry::get_instance()->is_registered(Block::NAME));
        $this->assertTrue(wp_script_is(Block::RESIZER_HANDLE, 'registered'));
        $this->assertTrue(wp_script_is(Block::VIEW_HANDLE, 'registered'));
        $this->assertTrue(wp_script_is(Block::EDITOR_HANDLE, 'registered'));
    }

    public function test_an_allowed_form_renders_and_loads_its_scripts(): void
    {
        $html = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://forms.example.org/referral?utm_source=web","heading":"Referral","hideHeading":true,"align":"wide"} /-->');

        $this->assertStringContainsString('alignwide', $html);
        $this->assertStringContainsString('sr-only', $html);
        $this->assertStringContainsString('src="https://forms.example.org/referral?utm_source=web&#038;embedded"', $html);
        $this->assertStringContainsString('data-origin="https://forms.example.org"', $html);
        $this->assertTrue(wp_script_is(Block::VIEW_HANDLE, 'enqueued'));
    }

    public function test_the_fallback_link_follows_the_registered_attribute(): void
    {
        $without = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://forms.example.org/f"} /-->');
        $with = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://forms.example.org/f","showFallbackLink":true} /-->');

        $this->assertStringNotContainsString('uamswp-embedded-form__fallback', $without);
        $this->assertStringContainsString('uamswp-embedded-form__fallback', $with);
    }

        public function test_a_form_from_another_origin_renders_nothing(): void
    {
        $html = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://evil.example.org/form","heading":"X"} /-->');

        $this->assertSame('', trim($html));
    }

    public function test_the_editor_receives_the_allowed_list(): void
    {
        $inline = wp_scripts()->get_inline_script_data(Block::EDITOR_HANDLE, 'before');

        $this->assertStringContainsString('allowedOrigins', $inline);
    }
}
