<?php

namespace App\Models;

use App\Models\Concerns\BelongsToShop;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OperationalSchedule extends Model
{
    use BelongsToShop;
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'capacity' => 'integer',
            'is_open' => 'boolean',
        ];
    }

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }
}