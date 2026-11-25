<?php

namespace IlBronza\DemoDBReplicator\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Throwable;

class DatabaseBackupController extends Controller
{
    public function show()
    {
        return response()->view('dbReplicator::backup')->header('Cache-Control', 'private, no-store');
    }

    public function run()
    {
        try {
            $exitCode = Cache::lock('dbreplicator:database-backup', 3600)->get(static function () {
                return Artisan::call('backup:run', [
                    '--only-db' => true,
                ]);
            });

            $message = $exitCode === 0 ? 'backupCompleted' : 'backupFailed';
            if ($exitCode === false) {
                $message = 'backupAlreadyRunning';
            }
        } catch (Throwable $exception) {
            report($exception);
            $message = 'backupFailed';
        }

        return redirect()->route('dbreplicator.backup.show')
            ->with('dbreplicator.backupMessage', __('dbReplicator::dbReplicator.' . $message));
    }
}
