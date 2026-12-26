<?php

namespace Ruvelo\Model\Tests;

use Jenssegers\Model\MassAssignmentException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Ruvelo\Model\Tests\Fixtures\Customer;

/**
 * A `catch` never autoloads. In a fresh process, nothing has loaded
 * Jenssegers\Model\MassAssignmentException before fill() throws, so the old
 * name has to exist as soon as the exception does.
 */
class LegacyExceptionTest extends TestCase
{
    #[RunInSeparateProcess]
    public function test_catching_by_the_old_name_without_loading_it_first(): void
    {
        $this->assertFalse(class_exists('Jenssegers\Model\MassAssignmentException', false));

        $model = new Customer;
        $model->guard(['*']);
        $model->fillable([]);

        $caught = null;

        try {
            $model->fill(['name' => 'John Doe']);
        } catch (MassAssignmentException $e) {
            $caught = $e;
        }

        $this->assertInstanceOf(\Ruvelo\Model\MassAssignmentException::class, $caught);
    }

    #[RunInSeparateProcess]
    public function test_loading_the_old_name_first_still_works(): void
    {
        $this->assertTrue(class_exists('Jenssegers\Model\MassAssignmentException'));
        $this->assertSame(
            \Ruvelo\Model\MassAssignmentException::class,
            (new \ReflectionClass('Jenssegers\Model\MassAssignmentException'))->getName(),
        );
    }
}
