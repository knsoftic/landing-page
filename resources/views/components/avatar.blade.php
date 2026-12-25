@props(['name'])
<span class="avatar" style="--tone:{{ crc32($name) % 6 }}" aria-hidden="true">{{ Str::upper(collect(preg_split('/\s+/u', trim($name)))->take(2)->map(fn ($word) => mb_substr($word, 0, 1))->implode('')) }}</span>
