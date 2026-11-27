<?php

namespace IlBronza\DemoDBReplicator\Tests\Unit;

use IlBronza\DemoDBReplicator\DatabaseReplicator;
use IlBronza\DemoDBReplicator\MySqlClient;
use IlBronza\DemoDBReplicator\Tests\TestCase;
use Mockery;

class ProductionReplicationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->environment('production');
        config([
            'dbreplicator.productionReplication' => true,
            'dbreplicator.defaultRoles' => [
                '__dbreplicator_http_disabled__',
            ],
        ]);
    }

    protected function submit(array $parameters = [])
    {
        return $this->withSession([
            '_token' => 'replication-test',
        ])->post(route('dbreplicator.replication.run'), array_merge([
            '_token' => 'replication-test',
        ], $parameters));
    }

    public function test_only_a_confirmed_post_copies_between_the_server_configured_connections(): void
    {
        $this->signIn();
        $client = Mockery::mock(MySqlClient::class)->makePartial();
        $client->shouldReceive('databaseIdentity')->with('mysql')->andReturn('production');
        $client->shouldReceive('databaseIdentity')->with('mysql_replications')->andReturn('test');
        $client->shouldReceive('dump')->once()->ordered()->with('mysql', Mockery::type('string'))
            ->andReturnUsing(static fn ($name, $path) => file_put_contents($path, 'sample'));
        $client->shouldReceive('import')->once()->ordered()->with('mysql_replications', Mockery::type('string'));
        $this->app->instance(MySqlClient::class, $client);
        $replicator = Mockery::mock(DatabaseReplicator::class, [
            $client,
        ])->makePartial();
        $replicator->shouldReceive('withDatabaseLock')->once()->with('mysql_replications', Mockery::type('callable'))
            ->andReturnUsing(static fn ($name, $callback) => $callback());
        $replicator->shouldReceive('dropAllDestinationObjects')->once()->with('mysql_replications');
        $this->app->instance(DatabaseReplicator::class, $replicator);

        $form = $this->get(route('dbreplicator.replication.show'))->assertOk()
            ->assertSee('local_db (127.0.0.1:3307)')->assertSee('staging_db (127.0.0.1:3307)')
            ->assertSee('name="_token"', false)->assertDontSee('local-password');
        $this->post(route('dbreplicator.replication.run'))->assertStatus(419);
        $this->submit()->assertStatus(422);
        $this->submit([
            'confirm' => $form->viewData('confirmation'),
            'source' => 'mysql_replications',
            'destination' => 'mysql',
        ])->assertRedirect(route('dbreplicator.replication.show'))
            ->assertSessionHas('dbreplicator.replicationMessage', __('dbReplicator::dbReplicator.replicationCompleted'));
    }

    public function test_a_form_opened_for_another_destination_cannot_start_a_copy(): void
    {
        $this->signIn();
        $form = $this->get(route('dbreplicator.replication.show'))->assertOk();
        config([
            'dbreplicator.connections.destination' => 'mysql',
        ]);
        $this->submit([
            'confirm' => $form->viewData('confirmation'),
        ])->assertStatus(422);
    }

    public function test_replication_requires_a_production_superadmin_and_explicit_enablement(): void
    {
        $this->withHeader('Accept', 'application/json');
        $this->get(route('dbreplicator.replication.show'))->assertUnauthorized();
        $this->submit()->assertUnauthorized();
        $this->signIn(false);
        $this->get(route('dbreplicator.replication.show'))->assertForbidden();
        $this->submit()->assertForbidden();
        $this->signIn();
        foreach ([
            'staging',
            'local',
            'testing',
        ] as $environment) {
            $this->environment($environment);
            $this->get(route('dbreplicator.replication.show'))->assertNotFound();
            $this->submit()->assertNotFound();
        }
        $this->environment('production');
        config([
            'dbreplicator.productionReplication' => false,
        ]);
        $this->get(route('dbreplicator.replication.show'))->assertNotFound();
        $this->submit()->assertNotFound();
    }
}
