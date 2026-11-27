<?php

namespace IlBronza\DemoDBReplicator;

use IlBronza\CRUD\Providers\RouterProvider\RoutedObjectInterface;
use IlBronza\CRUD\Traits\IlBronzaPackages\IlBronzaPackagesTrait;
use IlBronza\DemoDBReplicator\Http\Middleware\EnsureProductionDatabaseActionAllowed;

/** this class replicates a database from a source to a destination
 *  the source and destination databases are defined in the config file
 *  the dump file is created in the storage path
 *  the dump file is loaded in the destination database
 *  the dump file is deleted after the load
 *  the class returns a message with the result of the operation
 */

class DemoDBReplicator implements RoutedObjectInterface
{
    use IlBronzaPackagesTrait;

    static $packageConfigPrefix = 'dbreplicator';

    public function manageMenuButtons()
    {
        if (! app()->bound('menu'))
            return;

        if (! $menu = app('menu'))
            return;

        $production = EnsureProductionDatabaseActionAllowed::environmentAllowed();
        $profiles = ImportAccess::environmentAllowed() ? app(ImportConfiguration::class)->all() : [];
        if (! $production && ! $profiles)
            return;

        $roles = [
            'superadmin',
        ];

        $button = $menu->provideButton([
            'text' => 'menu::menu.settings',
            'name' => 'settings',
            'icon' => 'gear',
            'roles' => $roles
        ]);

        if ($production) {
            $button->addChild($menu->createButton([
                'name' => 'databaseBackup',
                'icon' => 'database',
                'href' => route('dbreplicator.backup.show'),
                'target' => '_blank',
                'text' => 'dbReplicator::dbReplicator.databaseBackup',
                'roles' => $roles,
            ]));

            if (config('dbreplicator.productionReplication') === true) {
                $button->addChild($menu->createButton([
                    'name' => 'databaseReplication',
                    'icon' => 'database',
                    'href' => route('dbreplicator.replication.show'),
                    'text' => 'dbReplicator::dbReplicator.replicateToTest',
                    'roles' => $roles,
                ]));
            }

            return;
        }

        $replicatorButton = $menu->createButton([
            'name' => 'databaseImports',
            'icon' => 'database',
            'text' => 'dbReplicator::dbReplicator.importDatabases',
            'roles' => $roles
        ]);

        $button->addChild($replicatorButton);

        foreach ($profiles as $name => $profile) {
            $replicatorButton->addChild($menu->createButton([
                'name' => 'databaseImport-' . $name,
                'icon' => 'database',
                'href' => route('dbreplicator.import.show', ['database' => $name]),
                'text' => $profile['label'] ?? $name,
                'roles' => $roles,
            ]));
        }
    }

}
