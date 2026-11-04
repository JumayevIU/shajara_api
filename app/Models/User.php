<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'tg_id', 'first_name', 'username', 'photo_url',
    'profile_first_name', 'last_name', 'patronymic', 'gender',
    'birth_year', 'birth_place', 'profile_filled_at',
])]
class User extends Model
{
    public function member()
    {
        return $this->hasOne(TreeMember::class);
    }

    /** Profil to'ldirilganmi? */
    public function hasProfile(): bool
    {
        return $this->profile_filled_at !== null && $this->profile_first_name !== null;
    }

    /** GET /api/me dagi profile obyekti (to'ldirilmagan bo'lsa null). */
    public function profileArray(): ?array
    {
        if (! $this->hasProfile()) {
            return null;
        }

        return [
            'first_name' => $this->profile_first_name,
            'last_name' => $this->last_name,
            'patronymic' => $this->patronymic,
            'g' => $this->gender,
            'by' => $this->birth_year,
            'birth_place' => $this->birth_place,
        ];
    }

    /** Ko'rsatiladigan ism: profil bo'lsa "Ism Familiya", aks holda Telegram ismi. */
    public function displayName(): string
    {
        if ($this->hasProfile()) {
            return trim($this->profile_first_name.' '.($this->last_name ?? ''));
        }

        return $this->first_name ?? '—';
    }
}
