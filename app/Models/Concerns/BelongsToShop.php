<?php

namespace App\Models\Concerns;

use App\Services\ShopContext;
use Illuminate\Database\Eloquent\Builder;
use LogicException;

trait BelongsToShop
{
    protected static function bootBelongsToShop(): void
    {
        static::addGlobalScope('shop', function (Builder $query) {
            $shopId = app(ShopContext::class)->id;

            if ($shopId === null) {
                $query->whereRaw('1 = 0');

                return;
            }

            $query->where(
                $query->getModel()->qualifyColumn('shop_id'),
                $shopId
            );
        });

        static::creating(function ($model) {
            $shopId = app(ShopContext::class)->id;

            if ($shopId === null) {
                throw new LogicException(
                    'Konteks gerai wajib ditetapkan sebelum membuat data.'
                );
            }

            if (
                $model->shop_id !== null
                && (int) $model->shop_id !== $shopId
            ) {
                throw new LogicException(
                    'Gerai data tidak sesuai dengan konteks aktif.'
                );
            }

            $model->shop_id = $shopId;
        });
    }
}