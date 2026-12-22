<?php

// No strict_types, on purpose: jenssegers/model coerced types (an integer key,
// a number given to a string cast), and apps moving over rely on that.

namespace Ruvelo\Model;

use ArrayAccess;
use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Jsonable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as BaseCollection;
use Illuminate\Support\Str;
use JsonSerializable;
use ReflectionMethod;
use ReflectionNamedType;
use Stringable;
use UnitEnum;

/**
 * An Eloquent-style model with no database: attributes, casts, accessors and
 * mutators, hidden/visible/appended attributes, fillable/guarded mass
 * assignment, and array/JSON conversion.
 *
 * Method signatures are jenssegers/model's, untyped where it had no types,
 * so subclasses written for it keep compiling.
 *
 * @implements Arrayable<string, mixed>
 * @implements ArrayAccess<string, mixed>
 */
abstract class Model implements Arrayable, ArrayAccess, Jsonable, JsonSerializable, Stringable
{
    /**
     * The model's attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array<int, string>
     */
    protected $hidden = [];

    /**
     * The attributes that should be visible in arrays.
     *
     * @var array<int, string>
     */
    protected $visible = [];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [];

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [];

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [];

    /**
     * The format dates are read in when they aren't ISO 8601 or a timestamp.
     *
     * @var string|null
     */
    protected $dateFormat;

    /**
     * Indicates whether attributes are snake cased on arrays.
     *
     * @var bool
     */
    public static $snakeAttributes = true;

    /**
     * Indicates if all mass assignment is enabled.
     *
     * @var bool
     */
    protected static $unguarded = false;

    /**
     * The cache of the mutated attributes for each class.
     *
     * @var array<string, array<int, string>>
     */
    protected static $mutatorCache = [];

    /**
     * The cache of Attribute-returning accessor methods for each class.
     *
     * @var array<string, array<string, string>>
     */
    protected static $attributeMethodCache = [];

    /**
     * Create a new model instance.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        $this->fill($attributes);
    }

    /**
     * Whether this model behaves exactly as jenssegers/model did. True for
     * classes extending Jenssegers\Model\Model; false for Ruvelo\Model\Model,
     * which adds casts(), date/enum/decimal casts and Attribute accessors.
     */
    protected function keepsLegacyBehaviour(): bool
    {
        return false;
    }

    /**
     * Fill the model with an array of attributes.
     *
     * @param  array<string, mixed>  $attributes
     * @return $this
     *
     * @throws MassAssignmentException
     */
    public function fill(array $attributes)
    {
        $totallyGuarded = $this->totallyGuarded();

        foreach ($this->fillableFromArray($attributes) as $key => $value) {
            if ($this->isFillable($key)) {
                $this->setAttribute($key, $value);
            } elseif ($totallyGuarded) {
                throw new MassAssignmentException((string) $key);
            }
        }

        return $this;
    }

    /**
     * Fill the model with an array of attributes. Force mass assignment.
     *
     * @param  array<string, mixed>  $attributes
     * @return $this
     */
    public function forceFill(array $attributes)
    {
        return static::unguarded(fn () => $this->fill($attributes));
    }

    /**
     * Get the fillable attributes of a given array.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    protected function fillableFromArray(array $attributes)
    {
        $fillable = $this->getFillable();

        if (count($fillable) > 0 && ! static::$unguarded) {
            return array_intersect_key($attributes, array_flip($fillable));
        }

        return $attributes;
    }

    /**
     * Create a new instance of the given model.
     *
     * @param  array<string, mixed>|object  $attributes
     * @return static
     */
    public function newInstance($attributes = [])
    {
        // @phpstan-ignore new.static (the constructor is part of the API: subclasses keep it)
        return new static((array) $attributes);
    }

    /**
     * Create models from plain arrays.
     *
     * @param  array<int|string, array<string, mixed>|object>  $items
     * @return array<int|string, static>
     */
    public static function hydrate(array $items)
    {
        // @phpstan-ignore new.static (the constructor is part of the API: subclasses keep it)
        $instance = new static;

        return array_map(fn ($item) => $instance->newInstance($item), $items);
    }

    /**
     * Get the hidden attributes for the model.
     *
     * @return array<int, string>
     */
    public function getHidden()
    {
        return $this->hidden;
    }

    /**
     * Set the hidden attributes for the model.
     *
     * @param  array<int, string>  $hidden
     * @return $this
     */
    public function setHidden(array $hidden)
    {
        $this->hidden = $hidden;

        return $this;
    }

