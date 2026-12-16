<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Certificate extends Model
{
    protected $fillable = ['title', 'url', 'issued_on', 'granted_by'];

    protected $casts = ['issued_on' => 'date'];
}
