<x-page
    title="Laravel Rust"
    body-class="bg-oss-black text-oss-gray font-medium font-pt antialiased"
    dark
    footerCta
    livewire
>
    <x-slot name="description">Explore Spatie's Laravel Rust packages and framework-agnostic Rust tools, with familiar APIs from our PHP packages.</x-slot>

    <x-og-image view="og-image.oss" :data="[
        'title' => 'Laravel Rust',
        'url' => 'spatie.be/open-source/rust'
    ]" />

    @push('head')
        <style>html { background: #050508; }</style>
    @endpush

    <div class="relative px-3 sm:px-16 md:px-10 lg:px-16 pb-24">
        <x-oss-menu title="Laravel<br>Rust">
            <x-slot:subtitle>
                <span class="block">We've brought a selection of our PHP packages to Rust. If you're trying Laravel Rust, you can now use familiar packages such as Media Library and Permission.</span>
                <span class="block mt-5">Read <a href="{{ route('blog.show', 'weve-brought-our-packages-to-rust') }}" class="underline underline-offset-4 decoration-white/40 hover:decoration-current">why we brought our packages to Rust</a> for the story behind these ports.</span>
                <a href="#rust-packages" class="mt-8 flex w-fit items-center gap-4 min-h-[44px] underline underline-offset-8 decoration-white/40 hover:decoration-current">
                    Browse the packages <span aria-hidden="true">↓</span>
                </a>
            </x-slot:subtitle>
        </x-oss-menu>

        <section aria-labelledby="rust-introduction" class="relative max-w-[1080px] mx-auto px-7 lg:px-0 mb-24 md:mb-40">
            <div class="grid md:grid-cols-[1fr_2fr] gap-10 md:gap-16 items-start border-t border-white/20 pt-10 md:pt-16">
                <div>
                    <h2 id="rust-introduction" class="font-druk uppercase text-[48px] sm:text-[64px] leading-none">Early<br>Rust ports</h2>
                </div>
                <div class="space-y-6 text-lg sm:text-xl leading-relaxed max-w-[640px]">
                    <p>For years, we've shared the Laravel packages we build for our own projects. With Laravel Rust, we wanted to do our part again. We've also ported tools like Browsershot and Image that don't need Laravel.</p>
                    <p>These ports build on APIs we've spent years improving in PHP. We used AI to make the first versions. We're not Rust experts yet, and we'd appreciate help from people who are.</p>
                    <p>We've published 27 crates at version 0.1.0. Some of the other ports are still only on GitHub. Try them in a side project first, expect changes, and check each package's docs before you start.</p>
                    <p>Our PHP packages aren't going anywhere. We'll keep supporting them for a very long time. We're making the same commitment to our Rust packages.</p>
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
                                    @if($documentationNames->contains($repository->name))
                                        <a href="{{ url('docs/'.$repository->name) }}" class="inline-flex items-center gap-2 min-h-[44px] underline underline-offset-4 decoration-white/40 hover:decoration-current">Documentation <span aria-hidden="true">↗</span></a>
                                    @endif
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
