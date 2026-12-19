<?php

declare(strict_types=1);

namespace Tests\Pkpl;

use App\Http\Controllers\AdminController;
use App\Models\User;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class ToggleActiveTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['config']->set('database.default', 'sqlite');
        $this->app['config']->set('database.connections.sqlite.database', ':memory:');
        $this->app['config']->set('jwt.secret', bin2hex(random_bytes(32)));
    }

    public function test_super_admin_is_protected(): void
    {
        // TC-01 / COND-047. The stub supplies the role decision.
        $user = new class extends User {
            public function isSuperAdmin(): bool
            {
                return true;
            }
        };
        $user->is_active = true;

        $result = (new AdminController())->toggleActive($user);

        self::assertSame(403, $result->getStatusCode());
        self::assertSame(['message' => 'Cannot modify super admin'], $result->getData(true));
        self::assertTrue($user->is_active);
    }

    #[DataProvider('statusChanges')]
    public function test_updates_account_status(bool $initial, bool $expected, string $message): void
    {
        // TC-02/03 / COND-043/044. Only the save interaction is mocked.
        $user = Mockery::mock(User::class)->makePartial();
        $user->is_admin = false;
        $user->is_active = $initial;
        $user->shouldReceive('save')->once()->withNoArgs()->andReturnUsing(
            function () use ($user, $expected): bool {
                self::assertSame($expected, $user->is_active);

                return true;
            }
        );

        $result = (new AdminController())->toggleActive($user);

        self::assertSame(200, $result->getStatusCode());
        self::assertSame($message, $result->getData(true)['message']);
        self::assertSame($expected, $result->getData(true)['user']['is_active']);
        self::assertSame($expected, $user->is_active);
    }

    public static function statusChanges(): array
    {
        return [
            'TC-02 nonaktifkan akun aktif' => [true, false, 'User deactivated successfully'],
            'TC-03 aktifkan akun nonaktif' => [false, true, 'User activated successfully'],
        ];
    }
}
