<dl class="sums">
    <div><dt>{{ $r->say('Products') }}</dt><dd>{{ $show($sums['subtotal']) }}</dd></div>
    @if ($sums['discount'])<div><dt>{{ $r->say('Discount') }} {{ $code }}</dt><dd>−{{ $show($sums['discount']) }}</dd></div>@endif
    <div><dt>{{ $r->say('Delivery') }}</dt><dd>{{ $sums['delivery'] ? $show($sums['delivery']) : $r->say('Free') }}</dd></div>
    <div class="sums__total"><dt>{{ $r->say('Total') }}</dt><dd>{{ $show($sums['total']) }}</dd></div>
</dl>
