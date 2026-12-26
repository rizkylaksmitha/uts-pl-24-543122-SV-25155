<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'location',
        'event_date',
        'quota',
        'price',
    ];

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** Hari terakhir mendaftar adalah H-1. Sejak hari acara (WIB), ditutup. */
    public function pendaftaranDibuka(): bool
    {
        return Carbon::now('Asia/Jakarta')->toDateString() < Carbon::parse($this->event_date)->toDateString();
    }
}