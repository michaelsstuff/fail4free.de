<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'label', 'value', 'note', 'sort_order'])]
class Link extends Model
{
    public function typeLabel(): string
    {
        return match ($this->type) {
            'teamspeak' => 'TeamSpeak',
            'discord' => 'Discord',
            default => 'Sonstiges',
        };
    }

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }
}
