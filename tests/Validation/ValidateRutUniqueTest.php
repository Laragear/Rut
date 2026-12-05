<?php

namespace Tests\Validation;

use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Laragear\Rut\Rut;
use Laragear\Rut\ValidatesRut;
use Orchestra\Testbench\Attributes\WithConfig;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\PreparesDatabase;
use Tests\TestCase;

class ValidateRutUniqueTest extends TestCase
{
    use PreparesDatabase;

    public function test_unique(): void
    {
        $validator = Validator::make([
            'rut' => $this->uniqueRut()->format(),
        ], [
            'rut' => 'rut_unique:testing.users,rut_num,rut_vd',
        ]);

        static::assertFalse($validator->fails());
    }

    public function test_unique_with_column_guessing(): void
    {
        $validator = Validator::make([
            'rut' => $this->uniqueRut()->format(),
        ], [
            'rut' => 'rut_unique:testing.users',
        ]);

        static::assertFalse($validator->fails());
    }

    public function test_unique_fails_when_not_unique(): void
    {
        $validator = Validator::make([
            'rut' => $this->randomRut()->format(),
        ], [
            'rut' => 'rut_unique:testing.users,rut_num,rut_vd',
        ]);

        static::assertTrue($validator->fails());
    }

    public function test_unique_with_ignore_id_does_not_add_stray_where(): void
    {
        $user = User::inRandomOrder()->first();

        DB::connection('testing')->enableQueryLog();

        $validator = Validator::make([
            'rut' => Rut::parse($user->rut_num.$user->rut_vd)->format(),
        ], [
            'rut' => 'rut_unique:testing.users,rut_num,rut_vd,'.$user->getKey().',id',
        ]);

        static::assertFalse($validator->fails());

        $log = DB::connection('testing')->getQueryLog();

        static::assertCount(1, $log);
        static::assertSame([$user->rut_num, strtoupper($user->rut_vd), (string) $user->getKey()], $log[0]['bindings']);
    }

    public function test_returns_message(): void
    {
        $validator = Validator::make([
            'rut' => $this->randomRut()->format(),
        ], [
            'rut' => 'rut_unique:testing.users,rut_num,rut_vd',
        ]);

        static::assertEquals('The rut has already been taken.', $validator->getMessageBag()->first('rut'));
    }

    public function test_unique_fails_when_invalid_rut(): void
    {
        $validator = Validator::make([
            'rut' => '18.765.432-1',
        ], [
            'rut' => 'rut_unique:testing.users,rut_num,rut_vd',
        ]);

        static::assertTrue($validator->fails());
    }

    public static function providesDummyRut(): array
    {
        return ValidatesRut::dummies()->map(Arr::wrap(...))->toArray();
    }

    #[WithConfig('rut.blacklist_dummy_ruts', true)]
    #[DataProvider('providesDummyRut')]
    public function test_unique_fails_if_blacklisted(Rut $dummyRut): void
    {
        $validator = Validator::make([
            'rut' => $dummyRut->format(),
        ], [
            'rut' => 'rut_unique:testing.users,rut_num,rut_vd',
        ]);

        static::assertTrue($validator->fails());
    }
}
