<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppInstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_install_prompt_is_only_available_on_the_backend(): void
    {
        $this->withoutVite();
        $this->withSession(['store_locale' => 'bn'])->get(route('home'))->assertOk()
            ->assertDontSee('href="'.asset('manifest.webmanifest').'"', false)
            ->assertDontSee('src="'.asset('assets/js/install-prompt.js').'"', false)
            ->assertDontSee('data-install-trigger', false)
            ->assertDontSee('id="installPrompt"', false);

        $this->actingAs(User::factory()->create())->withSession(['locale' => 'en'])
            ->get(route('dashboard'))->assertOk()
            ->assertSee('Install Sakib Traders')
            ->assertSee('href="'.asset('manifest.webmanifest').'"', false)
            ->assertSee('src="'.asset('assets/js/install-prompt.js').'"', false)
            ->assertSee('data-service-worker="'.asset('service-worker.js').'"', false)
            ->assertSee('data-install-trigger hidden', false);
    }

    public function test_app_start_requires_login_and_returns_to_dashboard(): void
    {
        $user = User::factory()->create();

        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_manifest_and_icons_are_installable_and_within_the_app_scope(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('./dashboard', $manifest['start_url']);
        $this->assertSame('./', $manifest['scope']);
        $this->assertSame('standalone', $manifest['display']);
        foreach ([192, 512] as $index => $size) {
            $icon = $manifest['icons'][$index];
            $this->assertSame("{$size}x{$size}", $icon['sizes']);
            $this->assertSame([$size, $size], array_slice(getimagesize(public_path($icon['src'])), 0, 2));
        }
        $this->assertFileExists(public_path('service-worker.js'));
    }
}
