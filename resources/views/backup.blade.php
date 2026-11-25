@extends('dbReplicator::layout')
@section('title', __('dbReplicator::dbReplicator.databaseBackup'))
@section('content')
    <h1>{{ __('dbReplicator::dbReplicator.databaseBackup') }}</h1>
    @if (session()->has('dbreplicator.backupMessage'))
        <p role="status">{{ session('dbreplicator.backupMessage') }}</p>
    @endif
    <form method="post" action="{{ route('dbreplicator.backup.run') }}"
        onsubmit="this.querySelector('button').disabled = true; this.querySelector('[role=status]').hidden = false;">
        @csrf
        <button type="submit">{{ __('dbReplicator::dbReplicator.startBackup') }}</button>
        <p role="status" hidden>{{ __('dbReplicator::dbReplicator.backupRunning') }}</p>
    </form>
@endsection
