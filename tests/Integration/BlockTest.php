<?php

/**
 * Both Embedded Form blocks inside a real WordPress: registration, rendering
 * through the block parser, the scripts they load and the allow lists.
 *
 * @see includes/Block.php
 * @see includes/ModuleBlock.php
 * @see includes/AllowedBlocks.php
 */

declare(strict_types=1);

namespace UAMSWeb\EmbeddedForms\Tests\Integration;

use UAMSWeb\EmbeddedForms\Block;
use UAMSWeb\EmbeddedForms\ModuleBlock;
use UAMSWeb\EmbeddedForms\Settings;
use UAMSWeb\EmbeddedForms\Tests\Support\IntegrationTestCase;
use WP_Block_Editor_Context;
use WP_Block_Type_Registry;
use WP_Post;

final class BlockTest extends IntegrationTestCase
{
    public function set_up(): void
    {
        parent::set_up();

        update_site_option(Settings::OPTION, ['https://forms.example.org']);
    }

    public function test_the_blocks_and_their_scripts_are_registered(): void
    {
        $this->assertTrue(WP_Block_Type_Registry::get_instance()->is_registered(Block::NAME));
        $this->assertTrue(WP_Block_Type_Registry::get_instance()->is_registered(ModuleBlock::NAME));
        $this->assertTrue(wp_script_is(Block::RESIZER_HANDLE, 'registered'));
        $this->assertTrue(wp_script_is(Block::VIEW_HANDLE, 'registered'));
        $this->assertTrue(wp_script_is(Block::EDITOR_HANDLE, 'registered'));
    }

    public function test_an_allowed_form_renders_and_loads_its_scripts(): void
    {
        $html = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://forms.example.org/referral?utm_source=web","align":"wide"} /-->');

        $this->assertStringContainsString('alignwide', $html);
        $this->assertStringContainsString('src="https://forms.example.org/referral?utm_source=web&#038;embedded"', $html);
        $this->assertStringContainsString('data-origin="https://forms.example.org"', $html);
        $this->assertTrue(wp_script_is(Block::VIEW_HANDLE, 'enqueued'));
    }

    public function test_the_fallback_link_follows_the_registered_attribute(): void
    {
        $without = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://forms.example.org/f"} /-->');
        $with = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://forms.example.org/f","showFallbackLink":true} /-->');

        $this->assertStringContainsString('class="uamswp-embedded-form__fallback" hidden>', $without);
        $this->assertStringContainsString('class="uamswp-embedded-form__fallback"><a ', $with);
    }

    public function test_a_form_from_another_origin_renders_nothing(): void
    {
        $html = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://evil.example.org/form","heading":"X"} /-->');

        $this->assertSame('', trim($html));
    }

    public function test_a_block_saved_before_the_split_renders_its_form_without_a_heading(): void
    {
        $html = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://forms.example.org/f","heading":"Old heading","headingLevel":3,"hideHeading":true,"showFallbackLink":true} /-->');

        $this->assertStringContainsString('src="https://forms.example.org/f?embedded"', $html);
        $this->assertStringContainsString('uamswp-embedded-form__fallback', $html);
        $this->assertStringNotContainsString('Old heading', $html);
        $this->assertStringNotContainsString('<h3', $html);
    }

    public function test_the_module_block_renders_in_a_full_width_section(): void
    {
        $html = do_blocks('<!-- wp:uamswp/embedded-form-module {"url":"https://forms.example.org/f","heading":"Refer","description":"About it","background":"bg-gray","anchor":"refer"} /-->');

        $this->assertStringContainsString('<section ', $html);
        $this->assertStringContainsString('uams-module', $html);
        $this->assertStringContainsString('alignfull', $html);
        $this->assertStringContainsString('bg-gray', $html);
        $this->assertStringContainsString('id="refer"', $html);
        $this->assertStringContainsString('aria-label="Refer"', $html);
        $this->assertStringContainsString('<span class="title">Refer</span>', $html);
        $this->assertStringContainsString('<div class="module-description"><p>About it</p></div>', $html);
        $this->assertStringContainsString('class="uamswp-embedded-form__fallback" hidden>', $html);
        $this->assertTrue(wp_script_is(Block::VIEW_HANDLE, 'enqueued'));
    }

    public function test_the_module_label_is_escaped(): void
    {
        $html = do_blocks(get_comment_delimited_block_content(ModuleBlock::NAME, ['url' => 'https://forms.example.org/f', 'heading' => 'A "B" <C>'], ''));

        $this->assertStringContainsString('aria-label="A &quot;B&quot; &lt;C&gt;"', $html);
        $this->assertStringNotContainsString('<C>', $html);
    }

    public function test_the_inline_block_prints_its_anchor_once(): void
    {
        $html = do_blocks('<!-- wp:uamswp/embedded-form {"url":"https://forms.example.org/f","anchor":"refer"} /-->');

        $this->assertSame(1, substr_count($html, 'id="refer"'));
    }

    public function test_the_section_filter_adds_the_inline_block(): void
    {
        $this->assertSame(['core/paragraph', Block::NAME], apply_filters('uamswp_section_allowed_blocks', ['core/paragraph']));
    }

    public function test_only_a_marketing_page_gains_the_module_block(): void
    {
        $marketing = self::factory()->post->create_and_get(['post_type' => 'page']);
        $other = self::factory()->post->create_and_get(['post_type' => 'page']);
        $this->assertInstanceOf(WP_Post::class, $marketing);
        $this->assertInstanceOf(WP_Post::class, $other);
        update_post_meta($marketing->ID, '_wp_page_template', 'templates/marketing.php');

        $allowed = fn (WP_Post $page): mixed => apply_filters(
            'allowed_block_types_all',
            ['core/paragraph'],
            new WP_Block_Editor_Context(['post' => $page])
        );

        $this->assertSame(['core/paragraph', ModuleBlock::NAME], $allowed($marketing));
        $this->assertSame(['core/paragraph'], $allowed($other));
    }

    public function test_the_editor_receives_the_allowed_list(): void
    {
        $inline = wp_scripts()->get_inline_script_data(Block::EDITOR_HANDLE, 'before');

        $this->assertStringContainsString('allowedOrigins', $inline);
    }
}
