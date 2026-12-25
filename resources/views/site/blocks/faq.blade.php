<div class="faq">
    @foreach ($b['items'] as $i => $item)
        <details @if ($r->editing) open @endif>
            <summary><span dir="auto" {!! $r->edit("items.{$i}.question", 'Question') !!}>{{ $item['question'] }}</span></summary>
            <p class="lines" dir="auto" {!! $r->edit("items.{$i}.answer", 'Answer') !!}>{{ $item['answer'] }}</p>
        </details>
    @endforeach
</div>
