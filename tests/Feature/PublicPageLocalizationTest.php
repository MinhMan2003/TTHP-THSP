<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPageLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_uses_english_copy_from_preferences(): void
    {
        $response = $this
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->get(route('home'));

        $response->assertOk();
        $response->assertSeeText('Tuition lookup & payment');
        $response->assertSeeText('Quick lookup by student code');
        $response->assertSeeText('Quick answers');
    }

    public function test_about_page_uses_english_copy_from_preferences(): void
    {
        $response = $this
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->get(route('about'));

        $response->assertOk();
        $response->assertSeeText('About the system');
        $response->assertSeeText('Portal goals');
        $response->assertSeeText('What can users do?');
    }

    public function test_contact_page_uses_english_copy_from_preferences(): void
    {
        $response = $this
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->get(route('contact'));

        $response->assertOk();
        $response->assertSeeText('Support contact');
        $response->assertSeeText('Support hours');
        $response->assertSeeText('What to prepare before reaching out');
    }

    public function test_blog_index_page_uses_english_copy_from_preferences(): void
    {
        $response = $this
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->get(route('blog.index'));

        $response->assertOk();
        $response->assertSeeText('Featured stories and school overview');
        $response->assertSeeText('Key facts');
        $response->assertSeeText('Read article');
    }

    public function test_blog_detail_page_uses_english_copy_from_preferences(): void
    {
        $response = $this
            ->withCookie('ui_locale', 'en')
            ->withCookie('ui_guest_locale_persisted', '1')
            ->get(route('blog.show', ['id' => 1]));

        $response->assertOk();
        $response->assertSeeText('Content overview');
        $response->assertSeeText('Why does this matter?');
        $response->assertSeeText('Related content');
    }
}
