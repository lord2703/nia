{{-- Placeholder lines for a short list loaded by a script; the same markup as Skeleton.list() in shared/skeleton.js. --}}
<div class="skel-list" role="status">
    <span class="skel-sr">{{ $label }}</span>
    @foreach (range(1, 3) as $i)
        <div class="skel-list-item" aria-hidden="true">
            <span class="skel-bar skel-circle"></span>
            <div class="skel-stack">
                <span class="skel-bar" style="width:58%;height:12px"></span>
                <span class="skel-bar" style="width:82%;height:10px"></span>
            </div>
        </div>
    @endforeach
</div>
