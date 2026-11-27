<?php

namespace IlBronza\DemoDBReplicator\Http\Middleware;

// Existing route caches can still reference this middleware by class name.
class EnsureDatabaseBackupAllowed extends EnsureProductionDatabaseActionAllowed
{
}
