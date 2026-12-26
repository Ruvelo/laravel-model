<p align="center">
  <a href="#moving-from-jenssegersmodel"><strong>Moving from jenssegers/model</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="#usage"><strong>Usage</strong></a> &nbsp;&nbsp;&nbsp;
  <a href="CHANGELOG.md"><strong>Changelog</strong></a>
</p>

<p align="center">
  <a href="https://github.com/Ruvelo/laravel-model/actions/workflows/tests.yml"><img src="https://github.com/Ruvelo/laravel-model/actions/workflows/tests.yml/badge.svg" alt="Tests"></a>
  <img src="https://img.shields.io/badge/Laravel-12%20%7C%2013-3d4eff" alt="Laravel 12 | 13">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-3d4eff" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/PHPStan-level%208-3d4eff" alt="PHPStan level 8">
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-3d4eff" alt="MIT license"></a>
</p>

# Laravel Model

Classes that work like Eloquent models, with no database behind them: for data from an API, a webhook, a form or a settings blob. Casts, accessors and mutators, hidden and visible attributes, fillable and guarded, `toArray()` and `toJson()`. It's what `jenssegers/model` does. That package stops at Laravel 12: it won't install on Laravel 13. This one is for Laravel 12 and 13, and needs nothing beyond `illuminate/support` and `illuminate/contracts`, which every Laravel app has.

Built to [the Ruvelo Five](https://ruvelo.github.io/#five): compact, correct, clear, complete, customisable.

## Quick start

```
composer require ruvelo/laravel-model
```

```php
use Illuminate\Database\Eloquent\Casts\Attribute;
use Ruvelo\Model\Model;

class Customer extends Model
{
    protected $fillable = ['name', 'email', 'vip', 'joined_at', 'status'];

    protected $hidden = ['api_token'];

    protected function casts()
    {
        return [
            'vip' => 'boolean',
            'joined_at' => 'datetime',
            'status' => CustomerStatus::class,
        ];
    }

    protected function name(): Attribute
    {
        return Attribute::make(get: fn ($value) => ucwords($value));
    }
}

$customer = new Customer($response->json());

$customer->name;          // "Ada Lovelace"
$customer->joined_at;     // a Carbon date
$customer->status;        // CustomerStatus::Active

return response()->json($customer);   // api_token left out
```

Coming from jenssegers/model? Swap the package; nothing else changes. See [Moving from jenssegers/model](#moving-from-jenssegersmodel).

## Usage

### Attributes

Fill a model through the constructor, `fill()` or `forceFill()`, and read and write attributes as properties or array keys:

```php
$customer = new Customer(['name' => 'ada']);
$customer->email = 'ada@example.com';
$customer['vip'] = true;

isset($customer->email);     // true
unset($customer['vip']);

$customer->getAttributes();  // the raw values
Customer::hydrate($rows);    // an array of models
$customer->replicate();      // a copy
```

### Casts

In `$casts` or a `casts()` method, as Eloquent has them:

| Cast | Read as |
|---|---|
| `integer`, `float`, `string`, `boolean` | That type |
| `array`, `json`, `object`, `collection` | Decoded JSON (the value is stored encoded) |
| `date`, `datetime`, `immutable_date`, `immutable_datetime` | A Carbon date, from a date, a timestamp, `Y-m-d`, `$dateFormat` or anything Carbon parses |
| `datetime:Y-m-d` (any format) | A Carbon date, written in that format by `toArray()` |
| `timestamp` | A Unix timestamp |
| `decimal:2` | A string with that many decimals |
| An enum class | That enum; set either the enum or its value |

In `toArray()` and `toJson()`, dates are ISO 8601 in UTC (override `serializeDate()` to change that), enums are their value, and collections are arrays.

### Accessors and mutators

Both styles work:

```php
protected function name(): Attribute
{
    return Attribute::make(
        get: fn ($value) => ucwords($value),
        set: fn ($value) => strtolower($value),
    );
}

public function getInitialsAttribute()
{
    return strtoupper($this->attributes['name'][0] ?? '');
}
```

A setter can set several attributes by returning an array. `Attribute::make()` comes from `illuminate/database`, which every Laravel app has; outside one, use the `get…Attribute()` style.

Accessors without an attribute behind them show up in `toArray()` once appended: `$appends = ['initials']`, or `$customer->append('initials')`.

### Arrays and JSON

`toArray()`, `toJson()`, `json_encode($model)` and `(string) $model` leave out `$hidden` (or keep only `$visible`), run accessors and casts, and add `$appends`. Change them per instance with `setHidden()`, `addHidden()`, `withHidden()`, `setVisible()`, `addVisible()`, `setAppends()` and `append()`.

### Mass assignment

`$fillable` and `$guarded` work as in Eloquent. A model with `$guarded = ['*']` and nothing fillable throws `MassAssignmentException` on `fill()`. `Model::unguard()`, `Model::reguard()` and `Model::unguarded(fn () => …)` lift the rules. Override `getFillable()` or `getGuarded()` to decide them at runtime.

## Moving from jenssegers/model

```
composer remove jenssegers/model
composer require ruvelo/laravel-model
```

That's all. `Jenssegers\Model\Model` and `Jenssegers\Model\MassAssignmentException` are still there, and a class extending `Jenssegers\Model\Model` behaves exactly as it did: the package runs jenssegers/model's own test suite against it.

For the newer Eloquent features, `casts()`, date, enum and decimal casts and `Attribute::make()` accessors, change a class's parent to `Ruvelo\Model\Model`, one class at a time. Nothing else in the class needs to change, except where it relied on what the new casts do differently (a `datetime` cast gave back the string; it now gives a date).

### What changed, on purpose

| | jenssegers/model | Now |
|---|---|---|
| Laravel 13 | Doesn't install | Supported |
| PHP 8.4 | A deprecation notice from `replicate()` | None |
| `getFillable()` and `getGuarded()` | Overriding them had no effect on `fill()` | Used by `fill()`, so they can be decided at runtime |
| `append()` | Missing | Adds accessors to the array form, as in Eloquent |
| `Model::unguarded()` throwing | Left every model unguarded | Reguards |
| `casts()` method | Ignored | Merged with `$casts` (`Ruvelo\Model\Model`) |
| `date`, `datetime`, `timestamp`, `decimal`, enum casts | Ignored: the raw value came back | Cast as in Eloquent (`Ruvelo\Model\Model`) |
| `Attribute::make()` accessors | Ignored | Supported (`Ruvelo\Model\Model`) |
| Collections in `toArray()` | Left as `Collection` objects | Arrays (`Ruvelo\Model\Model`) |
| PHP | 7+ | 8.3+ |
| Laravel | 4 to 12 | 12 and 13 |

## Laravel Boost

The package ships guidelines for [Laravel Boost](https://github.com/laravel/boost), so AI coding assistants in your project know these models have no database. Run `php artisan boost:install` after installing.

## Requirements

- PHP 8.3+
- `illuminate/support` and `illuminate/contracts` 12 or 13 (Laravel 12 or 13, or on their own)

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Run `composer check` before sending a pull request.

## Credits

- [François Bultez](https://github.com/francoisbultez)
- The API is [jenssegers/model](https://github.com/jenssegers/model)'s, by Jens Segers, MIT licensed, after Laravel's Eloquent.

## License

MIT, as the original. See [LICENSE](LICENSE) and [NOTICE](NOTICE).
