<x-page
    title="Laravel Go"
    body-class="bg-oss-black text-oss-gray font-medium font-pt antialiased"
    dark
    footerCta
    livewire
>
    <x-slot name="description">Explore Spatie's Laravel Go packages and framework-agnostic Go tools, with familiar APIs from our PHP packages.</x-slot>

    <x-og-image view="og-image.oss" :data="[
        'title' => 'Laravel Go',
        'url' => 'spatie.be/open-source/go'
    ]" />

    @push('head')
        <style>html { background: #050508; }</style>
    @endpush

    <div class="relative px-3 sm:px-16 md:px-10 lg:px-16 pb-24">
        <x-oss-menu title="Laravel<br>Go">
            <x-slot:subtitle>
                <span class="block">We're bringing a selection of our PHP packages to Go, for Laravel Go applications and projects that don't need a framework.</span>
                <a href="#go-packages" class="mt-8 flex w-fit items-center gap-4 min-h-[44px] underline underline-offset-8 decoration-white/40 hover:decoration-current">
                    Browse the packages <span aria-hidden="true">↓</span>
                </a>
            </x-slot:subtitle>
        </x-oss-menu>

        <section aria-labelledby="go-introduction" class="relative max-w-[1080px] mx-auto px-7 lg:px-0 mb-24 md:mb-40">
            <div class="grid md:grid-cols-[1fr_2fr] gap-10 md:gap-16 items-start border-t border-white/20 pt-10 md:pt-16">
                <div>
                    <h2 id="go-introduction" class="font-druk uppercase text-[48px] sm:text-[64px] leading-none">Early<br>Go ports</h2>
                </div>
                <div class="space-y-6 text-lg sm:text-xl leading-relaxed max-w-[640px]">
                    <p>These ports follow the APIs and customization options of our PHP packages, adapted for Go. Laravel packages use Laravel Go's native package registration. Framework-agnostic tools can be used without Laravel.</p>
                    <p>We'll list packages here as their first releases become available. Try these early versions in a side project first, expect changes, and check each package's documentation before you start.</p>
                    <p>Our PHP and Rust packages remain supported.</p>
                </div>
            </div>
        </section>

        <div id="go-packages" class="max-w-[1080px] mx-auto px-7 lg:px-0 scroll-mt-8 space-y-24">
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
                            <p class="text-lg">The first packages in this group are on their way. Check back here for releases and documentation.</p>
                        @endforelse
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</x-page>
