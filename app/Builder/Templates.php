<?php

namespace App\Builder;

/**
 * Whole websites to start from.
 *
 * Texts read like a finished website, but facts only the owner knows (prices, reviews, numbers) are clearly left to fill in.
 */
class Templates extends Parts
{
    public const GROUPS = ['landing' => 'Landing pages', 'store' => 'Online stores', 'business' => 'Business', 'portfolio' => 'Portfolio', 'other' => 'Other'];

    /** Key => [group, name, what it is for]. Each key has a method below that builds it. */
    private const LIST = [
        'launch' => ['landing', 'App or software', 'Dark, with a big violet opening, steps, prices and questions.'],
        'product' => ['landing', 'One product', 'Sells a single product with a full-screen picture and an order button.'],
        'reel' => ['landing', 'App with video', 'One glowing card: the name, your video in the middle and a big download button.'],
        'spotlight' => ['landing', 'Product with video', 'Dark and warm: your product turns in the middle, the order button right below.'],
        'softglow' => ['landing', 'Beauty product with video', 'Light and soft, with your video, how to use it and an order button.'],
        'offer' => ['landing', 'Special offer', 'A countdown, what is included and one clear button.'],
        'event' => ['landing', 'Event or webinar', 'Date countdown, programme, place and questions.'],
        'soon' => ['landing', 'Coming soon', 'One full screen with a picture and a countdown.'],
        'living' => ['store', 'Home and living store', 'Warm and calm, with a large opening picture and your newest things.'],
        'beauty' => ['store', 'Beauty store', 'Soft rose colors, products first, then what makes them good.'],
        'gadgets' => ['store', 'Gadget store', 'Dark and sharp, for sound, watches and phones.'],
        'fashion' => ['store', 'Fashion store', 'Big type and clear categories for bags and accessories.'],
        'bakery' => ['store', 'Bakery store', 'Cakes and coffee to order, with how it works and opening hours.'],
        'business' => ['business', 'Company', 'Services, how you work, reviews and contact.'],
        'food' => ['business', 'Restaurant and cafe', 'Menu with prices, pictures and opening hours.'],
        'salon' => ['business', 'Salon and spa', 'Treatments, price list and booking button.'],
        'gym' => ['business', 'Gym and trainer', 'Dark and strong: classes, plans and a free first visit.'],
        'property' => ['business', 'Homes and interiors', 'Homes or rooms with pictures, and how you help.'],
        'travel' => ['business', 'Travel and tours', 'Trips with large pictures, on glass cards.'],
        'clinic' => ['business', 'Clinic and doctor', 'Calm and clear: treatments, hours and appointments.'],
        'school' => ['business', 'Courses and academy', 'Courses, how lessons work and how to join.'],
        'builder' => ['business', 'Construction and repair', 'Services, finished projects and a call button.'],
        'advisor' => ['business', 'Law and finance', 'Dark with gold: areas of work and a first talk.'],
        'portfolio' => ['portfolio', 'Designer', 'Your work, about you and contact, on 3 pages.'],
        'photographer' => ['portfolio', 'Photographer', 'Full-screen pictures on black, with galleries.'],
        'developer' => ['portfolio', 'Developer', 'Projects, skills and how to reach you.'],
        'studio' => ['portfolio', 'Studio and agency', 'Big type, large projects and services.'],
        'resume' => ['portfolio', 'Resume', 'Work, education and skills on one page.'],
        'wedding' => ['other', 'Wedding invitation', 'Countdown, programme and directions.'],
        'links' => ['other', 'Link page', 'All your links on one small page, for Instagram and TikTok.'],
        'blank' => ['other', 'Empty page', 'Header and footer only. You add the rest.'],
    ];

    /** The designs with a store => the set of products from Samples. */
    private const SAMPLES = ['living' => 'home', 'beauty' => 'beauty', 'gadgets' => 'gadgets', 'fashion' => 'fashion', 'bakery' => 'bakery'];

    /** @return array<string, array{group: string, label: string, about: string}> */
    public static function all(): array
    {
        return array_map(fn (array $row) => ['group' => $row[0], 'label' => $row[1], 'about' => $row[2]], self::LIST);
    }

    /** @return array<string, mixed> A document that still has to go through Document::clean() */
    public static function build(string $key, string $name): array
    {
        $site = self::{$key}($name) + ['links' => [], 'button' => null, 'header' => [], 'footer' => []];
        $links = array_map(fn (string $text, string $link) => compact('text', 'link'), array_keys($site['links']), $site['links']);

        return [
            'theme' => $site['theme'],
            'header' => $site['header'] + ['name' => $name, 'links' => $links, 'buttonText' => $site['button'][0] ?? '', 'buttonLink' => $site['button'][1] ?? ''],
            // A dark website keeps a dark footer.
            'footer' => $site['footer'] + ['background' => Renderer::on($site['theme']['background']) === '#ffffff' ? '$surface' : '$text', 'name' => $name, 'links' => $links, 'copyright' => '© '.date('Y').' '.$name],
            'settings' => ['title' => $name],
            'pages' => $site['pages'] ?? [['title' => 'Home', 'sections' => $site['sections']]],
        ];
    }

    /** The products a design shows, or null for a design without a store. */
    public static function samples(string $key): ?string
    {
        return self::SAMPLES[$key] ?? null;
    }

    private static function theme(string $palette, string $heading, string $body, string $corners = 's', string $buttons = 's'): array
    {
        return Presets::PALETTES[$palette] + ['headingFont' => $heading, 'bodyFont' => $body, 'corners' => $corners, 'buttons' => $buttons];
    }

    /** A picture over the whole width with the text on the left, for the pictures that keep their left side free. */
    private static function scene(string $picture, array $blocks, array $settings = []): array
    {
        return self::section([$blocks, []], $settings + ['image' => Stock::url($picture), 'shade' => 0, 'height' => 'full', 'space' => 'l', 'vertical' => 'center']);
    }

    private static function contact(string $title = 'Contact', string $text = 'Write when and how people can reach you.'): array
    {
        return self::section([
            [self::heading($title), self::text($text, 'l'), ['type' => 'contact', 'address' => 'Write your address here', 'hours' => 'Write your opening hours here']],
            [['type' => 'map', 'address' => 'Lahore, Pakistan']],
        ], ['gap' => 'l', 'anchor' => 'contact']);
    }

    private static function faq(array $questions, array $settings = []): array
    {
        return self::section([[self::heading('Common questions'), self::questions($questions)]], $settings + ['width' => 's', 'anchor' => 'questions']);
    }

    // Landing pages ---------------------------------------------------------------------------