    /**
     * Add hidden attributes for the model.
     *
     * @param  array<int, string>|string|null  $attributes
     * @return void
     */
    public function addHidden($attributes = null)
    {
        $attributes = is_array($attributes) ? $attributes : func_get_args();

        $this->hidden = array_merge($this->hidden, $attributes);
    }

    /**
     * Make the given, typically hidden, attributes visible.
     *
     * @param  array<int, string>|string  $attributes
     * @return $this
     */
    public function withHidden($attributes)
    {
        $this->hidden = array_diff($this->hidden, (array) $attributes);

        return $this;
    }

    /**
     * Get the visible attributes for the model.
     *
     * @return array<int, string>
     */
    public function getVisible()
    {
        return $this->visible;
    }

    /**
     * Set the visible attributes for the model.
     *
     * @param  array<int, string>  $visible
     * @return $this
     */
    public function setVisible(array $visible)
    {
        $this->visible = $visible;

        return $this;
    }

    /**
     * Add visible attributes for the model.
     *
     * @param  array<int, string>|string|null  $attributes
     * @return void
     */
    public function addVisible($attributes = null)
    {
        $attributes = is_array($attributes) ? $attributes : func_get_args();

        $this->visible = array_merge($this->visible, $attributes);
    }

    /**
     * Get the accessors appended to the model's array form.
     *
     * @return array<int, string>
     */
    public function getAppends()
    {
        return $this->appends;
    }

    /**
     * Set the accessors to append to model arrays.
     *
     * @param  array<int, string>  $appends
     * @return $this
     */
    public function setAppends(array $appends)
    {
        $this->appends = $appends;

        return $this;
    }

    /**
     * Append accessors to the model's array form.
     *
     * @param  array<int, string>|string  $attributes
     * @return $this
     */
    public function append($attributes)
    {
        $this->appends = array_values(array_unique(
            array_merge($this->appends, is_string($attributes) ? func_get_args() : $attributes)
        ));

        return $this;
    }

    /**
     * Get the fillable attributes for the model.
     *
     * @return array<int, string>
     */
    public function getFillable()
    {
        return $this->fillable;
    }

    /**
     * Set the fillable attributes for the model.
     *
     * @param  array<int, string>  $fillable
     * @return $this
     */
    public function fillable(array $fillable)
    {
        $this->fillable = $fillable;

        return $this;
    }

    /**
     * Get the guarded attributes for the model.
     *
     * @return array<int, string>
     */
    public function getGuarded()
    {
        return $this->guarded;
    }

    /**
     * Set the guarded attributes for the model.
     *
     * @param  array<int, string>  $guarded
     * @return $this
     */
    public function guard(array $guarded)
    {
        $this->guarded = $guarded;

        return $this;
    }

    /**
     * Disable all mass assignable restrictions.
     *
     * @param  bool  $state
     * @return void
     */
    public static function unguard($state = true)
    {
        static::$unguarded = $state;
    }

    /**
     * Enable the mass assignment restrictions.
     *
     * @return void
     */
    public static function reguard()
    {
        static::$unguarded = false;
    }

    /**
     * Determine if current state is "unguarded".
     *
     * @return bool
     */
    public static function isUnguarded()
    {
        return static::$unguarded;
    }

    /**
     * Run the given callable while being unguarded.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function unguarded(callable $callback)
    {
        if (static::$unguarded) {
            return $callback();
        }

        static::unguard();

        try {
            return $callback();
        } finally {
            static::reguard();
        }
    }

    /**
     * Determine if the given attribute may be mass assigned.
     *
     * @param  string  $key
     * @return bool
     */
    public function isFillable($key)
    {
        if (static::$unguarded) {
            return true;
        }

        $fillable = $this->getFillable();

        if (in_array($key, $fillable)) {
            return true;
        }

        if ($this->isGuarded($key)) {
            return false;
        }

        return empty($fillable);
    }

    /**
     * Determine if the given key is guarded.
     *
     * @param  string  $key
     */
    public function isGuarded($key): bool
    {
        $guarded = $this->getGuarded();

        return in_array($key, $guarded) || $guarded == ['*'];
    }

    /**
     * Determine if the model is totally guarded.
     */
    public function totallyGuarded(): bool
    {
        return count($this->getFillable()) == 0 && $this->getGuarded() == ['*'];
    }

