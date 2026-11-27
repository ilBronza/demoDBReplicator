<?php

namespace IlBronza\DemoDBReplicator\Http\Controllers;

use App\Http\Controllers\Controller;
use IlBronza\DemoDBReplicator\DatabaseReplicator;
use IlBronza\DemoDBReplicator\MySqlClient;
use Illuminate\Http\Request;
use Throwable;

class ProductionReplicationController extends Controller
{
    private function endpoints(MySqlClient $client): array
    {
        $endpoints = [];
        foreach ([
            'source',
            'destination',
        ] as $side) {
            $settings = $client->connectionConfig(config('dbreplicator.connections.' . $side));
            $address = ($settings['unix_socket'] ?? '') ?: (($settings['host'] ?? '127.0.0.1') . ':' . ($settings['port'] ?? 3306));
            $endpoints[$side] = $settings['database'] . ' (' . $address . ')';
        }
        $endpoints['confirmation'] = hash('sha256', json_encode($endpoints, JSON_THROW_ON_ERROR));

        return $endpoints;
    }

    public function show(MySqlClient $client)
    {
        return response()->view('dbReplicator::replication', $this->endpoints($client))
            ->header('Cache-Control', 'private, no-store');
    }

    public function run(Request $request, MySqlClient $client)
    {
        $endpoints = $this->endpoints($client);
        abort_unless($request->input('confirm') === $endpoints['confirmation'], 422);

        $previous = ignore_user_abort(true);
        try {
            DatabaseReplicator::replicate();
            $message = 'replicationCompleted';
        } catch (Throwable $exception) {
            report($exception);
            $message = 'replicationFailed';
        } finally {
            ignore_user_abort((bool) $previous);
        }

        return redirect()->route('dbreplicator.replication.show')
            ->with('dbreplicator.replicationMessage', __('dbReplicator::dbReplicator.' . $message));
    }
}
