<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use HasFactory, LogsActivity;

    protected $fillable = [
        'amount',
        'statement',
        'expense_date',
        'notes',
    ];

    protected $casts = [
        'amount'       => 'float',
        'expense_date' => 'date',
    ];
}
