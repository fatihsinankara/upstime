<?php

namespace App\Enums;

enum KeywordMode: string
{
    case Contains = 'contains';
    case NotContains = 'not_contains';

    public function label(): string
    {
        return __('common.keyword_modes.'.$this->value);
    }
}
