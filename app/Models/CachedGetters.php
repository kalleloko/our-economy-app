<?php

namespace App\Models;

use Illuminate\Contracts\Support\Arrayable;

trait CachedGetters
{
    public static function findCached(int|array|Arrayable $id, array|string $relations = [])
    {
        if (is_array($id) || $id instanceof Arrayable) {
            sort($id);
            $all = cache()->rememberForever(
                get_called_class() . implode('-', $id),
                fn () => static::with($relations)->whereIn((new static)->getKeyname(), (array) $id)->get()
            );
            if (is_a($all, static::class)) {
                $all = collect([$all]);
            }
            $all->each(
                fn ($model) => cache()->rememberForever(
                    get_called_class() . $model->getKey(),
                    fn () => $model
                )
            );
            return $all;
        }
        return cache()->rememberForever(
            get_called_class() . $id,
            fn () => static::with($relations)->find($id)
        );
    }
}
