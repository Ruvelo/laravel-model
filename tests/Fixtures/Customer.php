<?php

declare(strict_types=1);

namespace Ruvelo\Model\Tests\Fixtures;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Ruvelo\Model\Model;

class Customer extends Model
{
    protected $hidden = ['api_token'];

    protected $casts = ['vip' => 'boolean'];

    protected function casts()
    {
        return [
            'orders' => 'integer',
            'joined_at' => 'datetime',
            'birthday' => 'date:Y-m-d',
            'renews_at' => 'immutable_datetime',
            'seen_at' => 'timestamp',
            'balance' => 'decimal:2',
            'status' => Status::class,
            'size' => Size::class,
            'tags' => 'collection',
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value === null ? null : ucwords($value),
            set: fn ($value) => strtolower($value),
        );
    }

    protected function fullAddress(): Attribute
    {
        return Attribute::make(
            get: fn ($value, array $attributes) => trim(($attributes['street'] ?? '').', '.($attributes['city'] ?? ''), ', '),
            set: fn ($value) => ['street' => $value[0], 'city' => $value[1]],
        );
    }

    public function getInitialsAttribute()
    {
        return strtoupper(substr((string) ($this->attributes['name'] ?? ''), 0, 1));
    }
}