    /**
     * Convert the model instance to JSON.
     *
     * @param  int  $options
     */
    public function toJson($options = 0): string
    {
        return (string) json_encode($this->jsonSerialize(), $options);
    }

    /**
     * Convert the object into something JSON serializable.
     *
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Convert the model instance to an array.
     *
     * @return array<string, mixed>
     */
    public function toArray()
    {
        return $this->attributesToArray();
    }

    /**
     * Convert the model's attributes to an array.
     *
     * @return array<string, mixed>
     */
    public function attributesToArray()
    {
        $attributes = $this->getArrayableAttributes();

        $mutatedAttributes = $this->getMutatedAttributes();

        foreach ($mutatedAttributes as $key) {
            if (! array_key_exists($key, $attributes)) {
                continue;
            }

            $attributes[$key] = $this->mutateAttributeForArray($key, $attributes[$key]);
        }

        // Casts, except on attributes that have an accessor.
        foreach ($this->getCasts() as $key => $value) {
            if (! array_key_exists($key, $attributes) || in_array($key, $mutatedAttributes)) {
                continue;
            }

            $attributes[$key] = $this->castAttribute($key, $attributes[$key]);

            if (! $this->keepsLegacyBehaviour()) {
                $attributes[$key] = $this->serializeCastValue($key, $attributes[$key]);
            }
        }

        foreach ($this->getArrayableAppends() as $key) {
            $attributes[$key] = $this->mutateAttributeForArray($key, null);
        }

        return $attributes;
    }

    /**
     * Get an attribute array of all arrayable attributes.
     *
     * @return array<string, mixed>
     */
    protected function getArrayableAttributes()
    {
        return $this->getArrayableItems($this->attributes);
    }

    /**
     * Get all of the appendable values that are arrayable.
     *
     * @return array<string, mixed>
     */
    protected function getArrayableAppends()
    {
        $appends = $this->getAppends();

        if (! count($appends)) {
            return [];
        }

        return $this->getArrayableItems(array_combine($appends, $appends));
    }

    /**
     * Get an attribute array of all arrayable values.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    protected function getArrayableItems(array $values)
    {
        if (count($this->getVisible()) > 0) {
            return array_intersect_key($values, array_flip($this->getVisible()));
        }

        return array_diff_key($values, array_flip($this->getHidden()));
    }

    /**
     * Get an attribute from the model.
     *
     * @param  string  $key
     * @return mixed
     */
    public function getAttribute($key)
    {
        return $this->getAttributeValue($key);
    }

    /**
     * Get an attribute's value, through its accessor or cast.
     *
     * @param  string  $key
     * @return mixed
     */
    protected function getAttributeValue($key)
    {
        $value = $this->getAttributeFromArray($key);

        if ($this->hasGetMutator($key)) {
            return $this->mutateAttribute($key, $value);
        }

        if ($this->hasCast($key)) {
            $value = $this->castAttribute($key, $value);
        }

        return $value;
    }

    /**
     * Get an attribute from the $attributes array.
     *
     * @param  string  $key
     * @return mixed
     */
    protected function getAttributeFromArray($key)
    {
        if (array_key_exists($key, $this->attributes)) {
            return $this->attributes[$key];
        }

        return null;
    }

    /**
     * Determine if a get mutator exists for an attribute.
     *
     * @param  string  $key
     * @return bool
     */
    public function hasGetMutator($key)
    {
        return method_exists($this, 'get'.Str::studly($key).'Attribute')
            || $this->attributeMethod($key, 'get') !== null;
    }

    /**
     * Get the value of an attribute using its mutator.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    protected function mutateAttribute($key, $value)
    {
        if (method_exists($this, $method = 'get'.Str::studly($key).'Attribute')) {
            return $this->{$method}($value);
        }

        $attribute = $this->attributeFor($key);

        return $attribute?->get ? ($attribute->get)($value, $this->attributes) : $value;
    }

    /**
     * Get the value of an attribute using its mutator for array conversion.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    protected function mutateAttributeForArray($key, $value)
    {
        $value = $this->mutateAttribute($key, $value);

        if (! $this->keepsLegacyBehaviour() && $value instanceof DateTimeInterface) {
            return $this->serializeDate($value);
        }

        return $value instanceof Arrayable ? $value->toArray() : $value;
    }

    /**
     * Get the casts: $casts, merged with casts() on Ruvelo\Model\Model.
     *
     * @return array<string, string>
     */
    public function getCasts()
    {
        if ($this->keepsLegacyBehaviour()) {
            return $this->casts;
        }

        return array_merge($this->casts, $this->casts());
    }

