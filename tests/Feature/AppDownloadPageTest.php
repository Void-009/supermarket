<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppDownloadPageTest extends TestCase
{
    public function test_public_download_page_explains_android_install_and_links_the_apk(): void
    {
        config([
            'android_app.version_name' => '2.1.3',
            'android_app.apk_url' => 'https://mdelightsingerstores.com/downloads/mdelight-customer.apk',
            'android_app.changelog' => 'Account signup and sign-in fixes.',
        ]);

        $this->get('/download')
            ->assertOk()
            ->assertSee('Download the Android app', false)
            ->assertSee('How to install', false)
            ->assertSee('https://mdelightsingerstores.com/downloads/mdelight-customer.apk', false)
            ->assertSee('iPhone coming later.', false)
            ->assertDontSee('Admin', false);
    }

    public function test_app_path_also_serves_the_android_download_page(): void
    {
        $this->get('/app')
            ->assertOk()
            ->assertSee('Download Android APK', false);
    }
}
