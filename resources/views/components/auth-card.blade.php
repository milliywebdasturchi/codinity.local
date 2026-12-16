{{-- Auth pages (ReUI style): centred form on the left, a quiet product panel on the right. --}}
<section class="grid min-h-screen bg-white lg:grid-cols-2">
    <div class="flex min-h-screen flex-col px-6 py-8 sm:px-10">
        <a href="{{ route('home') }}" class="mx-auto flex items-center gap-2 text-sm font-semibold tracking-tight text-slate-900">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-900 font-mono text-[11px] font-semibold text-white">&lt;/&gt;</span>
            Codinity
        </a>

        <div class="mx-auto flex w-full max-w-[22rem] flex-1 flex-col justify-center py-10">
            {{ $slot }}
        </div>

        <p class="text-center text-xs text-slate-500 lg:text-left">
            <a href="{{ route('pages.terms') }}" class="underline underline-offset-4 hover:text-slate-900">{{ __('pages.terms.title') }}</a>
            ·
            <a href="{{ route('pages.privacy') }}" class="underline underline-offset-4 hover:text-slate-900">{{ __('pages.privacy.title') }}</a>
            · © {{ date('Y') }} Codinity
        </p>
    </div>

    <div class="hidden flex-col items-center justify-between border-l border-stone-800 bg-stone-950 px-10 py-12 text-stone-300 lg:flex">
        <div></div>

        <div class="w-full max-w-md">
            <div class="overflow-hidden rounded-xl border border-stone-800 bg-stone-900">
                <div class="flex items-center justify-between border-b border-stone-800 px-4 py-2.5 font-mono text-xs text-stone-500">
                    <span class="flex items-center gap-1.5" aria-hidden="true">
                        <span class="h-2.5 w-2.5 rounded-full bg-stone-700"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-stone-700"></span>
                        <span class="h-2.5 w-2.5 rounded-full bg-stone-700"></span>
                    </span>
                    <span>me.js</span>
                </div>
<pre class="overflow-hidden p-5 font-mono text-[13px] leading-7 text-stone-300"><span class="text-amber-500">const</span> me = {
  learn: <span class="text-amber-300">"{{ __('ui.nav_academy') }}"</span>,
  build: <span class="text-amber-300">"{{ __('ui.nav_projects') }}"</span>,
  grow:  <span class="text-amber-300">"{{ __('ui.nav_community') }}"</span>,
};</pre>
            </div>

            <p class="mt-8 text-lg font-medium leading-snug tracking-tight text-white">{{ __('ui.home_hero_one') }} {{ __('ui.home_hero_mark') }} <span class="text-stone-500">{{ __('ui.home_hero_two') }}</span></p>
            <div class="mt-4 flex flex-wrap gap-2">
                @foreach ([__('ui.nav_challenges'), __('ui.nav_projects'), __('ui.nav_academy'), __('ui.nav_interview_short'), __('ui.nav_community')] as $label)
                    <span class="rounded-md border border-stone-800 bg-stone-900 px-2.5 py-1 font-mono text-xs text-stone-300">{{ $label }}</span>
                @endforeach
            </div>
        </div>

        <p class="font-mono text-xs text-stone-500">{{ __('ui.slogan') }}</p>
    </div>
</section>