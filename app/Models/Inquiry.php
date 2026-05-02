<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inquiry extends Model
{
    protected $fillable = [
        'reference_number',
        'name',
        'email',
        'category',
        'subject',
        'message',
        'status',
    ];

    protected $attributes = [
        'status' => 'pending',
    ];
}
