<?php

namespace App\Models;

use App\Enums\ProfileProductSource;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

class ProfileProduct extends Pivot
{
    use HasUuids;

    protected $table = 'profile_products';

    public $incrementing = true;

    protected $fillable = [
        'profile_id',
        'product_id',
        'fecha_adquisicion',
        'monto',
        'payment_reference',
        'source',
        'registered_by_user_id',
        'notes',
    ];

    protected $casts = [
        'fecha_adquisicion' => 'date',
        'monto' => 'decimal:2',
        'source' => ProfileProductSource::class,
    ];

    /**
     * @return BelongsTo<Profile, $this>
     */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by_user_id');
    }
}
