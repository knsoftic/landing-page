@use('App\Builder\Templates')
<x-layout home>
    <section class="hero">
        <x-passing />
        <div class="container hero__in">
            <div class="plate glass">
                <x-notices />
                <h1>A beautiful website, under your own name</h1>
                <p class="lead">Type a name and watch it appear on the websites behind the glass. Take the one you like and make it yours.</p>
                <form class="window" method="get" action="{{ route(auth()->check() ? 'services.create' : 'register') }}" aria-label="Check a name">
                    <x-address-bar name="name" label="Which name do you want?" />
                    <div class="window__body">
                        <button class="button button--wide" type="submit">{{ auth()->check() ? 'Order this name' : 'Create my account' }}</button>
                        @guest
                            <p class="form-note">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
                        @endguest
                    </div>
                </form>
            </div>
        </div>
        <button class="hero__pause" type="button" data-pause hidden>Stop the movement</button>
    </section>

    <section class="container part" aria-labelledby="way">
        <h2 id="way">From a name to a website</h2>
        <ol class="way glass glass--thin">
            <li><strong>Create your account.</strong> Confirm your email and your panel opens.</li>
            <li><strong>Check a name and order it.</strong> You see right away whether you can have it. We review every order by hand.</li>
            <li><strong>Build your website.</strong> Pick a design, change the texts, pictures and colors, then publish.</li>
        </ol>
    </section>

    <section class="part" id="designs" aria-labelledby="designs-title">
        <div class="container part__head">
            <h2 id="designs-title">{{ $designs->flatten(1)->count() }} finished designs to start from</h2>
            <p class="lead">Each one is a complete website. Open one and look around: it carries the name you type above.</p>
        </div>
        <div class="container kinds" role="tablist" aria-label="Kinds of designs" hidden>
            @foreach ($designs as $group => $list)
                <button type="button" role="tab" id="kind-{{ $group }}" aria-controls="shelf-{{ $group }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}">{{ Templates::GROUPS[$group] }} <span>{{ $list->count() }}</span></button>
            @endforeach
        </div>
        @foreach ($designs as $group => $list)
            <div class="shelf" id="shelf-{{ $group }}" role="tabpanel" aria-labelledby="kind-{{ $group }}">
                <ul class="shelf__row" tabindex="0" aria-label="{{ Templates::GROUPS[$group] }}">
                    @foreach ($list as $key => $design)
                        <li>
                            <a class="pane" href="{{ route('design', $key) }}" data-design="{{ route('design', $key) }}" target="_blank" aria-label="{{ $design['label'] }}, opens in a new tab">
                                <span class="pane__bar" aria-hidden="true"><span><b data-your-name>yourname</b>.{{ config('sites.root_domain') }}</span></span>
                                <img src="/img/designs/{{ $key }}.webp?v={{ @filemtime(public_path("img/designs/{$key}.webp")) }}" alt="" width="720" height="528" loading="lazy">
                            </a>
                            <h3>{{ $design['label'] }}</h3>
                            <p>{{ $design['about'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
        <div class="container shelf__move" hidden>
            <button type="button" data-move="-1" aria-label="Designs before"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M15 5l-7 7 7 7" /></svg></button>
            <button type="button" data-move="1" aria-label="More designs"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="M9 5l7 7-7 7" /></svg></button>
        </div>
    </section>

    <section class="container part" aria-labelledby="builder">
        <div class="part__head">
            <h2 id="builder">Press on anything to change it</h2>
            <p class="lead">You work on the page itself, so you always see what your visitors will see. Nothing goes online until you publish.</p>
        </div>
        <figure class="stand glass glass--thin"><img src="/img/home/builder.webp?v={{ @filemtime(public_path('img/home/builder.webp')) }}" width="1255" height="783" loading="lazy" alt="The page builder: a heading is selected on the page, and its text, size and color are on the left."></figure>
        <dl class="offers">
            <div><dt>Your pictures and videos</dt><dd>Upload your own, or use the ones that come with the designs.</dd></div>
            <div><dt>A store in the same place</dt><dd>Add products and discounts. New orders arrive in your panel.</dd></div>
            <div><dt>Visitors, day by day</dt><dd>See how many people came, how they found you, and what they pressed.</dd></div>
            <div><dt>Good on every phone</dt><dd>Check the page as a phone, tablet and computer before you publish.</dd></div>
        </dl>
    </section>

    @if ($prices)
        <section class="container part cost" id="prices" aria-labelledby="price-list">
            <x-price-list :list="$prices" class="glass glass--thin" />
        </section>
    @endif

    <section class="container part last">
        <h2>Is your name still free?</h2>
        <a class="button" href="#name" data-to-name>Check it now</a>
    </section>
    @push('scripts')<script src="{{ asset('js/home.js') }}?v={{ filemtime(public_path('js/home.js')) }}" defer></script>@endpush
</x-layout>
