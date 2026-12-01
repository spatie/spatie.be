<x-page
    title="Rust packages for Laravel and beyond"
    body-class="bg-oss-black text-oss-gray font-medium font-pt antialiased"
    dark
    footerCta
    livewire
>
    <x-slot name="description">Explore Spatie's Rust packages for Laravel and framework-agnostic projects, with familiar APIs from our PHP packages and documentation for every port.</x-slot>

    <x-og-image view="og-image.oss" :data="[
        'title' => 'Rust packages for Laravel and beyond',
        'url' => 'spatie.be/open-source/rust'
    ]" />

    @push('head')
        <style>
            html { background: #050508; }
            .rust-page { --rust-accent: #efa47a; }
            .rust-page a:focus-visible { outline: 2px solid var(--rust-accent); outline-offset: 5px; }
            .rust-illustration { color: var(--rust-accent); }
        </style>
    @endpush

    @push('startBody')
        <div aria-hidden="true" class="absolute inset-x-0 top-0 h-[900px] pointer-events-none" style="background: radial-gradient(ellipse at 15% 0%, #70361f 0%, transparent 65%);"></div>
    @endpush

    <div class="rust-page relative px-3 sm:px-16 md:px-10 lg:px-16 pb-24">
        <x-oss-menu title="Rust<br>packages">
            <x-slot:subtitle>
                <span class="block">We've brought a selection of our PHP packages to Rust. Familiar APIs for Laravel Rust, and tools you can use in any Rust project.</span>
                <a href="#rust-packages" class="mt-8 flex w-fit items-center gap-4 min-h-[44px] underline underline-offset-8 decoration-white/40 hover:decoration-current">
                    Browse the packages <span aria-hidden="true">↓</span>
                </a>
            </x-slot:subtitle>
        </x-oss-menu>

        <section aria-labelledby="rust-introduction" class="relative max-w-[1080px] mx-auto px-7 lg:px-0 mb-24 md:mb-40">
            <div class="grid md:grid-cols-[1fr_2fr] gap-10 md:gap-16 items-start border-t border-white/20 pt-10 md:pt-16">
                <div>
                    <svg aria-hidden="true" class="rust-illustration w-40 sm:w-52 mb-8 -rotate-6" viewBox="0 0 240 160" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M66 86 43 70 26 79M63 101 35 99 18 112M72 115 48 126 42 144M174 86 197 70 214 79M177 101 205 99 222 112M168 115 192 126 198 144" stroke="currentColor" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M68 77 49 55M172 77 191 55" stroke="currentColor" stroke-width="8" stroke-linecap="round"/>
                        <path d="M50 60C26 64 17 37 30 22L40 39 50 19C69 34 70 54 50 60ZM190 60C214 64 223 37 210 22L200 39 190 19C171 34 170 54 190 60Z" fill="currentColor"/>
                        <path d="M59 94C59 63 82 52 120 52S181 63 181 94 158 136 120 136 59 125 59 94Z" fill="currentColor"/>
                        <path d="M98 61 94 43M142 61 146 43" stroke="currentColor" stroke-width="8" stroke-linecap="round"/>
                        <circle cx="94" cy="40" r="11" fill="currentColor"/><circle cx="146" cy="40" r="11" fill="currentColor"/>
                        <circle cx="96" cy="39" r="4" fill="#050508"/><circle cx="144" cy="39" r="4" fill="#050508"/>
                        <path d="M107 97Q120 109 133 97" stroke="#050508" stroke-width="5" stroke-linecap="round"/>
                    </svg>
                    <h2 id="rust-introduction" class="font-druk uppercase text-[48px] sm:text-[64px] leading-none">Early<br>Rust ports</h2>
                </div>
                <div class="space-y-6 text-lg sm:text-xl leading-relaxed max-w-[640px]">
                    <p>We've shared the Laravel packages we build for our own projects for years. With Laravel Rust, we're doing our part again: porting packages such as Media Library and Permission, alongside framework-agnostic tools like Browsershot and Image.</p>
                    <p>These ports follow the APIs you may already know from PHP. The first releases are available on crates.io, but they're still early. Try them in a side project, expect changes, and check each package's docs for its current status.</p>
                    <p>Our PHP packages aren't going anywhere. We'll keep maintaining them. If you know Rust, we'd love your help testing the ports and making them more idiomatic.</p>
                    @if($blogPost)
                        <p><a href="{{ route('blog.show', $blogPost->slug) }}" class="underline underline-offset-4 decoration-white/40 hover:decoration-current">Read how we brought our packages to Rust <span aria-hidden="true">↗</span></a></p>
                    @endif
                    <p><a href="{{ route('docs') }}#rust" class="underline underline-offset-4 decoration-white/40 hover:decoration-current">Explore the Rust documentation <span aria-hidden="true">↗</span></a></p>
                </div>
            </div>
        </section>

        <div id="rust-packages" class="max-w-[1080px] mx-auto px-7 lg:px-0 scroll-mt-8 space-y-24">
            @foreach($repositoryGroups as $heading => $repositories)
                <section aria-labelledby="{{ Str::slug($heading) }}">
                    <h2 id="{{ Str::slug($heading) }}" class="font-druk uppercase text-[48px] sm:text-[72px] leading-none mb-10">{{ $heading }}</h2>
                    <div class="grid md:grid-cols-2 gap-x-12">
                        @forelse($repositories as $repository)
                            <article class="border-t border-white/20 py-7 min-w-0">
                                <h3 class="text-xl font-bold break-words">{{ $repository->name }}</h3>
                                <p class="text-oss-gray-dark mt-2 text-lg">{{ $repository->description }}</p>
                                <div class="flex flex-wrap gap-x-6 mt-3">
                                    <a href="{{ url('docs/'.$repository->name) }}" class="inline-flex items-center gap-2 min-h-[44px] underline underline-offset-4 decoration-white/40 hover:decoration-current">Documentation <span aria-hidden="true">↗</span></a>
                                    <a href="{{ $repository->url }}" class="inline-flex items-center gap-2 min-h-[44px] text-oss-gray-dark hover:text-oss-gray">GitHub <span aria-hidden="true">↗</span></a>
                                </div>
                            </article>
                        @empty
                            <p class="text-lg">No packages in this group yet. <a href="{{ route('docs') }}#rust" class="underline underline-offset-4">Browse the Rust documentation.</a></p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-page>
