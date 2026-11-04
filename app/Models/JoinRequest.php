<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['tree_id', 'user_id', 'person_id', 'status', 'decided_by', 'decided_at'])]
class JoinRequest extends Model
{
    public function tree()
    {
        return $this->belongsTo(Tree::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
