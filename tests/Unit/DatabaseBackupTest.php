<?php

namespace IlBronza\DemoDBReplicator\Tests\Unit;

use IlBronza\DemoDBReplicator\Tests\TestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class DatabaseBackupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->environment('production');
        config([
            'cache.default' => 'array',
        ]);
    }

    private function submitBackup()
    {
        return $this->withSession([
            '_token' => 'backup-test',
        ])->post(route('dbreplicator.backup.run'), [
            '_token' => 'backup-test',
        ]);
    }

    public function test_only_a_confirmed_post_runs_the_database_only_command(): void
    {
        $this->signIn();
        $calls = [];
        Artisan::command('backup:run {--only-db}', function () use (&$calls) {
            $calls[] = $this->option('only-db');
        });

        $this->get(route('dbreplicator.backup.show'))->assertOk()->assertSee('name="_token"', false);
        $this->post(route('dbreplicator.backup.run'))->assertStatus(419);
        $this->assertSame([], $calls);
        $this->submitBackup()->assertRedirect(route('dbreplicator.backup.show'));
        $this->get(route('dbreplicator.backup.show'))->assertOk()
            ->assertSee(__('dbReplicator::dbReplicator.backupCompleted'));
        $this->assertSame([
            true,
        ], $calls);
    }

    public function test_guests_and_other_roles_cannot_start_or_view_a_backup(): void
    {
        $this->withHeader('Accept', 'application/json');
        $this->get(route('dbreplicator.backup.show'))->assertUnauthorized();
        $this->submitBackup()->assertUnauthorized();
        $this->signIn(false);
        $this->get(route('dbreplicator.backup.show'))->assertForbidden();
        $this->submitBackup()->assertForbidden();
    }

    public function test_both_routes_require_production_at_request_time(): void
    {
        $this->signIn();
        foreach ([
            'local',
            'staging',
            'testing',
            'preview',
        ] as $environment) {
            $this->environment($environment);
            $this->get(route('dbreplicator.backup.show'))->assertNotFound();
            $this->submitBackup()->assertNotFound();
        }

        $this->environment('production');
        config([
            'app.env' => 'staging',
        ]);
        $this->get(route('dbreplicator.backup.show'))->assertNotFound();
        $this->submitBackup()->assertNotFound();
    }

    public function test_an_overlapping_request_skips_the_command_and_a_failed_command_reports_failure(): void
    {
        $this->signIn();
        $lock = Cache::lock('dbreplicator:database-backup', 3600);
        $lock->get();
        $calls = 0;
        Artisan::command('backup:run {--only-db}', function () use (&$calls) {
            $calls++;

            return 1;
        });

        $this->submitBackup()->assertSessionHas('dbreplicator.backupMessage', __('dbReplicator::dbReplicator.backupAlreadyRunning'));
        $this->assertSame(0, $calls);
        $lock->release();
        $this->submitBackup()->assertSessionHas('dbreplicator.backupMessage', __('dbReplicator::dbReplicator.backupFailed'));
        $this->assertSame(1, $calls);
    }
}
