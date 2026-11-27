@extends('dbReplicator::layout')
@section('title', __('dbReplicator::dbReplicator.replicateToTest'))
@section('content')
    <h1>{{ __('dbReplicator::dbReplicator.replicateToTest') }}</h1>
    @if (session()->has('dbreplicator.replicationMessage'))
        <p role="status">{{ session('dbreplicator.replicationMessage') }}</p>
    @endif
    <dl>
        <dt>{{ __('dbReplicator::dbReplicator.productionDatabase') }}</dt><dd>{{ $source }}</dd>
        <dt>{{ __('dbReplicator::dbReplicator.destination') }}</dt><dd>{{ $destination }}</dd>
    </dl>
    <p class="notice">{{ __('dbReplicator::dbReplicator.replicationNotice') }}</p>
    <form method="post" action="{{ route('dbreplicator.replication.run') }}"
        onsubmit="this.querySelector('button').disabled = true; this.querySelector('[role=status]').hidden = false;">
        @csrf
        <input type="hidden" name="confirm" value="{{ $confirmation }}">
        <button type="submit">{{ __('dbReplicator::dbReplicator.confirmReplication') }}</button>
        <p role="status" hidden>{{ __('dbReplicator::dbReplicator.replicationRunning') }}</p>
    </form>
@endsection
