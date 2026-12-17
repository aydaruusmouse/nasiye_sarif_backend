<?php

namespace Tests\Feature;

use App\Models\AppAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExchangeNumberTest extends TestCase
{
    use RefreshDatabase;

    private function form(string $exchange): array
    {
        return [
            'phone' => '252634000111',
            'username' => 'ali.hassan',
            'exchange_number' => $exchange,
            'password' => 'secret123',
            'max_activations' => 2,
        ];
    }

    public function test_exchange_number_must_be_digits_because_277_dials_it(): void
    {
        config(['licensing.key_salt' => 'test-salt']);
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/portal/customers', $this->form('EX-1024'))
            ->assertSessionHasErrors(['exchange_number' => 'Exchange number: digits only (3–20), e.g. 355144. The app dials it in *277*.']);
        $this->assertSame(0, AppAccount::query()->count());

        $this->actingAs($admin)->post('/portal/customers', $this->form('355144'))->assertSessionHasNoErrors();
        $this->assertSame('355144', AppAccount::query()->value('exchange_number'));
    }
}
