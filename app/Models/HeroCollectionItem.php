<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HeroCollectionItem extends Model
{
    protected $fillable = [
        'hero_collection_id',
        'item_id',
        'sort_order',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(HeroCollection::class, 'hero_collection_id');
    }
}
