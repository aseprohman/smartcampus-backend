<?php

namespace Tests\Unit;

use App\Core\Application\Support\EloquentCounting\EloquentModelCounter;
use Tests\TestCase;

final class EloquentModelCounterTest extends TestCase
{
    public function test_it_counts_class_that_extends_model(): void
    {
        $counter = new EloquentModelCounter();

        $total = $counter->countClassesInContents(<<<'PHP'
<?php
namespace App\Modules\Test\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

class User extends Model {}
PHP);

        self::assertSame(1, $total);
    }

    public function test_it_counts_class_that_extends_authenticatable_alias(): void
    {
        $counter = new EloquentModelCounter();

        $total = $counter->countClassesInContents(<<<'PHP'
<?php
namespace App\Modules\Test\Infrastructure\Eloquent;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable {}
PHP);

        self::assertSame(1, $total);
    }

    public function test_it_does_not_count_abstract_class_trait_or_interface(): void
    {
        $counter = new EloquentModelCounter();

        $total = $counter->countClassesInContents(<<<'PHP'
<?php
namespace App\Modules\Test\Infrastructure\Eloquent;

use Illuminate\Database\Eloquent\Model;

abstract class BaseModel extends Model {}
trait HasThing {}
interface Thingable {}
PHP);

        self::assertSame(0, $total);
    }

    public function test_it_ignores_file_without_class(): void
    {
        $counter = new EloquentModelCounter();

        $total = $counter->countClassesInContents(<<<'PHP'
<?php
use Illuminate\Database\Eloquent\Model;

return new class extends Model {};
PHP);

        self::assertSame(0, $total);
    }

    public function test_it_resolves_fully_qualified_parent_name(): void
    {
        $counter = new EloquentModelCounter();

        $total = $counter->countClassesInContents(<<<'PHP'
<?php
namespace App\Modules\Test\Infrastructure\Eloquent;

class User extends \Illuminate\Database\Eloquent\Model {}
PHP);

        self::assertSame(1, $total);
    }

    public function test_it_counts_only_explicit_model_parents(): void
    {
        $counter = new EloquentModelCounter();

        $total = $counter->countClassesInContents(<<<'PHP'
<?php
namespace App\Modules\Test\Infrastructure\Eloquent;

use App\Modules\Test\Infrastructure\Eloquent\BaseModel;

class User extends BaseModel {}
PHP);

        self::assertSame(0, $total);
    }
}
