<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class UssdFlow extends Model
{
    public const STEP_TYPES = [
        'dial' => 'Dial code',
        'pin1' => 'Type PIN1 (wallet PIN)',
        'pin2' => 'Type PIN2 / bank PIN',
        'input' => 'Type text / menu number',
        'confirm' => 'Answer "Haa" (1)',
    ];

    /** {BANK_PIN} is another name for {PIN2} (the app's engine calls PIN2 that). */
    public const PLACEHOLDERS = ['{RECIPIENT}', '{AMOUNT}', '{PIN}', '{PIN2}', '{BANK_PIN}'];

    /** Built into the app — a portal flow can't take these keys. */
    public const RESERVED_KEYS = ['bank', 'phone'];

    protected $fillable = [
        'key',
        'name',
        'description',
        'steps',
        'recipient_label',
        'pin2_label',
        'success_words',
        'failure_words',
        'sms_words',
        'limit_words',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** One phrase per line → trimmed, lower-case, no blanks. */
    public static function wordList(?string $text): array
    {
        $lines = preg_split('/\R/', (string) $text) ?: [];

        return array_values(array_filter(array_map(
            fn (string $l) => mb_strtolower(trim($l)),
            $lines,
        ), fn (string $l) => $l !== ''));
    }

    public function usesPlaceholder(string $placeholder): bool
    {
        foreach ($this->steps ?? [] as $step) {
            if (str_contains((string) ($step['value'] ?? ''), $placeholder)) {
                return true;
            }
        }

        return false;
    }

    public function needsPin2(): bool
    {
        return $this->usesPlaceholder('{PIN2}') || $this->usesPlaceholder('{BANK_PIN}')
            || collect($this->steps ?? [])->contains(fn ($s) => ($s['type'] ?? '') === 'pin2');
    }

    /** Lines as the phone runs them (same format as the app's built-in templates). */
    public function previewLines(): array
    {
        return array_map(fn (array $s) => match ($s['type'] ?? '') {
            'pin1' => '{PIN}',
            'pin2' => '{PIN2}',
            'confirm' => '1',
            default => (string) ($s['value'] ?? ''),
        }, $this->steps ?? []);
    }

    public function toApi(): array
    {
        return [
            'key' => $this->key,
            'name' => $this->name,
            'description' => $this->description,
            // Phones up to 1.4.5 only know {PIN2}; it is the same value as {BANK_PIN}.
            'steps' => array_map(fn (array $s) => [
                'type' => $s['type'],
                'value' => isset($s['value']) ? str_replace('{BANK_PIN}', '{PIN2}', $s['value']) : null,
            ], $this->steps ?? []),
            'needs_recipient' => $this->usesPlaceholder('{RECIPIENT}'),
            'recipient_label' => $this->recipient_label ?: 'Recipient',
            'needs_pin2' => $this->needsPin2(),
            'pin2_label' => $this->pin2_label ?: 'PIN2',
            'success_words' => self::wordList($this->success_words),
            'failure_words' => self::wordList($this->failure_words),
            'sms_words' => self::wordList($this->sms_words),
            'limit_words' => self::wordList($this->limit_words),
        ];
    }

    /** Active flows as sent to phones. */
    public static function catalog(): array
    {
        return self::query()->active()->get()->map->toApi()->all();
    }

    /** Changes whenever anything a phone would download changes. */
    public static function catalogVersion(): string
    {
        return substr(sha1(json_encode(self::catalog())), 0, 16);
    }
}
