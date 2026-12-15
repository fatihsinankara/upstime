<?php

namespace App\Http\Requests\Admin;

use App\Enums\ChannelType;
use App\Models\NotificationChannel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class NotificationChannelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** The channel being edited, if any. */
    public function channel(): ?NotificationChannel
    {
        $channel = $this->route('channel');

        return $channel instanceof NotificationChannel ? $channel : null;
    }

    /** The channel type: fixed when editing, submitted when creating. */
    public function type(): ?ChannelType
    {
        return $this->channel()?->type ?? ChannelType::tryFrom((string) $this->input('type'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        // On edit, secrets may be left blank to keep the stored value.
        $secret = $this->channel() ? ['nullable'] : ['required'];

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            'config' => ['required', 'array'],
        ];

        if (! $this->channel()) {
            $rules['type'] = ['required', Rule::enum(ChannelType::class)];
        }

        return $rules + match ($this->type()) {
            ChannelType::Mail => [
                'config.to' => ['required', 'string', 'max:1000', function (string $attribute, mixed $value, \Closure $fail) {
                    $addresses = array_filter(array_map('trim', explode(',', (string) $value)));

                    if ($addresses === [] || collect($addresses)->contains(fn ($a) => filter_var($a, FILTER_VALIDATE_EMAIL) === false)) {
                        $fail(__('admin.validation.emails'));
                    }
                }],
            ],
            ChannelType::Telegram => [
                'config.bot_token' => [...$secret, 'string', 'max:255', 'regex:/^\d+:[A-Za-z0-9_-]+$/'],
                'config.chat_id' => ['required', 'string', 'max:100', 'regex:/^(-?\d+|@[A-Za-z0-9_]+)$/'],
            ],
            ChannelType::Webhook => [
                'config.url' => [...$secret, 'string', 'max:2048', 'url:http,https'],
            ],
            default => [],
        };
    }

    /**
     * Config to store, merged over the existing one so blank secrets are kept.
     *
     * @return array<string, mixed>
     */
    public function config(): array
    {
        $type = $this->type();
        $input = (array) $this->validated('config', []);
        $existing = $this->channel()?->config ?? [];

        $config = [];

        foreach ($type->configKeys() as $key) {
            $value = $input[$key] ?? null;
            $config[$key] = filled($value) ? trim((string) $value) : ($existing[$key] ?? null);
        }

        if ($type === ChannelType::Mail) {
            $config['to'] = implode(', ', array_filter(array_map('trim', explode(',', (string) $config['to']))));
        }

        return $config;
    }
}
