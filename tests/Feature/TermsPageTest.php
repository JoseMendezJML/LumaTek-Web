<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonInterface;
use Tests\Concerns\UsesInMemoryDatabase;
use Tests\TestCase;

class TermsPageTest extends TestCase
{
    use UsesInMemoryDatabase;

    public function test_terms_page_is_public_and_shows_version(): void
    {
        $this->get('/terminos')
            ->assertOk()
            ->assertSee('Términos y Condiciones')
            ->assertSee(config('legal.terms_version'));
    }

    public function test_landing_footer_links_to_terms(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.route('legal.terms').'"', false);
    }

    public function test_terms_acceptance_helper_uses_current_version(): void
    {
        $acceptance = User::termsAcceptance();

        $this->assertSame('2026-11-29', $acceptance['terms_version']);
        $this->assertInstanceOf(CarbonInterface::class, $acceptance['terms_accepted_at']);
    }
}
