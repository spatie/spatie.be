<section id="header" class="md:flex w-full max-w-[1080px] mx-auto mt-8 sm:mt-20 md:mt-24 mb-24 md:mb-52 px-7 lg:px-0">
    <div class="w-full mb-10 md:mb-0">
        <h1 class="font-druk uppercase text-[72px] lg:text-[144px] leading-[0.8] font-bold mb-10">{!! $title !!}</h1>
        <h2 class="text-[18px] sm:text-2xl font-medium max-w-[600px]">{!! $subtitle !!}</h2>
    </div>
    <aside class="w-full max-w-[360px] flex-shrink-0 md:pl-32 flex flex-col md:justify-end md:items-end pt-10 md:pt-0 border-t md:border-t-0 md:border-l border-white/20">
        <ul class="text-xl w-full space-y-3 sm:max-w-[240px]">
            <li class="{{ Route::is('open-source.index') ? 'font-bold' : 'text-white/50' }} hover:text-white transition-colors">
                <a wire:navigate.hover href="{{ route('open-source.index') }}" class="flex items-center justify-between">
                    <span>Open source</span>
                    <svg class="fill-current w-2.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 7 12"><path d="m6.687 6-.53.53-4.5 4.5-.532.532L.063 10.5l.53-.53L4.563 6 .596 2.03.063 1.5 1.125.438l.53.53 4.5 4.5.532.532Z"/></svg>
                </a>
            </li>
            <li class="{{ Route::is('open-source.packages') ? 'font-bold' : 'text-white/50' }} hover:text-white transition-colors">
                <a wire:navigate.hover href="{{ route('open-source.packages') }}" class="flex items-center justify-between">
                    <span>Packages</span>
                    <svg class="fill-current w-2.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 7 12"><path d="m6.687 6-.53.53-4.5 4.5-.532.532L.063 10.5l.53-.53L4.563 6 .596 2.03.063 1.5 1.125.438l.53.53 4.5 4.5.532.532Z"/></svg>
                </a>
            </li>
            <li class="{{ Route::is('open-source.rust') ? 'font-bold' : 'text-white/50' }} hover:text-white transition-colors">
                <a wire:navigate.hover href="{{ route('open-source.rust') }}" class="flex items-center justify-between">
                    <span>Laravel Rust</span>
                    <svg class="fill-current w-2.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 7 12"><path d="m6.687 6-.53.53-4.5 4.5-.532.532L.063 10.5l.53-.53L4.563 6 .596 2.03.063 1.5 1.125.438l.53.53 4.5 4.5.532.532Z"/></svg>
                </a>
            </li>
            <li class="{{ Route::is('open-source.go') ? 'font-bold' : 'text-white/50' }} hover:text-white transition-colors">
                <a wire:navigate.hover href="{{ route('open-source.go') }}" class="flex items-center justify-between">
                    <span>Laravel Go</span>
                    <svg class="fill-current w-2.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 7 12"><path d="m6.687 6-.53.53-4.5 4.5-.532.532L.063 10.5l.53-.53L4.563 6 .596 2.03.063 1.5 1.125.438l.53.53 4.5 4.5.532.532Z"/></svg>
                </a>
            </li>
            <li class="{{ Route::is('open-source.postcards') ? 'font-bold' : 'text-white/50' }} hover:text-white transition-colors">
                <a wire:navigate.hover href="{{ route('open-source.postcards') }}" class="flex items-center justify-between">
                    <span>Postcards</span>
                    <svg class="fill-current w-2.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 7 12"><path d="m6.687 6-.53.53-4.5 4.5-.532.532L.063 10.5l.53-.53L4.563 6 .596 2.03.063 1.5 1.125.438l.53.53 4.5 4.5.532.532Z"/></svg>
                </a>
            </li>
            <li class="text-white/50 hover:text-white transition-colors">
                <a href="{{ route('guidelines') }}" class="flex items-center justify-between">
                    <span>Guidelines</span>
                    <svg class="fill-current w-2.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 7 12"><path d="m6.687 6-.53.53-4.5 4.5-.532.532L.063 10.5l.53-.53L4.563 6 .596 2.03.063 1.5 1.125.438l.53.53 4.5 4.5.532.532Z"/></svg>
                </a>
            </li>
            <li class="text-white/50 hover:text-white transition-colors">
                <a href="{{ route('docs') }}" class="flex items-center justify-between">
                    <span>Documentation</span>
                    <svg class="fill-current w-2.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 7 12"><path d="m6.687 6-.53.53-4.5 4.5-.532.532L.063 10.5l.53-.53L4.563 6 .596 2.03.063 1.5 1.125.438l.53.53 4.5 4.5.532.532Z"/></svg>
                </a>
            </li>
        </ul>
    </aside>
</section>

<nav
    x-cloak
    x-data="{
        headerHeight: 0,
        scrollTop: 0,
        initialActive: @js(match(true) {
            Route::is('open-source.index') => 0,
            Route::is('open-source.packages') => 1,
            Route::is('open-source.rust') => 2,
            Route::is('open-source.go') => 3,
            Route::is('open-source.postcards') => 4,
            default => 0,
        }),
        active: 0,
    }"
    x-init="headerHeight = document.getElementById('header').getBoundingClientRect().height; scrollTop = window.scrollY; active = initialActive;"
    x-on:scroll.window.lazy="scrollTop = window.scrollY;"
    x-bind:class="scrollTop > headerHeight ? 'translate-y-0' : 'translate-y-[200%]'"
    class="text-xs min-[380px]:text-sm sm:text-base transition-transform fixed z-50 bottom-8 left-1/2 -translate-x-1/2 max-w-[600px] w-[calc(100%-1rem)] link-card bg-link-card shadow-oss-card rounded-[38px] p-1.5 flex items-center backdrop-blur-lg"
>
    <div class="absolute bg-oss-gray rounded-[100px] h-12 transition-transform" style="width: calc((100% - 0.75rem) / 5)" x-bind:style="`width: calc((100% - 0.75rem) / 5); transform: translateX(${active * 100}%)`"></div>
    @foreach ([
        ['url' => route('open-source.index'), 'title' => 'Open source'],
        ['url' => route('open-source.packages'), 'title' => 'Packages'],
        ['url' => route('open-source.rust'), 'title' => 'Laravel Rust'],
        ['url' => route('open-source.go'), 'title' => 'Laravel Go'],
        ['url' => route('open-source.postcards'), 'title' => 'Postcards'],
    ] as $index => $link)
        <a
            href="{{ $link['url'] }}"
            wire:navigate.hover
            x-on:mouseover="active = {{ $index }}"
            x-on:mouseout="active = initialActive"
            x-bind:class="active === {{ $index }} ? 'text-oss-black' : ''"
            class="relative flex items-center justify-center min-h-12 px-0.5 py-1 sm:px-3 flex-1 min-w-0 text-center leading-tight rounded-[100px] transition-colors"
        >
            {{ $link['title'] }}
        </a>
    @endforeach
</nav>
