@if (config('lunar.jewelry_url'))
<x-mail::button :url="config('lunar.jewelry_url')">
Visit our Space Jewelry Collection
</x-mail::button>
@else
**Our Space Jewelry Collection is coming soon.** We'll send you the link as soon as it opens.
@endif
