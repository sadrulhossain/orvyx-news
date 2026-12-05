<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** An advertisement placement. The keys are fixed (see KEYS); editors only change the creative and switch it on. */
#[Fillable(['image_url', 'link_url', 'alt', 'is_active'])]
class AdSlot extends Model
{
    /** Slot key => label. */
    public const KEYS = [
        'header_banner' => 'Header banner',
        'sidebar' => 'Sidebar',
        'in_article' => 'Inside articles',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
