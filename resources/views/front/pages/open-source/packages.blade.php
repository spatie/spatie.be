<x-page
    title="Laravel, PHP, Rust, Go and JavaScript Packages"
    body-class="bg-oss-black text-oss-gray font-medium font-pt antialiased"
    dark
    footerCta
    livewire
>

    <x-og-image view="og-image.oss" :data="[
        'title' => 'Open source packages for PHP, Laravel, Rust, Go & JavaScript',
        'url' => 'spatie.be/open-source/packages'
    ]" />

    @push('head')
        @vite(['resources/js/front/gradient.jsx'])
        <style>html { scroll-behavior: smooth; background: #050508; }</style>
    @endpush
    @push('startBody')
        <div class="sm:motion-safe:hidden absolute top-0 left-0 right-0 z-0 pointer-events-none">
            <img src="/images/gradient-placeholder-oss.webp" class="w-full aspect-[9/16] object-cover" alt="" fetchpriority=high>
            <div class="absolute inset-0 z-10 w-full h-full bg-gradient-to-b from-transparent to-oss-black"></div>
        </div>
        <div class="hidden sm:motion-safe:block">
            <div
                x-show="show"
                x-data="{ show: false }"
                x-init="setTimeout(() => show = true, 50)"
                x-transition.opacity.duration.1000ms
                x-cloak
                class="absolute top-0 left-0 right-0 z-0 pointer-events-none"
            >
                <div class="relative aspect-[9/16] sm:aspect-video w-full overflow-hidden">
                    <img src="/images/gradient-placeholder-oss.webp" class="absolute inset-0 h-full w-full object-cover" alt="" fetchpriority="high">
                    <div id="gradient" class="absolute inset-0 h-full w-full opacity-0 transition-opacity duration-1000"
                         data-url="https://www.shadergradient.co/customize?animate=on&axesHelper=off&bgColor1=%23000000&bgColor2=%23000000&brightness=0.6&cAzimuthAngle=250&cDistance=1.5&cPolarAngle=140&cameraZoom=12.5&color1=%239e0b68&color2=%231f0059&color3=%235b00b8&embedMode=off&envPreset=city&fov=45&gizmoHelper=hide&grain=off&lightType=3d&pixelDensity=1.1&positionX=0&positionY=0&positionZ=0&range=disabled&reflection=0.5&rotationX=0&rotationY=0&rotationZ=140&shader=defaults&type=sphere&uAmplitude=2.3&uDensity=1.4&uFrequency=5.5&uSpeed=0.05&uStrength=1.2&uTime=0&wireframe=false"></div>
                    <div class="absolute inset-0 z-10 w-full h-full aspect-video bg-gradient-to-b from-transparent to-oss-black"></div>
                </div>
            </div>
        </div>
    @endpush

    <x-slot name="description">
        Explore our open source packages for Laravel, PHP, Rust, Go and JavaScript. Filter by language to find your next package.
    </x-slot>


    <div class="px-3 sm:px-16 md:px-10 lg:px-16 space-y-16 sm:space-y-24">

        <x-oss-menu title="Packages">
            <x-slot:subtitle>
                <span>We've created packages for Laravel, PHP, Rust, Go and JavaScript. Our PHP packages have been downloaded {{ ucfirst(App\Models\Repository::humanReadableDownloadCount()) }} times on Packagist!</span>
                <a class="mt-10 flex items-center gap-x-6" href="#packages">
                    <svg class="w-12 h-12" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 48 48"><rect width="46" height="46" x="1" y="1" stroke="#A5A4A3" stroke-width="2" rx="23"/><path fill="#EAE8E5" d="m24 29.416.706-.707 6-6 .71-.709L30 20.584l-.707.707L24 26.584l-5.294-5.29-.706-.71L16.584 22l.706.706 6 6 .71.71Z"/></svg>
                    {{ $language ? "{$language} packages" : 'All packages' }}
                </a>
            </x-slot:subtitle>
        </x-oss-menu>

        @unless($language)
        <section class="w-full relative px-7 lg:px-0 max-w-screen-xl mx-auto">
            <x-oss-content class="flex-col-reverse" aside-width="w-full" content-width="w-full" align-items="items-start">
                <x-slot:aside>
                    <h2 class="font-druk uppercase text-[50px] md:text-[96px] mb-9 leading-none">Featured</h2>
                    <p class="text-[20px] mb-6">Some of our open source highlights and packages that we have long supported (and will continue to support!).</p>

                    @include('front.pages.open-source.partials.sponsors')
                </x-slot:aside>

                <div class="mt-12 grid gap-9 sm:mt-0">
                    @foreach (\App\Models\Repository::whereIn('name', ['laravel-backup', 'laravel-medialibrary', 'laravel-health', 'laravel-query-builder', 'simple-excel'])->get() as $repository)
                        <x-oss-link-card>
                            <x-slot:title>
                                <a href="{{ $repository->url }}" target="_blank" class="flex items-center justify-between">
                                    <span>{{ $repository->name }}</span>
                                    <svg class="w-2.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 9 15"><path fill="#EAE8E5" d="m8.915 7.5-.706.706-6 6-.71.71L.085 13.5l.706-.706L6.084 7.5.794 2.206.083 1.5 1.5.084l.706.707 6 6 .71.709Z"/></svg>
                                </a>
                            </x-slot:title>
                            <p>{{ $repository->description }}</p>
                            <div class="flex items-center gap-2">
                                <svg class="w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 18 16"><path fill="#EAE8E5" d="m9.003 0 2.703 5.125 5.71.987-4.04 4.154L14.2 16l-5.197-2.556L3.803 16l.825-5.734L.591 6.112l5.706-.987L9.003 0Z"/></svg>
                                <span>{{ number_format($repository->stars) }}</span>
                            </div>
                        </x-oss-link-card>
                    @endforeach
                </div>
            </x-oss-content>
        </section>

        <section class="w-full relative pt-10 md:pt-40 px-7 lg:px-0 max-w-screen-xl mx-auto">
            <svg class="absolute top-0 left-0 right-0" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" fill="none" viewBox="0 0 1320 1271"><g opacity=".2"><mask id="mask0_541_2018" width="1082" height="1082" x="119" y="190" maskUnits="userSpaceOnUse" style="mask-type:alpha"><path stroke="#fff" d="M300 191H144c-13.255 0-24 10.745-24 24v156m180-180v180m0-180h180M300 371H120m180 0h180m-180 0v180M120 371v180m360-360v180m0-180h180M480 371h180m-180 0v180m180-360v180m0-180h180M660 371h180m-180 0v180m180-360v180m0-180h180M840 371h180m-180 0v180m180-360v180m0-180h156c13.25 0 24 10.745 24 24v156m-180 0h180m-180 0v180m180-180v180m-900 0H120m180 0h180m-180 0v180M120 551v180m360-180h180m-180 0v180m180-180h180m-180 0v180m180-180h180m-180 0v180m180-180h180m-180 0v180m180-180v180m-900 0H120m180 0h180m-180 0v180M120 731v180m360-180h180m-180 0v180m180-180h180m-180 0v180m180-180h180m-180 0v180m180-180h180m-180 0v180m180-180v180m-900 0H120m180 0h180m-180 0v180M120 911v180m360-180h180m-180 0v180m180-180h180m-180 0v180m180-180h180m-180 0v180m180-180h180m-180 0v180m180-180v180m-900 0H120m180 0h180m-180 0v180m-180-180v156c0 13.25 10.745 24 24 24h156m180-180h180m-180 0v180m180-180h180m-180 0v180m180-180h180m-180 0v180m180-180h180m-180 0v180m180-180v156c0 13.25-10.75 24-24 24h-156m-720 0h180m0 0h180m0 0h180m0 0h180"/></mask><g mask="url(#mask0_541_2018)"><rect width="1080" height="1080" x="120" y="191" fill="url(#paint0_linear_541_2018)" rx="24"/></g></g><path fill="url(#paint1_linear_541_2018)" d="M1320 0H96C42.98 0 0 42.98 0 96v984h1320V0Z"/><path fill="url(#pattern0_541_2018)" d="M1320 0H96C42.98 0 0 42.98 0 96v984h1320V0Z"/><defs><linearGradient id="paint0_linear_541_2018" x1="660" x2="660" y1="191" y2="1271" gradientUnits="userSpaceOnUse"><stop stop-color="#fff"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient><linearGradient id="paint1_linear_541_2018" x1="0" x2="1045.76" y1="0" y2="1575.27" gradientUnits="userSpaceOnUse"><stop stop-color="#50E69B"/><stop offset=".375" stop-color="#050508" stop-opacity="0"/></linearGradient><pattern id="pattern0_541_2018" width=".195" height=".239" patternContentUnits="objectBoundingBox"><use xlink:href="#image0_541_2018" transform="scale(.00076 .00093)"/></pattern><image xlink:href="data:image/png;base64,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" id="image0_541_2018" width="258" height="258"/></defs></svg>

            <x-oss-staggered-title offset="md:-ml-[11rem]">
                <x-slot:icon>
                    <svg class="w-8 h-8 sm:w-12 sm:h-12 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 48 48"><g fill="#50E69B" clip-path="url(#clip0_541_2025)"><path d="M0 24a24 24 0 1 1 48 0 24 24 0 0 1-48 0ZM24 9.75a1.49 1.49 0 0 0-1.34.834l-3.394 6.882-7.594 1.106a1.503 1.503 0 0 0-.834 2.56l5.493 5.362-1.293 7.565a1.481 1.481 0 0 0 .6 1.463c.468.328 1.078.384 1.574.112L24 32.072l6.797 3.572a1.512 1.512 0 0 0 1.584-.113c.469-.337.694-.9.6-1.462l-1.294-7.566 5.494-5.362c.413-.403.553-.994.375-1.538a1.508 1.508 0 0 0-1.21-1.022l-7.602-1.106-3.394-6.881a1.495 1.495 0 0 0-1.34-.835L24 9.75Z" opacity=".4"/><path d="M25.34 10.584a1.495 1.495 0 0 0-2.68 0l-3.395 6.882-7.603 1.106a1.503 1.503 0 0 0-.834 2.56l5.494 5.362-1.294 7.565a1.481 1.481 0 0 0 .6 1.463 1.512 1.512 0 0 0 1.584.112L24 32.072l6.797 3.572a1.512 1.512 0 0 0 1.584-.113c.469-.337.694-.9.6-1.462l-1.294-7.566 5.494-5.362c.413-.403.553-.994.375-1.538a1.507 1.507 0 0 0-1.21-1.022l-7.593-1.106-3.394-6.881-.019-.01Z"/></g><defs><clipPath id="clip0_541_2025"><path fill="#fff" d="M0 0h48v48H0z"/></clipPath></defs></svg>
                </x-slot:icon>
                <x-slot:line1>Favorite packages</x-slot:line1>
                <x-slot:line2>from our team</x-slot:line2>
            </x-oss-staggered-title>

            <x-oss-content>
                <p>We've asked some of our colleagues about their favorite packages and why they enjoy them.</p>
            </x-oss-content>

            <div class="max-w-[1080px] mx-auto mt-12 md:mt-28 flex flex-col gap-10">
                @php($favourites = [
                    // [
                    //     'package' => 'typescript-transformer',
                    //     'name' => 'Niels',
                    //     'avatar' => asset('images/avatars/avatar-niels.png'),
                    //     'reason' => 'At Spatie, we are a fan of Inertia. This package truly shines when we need to define types for both PHP and TypeScript, and keep them in sync. By parsing PHP files and transforming them into TypeScript type declarations, we save time and mental effort but also streamline the refactoring process.',
                    // ],
                    [
                        'package' => 'laravel-sluggable',
                        'name' => 'Ruben',
                        'avatar' => 'https://www.gravatar.com/avatar/66af5988d027714e07f27274f03b30d1?s=96&d=mp',
                        'reason' => 'It was the first Spatie package I\'ve ever added to one of my composer.json files. At that time, I wasn\'t working for Spatie yet, but I loved the idea of such a simple package. It has only one use case: take the field of an Eloquent model and make a slug from it so that the model can be queried with that slug. The docs are excellent, and the API is easy to use. It is the perfect example of a terrific Spatie package. And it, in the end, made me start working at Spatie.',
                    ],
                    [
                        'package' => 'laravel-horizon-watcher',
                        'name' => 'Tim',
                        'avatar' => 'https://www.gravatar.com/avatar/cf964d2af4fefbde315855982cde3a32?s=96&d=mp',
                        'reason' => 'For saving me from the dozen times I wondered \'Why is my change not reflecting?\' when I first started to work with queues.',
                    ],
                    [
                        'package' => 'laravel-blade-x',
                        'name' => 'Alex',
                        'avatar' => 'https://www.gravatar.com/avatar/c46a1f02a0fa51179c5bee5e42c587e1?s=96&d=mp',
                        'reason' => 'Despite being abandoned, the Blade X package now lives on in Laravel. It added custom HTML components to Laravel before Blade components were natively supported. Hacked together on a Friday afternoon when both project managers were MIA, this package started with an friendly discussion over lunch and ended with the entire Spatie team ditching \'real work\' (who needs that, right?) to tinker with this gem. I love how an impulsive "there\'s nothing stopping us from doing this weird thing"-idea ended up with 180.000 downloads thanks to a fun afternoon with the team.',
                    ],
                    [
                        'package' => 'phpunit-snapshot-assertions',
                        'name' => 'Seb',
                        'avatar' => 'https://www.gravatar.com/avatar/27e1bbf570a99f9a73dd0f34af844db1?s=96&d=mp',
                        'reason' => 'I love playing with off-beat ways to make tests more readable and joyful to write. Snapshot testing was popularized by Jest to test UI components. I thought it would be a great fit for testing large data, so I wrote a PHPUnit package to bring it to PHP.',
                    ],
                    // [
                    //     'package' => 'simple-excel',
                    //     'name' => 'Rias',
                    //     'avatar' => asset('images/avatars/avatar-rias.png'),
                    //     'reason' => 'The name says it all, it makes exporting and importing Excel & CSV files simple. Every project needs some kind of importing or exporting, this package just makes it a breeze.',
                    // ],
                    [
                        'package' => 'laravel-medialibrary',
                        'name' => 'Freek',
                        'avatar' => 'https://www.gravatar.com/avatar/a1b4b398630bbd32b77a82cbc37fae9a?s=96&d=mp',
                        'reason' => 'At Spatie, we use Media Library in every single project. I still remember I was still learning some basics of Laravel when coding up the first version of the media library. For the media conversions, queues are used, and this was the very first time I used queuing which felt very empowering. Currently, the package is already at v11, which is a nice indication of how much we interacted on this package, it\'s well polished now.',
                    ],
                ])
                @php($favouriteRepositories = \App\Models\Repository::whereIn('name', \Illuminate\Support\Arr::pluck($favourites, 'package'))->get())
                @foreach (collect($favourites)->shuffle()->take(3) as $favourite)
                    @php($repository = $favouriteRepositories->where('name', $favourite['package'])->first())
                    <x-oss-link-card :class="'max-w-[640px] ' . ($loop->even ? 'ml-auto' : '')">
                        <x-slot:title>
                            <a href="{{ $repository?->url }}" target="_blank" class="flex items-center justify-between text-oss-green">
                                <span>{{ $repository?->name ?? $favourite['package'] }}</span>
                                <svg class="w-2.5 fill-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 9 15"><path d="m8.915 7.5-.706.706-6 6-.71.71L.085 13.5l.706-.706L6.084 7.5.794 2.206.083 1.5 1.5.084l.706.707 6 6 .71.709Z"/></svg>
                            </a>
                        </x-slot:title>
                        <p class="text-[16px] mb-9">{{ $favourite['reason'] }}</p>
                        <div class="flex items-center gap-5">
                            <img class="w-12 h-12 rounded-full" src="{{ $favourite['avatar'] }}" alt="" loading="lazy">
                            <div class="flex flex-col text-[16px] leading-tight">
                                <span class="font-bold">{{ $favourite['name'] }}</span>
                            </div>
                        </div>
                    </x-oss-link-card>
                @endforeach
            </div>
        </section>

        @endunless

        <section
            id="packages"
            class="border-t border-oss-gray-extra-dark pt-20 pb-20 w-full relative px-7 lg:px-0 max-w-[1320px] mx-auto"
            x-data="{
                query: '',
                language: @js($language),
                haystacks: @js($allRepositoryHaystacks),
                repositoryLanguages: @js($allRepositories->pluck('language')),
                matches(index) {
                    return (!this.language || this.repositoryLanguages[index] === this.language)
                        && this.haystacks[index].includes(this.query.toLowerCase());
                },
                selectLanguage(language) {
                    this.language = language;
                    const url = new URL(window.location.href);
                    language ? url.searchParams.set('language', language) : url.searchParams.delete('language');
                    history.replaceState(null, '', url);
                },
                get noMatches() {
                    return !this.haystacks.some((haystack, index) => this.matches(index));
                },
            }"
            @keydown.window.escape="query = ''"
        >
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-8 mb-8">
                <h2 class="font-druk uppercase font-bold text-[50px] md:text-[96px] leading-[0.9]"><span x-text="language || 'All'">{{ $language ?? 'All' }}</span><br>packages</h2>
                <div class="md:max-w-md w-full relative">
                    <input
                        type="search"
                        aria-label="Filter packages by name or description"
                        placeholder="Filter packages…"
                        autocomplete="off"
                        x-model="query"
                        class="w-full bg-oss-black text-oss-gray rounded-[12px] h-14 px-5 pr-12 border border-oss-gray-extra-dark placeholder:text-oss-gray-dark focus:border-oss-gray-dark focus:outline-none"
                    >
                    <svg class="w-5 h-5 right-4 top-1/2 -translate-y-1/2 absolute text-oss-gray-dark" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><path stroke="currentColor" stroke-width="2" d="m19 19-4-4m-4 2a6 6 0 1 1 0-12 6 6 0 0 1 0 12Z"/></svg>
                </div>
            </div>

            <nav aria-label="Filter packages by language" class="flex flex-wrap items-center gap-x-1.5 gap-y-3 mb-8 text-sm">
                @foreach (collect(['All'])->merge($languages) as $option)
                    <a
                        href="{{ route('open-source.packages', $option === 'All' ? [] : ['language' => $option]) }}#packages"
                        @click="if (!$event.metaKey && !$event.ctrlKey && !$event.shiftKey && !$event.altKey) { $event.preventDefault(); selectLanguage(@js($option === 'All' ? null : $option)); }"
                        :aria-current="(language || 'All') === @js($option) ? 'true' : null"
                        @if(($language ?? 'All') === $option) aria-current="true" @endif
                        @class([
                            'relative inline-flex items-center justify-center min-h-8 min-w-[44px] px-3 py-1 rounded-full border before:absolute before:inset-x-0 before:-inset-y-[7px] transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-oss-gray',
                            'bg-oss-gray text-oss-black border-oss-gray' => ($language ?? 'All') === $option,
                            'border-oss-gray-dark text-oss-gray hover:bg-white/10' => ($language ?? 'All') !== $option,
                        ])
                        :class="{
                            'bg-oss-gray text-oss-black border-oss-gray': (language || 'All') === @js($option),
                            'border-oss-gray-dark text-oss-gray hover:bg-white/10': (language || 'All') !== @js($option),
                        }"
                    >{{ $option }}</a>
                @endforeach
            </nav>

            @if(!$allRepositories->contains('language', 'Go'))
                <p x-show="language === 'Go'" @if($language !== 'Go') style="display: none" @endif class="py-10 text-lg text-oss-gray-dark">Our first Go packages are on their way. <a href="{{ route('open-source.go') }}" class="underline underline-offset-4">Follow the Go ports.</a></p>
            @endif

            <div
                class="lg:columns-2 lg:gap-x-12 border-t border-oss-gray-extra-dark"
                x-effect="[...$el.children]
                    .sort((first, second) => ['Rust', 'Go'].includes(language)
                        ? first.dataset.name.localeCompare(second.dataset.name)
                        : first.dataset.index - second.dataset.index)
                    .forEach(row => $el.appendChild(row))"
            >
                @foreach (in_array($language, ['Rust', 'Go'], true) ? $allRepositories->sortBy('name') : $allRepositories as $i => $repository)
                    <a
                        href="{{ $repository->url }}"
                        target="_blank"
                        rel="noopener"
                        data-name="{{ $repository->name }}"
                        data-index="{{ $i }}"
                        @class([
                            'group items-center gap-4 py-3 -mx-3 px-3 border-b border-oss-gray-extra-dark hover:bg-white/5 transition break-inside-avoid',
                            'flex' => !$language || $repository->language === $language,
                            'hidden' => $language && $repository->language !== $language,
                        ])
                        :class="{ flex: matches({{ $i }}), hidden: !matches({{ $i }}) }"
                    >
                        <div class="flex-1 min-w-0">
                            <div class="leading-normal">
                                <div class="flex items-center gap-3">
                                    <h3 class="text-base font-semibold text-oss-gray truncate">{{ $repository->name }}</h3>
                                    @if($repository->language)
                                        <span class="shrink-0 text-xs text-oss-gray-dark">{{ $repository->language }}</span>
                                    @endif
                                </div>
                                @if ($repository->description)
                                    <p class="text-sm text-oss-gray-dark truncate">{{ $repository->description }}</p>
                                @endif
                            </div>
                        </div>
                        @if ($allRepositoryStarsLabels[$i])
                            <span class="shrink-0 inline-flex items-center gap-1 text-xs font-semibold text-oss-gray-dark tabular-nums uppercase">
                                <svg viewBox="0 0 24 24" class="w-3.5 h-3.5" fill="currentColor" aria-hidden="true">
                                    <path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                                </svg>
                                {{ $allRepositoryStarsLabels[$i] }}
                            </span>
                        @endif
                        <svg class="w-2 fill-current text-oss-gray-dark group-hover:text-oss-gray shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 9 15">
                            <path d="m8.915 7.5-.706.706-6 6-.71.71L.085 13.5l.706-.706L6.084 7.5.794 2.206.083 1.5 1.5.084l.706.707 6 6 .71.709Z"/>
                        </svg>
                    </a>
                @endforeach
            </div>

            <p
                x-show="noMatches"
                x-cloak
                role="status"
                class="text-center py-16 text-oss-gray-dark"
            >
                <span x-show="query">No packages match “<span class="font-semibold text-oss-gray" x-text="query"></span>”<span x-show="language"> in <span x-text="language"></span></span>.</span>
                <span x-show="!query && language !== 'Go'">No packages found<span x-show="language"> for <span x-text="language"></span></span>.</span>
            </p>
        </section>
    </div>
</x-page>