    /**
     * The casts, as a method, as Eloquent has them. Merged with $casts.
     *
     * @return array<string, string>
     */
    protected function casts()
    {
        return [];
    }

    /**
     * Determine whether an attribute should be cast.
     *
     * @param  string  $key
     * @return bool
     */
    protected function hasCast($key)
    {
        return array_key_exists($key, $this->getCasts());
    }

    /**
     * Determine whether a value is JSON castable for inbound manipulation.
     *
     * @param  string  $key
     * @return bool
     */
    protected function isJsonCastable($key)
    {
        return $this->hasCast($key)
            && in_array($this->getCastType($key), ['array', 'json', 'object', 'collection'], true);
    }

    /**
     * Get the type of cast for a model attribute: lower case, without the
     * part after the colon ("datetime:Y-m-d" is "datetime").
     *
     * @param  string  $key
     * @return string
     */
    protected function getCastType($key)
    {
        $cast = $this->getCasts()[$key];

        if ($this->keepsLegacyBehaviour()) {
            return trim(strtolower($cast));
        }

        if ($this->isEnumCast($cast)) {
            return 'enum';
        }

        return trim(strtolower(Str::before($cast, ':')));
    }

    /**
     * Cast an attribute to a native PHP type.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    protected function castAttribute($key, $value)
    {
        if (is_null($value)) {
            return $value;
        }

        $type = $this->getCastType($key);

        switch ($type) {
            case 'int':
            case 'integer':
                return (int) $value;
            case 'real':
            case 'float':
            case 'double':
                return (float) $value;
            case 'string':
                return (string) $value;
            case 'bool':
            case 'boolean':
                return (bool) $value;
            case 'object':
                return $this->fromJson($value, true);
            case 'array':
            case 'json':
                return $this->fromJson($value);
            case 'collection':
                return new BaseCollection($this->fromJson($value));
        }

        if ($this->keepsLegacyBehaviour()) {
            return $value;
        }

        return match ($type) {
            'date' => $this->asDateTime($value)->startOfDay(),
            'datetime', 'custom_datetime' => $this->asDateTime($value),
            'immutable_date' => $this->asDateTime($value)->startOfDay()->toImmutable(),
            'immutable_datetime', 'immutable_custom_datetime' => $this->asDateTime($value)->toImmutable(),
            'timestamp' => $this->asDateTime($value)->getTimestamp(),
            'decimal' => $this->asDecimal($value, (int) Str::after($this->getCasts()[$key], ':')),
            'enum' => $this->asEnum($this->getCasts()[$key], $value),
            default => $value,
        };
    }

    /**
     * A cast value in the model's array form: dates as ISO 8601 (or the
     * cast's format), enums as their value, Arrayables as arrays.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    protected function serializeCastValue($key, $value)
    {
        $cast = $this->getCasts()[$key];

        if ($value instanceof DateTimeInterface) {
            return str_contains($cast, ':') && ! $this->isEnumCast($cast)
                ? $value->format(Str::after($cast, ':'))
                : $this->serializeDate($value);
        }

        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof UnitEnum) {
            return $value->name;
        }

        return $value instanceof Arrayable ? $value->toArray() : $value;
    }

    /**
     * Prepare a date for array / JSON serialization. ISO 8601 in UTC, as
     * Eloquent does; override to change it.
     *
     * @return string
     */
    protected function serializeDate(DateTimeInterface $date)
    {
        return ($date instanceof CarbonInterface ? $date : Carbon::instance($date))->toJSON() ?? '';
    }

