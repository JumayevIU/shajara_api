<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tree_id', 'user_id', 'person_id', 'role'])]
class TreeMember extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function tree()
    {
        return $this->belongsTo(Tree::class);
    }

    /** Daraxtni tahrirlay oladimi (owner yoki editor). */
    public function canEdit(): bool
    {
        return in_array($this->role, ['owner', 'editor'], true);
    }
}
