<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class GuideTest extends TestCase
{
    public function test_guide_requires_login(): void
    {
        $this->get(route('guide'))->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_open_guide_from_sidebar(): void
    {
        $this->actingAs(User::factory()->make())
            ->get(route('guide'))
            ->assertOk()
            ->assertSee('ব্যবহার নির্দেশিকা')
            ->assertSee('নির্দেশিকা')
            ->assertSee('পেমেন্ট নিবন্ধন ও প্রতিবেদন')
            ->assertSee('কমিশন প্রাপ্তি')
            ->assertSee('href="'.route('company-reports.index').'"', false)
            ->assertSee('href="'.route('guide').'"', false);
    }
}
