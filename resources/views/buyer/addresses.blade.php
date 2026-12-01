@extends('layouts.app')

@section('content')

<x-buyer.account-shell active="addresses">

        {{-- ===================================================== --}}
        {{-- HEADER --}}
        {{-- ===================================================== --}}

        <div class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">

            <div>

                <div class="flex items-center gap-2">

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#DDF3EC]">

                        <i
                            data-lucide="map-pin"
                            class="h-5 w-5 text-[#1F6F5B]"
                        ></i>

                    </div>

                    <h1 class="text-2xl font-bold text-gray-900">
                        My Addresses
                    </h1>

                </div>

                <p class="mt-2 text-sm text-gray-500">
                    Manage your saved delivery addresses for faster checkout.
                </p>

            </div>


            <button
                type="button"
                onclick="openAddressModal()"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-[#1F6F5B] px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-[#155244]"
            >

                <i
                    data-lucide="plus"
                    class="h-4 w-4"
                ></i>

                Add New Address

            </button>

        </div>


        {{-- ===================================================== --}}
        {{-- SUCCESS --}}
        {{-- ===================================================== --}}

        @if(session('success'))

            <div class="mb-6 flex items-center gap-3 rounded-xl border border-[#BFE7D8] bg-[#DDF3EC] px-4 py-3 text-sm text-[#155244]">

                <i
                    data-lucide="check-circle"
                    class="h-5 w-5 shrink-0"
                ></i>

                <span>
                    {{ session('success') }}
                </span>

            </div>

        @endif


        {{-- ===================================================== --}}
        {{-- ERROR --}}
        {{-- ===================================================== --}}

        @if(session('error'))

            <div class="mb-6 flex items-center gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">

                <i
                    data-lucide="alert-circle"
                    class="h-5 w-5 shrink-0"
                ></i>

                <span>
                    {{ session('error') }}
                </span>

            </div>

        @endif


        {{-- ===================================================== --}}
        {{-- ADDRESS COUNT --}}
        {{-- ===================================================== --}}

        @if(!empty($addresses))

            <div class="mb-4 flex items-center justify-between">

                <div>

                    <h2 class="text-sm font-semibold text-gray-900">
                        Saved Addresses
                    </h2>

                    <p class="mt-1 text-xs text-gray-500">
                        {{ count($addresses) }} saved address{{ count($addresses) !== 1 ? 'es' : '' }}
                    </p>

                </div>

            </div>

        @endif


        {{-- ===================================================== --}}
        {{-- EMPTY STATE --}}
        {{-- ===================================================== --}}

        @if(empty($addresses))

            <div class="rounded-2xl border border-gray-200 bg-white px-6 py-14 text-center">

                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-[#DDF3EC]">

                    <i
                        data-lucide="map-pin"
                        class="h-7 w-7 text-[#1F6F5B]"
                    ></i>

                </div>


                <h2 class="mt-5 text-lg font-semibold text-gray-900">
                    No saved addresses yet
                </h2>


                <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-gray-500">
                    Add your delivery address so you can quickly select it during checkout.
                </p>


                <button
                    type="button"
                    onclick="openAddressModal()"
                    class="mt-6 inline-flex items-center gap-2 rounded-xl bg-[#1F6F5B] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#155244]"
                >

                    <i
                        data-lucide="plus"
                        class="h-4 w-4"
                    ></i>

                    Add Your First Address

                </button>

            </div>

        @else


            {{-- ================================================= --}}
            {{-- ADDRESS LIST --}}
            {{-- ================================================= --}}

            <div class="grid gap-4 lg:grid-cols-2">

                @foreach($addresses as $address)

                    <article
                        class="
                            relative overflow-hidden rounded-2xl border bg-white p-5 transition
                            {{ $address['is_default']
                                ? 'border-[#BFE7D8] ring-1 ring-[#DDF3EC]'
                                : 'border-gray-200 hover:border-gray-300' }}
                        "
                    >

                        {{-- DEFAULT TOP LINE --}}
                        @if($address['is_default'])

                            <div class="absolute inset-x-0 top-0 h-1 bg-[#1F6F5B]"></div>

                        @endif


                        {{-- ADDRESS HEADER --}}
                        <div class="flex items-start justify-between gap-4">

                            <div class="flex min-w-0 items-start gap-3">

                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EEF8F3]">

                                    <i
                                        data-lucide="map-pin"
                                        class="h-5 w-5 text-[#1F6F5B]"
                                    ></i>

                                </div>


                                <div class="min-w-0">

                                    <div class="flex flex-wrap items-center gap-2">

                                        <h2 class="text-sm font-semibold text-gray-900">
                                            {{ $address['name'] }}
                                        </h2>

                                        @if($address['is_default'])

                                            <span class="inline-flex items-center gap-1 rounded-full bg-[#DDF3EC] px-2.5 py-1 text-[11px] font-semibold text-[#1F6F5B]">

                                                <i
                                                    data-lucide="check"
                                                    class="h-3 w-3"
                                                ></i>

                                                Default

                                            </span>

                                        @endif

                                    </div>


                                    <p class="mt-1 text-xs text-gray-500">
                                        {{ $address['phone'] }}
                                    </p>

                                </div>

                            </div>


                            {{-- LABEL --}}
                            <span class="shrink-0 rounded-lg border border-gray-200 bg-gray-50 px-2.5 py-1 text-[11px] font-medium text-gray-500">

                                {{ $address['label'] }}

                            </span>

                        </div>


                        {{-- DIVIDER --}}
                        <div class="my-4 border-t border-gray-100"></div>


                        {{-- FULL ADDRESS --}}
                        <div class="flex items-start gap-2">

                            <i
                                data-lucide="navigation"
                                class="mt-0.5 h-4 w-4 shrink-0 text-gray-400"
                            ></i>

                            <p class="text-sm leading-6 text-gray-600">

                                @if(!empty($address['house_number']))

                                    {{ $address['house_number'] }},

                                @endif

                                {{ $address['street'] }},

                                {{ $address['barangay'] }},

                                {{ $address['municipality'] }},

                                {{ $address['province'] }}

                                {{ $address['postal_code'] }}

                            </p>

                        </div>


                        {{-- ACTIONS --}}
                        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-4">

                            <div>

                                @if(!$address['is_default'])

                                    <form
                                        action="{{ route('buyer.addresses.default', $address['id']) }}"
                                        method="POST"
                                    >

                                        @csrf

                                        <button
                                            type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-[#1F6F5B] hover:bg-[#EEF8F3] hover:text-[#1F6F5B]"
                                        >

                                            <i
                                                data-lucide="check"
                                                class="h-3.5 w-3.5"
                                            ></i>

                                            Set as Default

                                        </button>

                                    </form>

                                @else

                                    <span class="inline-flex items-center gap-1.5 text-xs font-medium text-[#1F6F5B]">

                                        <i
                                            data-lucide="badge-check"
                                            class="h-4 w-4"
                                        ></i>

                                        Default delivery address

                                    </span>

                                @endif

                            </div>


                            <div class="flex items-center gap-2">

                            <button
                                type="button"
                                data-address='@json($address + ['update_url' => route('buyer.addresses.update', $address['id'])])'
                                onclick="openEditAddress(this.dataset.address)"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-2 text-xs font-semibold text-gray-600 transition hover:border-[#1F6F5B] hover:bg-[#EEF8F3] hover:text-[#1F6F5B]"
                            >

                                <i data-lucide="pencil" class="h-3.5 w-3.5"></i>

                                Edit Address

                            </button>

                            <form
                                action="{{ route('buyer.addresses.delete', $address['id']) }}"
                                method="POST"
                                onsubmit="return confirm('Are you sure you want to remove this address?')"
                            >

                                @csrf

                                <button
                                    type="submit"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-red-100 px-3 py-2 text-xs font-semibold text-red-500 transition hover:bg-red-50"
                                >

                                    <i
                                        data-lucide="trash-2"
                                        class="h-3.5 w-3.5"
                                    ></i>

                                    Delete

                                </button>

                            </form>

                            </div>

                        </div>

                    </article>

                @endforeach

            </div>

        @endif

</x-buyer.account-shell>


{{-- ========================================================= --}}
{{-- ADD ADDRESS MODAL --}}
{{-- ========================================================= --}}

<div
    id="addressModal"
    class="fixed inset-0 z-50 hidden"
>

    {{-- OVERLAY --}}
    <div
        class="absolute inset-0 bg-black/40 backdrop-blur-[1px]"
        onclick="closeAddressModal()"
    ></div>


    {{-- MODAL WRAPPER --}}
    <div class="relative flex min-h-full items-center justify-center p-4">

        <div
            class="w-full max-w-2xl overflow-hidden rounded-2xl bg-white shadow-2xl"
            onclick="event.stopPropagation()"
        >

            {{-- ================================================= --}}
            {{-- MODAL HEADER --}}
            {{-- ================================================= --}}

            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-5 sm:px-6">

                <div class="flex items-center gap-3">

                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#DDF3EC]">

                        <i
                            data-lucide="map-pin"
                            class="h-5 w-5 text-[#1F6F5B]"
                        ></i>

                    </div>


                    <div>

                        <h2 id="addressModalTitle" class="text-lg font-semibold text-gray-900">
                            Add New Address
                        </h2>

                        <p class="mt-1 text-xs text-gray-500">
                            Enter your complete delivery information.
                        </p>

                    </div>

                </div>


                <button
                    type="button"
                    onclick="closeAddressModal()"
                    class="flex h-9 w-9 items-center justify-center rounded-lg text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                >

                    <i
                        data-lucide="x"
                        class="h-5 w-5"
                    ></i>

                </button>

            </div>


            {{-- ================================================= --}}
            {{-- FORM --}}
            {{-- ================================================= --}}

            <form
                id="addressForm"
                action="{{ route('buyer.addresses.store') }}"
                method="POST"
                class="max-h-[75vh] overflow-y-auto"
            >

                @csrf
                <input id="addressFormMethod" type="hidden" name="_method" value="PATCH" disabled>


                <div class="space-y-5 px-5 py-6 sm:px-6">


                    {{-- NAME + PHONE --}}
                    <div class="grid gap-5 sm:grid-cols-2">

                        <div>

                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Full Name
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="user"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                                ></i>

                                <input
                                    type="text"
                                    name="name"
                                    value="{{ old('name') }}"
                                    placeholder="Juan Dela Cruz"
                                    required
                                    class="w-full rounded-xl border border-gray-200 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-[#1F6F5B] focus:ring-2 focus:ring-[#DDF3EC]"
                                >

                            </div>

                            @error('name')

                                <p class="mt-1 text-xs text-red-500">
                                    {{ $message }}
                                </p>

                            @enderror

                        </div>


                        <div>

                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Phone Number
                            </label>

                            <div class="relative">

                                <i
                                    data-lucide="phone"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                                ></i>

                                <input
                                    type="text"
                                    name="phone"
                                    value="{{ old('phone') }}"
                                    placeholder="0912 345 6789"
                                    required
                                    class="w-full rounded-xl border border-gray-200 py-3 pl-10 pr-4 text-sm outline-none transition focus:border-[#1F6F5B] focus:ring-2 focus:ring-[#DDF3EC]"
                                >

                            </div>

                            @error('phone')

                                <p class="mt-1 text-xs text-red-500">
                                    {{ $message }}
                                </p>

                            @enderror

                        </div>

                    </div>


                    {{-- VERIFIED PSGC CASCADE --}}
                    <div class="grid gap-5 sm:grid-cols-2">
                        <div><label class="mb-2 block text-sm font-medium text-gray-700">Region</label><select id="buyerRegion" name="region" required class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm"><option value="">Select region</option></select></div>
                        <div><label class="mb-2 block text-sm font-medium text-gray-700">Province</label><select id="buyerProvince" name="province" class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm" disabled><option value="">Select region first</option></select></div>
                        <div><label class="mb-2 block text-sm font-medium text-gray-700">Municipality / City</label><select id="buyerCity" name="municipality" required class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm" disabled><option value="">Select province or region first</option></select></div>
                        <div><label class="mb-2 block text-sm font-medium text-gray-700">Barangay</label><select id="buyerBarangay" name="barangay" required class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm" disabled><option value="">Select city first</option></select></div>

                        <div>


                        <div>

                            <label class="mb-2 block text-sm font-medium text-gray-700">
                                Postal Code
                            </label>

                            <input
                                id="buyerPostalCode"
                                type="text"
                                name="postal_code"
                                value="{{ old('postal_code') }}"
                                placeholder="Auto-filled from city / municipality"
                                readonly
                                tabindex="-1"
                                class="w-full cursor-not-allowed rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700 outline-none"
                            >

                            @error('postal_code')

                                <p class="mt-1 text-xs text-red-500">
                                    {{ $message }}
                                </p>

                            @enderror

                        </div>

                    </div>


                    {{-- STREET --}}
                    <div>

                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Street / Subdivision
                        </label>

                        <input
                            type="text"
                            name="street"
                            value="{{ old('street') }}"
                            placeholder="Main Street"
                            required
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm outline-none transition focus:border-[#1F6F5B] focus:ring-2 focus:ring-[#DDF3EC]"
                        >

                        @error('street')

                            <p class="mt-1 text-xs text-red-500">
                                {{ $message }}
                            </p>

                        @enderror

                    </div>


                    {{-- MAP PIN (optional; shown once the tracking migration is applied) --}}
                    @if(\App\Support\TrackingSchema::pins())
                    <div class="md:col-span-2" data-pin-section>
                        <p class="mb-1 block text-sm font-medium text-gray-700">Pin your exact location <span class="font-normal text-gray-400">(Optional)</span></p>
                        <p class="mb-3 text-xs text-gray-500">Helps your rider find you and lets you follow the delivery route. Tap the map or use your current location, then drag the pin to adjust.</p>
                        <div id="address-pin-map" class="suki-map h-56 ring-1 ring-gray-200"><p>Map loads when you open this form.</p></div>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <button type="button" id="address-pin-locate" class="suki-btn suki-btn-outline"><i data-lucide="locate-fixed" class="h-4 w-4" aria-hidden="true"></i> Use my current location</button>
                            <button type="button" id="address-pin-clear" class="suki-btn suki-btn-outline" hidden><i data-lucide="x" class="h-4 w-4" aria-hidden="true"></i> Remove pin</button>
                            <p id="address-pin-state" class="text-xs text-gray-600" aria-live="polite">No pin set.</p>
                        </div>
                        <input type="hidden" name="latitude" value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" value="{{ old('longitude') }}">
                        <input type="hidden" name="location_accuracy_m" value="{{ old('location_accuracy_m') }}">
                        @error('latitude')<p class="mt-1 text-xs text-red-500">{{ $message }}</p>@enderror
                    </div>
                    @endif

                    {{-- HOUSE NUMBER --}}
                    <div>

                        <label class="mb-2 block text-sm font-medium text-gray-700">

                            House Number / Unit

                            <span class="font-normal text-gray-400">
                                (Optional)
                            </span>

                        </label>

                        <input
                            type="text"
                            name="house_number"
                            value="{{ old('house_number') }}"
                            placeholder="House 123 / Unit 4B"
                            class="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm outline-none transition focus:border-[#1F6F5B] focus:ring-2 focus:ring-[#DDF3EC]"
                        >

                    </div>


                    {{-- ADDRESS LABEL --}}
                    <div>

                        <label class="mb-2 block text-sm font-medium text-gray-700">
                            Address Label
                        </label>

                        <div class="grid grid-cols-3 gap-2">

                            {{-- HOME --}}
                            <label class="cursor-pointer">

                                <input
                                    type="radio"
                                    name="label"
                                    value="Home"
                                    class="peer sr-only"
                                    {{ old('label', 'Home') === 'Home' ? 'checked' : '' }}
                                >

                                <span class="flex items-center justify-center gap-2 rounded-xl border border-gray-200 px-3 py-3 text-xs font-medium text-gray-600 transition peer-checked:border-[#1F6F5B] peer-checked:bg-[#DDF3EC] peer-checked:text-[#1F6F5B]">

                                    <i
                                        data-lucide="house"
                                        class="h-4 w-4"
                                    ></i>

                                    Home

                                </span>

                            </label>


                            {{-- WORK --}}
                            <label class="cursor-pointer">

                                <input
                                    type="radio"
                                    name="label"
                                    value="Work"
                                    class="peer sr-only"
                                    {{ old('label') === 'Work' ? 'checked' : '' }}
                                >

                                <span class="flex items-center justify-center gap-2 rounded-xl border border-gray-200 px-3 py-3 text-xs font-medium text-gray-600 transition peer-checked:border-[#1F6F5B] peer-checked:bg-[#DDF3EC] peer-checked:text-[#1F6F5B]">

                                    <i
                                        data-lucide="briefcase"
                                        class="h-4 w-4"
                                    ></i>

                                    Work

                                </span>

                            </label>


                            {{-- OTHER --}}
                            <label class="cursor-pointer">

                                <input
                                    type="radio"
                                    name="label"
                                    value="Other"
                                    class="peer sr-only"
                                    {{ old('label') === 'Other' ? 'checked' : '' }}
                                >

                                <span class="flex items-center justify-center gap-2 rounded-xl border border-gray-200 px-3 py-3 text-xs font-medium text-gray-600 transition peer-checked:border-[#1F6F5B] peer-checked:bg-[#DDF3EC] peer-checked:text-[#1F6F5B]">

                                    <i
                                        data-lucide="map-pin"
                                        class="h-4 w-4"
                                    ></i>

                                    Other

                                </span>

                            </label>

                        </div>

                    </div>


                    {{-- DEFAULT --}}
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 bg-gray-50 px-4 py-3 transition hover:border-[#BFE7D8]">

                        <input
                            type="checkbox"
                            name="is_default"
                            value="1"
                            class="mt-0.5 h-4 w-4 rounded border-gray-300 accent-[#1F6F5B]"
                        >

                        <span>

                            <span class="block text-sm font-medium text-gray-700">
                                Set as my default address
                            </span>

                            <span class="mt-1 block text-xs text-gray-500">
                                This address will be selected automatically during checkout.
                            </span>

                        </span>

                    </label>

                </div>


                {{-- ================================================= --}}
                {{-- MODAL FOOTER --}}
                {{-- ================================================= --}}

                <div class="flex gap-3 border-t border-gray-100 bg-gray-50 px-5 py-4 sm:justify-end sm:px-6">

                    <button
                        type="button"
                        onclick="closeAddressModal()"
                        class="flex-1 rounded-xl border border-gray-200 bg-white px-5 py-3 text-sm font-semibold text-gray-600 transition hover:bg-gray-50 sm:flex-none"
                    >
                        Cancel
                    </button>


                    <button
                        type="submit"
                        class="flex-1 rounded-xl bg-[#1F6F5B] px-6 py-3 text-sm font-semibold text-white transition hover:bg-[#155244] sm:flex-none"
                    >

                        <span class="inline-flex items-center gap-2">

                            <i
                                data-lucide="save"
                                class="h-4 w-4"
                            ></i>

                            Save Address

                        </span>

                    </button>

                </div>

            </form>

        </div>

    </div>

</div>


{{-- ========================================================= --}}
{{-- SCRIPT --}}
{{-- ========================================================= --}}

<script>

    const addressModal = document.getElementById('addressModal');
    const addressForm = document.getElementById('addressForm');
    const addressMethod = document.getElementById('addressFormMethod');
    const addressTitle = document.getElementById('addressModalTitle');
    const addressStoreUrl = @json(route('buyer.addresses.store'));

    function showAddressModal() {
        addressModal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeAddressModal() {
        addressModal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }


    document
        .getElementById('addressModal')
        ?.addEventListener('keydown', function(event) {

            if (event.key === 'Escape') {

                closeAddressModal();

            }

        });


    document.addEventListener('keydown', function(event) {

        if (event.key === 'Escape') {

            closeAddressModal();

        }

    });

    (() => {
        const region = document.getElementById('buyerRegion'), province = document.getElementById('buyerProvince'), city = document.getElementById('buyerCity'), barangay = document.getElementById('buyerBarangay');
        const postalCode = document.getElementById('buyerPostalCode');
        if (!region) return;
        const fill = (select, items, text) => { select.innerHTML = `<option value="">${text}</option>`; items.forEach(item => select.add(new Option(item.name, item.code))); select.disabled = false; };
        const get = path => fetch(`/address/${path}`).then(r => r.ok ? r.json() : Promise.reject());
        const reset = (select, text) => { select.innerHTML = `<option value="">${text}</option>`; select.disabled = true; };
        const loadRegions = () => get('regions').then(items => fill(region, items, 'Select region'));
        const loadRegion = async () => { reset(province, 'Loading provinces...'); reset(city, 'Select province or region first'); reset(barangay, 'Select city first'); const items = await get(`regions/${encodeURIComponent(region.value)}/provinces`); if (items.length) fill(province, items, 'Select province'); else { reset(province, 'No province required'); fill(city, await get(`regions/${encodeURIComponent(region.value)}/cities-municipalities`), 'Select municipality / city'); } };
        const loadProvince = async () => { reset(city, 'Loading cities...'); reset(barangay, 'Select city first'); fill(city, await get(`provinces/${encodeURIComponent(province.value)}/cities-municipalities`), 'Select municipality / city'); };
        const loadPostalCode = async () => {
            if (!postalCode || !city.value) {
                if (postalCode) postalCode.value = '';
                return;
            }

            postalCode.value = '';

            try {
                const payload = await get(`cities-municipalities/${encodeURIComponent(city.value)}/postal-code`);
                postalCode.value = payload.postal_code || '';
            } catch (_) {
                postalCode.value = '';
            }
        };

        const loadCity = async () => {
            reset(barangay, 'Loading barangays...');
            await Promise.all([
                get(`cities-municipalities/${encodeURIComponent(city.value)}/barangays`)
                    .then(items => fill(barangay, items, 'Select barangay')),
                loadPostalCode(),
            ]);
        };
        const selectOption = (select, value) => { if (value && Array.from(select.options).some(option => option.value === value)) select.value = value; };

        region.addEventListener('change', loadRegion);
        province.addEventListener('change', loadProvince);
        city.addEventListener('change', loadCity);

        window.openAddressModal = () => {
            addressForm.reset();
            addressForm.action = addressStoreUrl;
            addressMethod.disabled = true;
            addressTitle.textContent = 'Add New Address';
            reset(province, 'Select region first'); reset(city, 'Select province or region first'); reset(barangay, 'Select city first');
            loadRegions();
            showAddressModal();
        };

        window.openEditAddress = async encodedAddress => {
            const address = JSON.parse(encodedAddress);
            addressForm.reset();
            addressForm.action = address.update_url;
            addressMethod.disabled = false;
            addressTitle.textContent = 'Edit Address';
            ['name', 'phone', 'street'].forEach(field => addressForm.elements[field].value = address[field] || '');
            if (postalCode) postalCode.value = address.postal_code || '';
            addressForm.querySelectorAll('input[name="label"]').forEach(input => input.checked = input.value === address.label);
            reset(province, 'Select region first'); reset(city, 'Select province or region first'); reset(barangay, 'Select city first');
            await loadRegions();
            selectOption(region, address.region_code);
            if (region.value) {
                await loadRegion();
                if (address.province_code) {
                    selectOption(province, address.province_code);
                    if (province.value) await loadProvince();
                }
                selectOption(city, address.city_municipality_code);
                if (city.value) {
                    await loadCity();
                    selectOption(barangay, address.barangay_code);
                }
            }
            showAddressModal();
        };

        loadRegions();
    })();

</script>

@if(\App\Support\TrackingSchema::pins())
@include('partials.delivery-map-assets')
<script>
(() => {
    const section = document.querySelector('[data-pin-section]');
    if (!section) return;
    const form = section.closest('form');
    const lat = form.elements.latitude, lng = form.elements.longitude, acc = form.elements.location_accuracy_m;
    const el = document.getElementById('address-pin-map'), state = document.getElementById('address-pin-state');
    const locateBtn = document.getElementById('address-pin-locate'), clearBtn = document.getElementById('address-pin-clear');
    const PH = { minLat: 4.2, maxLat: 21.5, minLng: 116, maxLng: 127 };
    let map = null, marker = null;

    const inPh = (a, b) => a >= PH.minLat && a <= PH.maxLat && b >= PH.minLng && b <= PH.maxLng;
    const describe = () => {
        const has = lat.value !== '' && lng.value !== '';
        clearBtn.hidden = !has;
        state.textContent = has ? `Pinned at ${(+lat.value).toFixed(5)}, ${(+lng.value).toFixed(5)}${acc.value ? ` (±${acc.value} m)` : ''}` : 'No pin set.';
    };
    const setPin = (a, b, accuracy) => {
        if (!inPh(a, b)) { state.textContent = 'That location is outside the Philippines. Please pin your delivery address.'; return; }
        lat.value = a.toFixed(7); lng.value = b.toFixed(7); acc.value = accuracy ? Math.round(accuracy) : '';
        if (map) {
            if (!marker) {
                marker = L.marker([a, b], { draggable: true, keyboard: true, title: 'Delivery pin' }).addTo(map);
                marker.on('dragend', () => { const p = marker.getLatLng(); setPin(p.lat, p.lng, null); });
            } else marker.setLatLng([a, b]);
            map.setView([a, b], Math.max(map.getZoom(), 16));
        }
        describe();
    };
    const clearPin = () => {
        lat.value = lng.value = acc.value = '';
        if (marker && map) { map.removeLayer(marker); marker = null; }
        describe();
    };
    const ensureMap = () => {
        if (!window.L) { el.innerHTML = '<p>The map could not load. You can still use your current location.</p>'; return; }
        if (!map) {
            el.textContent = ''; el.classList.add('suki-map-ready');
            // Initial view only (Metro Manila); no pin is placed until the buyer chooses one.
            map = L.map(el, { scrollWheelZoom: false }).setView([14.5995, 120.9842], 11);
            L.tileLayer(@json(config('services.maps.tile_url')), { maxZoom: 19, attribution: @json(config('services.maps.tile_attribution')) }).addTo(map);
            map.on('click', e => setPin(e.latlng.lat, e.latlng.lng, null));
        }
        setTimeout(() => map.invalidateSize(), 150);
        if (lat.value !== '' && lng.value !== '') setPin(+lat.value, +lng.value, acc.value ? +acc.value : null);
    };

    locateBtn.addEventListener('click', () => {
        if (!navigator.geolocation) { state.textContent = 'This device cannot share its location. Tap the map instead.'; return; }
        state.textContent = 'Finding your location…';
        navigator.geolocation.getCurrentPosition(
            pos => setPin(pos.coords.latitude, pos.coords.longitude, pos.coords.accuracy),
            err => { state.textContent = err.code === 1 ? 'Location permission is off. Tap the map to place your pin instead.' : 'Could not get your location. Tap the map instead.'; },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    });
    clearBtn.addEventListener('click', clearPin);

    // Hook the existing modal openers.
    const openAdd = window.openAddressModal, openEdit = window.openEditAddress;
    window.openAddressModal = (...args) => { const r = openAdd(...args); clearPin(); ensureMap(); return r; };
    window.openEditAddress = async (encoded, ...rest) => {
        const r = await openEdit(encoded, ...rest);
        const address = JSON.parse(encoded);
        clearPin();
        if (address.latitude != null && address.longitude != null) { lat.value = address.latitude; lng.value = address.longitude; }
        ensureMap(); describe();
        return r;
    };
    describe();
})();
</script>
@endif

@endsection
