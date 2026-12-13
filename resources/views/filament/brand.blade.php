@php($s = \App\Support\Settings::all())
<span class="flex items-center gap-2.5">
    @if ($s['practice_logo'])
        <img src="{{ \Illuminate\Support\Facades\Storage::url($s['practice_logo']) }}" alt="" class="h-8 w-8 rounded-lg object-cover">
    @else
        <span class="grid h-8 w-8 place-items-center rounded-lg text-white" style="background:linear-gradient(150deg,#be185d,#8a1043)" aria-hidden="true">
            <svg viewBox="0 0 24 24" class="h-4.5 w-4.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 18c4-1 6-5 9-8s5-4 9-4"/><circle cx="12" cy="10" r="1.6" fill="currentColor"/></svg>
        </span>
    @endif
    <span class="leading-tight">
        <span class="block text-[0.95rem] font-bold tracking-tight text-gray-950 dark:text-white">{{ config('app.name') }}</span>
        <span class="block text-[0.7rem] font-medium text-gray-500 dark:text-gray-400">{{ $s['practice_name'] }}</span>
    </span>
</span>
