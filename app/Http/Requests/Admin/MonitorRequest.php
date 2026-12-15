<?php

namespace App\Http\Requests\Admin;

use App\Enums\KeywordMode;
use App\Enums\MonitorType;
use App\Enums\TagColor;
use App\Models\Tag;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class MonitorRequest extends FormRequest
{
    public const METHODS = ['GET', 'HEAD', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'];

    /** Hostname (RFC 1123) or IP literal; no scheme, path or shell characters. */
    private const HOST_PATTERN = '/^(?=.{1,253}$)[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?(\.[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?)*$/i';

    public function authorize(): bool
    {
        return true;
    }

    public function type(): ?MonitorType
    {
        return MonitorType::tryFrom((string) $this->input('type'));
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $type = $this->type();
        $heartbeat = $type === MonitorType::Heartbeat;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'group_id' => ['nullable', 'integer', 'exists:groups,id'],
            'type' => ['required', Rule::enum(MonitorType::class)],
            'interval_seconds' => ['required', 'integer', 'min:30', 'max:86400'],
            'timeout' => [$heartbeat ? 'nullable' : 'required', 'integer', 'min:1', 'max:120'],
            'retries' => [$heartbeat ? 'nullable' : 'required', 'integer', 'min:0', 'max:10'],
            'is_active' => ['sometimes', 'boolean'],
            'is_public' => ['sometimes', 'boolean'],
            'notify' => ['sometimes', 'boolean'],
            'tags' => ['nullable', 'array', 'max:50'],
            'tags.*' => ['integer', 'exists:tags,id'],
            'new_tags' => ['nullable', 'array', 'max:20'],
            'new_tags.*.name' => ['required', 'string', 'max:50'],
            'new_tags.*.color' => ['nullable', Rule::enum(TagColor::class)],
        ];

        return $rules + match ($type) {
            MonitorType::Http, MonitorType::Keyword => $this->webRules($type),
            MonitorType::Ping => ['target' => $this->hostRules()],
            MonitorType::Tcp => [
                'target' => $this->hostRules(),
                'port' => ['required', 'integer', 'between:1,65535'],
            ],
            MonitorType::Ssl => [
                'target' => $this->hostRules(),
                'ssl_warn_days' => ['required', 'integer', 'between:1,365'],
            ],
            MonitorType::Heartbeat => [
                'heartbeat_grace' => ['required', 'integer', 'min:0', 'max:86400'],
            ],
            default => [],
        };
    }

    /** @return array<string, mixed> */
    private function webRules(MonitorType $type): array
    {
        $rules = [
            'target' => ['required', 'string', 'max:2048', 'url:http,https'],
            'method' => ['required', Rule::in(self::METHODS)],
            'expected_status' => ['required', 'string', 'max:50', 'regex:/^[1-5]\d{2}(-[1-5]\d{2})?(\s*,\s*[1-5]\d{2}(-[1-5]\d{2})?)*$/'],
            'headers' => ['nullable', 'array', 'max:30'],
            'headers.*.key' => ['nullable', 'string', 'max:255', "regex:/^[A-Za-z0-9!#$%&'*+.^_`|~-]+$/"],
            'headers.*.value' => ['nullable', 'string', 'max:2000'],
            'body' => ['nullable', 'string', 'max:10000'],
            'verify_ssl' => ['sometimes', 'boolean'],
            'follow_redirects' => ['sometimes', 'boolean'],
        ];

        if ($type === MonitorType::Keyword) {
            $rules['keyword'] = ['required', 'string', 'max:255'];
            $rules['keyword_mode'] = ['required', Rule::enum(KeywordMode::class)];
        }

        return $rules;
    }

    /** @return array<int, mixed> */
    private function hostRules(): array
    {
        return [
            'required', 'string', 'max:253',
            function (string $attribute, mixed $value, \Closure $fail) {
                $value = (string) $value;
                $valid = filter_var($value, FILTER_VALIDATE_IP) !== false
                    || preg_match(self::HOST_PATTERN, $value) === 1;

                if (! $valid) {
                    $fail(__('admin.validation.host'));
                }
            },
        ];
    }

    /**
     * Attributes to persist on the monitor, normalised for the chosen type.
     *
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        $data = $this->validated();
        $type = MonitorType::from($data['type']);

        $payload = Arr::only($data, ['name', 'description', 'group_id', 'type', 'interval_seconds']);
        $payload += [
            'timeout' => $data['timeout'] ?? config('upstime.checks.default_timeout'),
            'retries' => $data['retries'] ?? config('upstime.checks.default_retries'),
            'is_active' => $this->boolean('is_active', true),
            'is_public' => $this->boolean('is_public', true),
            'notify' => $this->boolean('notify', true),
            'group_id' => $data['group_id'] ?? null,
            'description' => $data['description'] ?? null,
            // Reset type-specific columns, then fill the ones that apply.
            'target' => null,
            'port' => null,
            'headers' => null,
            'body' => null,
            'keyword' => null,
        ];

        if (in_array($type, [MonitorType::Http, MonitorType::Keyword], true)) {
            $headers = collect($data['headers'] ?? [])
                ->filter(fn ($row) => filled($row['key'] ?? null))
                ->mapWithKeys(fn ($row) => [trim($row['key']) => (string) ($row['value'] ?? '')])
                ->all();

            $payload = array_merge($payload, [
                'target' => $data['target'],
                'method' => $data['method'],
                'expected_status' => preg_replace('/\s+/', '', $data['expected_status']),
                'headers' => $headers ?: null,
                'body' => $data['body'] ?? null,
                'verify_ssl' => $this->boolean('verify_ssl', true),
                'follow_redirects' => $this->boolean('follow_redirects', true),
            ]);

            if ($type === MonitorType::Keyword) {
                $payload['keyword'] = $data['keyword'];
                $payload['keyword_mode'] = $data['keyword_mode'];
            }
        }

        if (in_array($type, [MonitorType::Ping, MonitorType::Tcp, MonitorType::Ssl], true)) {
            $payload['target'] = $data['target'];
        }

        if ($type === MonitorType::Tcp) {
            $payload['port'] = (int) $data['port'];
        }

        if ($type === MonitorType::Ssl) {
            $payload['ssl_warn_days'] = (int) $data['ssl_warn_days'];
        }

        if ($type === MonitorType::Heartbeat) {
            $payload['heartbeat_grace'] = (int) $data['heartbeat_grace'];
        }

        return $payload;
    }

    /**
     * Resolve the submitted tags to ids: existing selections plus inline new
     * tags, which reuse a tag with the same name (case-insensitive) or are created.
     *
     * @return array<int, int>
     */
    public function tagIds(): array
    {
        $ids = array_map('intval', $this->validated('tags') ?? []);

        foreach ($this->validated('new_tags') ?? [] as $row) {
            $name = trim($row['name']);

            $tag = Tag::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
                ?? Tag::create([
                    'name' => $name,
                    'color' => $row['color'] ?? TagColor::Gray->value,
                    'sort_order' => (int) Tag::max('sort_order') + 1,
                ]);

            $ids[] = $tag->id;
        }

        return array_values(array_unique($ids));
    }
}