    private static function launch(string $name): array
    {
        return [
            'theme' => self::theme('Violet', 'sora', 'manrope', 'l', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Features' => '#features', 'How it works' => '#how', 'Prices' => '#prices', 'Questions' => '#questions'],
            'button' => ['Start free', '#prices'],
            'sections' => [
                self::centered([
                    self::heading('The simple way to run your day', 'xl', 'h1'),
                    self::text("{$name} puts your tasks, notes and people in one place, so you spend less time looking for things.", 'l'),
                    self::buttons(['Start free' => '#prices', 'See how it works' => '#how']),
                ], ['image' => Stock::url('silk-violet'), 'shade' => 45, 'height' => 'full', 'space' => 'xl']),
                self::section([
                    self::feature('spark', 'Ready in minutes', 'No setup and no training. Open it and begin with your first list.', ['background' => '$surface', 'space' => 'm']),
                    self::feature('users', 'Made for teams', 'Share a list with one press. Everybody sees changes right away.', ['background' => '$surface', 'space' => 'm']),
                    self::feature('shield', 'Yours alone', 'Your data belongs to you. Take it with you whenever you want.', ['background' => '$surface', 'space' => 'm']),
                ], ['vertical' => 'stretch', 'gap' => 's', 'anchor' => 'features']),
                self::section([
                    [self::picture('phone', '1-1')],
                    [self::heading('Everything on your phone, too'), self::text('Start on the computer and finish on the way home. Your work is always where you left it.', 'l'), self::points(['Works without internet', 'Reminders at the right moment', 'Dark and light look'])],
                ], ['vertical' => 'center', 'gap' => 'l', 'space' => 's']),
                self::section([
                    [self::heading('How it works'), self::text('Three steps, and you are done for the day.', 'l')],
                    [self::steps(['Create your account' => 'Your email address is enough.', 'Add what you have to do' => 'Type it, say it or forward an email.', 'Let it remind you' => 'You think about the work. The app thinks about the time.'])],
                ], ['gap' => 'l', 'anchor' => 'how', 'background' => '$surface']),
                self::section([
                    self::price('Free', 'Rs 0', ['For one person', 'Up to 3 lists'], button: 'Start free'),
                    self::price('Team', 'Rs 0', ['Everything in Free', 'As many lists as you like', 'Shared calendar'], true, 'Try it'),
                    self::price('Company', 'Rs 0', ['Everything in Team', 'Help by phone'], button: 'Talk to us'),
                ], ['vertical' => 'stretch', 'gap' => 's', 'anchor' => 'prices']),
                self::faq(['Do I need a card to start?' => 'Write your answer here.', 'Can I stop at any time?' => 'Write your answer here.', 'Which languages does it speak?' => 'Write your answer here.']),
                self::centered([self::heading('Try it today'), self::text('It takes a minute, and you can leave whenever you want.', 'l'), self::button('Start free', '#prices', 'l'), ['type' => 'contact']],
                    ['image' => Stock::url('silk-violet'), 'shade' => 55, 'space' => 'l', 'anchor' => 'contact']),
            ],
        ];
    }

    private static function product(string $name): array
    {
        return [
            'theme' => self::theme('Night', 'outfit', 'dm-sans', 'l', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Sound' => '#sound', 'In the box' => '#box', 'Questions' => '#questions'],
            'button' => ['Order now', '#order'],
            'sections' => [
                self::scene('scene-audio', [
                    self::label('New from '.$name),
                    self::heading('Hear every detail', 'xl', 'h1'),
                    self::text('Headphones that shut out the street and leave only the music. Soft enough to forget you are wearing them.', 'l'),
                    self::buttons(['Order now' => '#order', 'Learn more' => '#sound']),
                ], ['shade' => 15]),
                self::section([['align' => 'center', 'blocks' => [['type' => 'numbers', 'items' => [
                    ['value' => '0 h', 'label' => 'Battery, write your number'], ['value' => '0 g', 'label' => 'Weight, write your number'], ['value' => '0 yr', 'label' => 'Warranty, write your number'],
                ]]]]], ['background' => '$surface', 'space' => 's']),
                self::section([
                    [self::picture('headphones', '1-1')],
                    [self::heading('Silence when you want it'), self::text('Small microphones listen to the noise around you and cancel it before it reaches your ear.', 'l'), self::points(['Quiet on the bus and in the office', 'One press lets voices through', 'Soft cushions you can replace'])],
                ], ['vertical' => 'center', 'gap' => 'l', 'anchor' => 'sound']),
                self::section([
                    [self::heading('What is in the box'), self::text('Everything you need from the first minute.', 'l'), self::points(['Headphones', 'Charging cable', 'Case for travel'])],
                    [self::picture('earbuds', '1-1')],
                ], ['vertical' => 'center', 'gap' => 'l', 'anchor' => 'box', 'reverse' => true]),
                self::faq(['How long does delivery take?' => 'Write the usual time here.', 'Can I pay when it arrives?' => 'Write your answer here.', 'Can I send it back?' => 'Explain your rules here.'], ['background' => '$surface']),
                self::centered([self::heading('Order yours', 'l'), self::heading('Rs 0', 'l', 'h3'), self::text('Send us a message with your name and address. We answer the same day.', 'l'), self::button('Order on WhatsApp', '', 'l'), ['type' => 'contact']],
                    ['image' => Stock::url('glow-teal'), 'shade' => 30, 'space' => 'l', 'anchor' => 'order']),
            ],
        ];
    }

    private static function reel(string $name): array
    {
        return [
            'theme' => self::theme('Emerald', 'poppins', 'inter', 'l', 's'),
            'header' => ['show' => false],
            'footer' => ['layout' => 'center'],
            'sections' => [
                self::section([['align' => 'center', 'glass' => true, 'shadow' => true, 'space' => 'l', 'blocks' => [
                    self::badge('Now ready'),
                    ['caps' => true, 'shine' => true] + self::heading($name, 'xl', 'h1'),
                    ['color' => '$accent'] + self::heading('Your whole day in one app', 'm'),
                    self::film('film-phone'),
                    ...self::lead('Download now', 'Download the app', ''),
                    self::text('Write here what it costs and which phones it works on.', 's'),
                ]]], ['image' => Stock::url('glow-teal'), 'shade' => 62, 'width' => 'xs', 'space' => 'm']),
                self::section([
                    self::feature('spark', 'Ready in a minute', 'Write how people start using it.', ['background' => '$surface', 'space' => 'm']),
                    self::feature('shield', 'Safe with you', 'Write how you look after people\'s data.', ['background' => '$surface', 'space' => 'm']),
                    self::feature('heart', 'Made with care', 'Write what people like most about it.', ['background' => '$surface', 'space' => 'm']),
                ], ['vertical' => 'stretch', 'gap' => 's']),
                self::faq(['What does it cost?' => 'Write your answer here.', 'Which phones does it work on?' => 'Write your answer here.', 'How do I install it?' => 'Explain the steps here.'], ['space' => 's']),
                self::centered([['glow' => true] + self::button('Download the app', '', 'l')], ['space' => 's']),
            ],
        ];
    }

    private static function spotlight(string $name): array
    {
        return [
            'theme' => self::theme('Amber', 'syne', 'manrope', 'l', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Details' => '#details', 'Questions' => '#questions'],
            'button' => ['Order now', '#order'],
            'footer' => ['layout' => 'center'],
            'sections' => [
                self::centered([
                    self::badge('Just arrived'),
                    ['shine' => true, 'color' => '$accent'] + self::heading('Name of your product', 'xl', 'h1'),
                    self::text('Say in one sentence why people love it.', 'l'),
                    self::film('film-headphones'),
                    ...self::lead('Order yours', 'Order now', '#order'),
                ], ['background' => '$background', 'space' => 'm', 'width' => 'xs']),
                self::section([
                    self::feature('truck', 'To your door', 'Write how long delivery takes and what it costs.', ['border' => true, 'space' => 'm']),
                    self::feature('card', 'Pay your way', 'Write how people can pay, for example when it arrives.', ['border' => true, 'space' => 'm']),
                    self::feature('shield', 'Safe to try', 'Write what happens when somebody does not like it.', ['border' => true, 'space' => 'm']),
                ], ['vertical' => 'stretch', 'gap' => 's', 'space' => 's']),
                self::section([
                    [self::picture('headphones', '1-1')],
                    [self::heading('Made to be used every day'), self::text('Write what it is made of, how it feels and what makes it better than others.', 'l'), self::points(['The first good reason', 'The second good reason', 'The third good reason'])],
                ], ['vertical' => 'center', 'gap' => 'l', 'anchor' => 'details']),
                self::faq(['How long does delivery take?' => 'Write the usual time here.', 'Can I pay when it arrives?' => 'Write your answer here.', 'Can I send it back?' => 'Explain your rules here.'], ['background' => '$surface']),
                self::centered([self::heading('Order yours', 'l'), self::heading('Your price', 'l', 'h3'), self::text('Send us your name and address. We answer the same day.', 'l'), ['glow' => true] + self::button('Order on WhatsApp', '', 'l'), ['type' => 'contact']], ['anchor' => 'order']),
            ],
        ];
    }

    private static function softglow(string $name): array
    {
        return [
            'theme' => self::theme('Rose', 'fraunces', 'dm-sans', 'l', 'pill'),
            'links' => ['How to use it' => '#use', 'Questions' => '#questions'],
            'button' => ['Order', '#order'],
            'sections' => [
                self::section([['align' => 'center', 'background' => '$background', 'shadow' => true, 'space' => 'l', 'blocks' => [
                    self::badge('New from '.$name),
                    self::heading('Name of your product', 'l', 'h1'),
                    self::text('Soft skin in the morning, calm skin at night.', 'l'),
                    ['glow' => false] + self::film('film-serum'),
                    ...self::lead('Try it yourself', 'Order now', '#order'),
                ]]], ['image' => Stock::url('silk-light'), 'shade' => 0, 'color' => '$text', 'width' => 'xs', 'space' => 'm']),
                self::section([
                    [self::heading('How to use it'), self::text('Two minutes, morning and evening.', 'l')],
                    [self::steps(['Clean your face' => 'Lukewarm water is enough.', 'Take three drops' => 'Warm them between your fingers first.', 'Press, do not rub' => 'Wait a minute before your cream.'])],
                ], ['gap' => 'l', 'anchor' => 'use']),
                self::section([
                    [self::picture('serum', '1-1')],
                    [self::heading('What is inside'), self::text('List what is in it and what each part does. People read this before they buy.', 'l'), self::points(['First ingredient', 'Second ingredient', 'Third ingredient'])],
                ], ['vertical' => 'center', 'gap' => 'l', 'background' => '$surface']),
                self::section([self::review()], ['width' => 's']),
                self::faq(['Which skin is it for?' => 'Write your answer here.', 'How long does one bottle last?' => 'Write your answer here.', 'How long does delivery take?' => 'Write the usual time here.'], ['space' => 's']),
                self::centered([self::heading('Order yours'), self::heading('Rs 0', 'l', 'h3'), self::text('Send us your name and address. We answer the same day.', 'l'), self::button('Order on WhatsApp', '', 'l'), ['type' => 'contact']], ['background' => '$surface', 'anchor' => 'order']),
            ],
        ];
    }

    private static function offer(string $name): array
    {
        return [
            'theme' => self::theme('Rose', 'outfit', 'manrope', 'l', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['The set' => '#set', 'Questions' => '#questions'],
            'button' => ['Get the offer', '#order'],
            'sections' => [
                self::scene('scene-beauty', [
                    self::label('Only for a short time'),
                    self::heading('The glow set, now at a special price', 'xl', 'h1'),
                    self::text('Serum, cream and perfume in one gift box. The offer ends when the clock does.', 'l'),
                    self::countdown(7),
                    self::button('Get the offer', '#order', 'l'),
                ], ['color' => '$text']),
                self::section([
                    self::card('serum', 'Serum', 'A few drops in the morning. Light, and gone in a moment.', ['align' => 'center']),
                    self::card('jar', 'Cream', 'For the evening. Your skin feels soft when you wake up.', ['align' => 'center']),
                    self::card('perfume', 'Perfume', 'Roses first, then warm wood. Stays with you all day.', ['align' => 'center']),
                ], ['anchor' => 'set']),
                self::section([
                    [self::heading('Why people like it'), self::points(['Made in small batches', 'No strong scents in the cream', 'Comes ready as a gift'])],
                    self::review(),
                ], ['background' => '$surface', 'vertical' => 'center', 'gap' => 'l']),
                self::faq(['How do I order?' => 'Explain the steps here.', 'How long does delivery take?' => 'Write the usual time here.', 'What if it does not suit me?' => 'Explain your rules here.']),
                self::centered([self::heading('Get your set'), self::heading('Rs 0', 'l', 'h3'), self::text('Write to us with your name and address.', 'l'), self::button('Order now', '', 'l'), ['type' => 'contact']], ['background' => '$accent', 'space' => 'l', 'anchor' => 'order']),
            ],
        ];
    }

    private static function event(string $name): array
    {
        return [
            'theme' => self::theme('Night', 'space-grotesk', 'inter', 's', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Programme' => '#programme', 'Place' => '#contact', 'Questions' => '#questions'],
            'button' => ['Save my seat', '#contact'],
            'sections' => [
                self::centered([
                    self::label('Write the date and the city here', ''),
                    self::heading($name.': one evening, new ideas', 'xl', 'h1'),
                    self::text('Short talks, good food and people who build things. Come alone and leave with new friends.', 'l'),
                    self::countdown(30),
                    self::buttons(['Save my seat' => '#contact', 'See the programme' => '#programme']),
                ], ['image' => Stock::url('view-city'), 'shade' => 64, 'height' => 'full', 'space' => 'xl']),
                self::section([
                    self::feature('users', 'Meet people', 'Everybody gets a name tag and a question to start with.'),
                    self::feature('spark', 'Short talks', 'Ten minutes each, no slides full of text.'),
                    self::feature('cup', 'Food and tea', 'Dinner is included in your seat.'),
                ]),
                self::section([
                    [self::heading('Programme'), self::text('Times can move a little. We send you the final plan before the event.', 'l')],
                    [self::steps(['18:00 Doors open' => 'Tea and a first round of hello.', '19:00 Talks' => 'Write the names of your speakers here.', '20:30 Dinner' => 'Eat, talk and stay as long as you like.'])],
                ], ['background' => '$surface', 'gap' => 'l', 'anchor' => 'programme']),
                self::faq(['How much is a seat?' => 'Write the price here.', 'Can I bring a friend?' => 'Write your answer here.', 'Is there parking?' => 'Write your answer here.']),
                self::contact('The place', 'Write the address and how to get there. Tell people how to save a seat.'),
            ],
        ];
    }

    private static function soon(string $name): array
    {
        return [
            'theme' => self::theme('Night', 'outfit', 'manrope', 'l', 'pill'),
            'header' => ['show' => false],
            'footer' => ['show' => false],
            'sections' => [
                self::centered([
                    self::text($name, 'l'),
                    self::heading('Something new is on its way', 'xl', 'h1'),
                    self::text('We are working on it day and night. Follow us, and you will be the first to know.', 'l'),
                    self::countdown(21),
                    ['type' => 'social', 'items' => [['network' => 'instagram', 'link' => 'https://instagram.com'], ['network' => 'facebook', 'link' => 'https://facebook.com'], ['network' => 'whatsapp', 'link' => 'https://whatsapp.com']]],
                ], ['image' => Stock::url('view-night'), 'shade' => 25, 'height' => 'full', 'space' => 'l']),
            ],
        ];
    }

    // Online stores ---------------------------------------------------------------------------

    /** Products of the store with a title and a button to the whole shop. */
    private static function shelf(string $title, array $products = [], array $settings = []): array
    {
        return self::section([[self::heading($title), $products + ['type' => 'products', 'count' => 4, 'columns' => '4'], self::button('See everything', '/shop')]], $settings);
    }

    private static function promises(array $settings = []): array
    {
        return self::section([
            self::feature('truck', 'Delivered to your door', 'Write here how long it takes and where you send to.'),
            self::feature('shield', 'Pay when it arrives', 'Cash on delivery or by bank transfer, as you like.'),
            self::feature('phone', 'We are here', 'Call or write to us, and a real person answers.'),
        ], $settings);
    }

    private static function living(string $name): array
    {
        return [
            'theme' => self::theme('Sand', 'fraunces', 'dm-sans', 's', 's'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Shop' => '/shop', 'Decor' => '/shop?category=decor', 'Kitchen' => '/shop?category=kitchen', 'Light' => '/shop?category=light'],
            'sections' => [
                self::scene('scene-home', [
                    self::heading('Things that make a home', 'xl', 'h1'),
                    self::text($name.' has vases, lamps and small things for every room, made to stay for years.', 'l'),
                    self::buttons(['Shop now' => '/shop', 'See the lamps' => '/shop?category=light']),
                ], ['color' => '$text']),
                self::shelf('New in', ['count' => 8]),
                self::section([
                    self::card('lamp', 'Light', 'Lamps and candles for soft evenings.', [], self::button('See light', '/shop?category=light')),
                    self::card('mug', 'Kitchen', 'Mugs and bowls you use every day.', [], self::button('See kitchen', '/shop?category=kitchen')),
                    self::card('clock', 'Decor', 'The last thing a room was missing.', [], self::button('See decor', '/shop?category=decor')),
                ], ['background' => '$surface']),
                self::promises(),
                self::section([[self::picture('bowl', '1-1')], [self::heading('Why we started'), self::text('Tell your story here: who chooses the things in your shop, and what makes them special.', 'l')]], ['background' => '$surface', 'vertical' => 'center', 'gap' => 'l']),
            ],
        ];
    }

    private static function beauty(string $name): array
    {
        return [
            'theme' => self::theme('Rose', 'cormorant-garamond', 'jost', 'l', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Shop' => '/shop', 'Skin' => '/shop?category=skin', 'Make-up' => '/shop?category=make-up', 'Perfume' => '/shop?category=perfume'],
            'sections' => [
                self::scene('scene-beauty', [
                    self::heading('Good to your skin', 'xl', 'h1'),
                    self::text('Serums, creams and perfume from '.$name.', in small bottles that last.', 'l'),
                    self::button('Shop now', '/shop', 'l'),
                ], ['color' => '$text']),
                self::shelf('People come back for these', ['count' => 6, 'columns' => '3']),
                self::section([
                    self::feature('leaf', 'Gentle', 'Write here what is inside, and what is not.', ['align' => 'center']),
                    self::feature('heart', 'Made with care', 'Tell people where and how your products are made.', ['align' => 'center']),
                    self::feature('gift', 'Ready as a gift', 'Tell us in the note of your order, and we wrap it.', ['align' => 'center']),
                ], ['background' => '$surface']),
                self::section([[self::picture('jar', '1-1')], [
                    self::heading('Your evening in three steps'),
                    self::steps(['Clean' => 'Warm water and a little soap.', 'Serum' => 'Three drops, on skin that is still damp.', 'Cream' => 'A thin layer, then good night.']),
                    self::button('See skin care', '/shop?category=skin'),
                ]], ['vertical' => 'center', 'gap' => 'l']),
                self::section([self::review(), self::review('Put a real sentence from another customer here.')], ['background' => '$surface', 'gap' => 'l']),
                self::faq(['How long does delivery take?' => 'Write the usual time here.', 'Can I send something back?' => 'Explain your rules here.', 'Is it right for my skin?' => 'Say how people can ask you.']),
            ],
        ];
    }

    private static function gadgets(string $name): array
    {
        return [
            'theme' => self::theme('Night', 'outfit', 'dm-sans', 'l', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Shop' => '/shop', 'Sound' => '/shop?category=sound', 'Watches' => '/shop?category=watches', 'Phones' => '/shop?category=phones'],
            'sections' => [
                self::scene('scene-audio', [
                    self::heading('Sound without the cable', 'xl', 'h1'),
                    self::text('Headphones, speakers and watches, picked by '.$name.' and tested before they reach you.', 'l'),
                    self::buttons(['Shop now' => '/shop', 'Only sound' => '/shop?category=sound']),
                ]),
                self::shelf('New in the shop', ['count' => 4]),
                self::section([[self::picture('watch', '1-1')], [
                    self::heading('Time in leather and gold'),
                    self::text('A blue dial, a slim case and a strap that gets better every year.', 'l'),
                    self::button('See watches', '/shop?category=watches'),
                ]], ['background' => '$surface', 'vertical' => 'center', 'gap' => 'l']),
                self::section([[
                    self::heading('Keep the moment'),
                    self::text('A camera that is small enough to be with you when it matters.', 'l'),
                    self::button('See cameras', '/shop?category=photo'),
                ], [self::picture('camera', '1-1')]], ['vertical' => 'center', 'gap' => 'l']),
                self::promises(['background' => '$surface']),
                self::faq(['Is there a warranty?' => 'Write how long, and what it covers.', 'How long does delivery take?' => 'Write the usual time here.', 'Can I send something back?' => 'Explain your rules here.']),
            ],
        ];
    }

    private static function fashion(string $name): array
    {
        return [
            'theme' => self::theme('Ink', 'syne', 'inter', 'none', 'none'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Shop' => '/shop', 'Bags' => '/shop?category=bags', 'Accessories' => '/shop?category=accessories', 'Jewelry' => '/shop?category=jewelry'],
            'sections' => [
                self::scene('scene-fashion', [
                    self::heading('Carry less, better', 'xl', 'h1'),
                    self::text('Bags and accessories by '.$name.' that go with everything you own.', 'l'),
                    self::button('Shop now', '/shop', 'l'),
                ], ['color' => '$text']),
                self::section([
                    self::card('bag', 'Bags', 'For work, weekends and weddings.', [], self::button('See bags', '/shop?category=bags')),
                    self::card('sunglasses', 'Accessories', 'Glasses, caps and watches.', [], self::button('See accessories', '/shop?category=accessories')),
                    self::card('ring', 'Jewelry', 'One good piece is enough.', [], self::button('See jewelry', '/shop?category=jewelry')),
                ]),
                self::shelf('New this week', ['count' => 6, 'columns' => '3'], ['background' => '$surface']),
                self::centered([self::heading('Made to be used'), self::text('Write here what your things are made of, who makes them and how people take care of them.', 'l')], ['space' => 'l']),
                self::promises(['background' => '$surface']),
            ],
        ];
    }

    private static function bakery(string $name): array
    {
        return [
            'theme' => self::theme('Berry', 'playfair-display', 'nunito', 'l', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Shop' => '/shop', 'Cakes' => '/shop?category=cakes', 'How to order' => '#order', 'Contact' => '#contact'],
            'sections' => [
                self::scene('scene-bakery', [
                    self::heading('Cake makes the day', 'xl', 'h1'),
                    self::text('Order from '.$name.' today, and we bake it fresh for your table.', 'l'),
                    self::buttons(['Order now' => '/shop', 'See the cakes' => '/shop?category=cakes']),
                ], ['color' => '$text']),
                self::shelf('Fresh from the oven', ['count' => 6, 'columns' => '3']),
                self::section([[self::heading('How to order'), self::text('For large cakes, please order one day before.', 'l')], [
                    self::steps(['Choose' => 'Put cakes and small things in your cart.', 'Tell us where' => 'Write your address and what should be on the cake.', 'Enjoy' => 'We bring it to you, or you pick it up.']),
                ]], ['background' => '$surface', 'gap' => 'l', 'anchor' => 'order']),
                self::section([self::review(), self::review('Put a real sentence from another customer here.')], ['gap' => 'l']),
                self::contact('Come by', 'Write your opening hours and address here. The coffee is always warm.'),
            ],
        ];
    }

    // Businesses --------------------------------------------------------------------------------

    private static function business(string $name): array
    {
        return [
            'theme' => self::theme('Forest', 'archivo', 'inter'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Services' => '#services', 'About' => '#about', 'Questions' => '#questions'],
            'button' => ['Contact us', '#contact'],
            'sections' => [
                self::scene('scene-desk', [
                    self::heading('We take the work off your desk', 'xl', 'h1'),
                    self::text("{$name} looks after the things you never have time for, so you can get back to your customers.", 'l'),
                    self::buttons(['Contact us' => '#contact', 'Our services' => '#services']),
                ], ['color' => '$text']),
                self::section([
                    self::feature('users', 'Advice', 'We listen first, then tell you honestly what is worth doing.'),
                    self::feature('wrench', 'Work', 'One person is responsible for your project from start to end.'),
                    self::feature('shield', 'Care', 'We stay in touch afterwards and fix what needs fixing.'),
                ], ['anchor' => 'services']),
                self::section([
                    [self::picture('blocks', '4-3')],
                    [self::heading('About us'), self::text('Tell your story here: when you started, what you do, and what matters to you.', 'l'), self::points(['Something you are good at', 'Something customers like', 'Something others do not have'])],
                ], ['background' => '$surface', 'vertical' => 'center', 'gap' => 'l', 'anchor' => 'about']),
                self::section([
                    [self::heading('How we work'), self::text('No surprises: you always know what happens next.', 'l')],
                    [self::steps(['A first talk' => 'Tell us what you need. It costs nothing.', 'A clear offer' => 'You get the price and the time in writing.', 'The work' => 'We start on the day we agreed on.'])],
                ], ['gap' => 'l']),
                self::section([self::review(), self::review('Put a real sentence from another customer here.')], ['background' => '$surface', 'gap' => 'l']),
                self::faq(['What does it cost?' => 'Explain your prices here.', 'How long does it take?' => 'Write the usual time here.', 'Where do you work?' => 'Name your area here.']),
                self::centered([self::heading('Ready to start?'), self::text('Send us a message. We are happy to help.', 'l'), self::button('Contact us', '#contact', 'l')], ['background' => '$accent', 'space' => 'l']),
                self::contact(),
            ],
        ];
    }

    private static function food(string $name): array
    {
        return [
            'theme' => self::theme('Chili', 'fraunces', 'dm-sans', 's', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Menu' => '#menu', 'Pictures' => '#pictures', 'Contact' => '#contact'],
            'button' => ['Book a table', '#contact'],
            'sections' => [
                self::scene('scene-cafe', [
                    self::heading($name, 'xl', 'h1'),
                    self::text('Fresh coffee, warm cookies and a table by the window. Come as you are.', 'l'),
                    self::buttons(['See the menu' => '#menu', 'Book a table' => '#contact']),
                ], ['shade' => 15]),
                self::section([
                    self::menu('From the kitchen', ['First dish' => 'Rs 0', 'Second dish' => 'Rs 0', 'Third dish' => 'Rs 0', 'Fourth dish' => 'Rs 0']),
                    self::menu('Coffee and tea', ['Espresso' => 'Rs 0', 'Cappuccino' => 'Rs 0', 'Green tea' => 'Rs 0', 'Karak chai' => 'Rs 0']),
                    self::menu('Sweets', ['Chocolate cake' => 'Rs 0', 'Donut' => 'Rs 0', 'Cookies' => 'Rs 0', 'Cupcake' => 'Rs 0']),
                ], ['gap' => 's', 'vertical' => 'stretch', 'anchor' => 'menu']),
                self::section([[self::heading('Baked this morning'), self::gallery(['cake', 'coffee', 'donut', 'cookie', 'cupcake', 'macaron'])]], ['background' => '$surface', 'anchor' => 'pictures']),
                self::section([self::review('Put a real sentence from a guest here.'), self::review('Put a real sentence from another guest here.')], ['gap' => 'l']),
                self::contact('Come and see us', 'Write your opening hours and address here. Tell people how to book a table.'),
            ],
        ];
    }

    private static function salon(string $name): array
    {
        return [
            'theme' => self::theme('Rose', 'cormorant-garamond', 'jost', 'l', 'pill') + ['size' => 'l'],
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Treatments' => '#treatments', 'Prices' => '#prices', 'Contact' => '#contact'],
            'button' => ['Book now', '#contact'],
            'sections' => [
                self::scene('scene-beauty', [
                    self::heading('An hour that belongs to you', 'xl', 'h1'),
                    self::text("Hair, skin and hands in quiet rooms. At {$name}, nobody looks at the clock.", 'l'),
                    self::buttons(['Book now' => '#contact', 'See the prices' => '#prices']),
                ], ['color' => '$text']),
                self::section([
                    self::card('soap', 'Skin', 'Cleaning, massage and masks that suit your skin.'),
                    self::card('lipstick', 'Make-up', 'For the big day, or simply for tonight.'),
                    self::card('candle', 'Rest', 'Warm oil, soft light and no phone.'),
                ], ['anchor' => 'treatments']),
                self::section([
                    self::menu('Hair', ['Cut and style' => 'Rs 0', 'Color' => 'Rs 0', 'Treatment' => 'Rs 0']),
                    self::menu('Skin', ['Facial' => 'Rs 0', 'Bridal make-up' => 'Rs 0', 'Party make-up' => 'Rs 0']),
                    self::menu('Hands and feet', ['Manicure' => 'Rs 0', 'Pedicure' => 'Rs 0', 'Mehndi' => 'Rs 0']),
                ], ['gap' => 's', 'vertical' => 'stretch', 'anchor' => 'prices']),
                self::section([self::review('Put a real sentence from a guest here.')], ['width' => 's', 'background' => '$surface']),
                self::contact('Book your visit', 'Call or write to us. Tell us what you would like and when you have time.'),
            ],
        ];
    }

    private static function gym(string $name): array
    {
        return [
            'theme' => ['accent' => '#ff6a3d', 'background' => '#111214', 'surface' => '#1c1e22', 'text' => '#f3f3f1', 'headingFont' => 'archivo', 'bodyFont' => 'inter', 'corners' => 'none', 'buttons' => 'none'],
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Training' => '#training', 'Plans' => '#prices', 'Contact' => '#contact'],
            'button' => ['Free first visit', '#contact'],
            'sections' => [
                self::scene('scene-gym', [
                    self::heading('Stronger than last week', 'xl', 'h1'),
                    self::text("At {$name} you get a plan, a trainer who knows your name and room to work.", 'l'),
                    self::buttons(['Free first visit' => '#contact', 'See the plans' => '#prices']),
                ], ['shade' => 10]),
                self::section([
                    self::feature('users', 'Personal training', 'One hour, one trainer, one goal: yours.', ['background' => '$surface', 'space' => 'm']),
                    self::feature('clock', 'Group classes', 'Morning and evening, for beginners and for the fast ones.', ['background' => '$surface', 'space' => 'm']),
                    self::feature('leaf', 'Food plan', 'Simple meals you can really cook at home.', ['background' => '$surface', 'space' => 'm']),
                ], ['vertical' => 'stretch', 'gap' => 's', 'anchor' => 'training']),
                self::section([
                    [self::heading('How you start'), self::text('You do not have to be fit to begin.', 'l')],
                    [self::steps(['Visit us' => 'Look around and try one training for free.', 'Set a goal' => 'We write a plan that fits your week.', 'Show up' => 'We take care of the rest.'])],
                ], ['gap' => 'l']),
                self::section([
                    self::price('Day', 'Rs 0', ['One visit', 'All machines']),
                    self::price('Month', 'Rs 0', ['As often as you like', 'All classes', 'Your own plan'], true),
                    self::price('Year', 'Rs 0', ['Everything in Month', 'Personal training each month']),
                ], ['vertical' => 'stretch', 'gap' => 's', 'anchor' => 'prices', 'background' => '$surface']),
                self::contact('Your first visit is free', 'Write your address and opening hours here.'),
            ],
        ];
    }

    private static function property(string $name): array
    {
        return [
            'theme' => self::theme('Sand', 'playfair-display', 'dm-sans', 's', 's'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Rooms' => '#rooms', 'How we help' => '#help', 'Contact' => '#contact'],
            'button' => ['Talk to us', '#contact'],
            'sections' => [
                self::scene('scene-living', [
                    self::heading('A home that feels like yours', 'xl', 'h1'),
                    self::text("{$name} finds the right place and makes it beautiful, from the first visit to the last lamp.", 'l'),
                    self::buttons(['Talk to us' => '#contact', 'See our rooms' => '#rooms']),
                ], ['color' => '$text']),
                self::section([
                    self::card('scene-living', 'Living rooms', 'Warm colors, honest materials and a sofa you never want to leave.'),
                    self::card('scene-home', 'Details', 'Vases, bowls and light that bring a room together.'),
                    self::card('scene-desk', 'Home office', 'A quiet corner where work gets done.'),
                ], ['anchor' => 'rooms']),
                self::section([
                    [self::picture('lamp', '3-4')],
                    [self::heading('How we help'), self::steps(['We visit you' => 'We measure, listen and take pictures.', 'You see a plan' => 'With colors, furniture and a price for everything.', 'We build it' => 'You get the key back when the last picture hangs.'])],
                ], ['layout' => '1-2', 'background' => '$surface', 'gap' => 'l', 'vertical' => 'center', 'anchor' => 'help']),
                self::section([self::review(), self::review('Put a real sentence from another customer here.')], ['gap' => 'l']),
                self::contact('Tell us about your home', 'Write how people can reach you and which cities you work in.'),
            ],
        ];
    }

    private static function travel(string $name): array
    {
        $trip = fn (string $title, string $text) => ['glass' => true, 'space' => 'm', 'blocks' => [self::heading($title, 'm', 'h3'), self::text($text), self::heading('Rs 0', 's', 'h3')]];

        return [
            'theme' => self::theme('Ocean', 'outfit', 'dm-sans', 'l', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Trips' => '#trips', 'Good to know' => '#questions', 'Contact' => '#contact'],
            'button' => ['Plan my trip', '#contact'],
            'sections' => [
                self::centered([
                    self::heading('Go where the road ends', 'xl', 'h1'),
                    self::text("Mountains, deserts and the sea. {$name} plans the way, you bring the curiosity.", 'l'),
                    self::buttons(['See the trips' => '#trips', 'Plan my trip' => '#contact']),
                ], ['image' => Stock::url('view-dawn'), 'shade' => 35, 'height' => 'full', 'space' => 'xl']),
                self::section([
                    self::card('view-forest', 'Forest walk', '3 days through the mist, with a guide and a warm bed.'),
                    self::card('view-dunes', 'Desert nights', '2 nights under the stars, with dinner by the fire.'),
                    self::card('view-sea', 'By the sea', '5 slow days with nothing on the plan.'),
                ], ['anchor' => 'trips']),
                self::section([
                    $trip('Desert weekend', 'Leaves every Friday evening.'),
                    $trip('Family camp', 'Easy ways, short days, big tents.'),
                    $trip('For photographers', 'Up before the sun, for the best light.'),
                ], ['image' => Stock::url('view-dunes'), 'shade' => 25, 'space' => 'xl', 'gap' => 's', 'vertical' => 'stretch']),
                self::section([
                    self::feature('users', 'Small groups', 'You know every name after the first evening.'),
                    self::feature('shield', 'Safe on the way', 'Trained guides and good cars.'),
                    self::feature('phone', 'Always a person', 'Somebody answers the phone, day and night.'),
                ]),
                self::faq(['What is included?' => 'Write what the price covers.', 'What should I bring?' => 'List the important things here.', 'Can I change my date?' => 'Explain your rules here.'], ['background' => '$surface']),
                self::contact('Plan your trip', 'Tell us where you want to go and with how many people.'),
            ],
        ];
    }

    private static function clinic(string $name): array
    {
        return [
            'theme' => self::theme('Ocean', 'manrope', 'inter', 'l', 's'),
            'links' => ['Treatments' => '#treatments', 'Your visit' => '#visit', 'Questions' => '#questions'],
            'button' => ['Book a visit', '#contact'],
            'sections' => [
                self::section([
                    [self::heading('Good care, close to home', 'xl', 'h1'), self::text("At {$name} you are seen on time, and everything is explained in words you understand.", 'l'), self::buttons(['Book a visit' => '#contact', 'Our treatments' => '#treatments'])],
                    ['background' => '$accent', 'space' => 'l', 'blocks' => [self::heading('Opening hours', 'm', 'h3'), ['type' => 'contact', 'hours' => "Monday to Friday: write your hours\nSaturday: write your hours\nSunday: closed"], self::text('For emergencies, call us at any time.')]],
                ], ['image' => Stock::url('silk-light'), 'color' => '$text', 'shade' => 0, 'space' => 'xl', 'vertical' => 'center', 'gap' => 'l']),
                self::section([
                    self::feature('heart', 'General medicine', 'For adults and children, with time for your questions.', ['background' => '$surface', 'space' => 'm']),
                    self::feature('shield', 'Check-ups', 'Blood pressure, sugar and heart, in one visit.', ['background' => '$surface', 'space' => 'm']),
                    self::feature('spark', 'Teeth', 'Cleaning, fillings and care for children.', ['background' => '$surface', 'space' => 'm']),
                ], ['vertical' => 'stretch', 'gap' => 's', 'anchor' => 'treatments']),
                self::section([
                    [self::heading('Your visit'), self::text('Simple from the first call to the last question.', 'l')],
                    [self::steps(['Choose a time' => 'Call us or write on WhatsApp.', 'Come by' => 'Bring your old papers, if you have any.', 'Leave with a plan' => 'You get everything in writing.'])],
                ], ['gap' => 'l', 'anchor' => 'visit']),
                self::faq(['How much is a visit?' => 'Write the price here.', 'Do you take insurance?' => 'Write your answer here.', 'Is there a lady doctor?' => 'Write your answer here.'], ['background' => '$surface']),
                self::contact('Book a visit', 'Call us, or send a message with your name and a time that suits you.'),
            ],
        ];
    }

    private static function school(string $name): array
    {
        return [
            'theme' => self::theme('Indigo', 'poppins', 'nunito', 'l', 'pill'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Courses' => '#courses', 'How it works' => '#how', 'Fees' => '#prices'],
            'button' => ['Join a class', '#contact'],
            'sections' => [
                self::scene('scene-desk', [
                    self::heading('Learn something you will use tomorrow', 'xl', 'h1'),
                    self::text("Small classes and patient teachers. {$name} teaches skills, not only for the exam.", 'l'),
                    self::buttons(['Join a class' => '#contact', 'See the courses' => '#courses']),
                ], ['color' => '$text']),
                self::section([
                    self::card('phone', 'Web and apps', 'Build your first website in the first week.', ['background' => '$surface', 'space' => 's']),
                    self::card('camera', 'Photo and video', 'Tell stories people watch to the end.', ['background' => '$surface', 'space' => 's']),
                    self::card('blocks', 'Business', 'Numbers, customers and how to talk about money.', ['background' => '$surface', 'space' => 's']),
                ], ['anchor' => 'courses', 'vertical' => 'stretch']),
                self::section([
                    [self::heading('How it works'), self::text('Come to our rooms or learn from home. You get the same teacher.', 'l')],
                    [self::steps(['Try one lesson' => 'Free, and without a promise.', 'Choose your time' => 'Morning, evening or weekend.', 'Finish a project' => 'You leave with something you can show.'])],
                ], ['gap' => 'l', 'anchor' => 'how']),
                self::section([
                    self::price('One course', 'Rs 0', ['Two lessons a week', 'All papers included'], button: 'Join'),
                    self::price('Two courses', 'Rs 0', ['Learn faster', 'A teacher who knows your goal'], true, 'Join'),
                ], ['width' => 's', 'vertical' => 'stretch', 'gap' => 's', 'anchor' => 'prices', 'background' => '$surface']),
                self::faq(['Do I need to know anything before?' => 'Write your answer here.', 'Do I get a certificate?' => 'Write your answer here.', 'When does the next class start?' => 'Write the date here.']),
                self::contact('Join a class', 'Write to us, and we find the right course together.'),
            ],
        ];
    }

    private static function builder(string $name): array
    {
        return [
            'theme' => self::theme('Mustard', 'archivo', 'inter', 'none', 'none'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Services' => '#services', 'Projects' => '#projects', 'Contact' => '#contact'],
            'button' => ['Get a price', '#contact'],
            'sections' => [
                self::section([
                    [self::heading('Built right the first time', 'xl', 'h1'), self::text("Houses, shops and repairs. {$name} gives you one price and one date, and keeps both.", 'l'), self::buttons(['Get a price' => '#contact', 'See our projects' => '#projects'])],
                    [],
                ], ['layout' => '2-1', 'image' => Stock::url('view-city'), 'shade' => 55, 'height' => 'full', 'space' => 'l', 'vertical' => 'center']),
                self::section([
                    self::feature('home', 'New buildings', 'From the ground to the roof, with one contact person.'),
                    self::feature('wrench', 'Repair', 'Leaks, cracks and old wires, fixed properly.'),
                    self::feature('brush', 'Finishing', 'Paint, tiles and wood that look good for years.'),
                    self::feature('truck', 'Material', 'We buy and deliver, so you do not have to.'),
                ], ['anchor' => 'services']),
                self::section([[self::heading('Finished projects'), self::text('Replace these pictures with photos of your own work.', 'l'), self::gallery(['scene-living', 'scene-home', 'view-city', 'scene-desk'], '2', '16-9')]], ['background' => '$surface', 'anchor' => 'projects']),
                self::section([
                    [self::heading('From call to key'), self::text('You know every step before we start.', 'l')],
                    [self::steps(['We look at it' => 'A visit costs nothing.', 'You get a price' => 'In writing, with every point listed.', 'We build' => 'You get a picture every evening.'])],
                ], ['gap' => 'l']),
                self::centered([self::heading('Tell us about your project'), self::text('A few words and a photo are enough for a first price.', 'l'), self::button('Get a price', '#contact', 'l')], ['background' => '$accent', 'space' => 'l']),
                self::contact(),
            ],
        ];
    }

    private static function advisor(string $name): array
    {
        return [
            'theme' => self::theme('Gold', 'playfair-display', 'jost', 'none', 'none'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Areas' => '#areas', 'How we work' => '#how', 'Questions' => '#questions'],
            'button' => ['First talk', '#contact'],
            'sections' => [
                self::section([
                    [self::heading('Clear advice when it matters', 'xl', 'h1'), self::text("{$name} stands beside families and companies, with calm words and careful work.", 'l'), self::buttons(['Book a first talk' => '#contact', 'Areas of work' => '#areas'])],
                    [],
                ], ['layout' => '2-1', 'image' => Stock::url('silk-gold'), 'shade' => 25, 'height' => 'full', 'space' => 'xl', 'vertical' => 'center']),
                self::section([
                    self::feature('users', 'Family', 'Marriage, inheritance and everything that needs a gentle hand.', ['border' => true, 'space' => 'm']),
                    self::feature('card', 'Business', 'Contracts, companies and taxes, explained in plain words.', ['border' => true, 'space' => 'm']),
                    self::feature('home', 'Property', 'Buying, selling and renting without surprises.', ['border' => true, 'space' => 'm']),
                ], ['vertical' => 'stretch', 'gap' => 's', 'anchor' => 'areas']),
                self::section([
                    [self::heading('How we work'), self::text('You always speak to the person who does the work.', 'l')],
                    [self::steps(['First talk' => 'You tell us what happened. We listen.', 'Our view' => 'We say honestly what your chances are.', 'The way forward' => 'You decide. We take it from there.'])],
                ], ['background' => '$surface', 'gap' => 'l', 'anchor' => 'how']),
                self::faq(['What does the first talk cost?' => 'Write your answer here.', 'Which papers should I bring?' => 'List them here.', 'Can we talk by phone?' => 'Write your answer here.']),
                self::contact('Book a first talk', 'Everything you tell us stays between us.'),
            ],
        ];
    }

    // Portfolio -------------------------------------------------------------------------------

    private static function portfolio(string $name): array
    {
        return [
            'theme' => self::theme('Ink', 'space-grotesk', 'dm-sans', 'none', 'none'),
            'links' => ['Work' => '/', 'About' => '/about', 'Contact' => '/contact'],
            'pages' => [
                ['title' => 'Home', 'sections' => [
                    self::section([[
                        self::heading("{$name} designs brands, spaces and small wonders.", 'xl', 'h1'),
                        self::text('Say in one sentence who you work for.', 'l'),
                    ]], ['space' => 'xl']),
                    self::section([[self::gallery(['hoops', 'twist', 'spheres', 'blocks', 'knot', 'vase'], '2', '4-3')]], ['space' => 's', 'anchor' => 'work', 'width' => 'full']),
                    self::section([[self::heading('Do you have a project?'), self::text('Tell me what it should become.', 'l'), self::button('Write to me', '/contact', 'l')]], ['space' => 'l']),
                ]],
                ['title' => 'About', 'slug' => 'about', 'sections' => [
                    self::section([
                        [self::picture('knot', '3-4')],
                        [self::heading('About me', 'xl', 'h1'), self::text('Tell your story here: where you learned, what you love to make, and what a day in your studio looks like.', 'l'), self::points(['Branding and logos', 'Packaging', 'Websites'], 'arrow'), self::button('Write to me', '/contact')],
                    ], ['vertical' => 'center', 'gap' => 'l']),
                ]],
                ['title' => 'Contact', 'slug' => 'contact', 'sections' => [self::contact('Let us talk', 'A few words about your idea are enough. I answer within a day.')]],
            ],
        ];
    }

    private static function photographer(string $name): array
    {
        return [
            'theme' => ['accent' => '#f0d9a8', 'background' => '#0c0c0d', 'surface' => '#17171a', 'text' => '#f4f3f0', 'headingFont' => 'syne', 'bodyFont' => 'manrope', 'corners' => 'none', 'buttons' => 'none'],
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Landscapes' => '/', 'Still life' => '/still-life', 'About' => '/about'],
            'button' => ['Book me', '/about#contact'],
            'pages' => [
                ['title' => 'Home', 'sections' => [
                    self::section([[self::heading($name, 'xl', 'h1'), self::text('Photographs of quiet places.', 'l')]], ['image' => Stock::url('view-sea'), 'shade' => 15, 'height' => 'full', 'space' => 'l', 'width' => 'full']),
                    self::section([[self::gallery(['view-dawn', 'view-forest', 'view-dunes', 'view-night'], '2', '4-3')]], ['width' => 'full', 'space' => 's']),
                    self::centered([self::heading('Prints and bookings'), self::text('Every picture is available as a print. I also take pictures of people, places and products.', 'l'), self::button('Write to me', '/about#contact', 'l')], ['space' => 'l']),
                ]],
                ['title' => 'Still life', 'slug' => 'still-life', 'sections' => [
                    self::section([[self::heading('Still life', 'xl', 'h1'), self::gallery(['camera', 'bowl', 'vase', 'perfume', 'watch', 'coffee', 'mug', 'plant', 'lamp'])]], ['width' => 'full']),
                ]],
                ['title' => 'About', 'slug' => 'about', 'sections' => [
                    self::section([
                        [self::picture('camera', '1-1')],
                        [self::heading('About me', 'xl', 'h1'), self::text('Tell people how you began, what you look for in a picture and where you have worked.', 'l')],
                    ], ['vertical' => 'center', 'gap' => 'l']),
                    self::contact('Book me', 'Tell me the date, the place and what the pictures are for.'),
                ]],
            ],
        ];
    }

    private static function developer(string $name): array
    {
        $project = fn (string $picture, string $title, string $text) => self::card($picture, $title, $text, ['background' => '$surface', 'space' => 's'], self::button('See it', '', 's') + ['look' => 'plain']);

        return [
            'theme' => self::theme('Teal', 'space-grotesk', 'inter', 's', 's'),
            'header' => ['overlay' => true, 'line' => false],
            'links' => ['Projects' => '#projects', 'Skills' => '#skills', 'Contact' => '#contact'],
            'sections' => [
                self::section([
                    [self::label('Hello, I am '.$name), self::heading('I build websites and apps that load fast and make sense', 'xl', 'h1'), self::text('Say in one sentence what you do best and for whom.', 'l'), self::buttons(['See my projects' => '#projects', 'Write to me' => '#contact'])],
                    [],
                ], ['layout' => '2-1', 'image' => Stock::url('glow-teal'), 'shade' => 10, 'height' => 'full', 'space' => 'l', 'vertical' => 'center']),
                self::section([
                    $project('blocks', 'First project', 'What it does, your part in it, and what it changed.'),
                    $project('phone', 'Second project', 'What it does, your part in it, and what it changed.'),
                    $project('hoops', 'Third project', 'What it does, your part in it, and what it changed.'),
                ], ['anchor' => 'projects', 'vertical' => 'stretch']),
                self::section([
                    [self::heading('What I work with')],
                    [self::heading('Front', 's', 'h3'), self::points(['HTML and CSS', 'JavaScript', 'React'], 'dot')],
                    [self::heading('Back', 's', 'h3'), self::points(['PHP and Laravel', 'Node', 'MySQL'], 'dot')],
                    [self::heading('Tools', 's', 'h3'), self::points(['Git', 'Linux', 'Figma'], 'dot')],
                ], ['background' => '$surface', 'anchor' => 'skills']),
                self::section([
                    [self::heading('Let us build something'), self::text('I am open for projects and full-time work.', 'l'), ['type' => 'contact']],
                    [['type' => 'social', 'items' => [['network' => 'linkedin', 'link' => 'https://linkedin.com'], ['network' => 'x', 'link' => 'https://x.com'], ['network' => 'globe', 'link' => 'https://github.com']]]],
                ], ['layout' => '2-1', 'vertical' => 'center', 'anchor' => 'contact', 'space' => 'l']),
            ],
        ];
    }

    private static function studio(string $name): array
    {
        $work = fn (string $one, string $title, string $text, bool $turned) => self::section($turned
            ? [[self::heading($title, 'l', 'h3'), self::text($text, 'l')], [self::picture($one, '4-3')]]
            : [[self::picture($one, '4-3')], [self::heading($title, 'l', 'h3'), self::text($text, 'l')]], ['vertical' => 'center', 'gap' => 'l', 'space' => 's', 'reverse' => $turned]);

        return [
            'theme' => ['accent' => '#e8431f', 'background' => '#fbf6ef', 'surface' => '#f0e6d9', 'text' => '#1d1712', 'headingFont' => 'syne', 'bodyFont' => 'dm-sans', 'corners' => 'l', 'buttons' => 'pill'],
            'links' => ['Work' => '#work', 'Services' => '#services', 'Contact' => '#contact'],
            'button' => ['Start a project', '#contact'],
            'sections' => [
                self::section([[self::heading("{$name} makes brands you can spot across the street", 'xl', 'h1'), self::text('A small studio for names, looks and websites.', 'l'), self::button('Start a project', '#contact', 'l')]], ['space' => 'xl']),
                self::section([[self::picture('scene-fashion', '16-9')]], ['width' => 'full', 'space' => 'none', 'anchor' => 'work']),
                $work('spheres', 'First project', 'What the customer needed, what you made, and what happened next.', false),
                $work('twist', 'Second project', 'What the customer needed, what you made, and what happened next.', true),
                $work('knot', 'Third project', 'What the customer needed, what you made, and what happened next.', false),
                self::section([
                    self::feature('brush', 'Brand', 'Name, logo, colors and the rules to use them.'),
                    self::feature('globe', 'Web', 'Websites that are easy to keep up to date.'),
                    self::feature('camera', 'Pictures', 'Photos and short films of your products.'),
                ], ['background' => '$accent', 'anchor' => 'services', 'space' => 'l']),
                self::contact('Start a project', 'Tell us what you do and what should change.'),
            ],
        ];
    }

    private static function resume(string $name): array
    {
        $job = fn (string $years, string $title, string $text) => self::section([[self::text($years)], [self::heading($title, 'm', 'h3'), self::text($text)]], ['layout' => '1-2', 'space' => 's', 'width' => 'm']);

        return [
            'theme' => self::theme('Ocean', 'manrope', 'inter', 's', 's'),
            'links' => ['Work' => '#work', 'Education' => '#education', 'Skills' => '#skills', 'Contact' => '#contact'],
            'sections' => [
                self::section([
                    [self::heading($name, 'xl', 'h1'), self::text('Your job title, and one sentence about what you are good at.', 'l'), self::buttons(['Write to me' => '#contact', 'See my work' => '#work'], 'm')],
                    [self::picture('silk-light', '1-1', ['corners' => 'circle', 'width' => 70, 'alt' => 'Replace this with a photo of you', 'align' => 'center'])],
                ], ['layout' => '2-1', 'vertical' => 'center', 'gap' => 'l', 'space' => 'l', 'background' => '$surface']),
                self::section([[self::heading('Work')]], ['space' => 's', 'anchor' => 'work']),
                $job('Year to today', 'Job title, company', 'What you were responsible for, and one result you are proud of.'),
                $job('Year to year', 'Job title, company', 'What you were responsible for, and one result you are proud of.'),
                self::section([[self::heading('Education')]], ['space' => 's', 'anchor' => 'education']),
                $job('Year to year', 'Degree, university', 'Your main subject.'),
                self::section([
                    [self::heading('Skills', 'm', 'h3'), self::points(['First skill', 'Second skill', 'Third skill'])],
                    [self::heading('Languages', 'm', 'h3'), self::points(['Urdu', 'English'])],
                    [self::heading('Free time', 'm', 'h3'), self::points(['What you like to do'], 'dot')],
                ], ['anchor' => 'skills', 'background' => '$surface']),
                self::section([[self::heading('Contact'), self::text('I look forward to hearing from you.', 'l'), ['type' => 'contact']]], ['anchor' => 'contact']),
            ],
        ];
    }

    // Other -----------------------------------------------------------------------------------

    private static function wedding(string $name): array
    {
        return [
            'theme' => self::theme('Sand', 'cormorant-garamond', 'jost', 's', 'pill') + ['size' => 'l'],
            'header' => ['overlay' => true, 'line' => false, 'layout' => 'center'],
            'footer' => ['layout' => 'center'],
            'links' => ['The day' => '#day', 'Directions' => '#contact'],
            'sections' => [
                self::centered([
                    self::text('With joy we invite you to the wedding of', 'l'),
                    self::heading($name, 'xl', 'h1'),
                    self::text('Write the date and the city here', 'l'),
                    self::countdown(60),
                    self::button('How to get there', '#contact', 'l'),
                ], ['image' => Stock::url('silk-light'), 'color' => '$text', 'shade' => 0, 'height' => 'full', 'space' => 'xl']),
                self::centered([self::heading('Our story'), self::text('Two or three sentences about how you met. Your guests love to read it.', 'l')]),
                self::section([
                    self::menu('Mehndi', ['Date and time' => 'Write it here', 'Place' => 'Write it here'], ['align' => 'center']),
                    self::menu('Barat', ['Date and time' => 'Write it here', 'Place' => 'Write it here'], ['align' => 'center']),
                    self::menu('Walima', ['Date and time' => 'Write it here', 'Place' => 'Write it here'], ['align' => 'center']),
                ], ['gap' => 's', 'vertical' => 'stretch', 'anchor' => 'day']),
                self::section([[self::gallery(['ring', 'cake', 'vase', 'candle'], '4', '3-4')]], ['space' => 's']),
                self::contact('How to get there', 'Write the address here, and whom to call when somebody gets lost.'),
            ],
        ];
    }

    private static function links(string $name): array
    {
        return [
            'theme' => self::theme('Night', 'outfit', 'manrope', 'l', 'pill'),
            'header' => ['show' => false],
            'footer' => ['show' => false],
            'sections' => [
                self::section([['glass' => true, 'space' => 'm', 'align' => 'center', 'blocks' => [
                    self::picture('hoops', '1-1', ['corners' => 'circle', 'width' => 34]),
                    self::heading($name, 'l', 'h1'),
                    self::text('Say in one line what people find here.'),
                    ['type' => 'buttons', 'stack' => true, 'size' => 'l', 'items' => [
                        ['text' => 'My shop', 'link' => '', 'look' => 'solid'], ['text' => 'New video', 'link' => '', 'look' => 'line'],
                        ['text' => 'Write on WhatsApp', 'link' => '', 'look' => 'line'], ['text' => 'Find us on the map', 'link' => '', 'look' => 'line'],
                    ]],
                    ['type' => 'social', 'items' => [['network' => 'instagram', 'link' => 'https://instagram.com'], ['network' => 'tiktok', 'link' => 'https://tiktok.com'], ['network' => 'youtube', 'link' => 'https://youtube.com']]],
                ]]], ['image' => Stock::url('glow-sunset'), 'shade' => 10, 'height' => 'full', 'width' => 's', 'space' => 'm']),
            ],
        ];
    }

    private static function blank(string $name): array
    {
        return ['theme' => self::theme('Indigo', 'dm-sans', 'inter'), 'sections' => []];
    }
}
