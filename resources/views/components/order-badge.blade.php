@props(['order'])
@php [$text, $look] = App\Models\Order::STATUSES[$order->status]; @endphp
<span class="badge badge--{{ $look }}">{{ $text }}</span>
