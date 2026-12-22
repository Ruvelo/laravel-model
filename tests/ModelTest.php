<?php

declare(strict_types=1);

namespace Ruvelo\Model\Tests;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Jenssegers\Model\MassAssignmentException as LegacyMassAssignmentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Ruvelo\Model\MassAssignmentException;
use Ruvelo\Model\Model;
use Ruvelo\Model\Tests\Fixtures\Customer;
use Ruvelo\Model\Tests\Fixtures\DynamicFillable;
use Ruvelo\Model\Tests\Fixtures\ModelStub;
use Ruvelo\Model\Tests\Fixtures\Size;
use Ruvelo\Model\Tests\Fixtures\Status;

class ModelTest extends TestCase
{
    protected function setUp(): void
    {
        date_default_timezone_set('UTC');
    }

    protected function tearDown(): void
    {
        Model::reguard();
    }

    public function test_the_old_names_are_this_package_s_classes(): void
    {
        $this->assertInstanceOf(Model::class, new ModelStub);
        $this->assertSame(MassAssignmentException::class, (new \ReflectionClass(LegacyMassAssignmentException::class))->getName());
    }

    public function test_casts_from_the_property_and_the_method_are_merged(): void
    {
        $customer = new Customer(['vip' => 1, 'orders' => '12']);

        $this->assertTrue($customer->vip);
        $this->assertSame(12, $customer->orders);
        $this->assertArrayHasKey('orders', $customer->getCasts());
    }

    public function test_date_casts(): void
    {
        $customer = new Customer([
            'joined_at' => '2026-03-04 10:20:30',
            'birthday' => '1990-07-14',
            'renews_at' => 1767225600,
            'seen_at' => '2026-01-01 00:00:00',
        ]);

        $this->assertInstanceOf(Carbon::class, $customer->joined_at);
        $this->assertSame('2026-03-04 10:20:30', $customer->joined_at->format('Y-m-d H:i:s'));
        $this->assertSame('00:00:00', $customer->birthday->format('H:i:s'));
        $this->assertInstanceOf(CarbonImmutable::class, $customer->renews_at);
        $this->assertSame('2026-01-01', $customer->renews_at->format('Y-m-d'));
        $this->assertSame(1767225600, $customer->seen_at);

        $array = $customer->toArray();
        $this->assertSame('2026-03-04T10:20:30.000000Z', $array['joined_at']);
        $this->assertSame('1990-07-14', $array['birthday']);
        $this->assertSame('2026-01-01T00:00:00.000000Z', $array['renews_at']);
        $this->assertSame(1767225600, $array['seen_at']);
    }

    public function test_a_date_object_can_be_set(): void
    {
        $customer = new Customer(['joined_at' => new \DateTimeImmutable('2026-05-06 07:08:09')]);

        $this->assertSame('2026-05-06 07:08:09', $customer->joined_at->format('Y-m-d H:i:s'));
        $this->assertSame('{"joined_at":"2026-05-06T07:08:09.000000Z"}', $customer->toJson());
    }

    public function test_the_date_format_property_reads_other_formats(): void
    {
        $model = new class(['day' => '04/03/2026']) extends Model
        {
            protected $dateFormat = 'd/m/Y';

            protected $casts = ['day' => 'date'];
        };

        $this->assertSame('2026-03-04', $model->day->format('Y-m-d'));
    }

    public function test_decimal_casts(): void
    {
        $customer = new Customer(['balance' => 12.5]);

        $this->assertSame('12.50', $customer->balance);
        $this->assertSame('12.50', $customer->toArray()['balance']);
    }

    public function test_enum_casts(): void
    {
        $customer = new Customer(['status' => 'active', 'size' => 'Large']);

        $this->assertSame(Status::Active, $customer->status);
        $this->assertSame(Size::Large, $customer->size);
        $this->assertSame(['status' => 'active', 'size' => 'Large'], $customer->toArray());

        $customer->status = Status::Closed;
        $this->assertSame('closed', $customer->getAttributes()['status']);
        $this->assertSame(Status::Closed, $customer->status);
    }

