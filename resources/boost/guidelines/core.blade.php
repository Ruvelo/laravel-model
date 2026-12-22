## ruvelo/laravel-model

`Ruvelo\Model\Model` is an Eloquent-style model with no database: for data from APIs, webhooks, forms or settings. It replaces `jenssegers/model`; `Jenssegers\Model\Model` still works and keeps that package's behaviour. Write new classes against `Ruvelo\Model\Model`.

- It has attributes, casts (`$casts` or `casts()`: scalar, `array`/`json`/`collection`, `date`/`datetime`, `decimal:N`, enum classes), `Attribute::make()` and `get…Attribute()` accessors, `$hidden`/`$visible`/`$appends`, `$fillable`/`$guarded`, `toArray()` and `toJson()`.
- It has no query builder, relations, `save()`, events or timestamps. Never call `where()`, `find()` or `save()` on it unless the class defines them itself (a `save()` that posts to an API, for example).
- Fill it from an array: `new Customer($response->json())`, or `Customer::hydrate($rows)` for many.
- Return it from controllers or `json_encode()` it: hidden attributes stay out, dates are ISO 8601.

### Moving from jenssegers/model

`composer remove jenssegers/model && composer require ruvelo/laravel-model`; nothing else changes. Change a class's parent to `Ruvelo\Model\Model` to get `casts()`, date/enum/decimal casts and `Attribute::make()` accessors.
