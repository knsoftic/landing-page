@includeWhen($r->doc['header']['show'], 'site.header', ['h' => $r->doc['header']])
<main id="content">
    @includeWhen($r->view, $r->view ?: 'site.content', $r->data)
    @foreach ($r->page['sections'] as $section)
        @include('site.section')
    @endforeach
    @if ($r->editing)
        <button type="button" class="edit-add-section" data-add-section="">Add a section</button>
    @endif
</main>
@includeWhen($r->doc['footer']['show'], 'site.footer', ['f' => $r->doc['footer']])
