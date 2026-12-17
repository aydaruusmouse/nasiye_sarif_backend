<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\UssdFlow;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * "USSD flows": transfer automations built here and downloaded by every phone, so a new Telesom
 * code (e.g. merchant *805*) needs no app release.
 */
class UssdFlowController extends Controller
{
    public function index(): View
    {
        return view('portal.ussd-flows.index', [
            'flows' => UssdFlow::query()->orderBy('sort_order')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('portal.ussd-flows.form', ['flow' => new UssdFlow([
            'is_active' => true,
            'steps' => [['type' => 'dial', 'value' => ''], ['type' => 'pin1', 'value' => null]],
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $flow = UssdFlow::query()->create($this->validated($request, null));

        return redirect()->route('portal.ussd-flows.index')
            ->with('status', "Flow “{$flow->name}” saved — phones pick it up with their next report.");
    }

    public function edit(UssdFlow $ussdFlow): View
    {
        return view('portal.ussd-flows.form', ['flow' => $ussdFlow]);
    }

    public function update(Request $request, UssdFlow $ussdFlow): RedirectResponse
    {
        $ussdFlow->update($this->validated($request, $ussdFlow));

        return redirect()->route('portal.ussd-flows.index')
            ->with('status', "Flow “{$ussdFlow->name}” updated — phones pick it up with their next report.");
    }

    public function toggleActive(UssdFlow $ussdFlow): RedirectResponse
    {
        $ussdFlow->update(['is_active' => ! $ussdFlow->is_active]);

        return back()->with('status', $ussdFlow->is_active
            ? "“{$ussdFlow->name}” is on."
            : "“{$ussdFlow->name}” is off — phones using it stop sending until another method is chosen.");
    }

    public function destroy(UssdFlow $ussdFlow): RedirectResponse
    {
        $name = $ussdFlow->name;
        $ussdFlow->delete();

        return redirect()->route('portal.ussd-flows.index')
            ->with('status', "Flow “{$name}” deleted.");
    }

    private function validated(Request $request, ?UssdFlow $existing): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:255'],
            'recipient_label' => ['nullable', 'string', 'max:40'],
            'pin2_label' => ['nullable', 'string', 'max:40'],
            'success_words' => ['nullable', 'string', 'max:2000'],
            'failure_words' => ['nullable', 'string', 'max:2000'],
            'sms_words' => ['nullable', 'string', 'max:2000'],
            'limit_words' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'steps' => ['required', 'array', 'min:2', 'max:15'],
            'steps.*.type' => ['required', Rule::in(array_keys(UssdFlow::STEP_TYPES))],
            'steps.*.value' => ['nullable', 'string', 'max:120'],
        ];
        if ($existing === null) {
            // The key is what phones store as their chosen method — fixed once created.
            $rules['key'] = [
                'required', 'string', 'regex:/^[a-z0-9][a-z0-9_-]{1,39}$/',
                Rule::notIn(UssdFlow::RESERVED_KEYS), 'unique:ussd_flows,key',
            ];
        }
        $data = $request->validate($rules, [
            'key.regex' => 'Use 2–40 lower-case letters, digits, - or _ (e.g. merchant).',
            'key.not_in' => '“bank” and “phone” are the app’s built-in methods.',
        ]);

        $steps = $this->checkSteps($data['steps']);
        $sms = (string) ($data['sms_words'] ?? '');
        foreach (UssdFlow::wordList($sms) as $word) {
            // The incoming deposit SMS says "u sariftay" — treating it as a receipt would mark
            // unsent transfers as sent.
            if (str_contains($word, 'sariftay')) {
                throw ValidationException::withMessages([
                    'sms_words' => '“sariftay” is in the deposit SMS, not a transfer receipt.',
                ]);
            }
        }

        $out = [
            'name' => trim($data['name']),
            'description' => $data['description'] ?? null,
            'recipient_label' => $data['recipient_label'] ?? null,
            'pin2_label' => $data['pin2_label'] ?? null,
            'success_words' => $data['success_words'] ?? null,
            'failure_words' => $data['failure_words'] ?? null,
            'sms_words' => $sms ?: null,
            'limit_words' => $data['limit_words'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'steps' => $steps,
        ];
        if (isset($data['key'])) {
            $out['key'] = $data['key'];
        }

        return $out;
    }

    /**
     * Shape the phone's send engine supports: one dial code first, then the PIN its popup asks
     * for, then menu answers. Only known placeholders.
     */
    private function checkSteps(array $raw): array
    {
        $steps = [];
        $errors = [];
        foreach (array_values($raw) as $i => $s) {
            $type = $s['type'];
            $value = trim((string) ($s['value'] ?? ''));
            $n = $i + 1;
            if (in_array($type, ['dial', 'input'], true) && $value === '') {
                $errors["steps.$i.value"] = "Step $n needs a value.";
            }
            if ($type === 'dial' && $i !== 0) {
                $errors["steps.$i.type"] = "Step $n: only the first step can dial a code.";
            }
            if ($type === 'dial' && $value !== '' && ! preg_match('/^\*[0-9*#{}A-Z_]*#$/', $value)) {
                $errors["steps.$i.value"] = "Step $n: a dial code starts with * and ends with # (e.g. *805*{RECIPIENT}*{AMOUNT}*{PIN2}#).";
            }
            if ($type === 'input' && $value !== '' && ! preg_match('/^[0-9.{}A-Z_]+$/', $value)) {
                $errors["steps.$i.value"] = "Step $n: type digits or a placeholder only.";
            }
            preg_match_all('/\{[^}]*\}/', $value, $m);
            foreach ($m[0] as $ph) {
                if (! in_array($ph, UssdFlow::PLACEHOLDERS, true)) {
                    $errors["steps.$i.value"] = "Step $n: unknown placeholder $ph. Use ".implode(' ', UssdFlow::PLACEHOLDERS).'.';
                }
            }
            $steps[] = [
                'type' => $type,
                'value' => in_array($type, ['dial', 'input'], true) ? $value : null,
            ];
        }
        if (($steps[0]['type'] ?? '') !== 'dial') {
            $errors['steps.0.type'] = 'Step 1 must dial the USSD code.';
        }
        if (! in_array($steps[1]['type'] ?? '', ['pin1', 'pin2'], true)) {
            // The app types the popup PIN the moment the code opens; it must know which one.
            $errors['steps.1.type'] = 'Step 2 must be the PIN the popup asks for (PIN1 or PIN2).';
        }
        $usesAmount = collect($steps)->contains(fn ($s) => str_contains((string) $s['value'], '{AMOUNT}'));
        if (! $usesAmount) {
            $errors['steps'] = 'One step must contain {AMOUNT}.';
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $steps;
    }
}
