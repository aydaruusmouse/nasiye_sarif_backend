<?php

namespace Tests\Feature;

use App\Models\AppAccount;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\User;
use App\Models\UssdFlow;
use App\Services\LicenseJwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UssdFlowTest extends TestCase
{
    use RefreshDatabase;

    private function token(): string
    {
        $account = AppAccount::query()->create([
            'phone' => '252634000000',
            'username' => 'Mustaqbal',
            'password' => 'secret123',
        ]);
        $license = License::query()->create([
            'app_account_id' => $account->id,
            'key_hash' => hash('sha256', 'k'),
            'max_activations' => 1,
            'expires_at' => now()->addMonth(),
        ]);
        LicenseActivation::query()->create([
            'license_id' => $license->id,
            'device_id' => 'dev-1',
            'activated_at' => now(),
        ]);

        return app(LicenseJwtService::class)->issue($license, 'dev-1', $account);
    }

    private function merchantForm(array $overrides = []): array
    {
        return array_merge([
            'key' => 'merchant',
            'name' => 'Merchant payment',
            'recipient_label' => 'Merchant number',
            'success_words' => "Ayaad u dirtay\n\n",
            'is_active' => '1',
            'steps' => [
                ['type' => 'dial', 'value' => '*805*{RECIPIENT}*{AMOUNT}*{PIN2}#'],
                ['type' => 'pin1', 'value' => ''],
            ],
        ], $overrides);
    }

    public function test_portal_creates_flow_and_phone_downloads_it(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/portal/ussd-flows/create')->assertOk()->assertSee('Load merchant example');
        $this->actingAs($admin)->post('/portal/ussd-flows', $this->merchantForm())
            ->assertRedirect('/portal/ussd-flows');
        $this->actingAs($admin)->get('/portal/ussd-flows')->assertOk()->assertSee('Merchant payment');

        $res = $this->withToken($this->token())->getJson('/api/v1/ussd-flows')->assertOk();
        $flow = $res->json('flows.0');
        $this->assertSame('merchant', $flow['key']);
        $this->assertSame([
            ['type' => 'dial', 'value' => '*805*{RECIPIENT}*{AMOUNT}*{PIN2}#'],
            ['type' => 'pin1', 'value' => null],
        ], $flow['steps']);
        $this->assertTrue($flow['needs_recipient']);
        $this->assertTrue($flow['needs_pin2']);
        $this->assertSame(['ayaad u dirtay'], $flow['success_words']);
        $this->assertSame(UssdFlow::catalogVersion(), $res->json('version'));
    }

    public function test_bank_transfer_flow_with_bank_pin_reaches_phones_as_pin2(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->get('/portal/ussd-flows/create')->assertOk()->assertSee('Load bank transfer example');
        $this->actingAs($admin)->post('/portal/ussd-flows', [
            'key' => 'bank-transfer',
            'name' => 'Bank transfer',
            'pin2_label' => 'Bank PIN',
            'is_active' => '1',
            'steps' => [
                ['type' => 'dial', 'value' => '*800#'],
                ['type' => 'pin1', 'value' => ''],
                ['type' => 'input', 'value' => '5'],
                ['type' => 'input', 'value' => '2'],
                ['type' => 'input', 'value' => '{AMOUNT}'],
                ['type' => 'confirm', 'value' => ''],
                ['type' => 'input', 'value' => '{BANK_PIN}'],
                ['type' => 'confirm', 'value' => ''],
            ],
        ])->assertSessionHasNoErrors()->assertRedirect('/portal/ussd-flows');

        $flow = $this->withToken($this->token())->getJson('/api/v1/ussd-flows')->assertOk()->json('flows.0');
        $this->assertSame('bank-transfer', $flow['key']);
        // Phones already in use only know {PIN2}: same value, other name.
        $this->assertSame(['type' => 'input', 'value' => '{PIN2}'], $flow['steps'][6]);
        $this->assertTrue($flow['needs_pin2']);
        $this->assertSame('Bank PIN', $flow['pin2_label']);
        $this->assertFalse($flow['needs_recipient']);
        // Saved as typed, so the admin sees {BANK_PIN} when editing.
        $this->assertSame('{BANK_PIN}', UssdFlow::query()->where('key', 'bank-transfer')->first()->steps[6]['value']);
    }

    public function test_bank_pin_works_inside_a_dial_code_too(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->post('/portal/ussd-flows', $this->merchantForm([
            'steps' => [
                ['type' => 'dial', 'value' => '*805*{RECIPIENT}*{AMOUNT}*{BANK_PIN}#'],
                ['type' => 'pin1', 'value' => ''],
            ],
        ]))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post('/portal/ussd-flows', $this->merchantForm([
            'key' => 'typo',
            'steps' => [
                ['type' => 'dial', 'value' => '*805*{AMOUNT}*{BANKPIN}#'],
                ['type' => 'pin1', 'value' => ''],
            ],
        ]))->assertSessionHasErrors('steps.0.value');
    }

    public function test_api_needs_token_and_hides_inactive_flows(): void
    {
        $this->getJson('/api/v1/ussd-flows')->assertStatus(401);
        UssdFlow::query()->create([
            'key' => 'off', 'name' => 'Off', 'is_active' => false,
            'steps' => [['type' => 'dial', 'value' => '*1*{AMOUNT}#'], ['type' => 'pin1', 'value' => null]],
        ]);
        $this->withToken($this->token())->getJson('/api/v1/ussd-flows')->assertOk()->assertJsonCount(0, 'flows');
    }

    public function test_heartbeat_reports_flows_version_that_changes_on_edit(): void
    {
        $token = $this->token();
        $beat = fn () => $this->withToken($token)->postJson('/api/v1/device/heartbeat', [
            'device_id' => 'dev-1', 'monitor_running' => true,
        ])->assertOk()->json('flows_version');
        $before = $beat();
        $flow = UssdFlow::query()->create([
            'key' => 'merchant', 'name' => 'Merchant', 'is_active' => true,
            'steps' => [['type' => 'dial', 'value' => '*805*{AMOUNT}#'], ['type' => 'pin1', 'value' => null]],
        ]);
        $after = $beat();
        $this->assertNotSame($before, $after);
        $flow->update(['name' => 'Merchant 2']);
        $this->assertNotSame($after, $beat());
    }

    public function test_rejects_unsafe_flows(): void
    {
        $admin = User::factory()->create();
        $post = fn (array $o) => $this->actingAs($admin)->post('/portal/ussd-flows', $this->merchantForm($o));

        $post(['steps' => [['type' => 'pin1'], ['type' => 'dial', 'value' => '*805*{AMOUNT}#']]])
            ->assertSessionHasErrors(['steps.0.type', 'steps.1.type']);
        $post(['steps' => [['type' => 'dial', 'value' => '*805*{AMOUNT}#'], ['type' => 'input', 'value' => '1']]])
            ->assertSessionHasErrors('steps.1.type');
        $post(['steps' => [['type' => 'dial', 'value' => '*805*{MONEY}#'], ['type' => 'pin1']]])
            ->assertSessionHasErrors('steps.0.value');
        $post(['steps' => [['type' => 'dial', 'value' => '*805*1#'], ['type' => 'pin1']]])
            ->assertSessionHasErrors('steps');
        $post(['sms_words' => 'u sariftay'])->assertSessionHasErrors('sms_words');
        $post(['key' => 'phone'])->assertSessionHasErrors('key');
        $this->assertSame(0, UssdFlow::query()->count());
    }

    public function test_edit_keeps_key(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin)->post('/portal/ussd-flows', $this->merchantForm());
        $flow = UssdFlow::query()->firstOrFail();
        $this->actingAs($admin)->get("/portal/ussd-flows/{$flow->id}/edit")->assertOk()->assertSee('merchant');
        $this->actingAs($admin)->put("/portal/ussd-flows/{$flow->id}", $this->merchantForm(['key' => 'other', 'name' => 'Pay']))
            ->assertRedirect('/portal/ussd-flows');
        $flow->refresh();
        $this->assertSame('merchant', $flow->key);
        $this->assertSame('Pay', $flow->name);
    }
}
