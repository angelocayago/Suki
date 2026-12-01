@extends('layouts.app')
@section('content')
<x-buyer.account-shell active="wallet">
    <div class="space-y-6">
        <x-ui.page-hero eyebrow="My account" icon="wallet" title="Suki Wallet" />
        <x-ui.empty-state role="status" icon="wallet-minimal" title="Suki Wallet is not available yet." message="No balance has been changed.">
            <x-ui.button :href="route('buyer.account')" variant="secondary" icon="arrow-left">Back to My Account</x-ui.button>
        </x-ui.empty-state>
    </div>
</x-buyer.account-shell>
@endsection
