<?php

namespace App\Filament\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * An initial drawn here. Filament's default asks an outside service for the
 * picture, which would send staff names to it.
 */
class InitialsAvatar implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $initial = e(mb_strtoupper(mb_substr(trim(Filament::getNameForDefaultAvatar($record)), 0, 1)));

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="#0d141a"/>'
            .'<text x="20" y="26" text-anchor="middle" font-family="Arial,sans-serif" font-size="18" fill="#fff">'.$initial.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
