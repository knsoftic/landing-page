@php $ground = $r->ground($section, $r->doc['theme']['background']); @endphp
<section @class(['sec', 'sec--space-'.$section['space'], 'sec--'.$section['height'] => $section['height'], 'sec--picture' => $section['image'], 'hide-'.$section['hide'] => $section['hide']])
    {!! $r->mark($section, 'section') !!} @if ($section['anchor']) id="{{ $section['anchor'] }}" @endif style="{{ $r->box($section, $ground) }}">
    @if ($section['image'])
        <img class="sec__picture" src="{{ $section['image'] }}" srcset="{{ $r->srcset($section['image']) }}" sizes="100vw" alt="">
        <div @class(['sec__shade', 'sec__shade--light' => $r->isLightPicture($section)]) style="--shade:{{ $section['shade'] / 100 }}"></div>
    @endif
    <div class="wrap wrap--{{ $section['width'] }}">
        <div @class(['cols', 'cols--'.$section['layout'], 'cols--gap-'.$section['gap'], 'cols--'.$section['vertical'], 'cols--reverse' => $section['reverse']])>
            @foreach ($section['columns'] as $column)
                @php $inside = $r->ground($column, $ground); @endphp
                <div @class(['col', 'col--space-'.$column['space'], 'col--'.$column['align'], 'col--border' => $column['border'], 'col--shadow' => $column['shadow'], 'col--glass' => $column['glass'] ?? false])
                    {!! $r->mark($column, 'column') !!} style="{{ $r->box($column, $inside) }}">
                    @foreach ($column['blocks'] as $b)
                        <div @class(['blk', 'blk--'.$b['type'], 'blk--'.($b['align'] ?? '') => $b['align'] ?? '', 'hide-'.$b['hide'] => $b['hide']]) {!! $r->mark($b, 'block') !!}>
                            @include('site.blocks.'.$b['type'], ['ground' => $inside])
                        </div>
                    @endforeach
                    @if ($r->editing)
                        <button type="button" @class(['edit-add-block', 'edit-add-block--empty' => ! $column['blocks']]) data-add-block="{{ $column['id'] }}">Add</button>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