    public function test_collections_become_arrays_in_the_array_form(): void
    {
        $customer = new Customer(['tags' => ['a', 'b']]);

        $this->assertInstanceOf(Collection::class, $customer->tags);
        $this->assertSame(['tags' => ['a', 'b']], $customer->toArray());
    }

    public function test_attribute_accessors(): void
    {
        $customer = new Customer(['name' => 'ADA LOVELACE']);

        $this->assertSame('ada lovelace', $customer->getAttributes()['name']);
        $this->assertSame('Ada Lovelace', $customer->name);
        $this->assertSame('A', $customer->initials);
        $this->assertSame(['name' => 'Ada Lovelace'], $customer->toArray());
        $this->assertTrue(isset($customer->name));
    }

    public function test_an_attribute_setter_can_set_several_attributes(): void
    {
        $customer = new Customer;
        $customer->full_address = ['1 Main St', 'Madrid'];

        $this->assertSame(['street' => '1 Main St', 'city' => 'Madrid'], $customer->getAttributes());
        $this->assertSame('1 Main St, Madrid', $customer->full_address);
        $this->assertSame('1 Main St, Madrid', $customer->fullAddress);

        $customer->append('full_address');
        $this->assertSame('1 Main St, Madrid', $customer->toArray()['full_address']);
    }

    public function test_hidden_attributes_stay_out_of_json(): void
    {
        $customer = new Customer(['name' => 'ada', 'api_token' => 'secret']);

        $this->assertSame('{"name":"Ada"}', (string) $customer);
    }

    public function test_append_adds_accessors_to_the_array_form(): void
    {
        $customer = new Customer(['name' => 'ada']);

        $this->assertSame($customer, $customer->append('initials'));
        $customer->append(['initials']);

        $this->assertSame(['initials'], $customer->getAppends());
        $this->assertSame('A', $customer->toArray()['initials']);
    }

    public function test_get_fillable_can_be_overridden(): void
    {
        $model = new DynamicFillable(['name' => 'ada', 'role' => 'admin']);
        $this->assertSame(['name' => 'ada'], $model->getAttributes());

        $model->allowed = ['name', 'role'];
        $model->fill(['role' => 'admin']);
        $this->assertSame('admin', $model->role);
    }

    public function test_the_legacy_class_ignores_the_new_casts(): void
    {
        $model = new class(['day' => '2026-03-04', 'status' => 'active']) extends \Jenssegers\Model\Model
        {
            protected $casts = ['day' => 'datetime', 'status' => Status::class];

            protected function casts()
            {
                return ['other' => 'integer'];
            }
        };

        $this->assertSame('2026-03-04', $model->day);
        $this->assertSame('active', $model->status);
        $this->assertArrayNotHasKey('other', $model->getCasts());
    }

    public function test_a_totally_guarded_model_throws_either_exception_name(): void
    {
        $model = new Customer;
        $model->guard(['*']);

        try {
            $model->fill(['name' => 'ada']);
            $this->fail('No exception.');
        } catch (LegacyMassAssignmentException $e) {
            $this->assertInstanceOf(RuntimeException::class, $e);
            $this->assertSame('name', $e->getMessage());
        }
    }

    public function test_unguarded_reguards_when_the_callback_throws(): void
    {
        try {
            Model::unguarded(fn () => throw new RuntimeException('boom'));
        } catch (RuntimeException) {
        }

        $this->assertFalse(Model::isUnguarded());
    }

    public function test_replicate_without_arguments_and_with_exceptions(): void
    {
        $customer = new Customer(['name' => 'ada', 'orders' => 3]);

        $this->assertEquals($customer, $customer->replicate());
        $this->assertSame(['name' => 'ada'], $customer->replicate(['orders'])->getAttributes());
    }

    public function test_integer_keys_work_as_they_did(): void
    {
        $customer = new Customer;
        $customer[0] = 'first';

        $this->assertSame('first', $customer[0]);
        $this->assertSame([0 => 'first'], $customer->toArray());
    }

    public function test_hydrate(): void
    {
        $customers = Customer::hydrate([['name' => 'ada'], ['name' => 'grace']]);

        $this->assertSame(['Ada', 'Grace'], array_map(fn ($c) => $c->name, $customers));
    }
}
