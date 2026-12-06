<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Warehouse extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function user(){
        return $this->belongsTo(User::class, 'creater_id');
    }
    public function products() {
        return $this->belongsToMany(Product::class, 'product_warehouse')
                    ->withPivot('stock');
    }

    /**
     * IDs of warehouses that represent the Shop / Showroom (displayed on Product Catalog).
     */
    public static function shopIds(): array
    {
        $ids = static::where('warehouse_name', 'like', '%Shop%')
            ->orWhere('warehouse_name', 'like', '%Showroom%')
            ->pluck('id')
            ->toArray();

        return !empty($ids) ? $ids : [1];
    }
}
