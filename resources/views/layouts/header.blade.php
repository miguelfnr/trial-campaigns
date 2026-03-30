@php $current = Route::currentRouteName(); @endphp

<header class="flex flex-col justify-center items-center h-24 gap-10">
    <h1 class="text-3xl font-bold">Campaign Dashboard</h1>

    <nav class="flex justify-center p-2 space-x-6 bg-white w-2/3">
        <a href="{{ route('contacts.index') }}"
           class="{{ $current == 'contacts.index' ? 'font-bold text-green-500' : 'hover:underline hover:text-green-500' }}">
            Contacts
        </a>
        <a href="{{ route('lists.index') }}"
           class="{{ $current == 'lists.index' ? 'font-bold text-green-500' : 'hover:underline hover:text-green-500' }}">
            Contact Lists
        </a>
        <a href="{{ route('campaigns.index') }}"
           class="{{ $current == 'campaigns.index' ? 'font-bold text-green-500' : 'hover:underline hover:text-green-500' }}">
            Campaigns
        </a>
    </nav>
</header>