    /**
     * Read a value as a date: a DateTime, a Unix timestamp, "Y-m-d", the
     * model's $dateFormat, or anything Carbon can parse.
     *
     * @param  mixed  $value
     * @return Carbon
     */
    protected function asDateTime($value)
    {
        if ($value instanceof CarbonImmutable) {
            return Carbon::instance($value->toMutable());
        }

        if ($value instanceof DateTimeInterface) {
            return Carbon::instance($value);
        }

        if (is_numeric($value)) {
            return Carbon::createFromTimestamp($value, date_default_timezone_get());
        }

        $value = (string) $value;

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value)
            && ($date = Carbon::createFromFormat('Y-m-d', $value)) !== null) {
            return $date->startOfDay();
        }

        if ($this->dateFormat !== null) {
            $date = Carbon::createFromFormat($this->dateFormat, $value);

            if ($date !== null) {
                return $date;
            }
        }

        return Carbon::parse($value);
    }

    /**
     * Format a number with a fixed count of decimals, as a string.
     *
     * @param  mixed  $value
     * @param  int  $decimals
     * @return string
     */
    protected function asDecimal($value, $decimals)
    {
        return number_format((float) $value, $decimals, '.', '');
    }

    /**
     * Read a value as the given enum.
     *
     * @param  string  $enumClass
     * @param  mixed  $value
     * @return mixed
     */
    protected function asEnum($enumClass, $value)
    {
        if ($value instanceof UnitEnum) {
            return $value;
        }

        if (is_subclass_of($enumClass, BackedEnum::class)) {
            return $enumClass::from($value);
        }

        return constant($enumClass.'::'.$value);
    }

    /**
     * Whether a cast names an enum class.
     *
     * @param  string  $cast
     */
    protected function isEnumCast($cast): bool
    {
        return enum_exists($cast);
    }

    /**
     * Set a given attribute on the model.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return mixed
     */
    public function setAttribute($key, $value)
    {
        if ($this->hasSetMutator($key)) {
            $method = 'set'.Str::studly($key).'Attribute';

            return $this->{$method}($value);
        }

        if (! $this->keepsLegacyBehaviour() && ($attribute = $this->attributeMethod($key, 'set')) !== null) {
            return $this->setAttributeThroughAttribute($key, $attribute, $value);
        }

        if ($this->isJsonCastable($key) && ! is_null($value)) {
            $value = $this->asJson($value);
        }

        if (! $this->keepsLegacyBehaviour() && $value instanceof UnitEnum && $this->hasCast($key)
            && $this->getCastType($key) === 'enum') {
            $value = $value instanceof BackedEnum ? $value->value : $value->name;
        }

        $this->attributes[$key] = $value;

        return $this;
    }

    /**
     * Determine if a set mutator exists for an attribute.
     *
     * @param  string  $key
     * @return bool
     */
    public function hasSetMutator($key)
    {
        return method_exists($this, 'set'.Str::studly($key).'Attribute');
    }

    /**
     * Set an attribute through an Attribute::make(set: …) accessor. The
     * setter returns the value, or an array of attributes to set.
     *
     * @param  string  $key
     * @param  string  $method
     * @param  mixed  $value
     * @return $this
     */
    protected function setAttributeThroughAttribute($key, $method, $value)
    {
        $setter = $this->{$method}()->set;

        if (! is_callable($setter)) {
            return $this;
        }

        $result = $setter($value, $this->attributes);

        foreach (is_array($result) ? $result : [$key => $result] as $name => $item) {
            $this->attributes[$name] = $item;
        }

        return $this;
    }

    /**
     * The Attribute::make() accessor for a key, if the model has one with a
     * getter (or a setter) and isn't keeping jenssegers/model's behaviour.
     *
     * @param  string  $key
     * @param  'get'|'set'  $side
     */
    protected function attributeMethod($key, string $side): ?string
    {
        if ($this->keepsLegacyBehaviour()) {
            return null;
        }

        $method = static::attributeMethodsFor(static::class)[$key] ?? null;

        if ($method === null) {
            return null;
        }

        return $this->{$method}()->{$side} !== null ? $method : null;
    }

    /**
     * The Attribute::make() accessor itself, or null.
     *
     * @param  string  $key
     */
    protected function attributeFor($key): ?Attribute
    {
        $method = $this->attributeMethod($key, 'get');

        return $method !== null ? $this->{$method}() : null;
    }

    /**
     * Attribute-returning methods of a class, by attribute name.
     *
     * @param  class-string  $class
     * @return array<string, string>
     */
    protected static function attributeMethodsFor($class)
    {
        if (isset(static::$attributeMethodCache[$class])) {
            return static::$attributeMethodCache[$class];
        }

        $methods = [];

        if (class_exists(Attribute::class)) {
            foreach (get_class_methods($class) as $method) {
                $reflection = new ReflectionMethod($class, $method);
                $type = $reflection->getReturnType();

                // Accessors are the subclass's own methods, declared as returning an Attribute.
                if ($reflection->getDeclaringClass()->getName() !== self::class
                    && $type instanceof ReflectionNamedType && ! $type->allowsNull()
                    && $type->getName() === Attribute::class) {
                    $methods[Str::snake($method)] = $method;
                    $methods[$method] = $method;
                }
            }
        }

        return static::$attributeMethodCache[$class] = $methods;
    }

    /**
     * Encode the given value as JSON.
     *
     * @param  mixed  $value
     * @return string
     */
    protected function asJson($value)
    {
        return (string) json_encode($value);
    }

    /**
     * Decode the given JSON back into an array or object.
     *
     * @param  string  $value
     * @param  bool  $asObject
     * @return mixed
     */
    public function fromJson($value, $asObject = false)
    {
        return json_decode($value, ! $asObject);
    }

    /**
     * Clone the model into a new instance.
     *
     * @param  array<int, string>|null  $except
     * @return static
     */
    public function replicate(?array $except = null)
    {
        $attributes = Arr::except($this->attributes, $except ?: []);

        // @phpstan-ignore new.static (the constructor is part of the API: subclasses keep it)
        return (new static)->fill($attributes);
    }

    /**
     * Get all of the current attributes on the model.
     *
     * @return array<string, mixed>
     */
    public function getAttributes()
    {
        return $this->attributes;
    }

    /**
     * Get the mutated attributes for a given instance.
     *
     * @return array<int, string>
     */
    public function getMutatedAttributes()
    {
        $class = static::class;

        if (! isset(static::$mutatorCache[$class])) {
            static::cacheMutatedAttributes($class);
        }

        $mutated = static::$mutatorCache[$class];

        if (! $this->keepsLegacyBehaviour()) {
            foreach (static::attributeMethodsFor($class) as $key => $method) {
                if ($key === Str::snake($method) && $this->{$method}()->get !== null) {
                    $mutated[] = static::$snakeAttributes ? $key : $method;
                }
            }
        }

        return array_values(array_unique($mutated));
    }

    /**
     * Extract and cache all the get…Attribute() accessors of a class.
     *
     * @param  string  $class
     * @return void
     */
    public static function cacheMutatedAttributes($class)
    {
        $mutatedAttributes = [];

        if (preg_match_all('/(?<=^|;)get([^;]+?)Attribute(;|$)/', implode(';', get_class_methods($class)), $matches)) {
            foreach ($matches[1] as $match) {
                if (static::$snakeAttributes) {
                    $match = Str::snake($match);
                }

                $mutatedAttributes[] = lcfirst($match);
            }
        }

        static::$mutatorCache[$class] = $mutatedAttributes;
    }

    /**
     * Dynamically retrieve attributes on the model.
     *
     * @param  string  $key
     * @return mixed
     */
    public function __get($key)
    {
        return $this->getAttribute($key);
    }

    /**
     * Dynamically set attributes on the model.
     *
     * @param  string  $key
     * @param  mixed  $value
     * @return void
     */
    public function __set($key, $value)
    {
        $this->setAttribute($key, $value);
    }

    /**
     * Determine if the given attribute exists.
     */
    public function offsetExists(mixed $offset): bool
    {
        return isset($this->$offset);
    }

    /**
     * Get the value for a given offset.
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->$offset;
    }

    /**
     * Set the value for a given offset.
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        $this->$offset = $value;
    }

    /**
     * Unset the value for a given offset.
     */
    public function offsetUnset(mixed $offset): void
    {
        unset($this->$offset);
    }

    /**
     * Determine if an attribute exists on the model.
     *
     * @param  string  $key
     * @return bool
     */
    public function __isset($key)
    {
        return isset($this->attributes[$key])
            || ($this->hasGetMutator($key) && ! is_null($this->getAttributeValue($key)));
    }

    /**
     * Unset an attribute on the model.
     *
     * @param  string  $key
     * @return void
     */
    public function __unset($key)
    {
        unset($this->attributes[$key]);
    }

    /**
     * Handle dynamic static method calls into the method.
     *
     * @param  string  $method
     * @param  array<int, mixed>  $parameters
     * @return mixed
     */
    public static function __callStatic($method, $parameters)
    {
        // @phpstan-ignore new.static (the constructor is part of the API: subclasses keep it)
        return (new static)->{$method}(...$parameters);
    }

    /**
     * Convert the model to its string representation.
     *
     * @return string
     */
    public function __toString()
    {
        return $this->toJson();
    }
}
