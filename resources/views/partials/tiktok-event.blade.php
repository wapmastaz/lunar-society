{{-- TikTok Pixel event (production only). Needs $event and $params; $once is an optional key so a reload never double counts. --}}
@if (config('lunar.tiktok_pixel_id') && app()->isProduction())
    <span hidden x-data x-init="((ev, p, k) => {
        if (! window.ttq) return;
        try { if (k && localStorage.getItem(k)) return; } catch (e) {}
        ttq.track(ev, p);
        try { if (k) localStorage.setItem(k, '1'); } catch (e) {}
    })({{ \Illuminate\Support\Js::from($event) }}, {{ \Illuminate\Support\Js::from($params) }}, {{ \Illuminate\Support\Js::from($once ?? null) }})"></span>
@endif
