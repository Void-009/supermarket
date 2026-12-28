<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Item extends Model
{
    use HasFactory;

    protected $fillable = [
        'pos_item_id', 'parent_item_number', 'category_id', 'name', 'display_name',
        'slug', 'description', 'cost_price', 'selling_price',
        'discount_percentage', 'discount_is_active', 'discount_starts_at', 'discount_ends_at',
        'promo_price', 'promo_start_at', 'promo_end_at',
        'quantity', 'unit_quantity', 'unit_quantity_override',
        'image_url', 'is_visible_online', 'is_bulky', 'is_admin_favorite', 'stock_status',
        'last_modified', 'last_synced_at', 'pos_inactive', 'pos_missing_since', 'hidden_by_admin',
        'owned_by_pos',
    ];

    /**
     * own_image_url is the image actually stored on this row (before any
     * parent fallback). It is exposed so admin editors never persist an
     * inherited image onto a variation by accident.
     */
    protected $appends = ['own_image_url'];

    protected function casts(): array
    {
        return [
            'cost_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'discount_percentage' => 'decimal:2',
            'discount_is_active' => 'boolean',
            'discount_starts_at' => 'datetime',
            'discount_ends_at' => 'datetime',
            'promo_price' => 'decimal:2',
            'promo_start_at' => 'datetime',
            'promo_end_at' => 'datetime',
            'last_modified' => 'datetime',
            'last_synced_at' => 'datetime',
            'pos_missing_since' => 'datetime',
            'pos_inactive' => 'boolean',
            'hidden_by_admin' => 'boolean',
            'owned_by_pos' => 'boolean',
            'is_visible_online' => 'boolean',
            'is_bulky' => 'boolean',
            'is_admin_favorite' => 'boolean',
            'quantity' => 'integer',
            'unit_quantity' => 'integer',
            'unit_quantity_override' => 'integer',
        ];
    }

    protected static function boot(): void
    {
        parent::boot();
        static::creating(function (Item $item) {
            if (empty($item->slug)) {
                $item->slug = Str::slug($item->name);
            }
        });
        static::updating(function (Item $item) {
            if ($item->isDirty('name') && empty($item->slug)) {
                $item->slug = Str::slug($item->name);
            }
        });
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible_online', true)
            ->where('hidden_by_admin', false)
            ->whereNull('pos_missing_since')
            ->whereIn('category_id', Category::activeCategoryTreeIds());
    }

    /**
     * Whether this item may be shown on the storefront at all.
     *
     * Requires the item to be marked visible AND its category (including the
     * whole ancestor chain) to be active / not soft-deleted. This mirrors the
     * `visible()` scope for already-loaded models.
     */
    public function visibleInStore(): bool
    {
        if (! $this->is_visible_online || $this->hidden_by_admin || $this->pos_missing_since) {
            return false;
        }

        return in_array((int) $this->category_id, Category::activeCategoryTreeIds(), true);
    }

    /**
     * Items that have no image of their own AND cannot borrow one from their
     * parent. This matches the effective image logic in getImageUrlAttribute():
     * variations fall back to the parent's image, so a variation only counts
     * as missing when the parent has no image either.
     */
    /**
     * Customer lists: pictured items stay in their normal order, and items
     * with no photo of their own sink to the bottom, even when they are new.
     */
    public function scopeOrderImagesFirst(Builder $query): Builder
    {
        $column = $query->getModel()->getTable().'.image_url';

        return $query->orderByRaw('CASE WHEN '.$column.' IS NULL OR TRIM('.$column.") = '' THEN 1 ELSE 0 END");
    }

    public function scopeWithoutImage(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $q) {
                $q->whereNull('image_url')->orWhere('image_url', '');
            })
            ->whereDoesntHave('parentItem', function (Builder $q) {
                $q->whereNotNull('image_url')->where('image_url', '!=', '');
            });
    }

    /**
     * Collapse runs of whitespace so "SAF  Instant" and "SAF Instant"
     * are the same string for search and POS name cleanup.
     */
    public static function collapseWhitespace(?string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');
    }

    public static function searchNeedle(?string $search): string
    {
        return mb_strtolower(static::collapseWhitespace($search));
    }

    public static function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    /**
     * SQL that lowercases a name and treats any run of spaces as one space.
     * MariaDB REGEXP_REPLACE is available on the shop servers.
     */
    public static function collapsedSql(string $column): string
    {
        return "LOWER(REGEXP_REPLACE(TRIM(COALESCE({$column}, '')), '[[:space:]]+', ' '))";
    }

    public function scopeSearchable(Builder $query, string $search): Builder
    {
        $needle = static::searchNeedle($search);
        if ($needle === '') {
            return $query;
        }

        $like = '%'.static::escapeLike($needle).'%';
        $table = $query->getModel()->getTable();
        $barcode = static::escapeLike(mb_strtolower(trim($search)));

        return $query->where(function (Builder $q) use ($like, $table, $barcode, $search) {
            $q->whereRaw(static::collapsedSql($table.'.name').' LIKE ?', [$like])
                ->orWhereRaw(static::collapsedSql($table.'.display_name').' LIKE ?', [$like])
                ->orWhereHas('barcodes', function (Builder $bq) use ($barcode, $search) {
                    $bq->where('barcode_value', 'like', '%'.$barcode.'%')
                        ->orWhere('barcode_value', 'like', '%'.$search.'%');
                })
                ->orWhereHas('variations', function (Builder $vq) use ($like) {
                    $vq->visible()
                        ->where(function (Builder $inner) use ($like) {
                            $inner->whereRaw(static::collapsedSql('name').' LIKE ?', [$like])
                                ->orWhereRaw(static::collapsedSql('display_name').' LIKE ?', [$like]);
                        });
                });
        });
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function barcodes(): HasMany
    {
        return $this->hasMany(ItemBarcode::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ItemImage::class);
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ItemTranslation::class);
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->attributes['display_name'] ?? $this->attributes['name'];
    }

    /**
     * Effective image used for display. Variations automatically share their
     * parent's image unless they have their own image uploaded on the item page.
     */
    public function getImageUrlAttribute(?string $value): ?string
    {
        if (! empty($value)) {
            return $value;
        }

        if ($this->isVariation()) {
            $parent = $this->parentItem;
            if ($parent && ! empty($parent->getRawOriginal('image_url'))) {
                return $parent->getRawOriginal('image_url');
            }
        }

        return $value;
    }

    /**
     * The image stored directly on this item, ignoring the parent fallback.
     */
    public function getOwnImageUrlAttribute(): ?string
    {
        return $this->getRawOriginal('image_url');
    }

    public function parentItem(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'parent_item_number', 'pos_item_id');
    }

    public function isVariation(): bool
    {
        return ! empty($this->parent_item_number) || str_contains((string) $this->pos_item_id, '@');
    }

    /**
     * Effective sellable stock for the online shop.
     *
     * Variation rows come from the POS export with quantity 0 (per-variation
     * stock is not reported), so their availability follows the parent. Most
     * variations are a pack of several base units ("Quantity Unit Quantity"),
     * so a carton of 18 can only be sold when the parent still has 18 pieces.
     *
     * Pack tracking is behind the variation_pack_stock_enabled setting so the
     * shop can review the preview report before the rule goes live.
     */
    public function effectiveQuantity(): int
    {
        if ($this->isVariation() && ! static::packStockEnabled()) {
            $parent = $this->parentItem;

            return $parent ? max(0, (int) $parent->quantity) : max(0, (int) $this->quantity);
        }

        return $this->previewAvailableQuantity();
    }

    /**
     * The pack rule applied regardless of the feature flag. Used by the admin
     * preview so the shop can see what enabling the rule would do.
     */
    public function previewAvailableQuantity(): int
    {
        if (! $this->isVariation()) {
            return max(0, (int) $this->quantity);
        }

        $parent = $this->parentItem;
        if (! $parent) {
            return max(0, (int) $this->quantity);
        }

        $parentQuantity = max(0, (int) $parent->quantity);

        // A half-bundle or single piece is stocked in the parent's unit, so
        // dividing by the POS pack size would wrongly empty the shelf.
        if ($this->isSmallerUnitThanParent() || $this->packSize() <= 1) {
            return $parentQuantity;
        }

        return intdiv($parentQuantity, $this->packSize());
    }

    /**
     * How many base units make one pack, from the POS "Quantity Unit
     * Quantity" column. An admin override always wins, so a wrong till value
     * can be corrected without the sync overwriting it.
     */
    public function packSize(): int
    {
        $override = (int) ($this->unit_quantity_override ?? 0);

        if ($override > 0) {
            return $override;
        }

        return max(1, (int) $this->unit_quantity);
    }

    /**
     * A child can be smaller than the unit the parent is stocked in: a half
     * bundle, a single piece of a dinner set. There the POS pack size is in
     * pieces while the parent's quantity is in sets/bundles, so dividing would
     * wrongly empty the shelf. Both the cost and the selling price have to be
     * clearly below the parent's before we treat it as a smaller unit.
     */
    public function isSmallerUnitThanParent(): bool
    {
        if (! $this->isVariation()) {
            return false;
        }

        $parent = $this->parentItem;
        if (! $parent) {
            return false;
        }

        $parentCost = (float) $parent->cost_price;
        $parentSell = (float) $parent->selling_price;
        $childCost = (float) $this->cost_price;
        $childSell = (float) $this->selling_price;

        if ($parentCost <= 0 || $parentSell <= 0 || $childCost <= 0 || $childSell <= 0) {
            return false;
        }

        return $childCost < $parentCost * 0.8 && $childSell < $parentSell * 0.8;
    }

    /**
     * Maximum quantity a customer may put in the cart, or null when the item is
     * not quantity-tracked (variations before pack stock is enabled).
     */
    public function maxPurchasableQuantity(): ?int
    {
        if (! $this->isVariation()) {
            return max(0, (int) $this->quantity);
        }

        return static::packStockEnabled() ? $this->effectiveQuantity() : null;
    }

    protected static ?bool $packStockEnabledCache = null;

    /**
     * Whether variation availability follows the pack size. Cached per request
     * because this is checked for every card, variation and cart line.
     */
    public static function packStockEnabled(): bool
    {
        return static::$packStockEnabledCache ??= filter_var(
            Setting::get('variation_pack_stock_enabled', '0'),
            FILTER_VALIDATE_BOOL
        );
    }

    public static function forgetPackStockFlag(): void
    {
        static::$packStockEnabledCache = null;
    }

    public static function setPackStockEnabled(bool $enabled): void
    {
        Setting::set('variation_pack_stock_enabled', $enabled ? '1' : '0', 'shop');
        static::forgetPackStockFlag();
    }

    /**
     * Whether the item can be purchased right now in the online shop.
     */
    public function isPurchasableOnline(): bool
    {
        if ($this->pos_inactive || ! $this->visibleInStore()) {
            return false;
        }

        if ($this->isVariation()) {
            $parent = $this->parentItem;
            if ($parent && $parent->pos_inactive) {
                return false;
            }
        }

        return $this->effectiveQuantity() > 0;
    }

    /**
     * Customer-facing stock label. Variation rows keep a dummy till quantity,
     * so their stored stock_status is often out_of_stock even when the parent
     * still has enough units to sell a pack.
     */
    public function effectiveStockStatus(): string
    {
        return static::stockStatusForQuantity($this->effectiveQuantity());
    }

    public static function stockStatusForQuantity(int $quantity): string
    {
        if ($quantity <= 0) {
            return 'out_of_stock';
        }

        return $quantity < 5 ? 'low_stock' : 'in_stock';
    }

    public function scopeParents(Builder $query): Builder
    {
        return $query->whereNull('parent_item_number');
    }

    /**
     * Lowercased name stripped of everything except a-z and 0-9, so
     * "Gilaso Rice 50kg(Bag)", "Gilaso Rice 50kg (BAG)" and
     * "gilaso rice 50kg bag" all share one key.
     */
    public static function normalizedNameKey(?string $name): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $name));
    }

    /**
     * Identity key for "the same variation listed twice": same normalized
     * name AND same cost price. Selling price is deliberately excluded —
     * re-listed variations are routinely repriced, while the landing cost
     * stays stable. Cost alone is not enough (the POS reuses the same cost
     * across different pack sizes), so the name does the discriminating.
     */
    public static function variationGroupKey(Item $item): string
    {
        return static::normalizedNameKey($item->name)
            .'|'
            .number_format((float) $item->cost_price, 2, '.', '');
    }

    /**
     * Collapse sibling variations that are the same product listed twice.
     *
     * Pass ONLY the siblings of one parent (never the parent itself): a
     * parent and its child may share a name while being genuinely different
     * products (single can vs carton). Within the collection, rows sharing
     * a variationGroupKey() are reduced to a single winner: the newest
     * last_modified, then the highest id (the POS assigns ascending ids, so
     * the higher id is the re-created one). Tombstoned rows
     * (pos_missing_since set) are dropped entirely. When the caller intends
     * to show the parent or the currently-viewed item as well, it prepends
     * them AFTER this call so they can never be deduped away.
     */
    public static function dedupeVariations(Collection $variations): Collection
    {
        return $variations
            ->reject(fn (Item $v) => $v->pos_missing_since !== null)
            ->groupBy(fn (Item $v) => static::variationGroupKey($v))
            ->map(fn (Collection $group) => $group
                ->sortByDesc(fn (Item $v) => [
                    $v->last_modified?->timestamp ?? 0,
                    (int) $v->id,
                ])
                ->first())
            ->values();
    }

    /**
     * Label to show in variation pickers. If a variation has the same name as
     * its parent, append a pack/variant hint so the options are distinguishable.
     */
    public function variationPickerName(?self $parent = null): string
    {
        $name = $this->display_name;
        if (! $this->isVariation()) {
            return $name;
        }

        $parent = $parent ?: ($this->relationLoaded('parentItem') ? $this->parentItem : null);
        if (! $parent) {
            return $name;
        }

        $same = static::normalizedNameKey($name) === static::normalizedNameKey($parent->display_name);
        if (! $same) {
            return $name;
        }

        $units = $this->packSize();
        if ($units > 1) {
            return $name.' (Pack of '.$units.')';
        }

        return $name.' (Variant)';
    }

    public function posAliases(): HasMany
    {
        return $this->hasMany(PosItemAlias::class);
    }

    public function variations(): HasMany
    {
        return $this->hasMany(Item::class, 'parent_item_number', 'pos_item_id');
    }

    public function favoritedBy(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function discountCampaigns(): BelongsToMany
    {
        return $this->belongsToMany(DiscountCampaign::class, 'discount_campaign_items')
            ->withTimestamps();
    }

    public function scopeDiscounted($query)
    {
        return $query->where('discount_is_active', true)
            ->whereNotNull('discount_percentage')
            ->where(function ($q) {
                $q->whereNull('discount_starts_at')->orWhere('discount_starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('discount_ends_at')->orWhere('discount_ends_at', '>=', now());
            });
    }

    public function getDiscountPriceAttribute(): ?float
    {
        if (! $this->isDiscounted()) {
            return null;
        }

        return round((float) $this->selling_price * (1 - (float) $this->discount_percentage / 100), 2);
    }

    public function isDiscounted(): bool
    {
        if (! $this->discount_is_active || ! $this->discount_percentage) {
            return false;
        }
        if ($this->discount_starts_at && $this->discount_starts_at->isFuture()) {
            return false;
        }
        if ($this->discount_ends_at && $this->discount_ends_at->isPast()) {
            return false;
        }

        return true;
    }

    public function effectivePrice(): float
    {
        return (float) ($this->discount_price ?? $this->selling_price);
    }

    public function effectivePriceLabel(): string
    {
        return $this->isDiscounted() ? (string) $this->discount_price : (string) $this->selling_price;
    }

    /**
     * Text and photo used when this item is shared to WhatsApp.
     *
     * @return array{id: int, name: string, price: string, description: string, url: string, image: string}
     */
    public function whatsappSharePayload(): array
    {
        $description = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $this->description))) ?? '');
        if (mb_strlen($description) > 280) {
            $description = rtrim(mb_substr($description, 0, 277)).'...';
        }

        return [
            'id' => (int) $this->id,
            'name' => $this->display_name,
            'price' => '₦'.number_format($this->effectivePrice(), 2),
            'description' => $description,
            'url' => $this->slug ? route('shop.show', $this->slug) : '',
            'image' => $this->image_url ? asset('storage/'.$this->image_url) : '',
        ];
    }

    public function isFavoritedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->favoritedBy()->where('user_id', $user->id)->exists();
    }

    /**
     * Pseudo star rating derived from order volume (no review system).
     * Requires the 'orderItems' relation count to be loaded (withCount('orderItems')).
     */
    public function pseudoRating(): ?float
    {
        $count = (int) ($this->order_items_count ?? 0);

        return match (true) {
            $count >= 50 => 5.0,
            $count >= 20 => 4.5,
            $count >= 10 => 4.0,
            $count >= 5 => 3.5,
            $count >= 1 => 3.0,
            default => null,
        };
    }
}
