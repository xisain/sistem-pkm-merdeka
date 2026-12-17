<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndonesianLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_application_locale_defaults_to_indonesian(): void
    {
        $this->assertSame('id', app()->getLocale());
        $this->assertSame('id', config('app.fallback_locale'));
    }

    public function test_empty_form_submission_returns_indonesian_validation_messages(): void
    {
        $response = $this->from(route('login'))->post(route('login'), []);

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'username' => 'Kolom nama pengguna wajib diisi.',
            'password' => 'Kolom kata sandi wajib diisi.',
        ]);
    }

    public function test_json_validation_error_summary_uses_indonesian(): void
    {
        $response = $this->postJson(route('login'), []);

        $response->assertUnprocessable();
        $response->assertJsonPath(
            'message',
            'Kolom nama pengguna wajib diisi. (dan 1 kesalahan lainnya)'
        );
        $response->assertJsonValidationErrors([
            'username' => ['Kolom nama pengguna wajib diisi.'],
            'password' => ['Kolom kata sandi wajib diisi.'],
        ]);
    }
}
