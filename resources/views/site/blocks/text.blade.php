<div class="txt txt--{{ $b['size'] }}" dir="auto" style="{{ $r->style(['color' => $r->css($b['color'])]) }}" {!! $r->edit('html', 'Write something', rich: true) !!}>{!! $b['html'] !!}</div>
