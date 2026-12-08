@props(['title' => 'Founding Contributor'])

{{-- Small HTML version of the gold e-certificate emailed to Contributors and New Members. --}}
<figure {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-lg p-1.5 shadow-[0_10px_40px_rgba(232,184,74,0.25)]']) }} style="background: linear-gradient(135deg, #f6d675, #b8860b 45%, #f3d68a 70%, #9a6b14);">
    <div class="relative rounded-md border-2 border-double border-[#b8860b] bg-[#fbf6e9] px-6 py-5 text-center text-[#1c1917] sm:px-10">
        <img src="{{ asset('images/certificate/seal.png') }}" alt="" class="absolute bottom-3 right-3 size-16 sm:size-20" loading="lazy">
        <p class="font-charter-title text-[0.65rem] tracking-[0.3em] text-[#8a6a1c] uppercase">{{ config('lunar.brand') }}</p>
        <p class="mt-1 font-charter-title text-xl text-[#7a5a12] sm:text-2xl">{{ $title }}</p>
        <p class="mt-2 font-charter text-sm italic text-[#57534e]">The Lunar Society is happy to acknowledge</p>
        <p class="mt-1 font-charter text-3xl italic text-[#a8791a]">Your Name</p>
        <p class="mx-auto mt-2 max-w-md font-charter text-xs leading-relaxed text-[#44403c] sm:text-sm">
            has made a contribution to support our mission for Galactic Peace and to advocate for No Wars in Space.
        </p>
        <p class="mt-3 font-charter text-xs text-[#57534e]">{{ config('lunar.certificate_signatory.name') }}, {{ config('lunar.certificate_signatory.title') }}</p>
    </div>
    <figcaption class="sr-only">Sample of the personalized {{ $title }} certificate</figcaption>
</figure>
