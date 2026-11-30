<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\UsesInMemoryDatabase;
use Tests\TestCase;

/**
 * Registro con correo y contraseña (web y móvil usan /api/register):
 * sin aceptar los Términos y Condiciones no se crea la cuenta.
 */
class TermsAcceptanceTest extends TestCase
{
    use UsesInMemoryDatabase;

    private const PASSWORD = 'Valid-Password-123!';

    private function registration(array $override = []): array
    {
        return array_replace([
            'company_name' => 'Invernaderos Términos',
            'name' => 'Ana',
            'email' => 'terminos@example.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
            'terms_accepted' => true,
        ], $override);
    }

    public static function notAccepted(): array
    {
        return [
            'ausente' => [null],
            'false' => [false],
            'cero' => ['0'],
            'no' => ['no'],
        ];
    }

    #[DataProvider('notAccepted')]
    public function test_register_requires_terms(mixed $value): void
    {
        Notification::fake();

        $payload = $this->registration(['terms_accepted' => $value]);

        if ($value === null) {
            unset($payload['terms_accepted']);
        }

        $this->postJson('/api/register', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'terms_accepted' => 'Debes aceptar los Términos y Condiciones.',
            ]);

        $this->assertDatabaseMissing('users', ['email' => 'terminos@example.test']);
        $this->assertFalse(Company::where('name', 'Invernaderos Términos')->exists());
    }

    public function test_register_stores_terms_acceptance(): void
    {
        Notification::fake();

        $this->postJson('/api/register', $this->registration())
            ->assertCreated();

        $user = User::where('email', 'terminos@example.test')->firstOrFail();

        $this->assertSame('2026-11-29', $user->terms_version);
        $this->assertNotNull($user->terms_accepted_at);
    }

    public function test_register_page_shows_terms_checkbox(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('name="terms_accepted"', false)
            ->assertSee(route('legal.terms'), false);
    }
}
