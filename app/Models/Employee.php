<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'name',
        'job_title',
        'salary',
        'phone',
        'notes',
        'status',
    ];
}
