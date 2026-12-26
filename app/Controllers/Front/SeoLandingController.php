<?php
namespace App\Controllers\Front;

use App\Core\Controller;
use App\Core\Database;

/**
 * Programmatic local-SEO landing pages: service × location.
 * e.g. /rent/bike-rental-in-dwarka, /rent/taxi-service-in-okha …
 * Each page is a real, indexable URL with unique title/H1/content + matching
 * vehicles, and is listed in sitemap.xml.
 */
class SeoLandingController extends Controller
{
    /**
     * service slug => [Label, category slug, search phrase, title phrase, self-drive?]
     * Title phrase mirrors how people actually type it in Google ("scooty rent in dwarka").
     */
    public const SERVICES = [
        'bike-rental'       => ['Bike Rental', 'bike', 'bike on rent', 'Bike Rent', true],
        'scooty-rental'     => ['Scooty Rental', 'scooty', 'scooty on rent', 'Scooty Rent', true],
        'activa-rental'     => ['Activa Rental', 'activa', 'Activa on rent', 'Activa Rent', true],
        'car-rental'        => ['Car Rental', 'car', 'car on rent', 'Car Rental', true],
        'self-drive-car'    => ['Self-Drive Car', 'car', 'self drive car', 'Self Drive Car Rental', true],
        'taxi-service'      => ['Taxi Service', 'taxi', 'taxi & cab', 'Taxi Service', false],
        'cab-booking'       => ['Cab Booking', 'taxi', 'cab booking', 'Cab Booking', false],
        'car-with-driver'   => ['Car with Driver', 'car-with-driver', 'car with driver', 'Car with Driver', false],
        'tempo-traveller'   => ['Tempo Traveller', 'tempo-traveller', 'tempo traveller', 'Tempo Traveller on Rent', false],
        'cycle-rental'      => ['Cycle Rental', 'cycle', 'cycle on rent', 'Cycle Rent', true],
    ];

    /** location slug => Display name */
    public const LOCATIONS = [
        'dwarka'      => 'Dwarka',
        'okha'        => 'Okha',
        'mithapur'    => 'Mithapur',
        'beyt-dwarka' => 'Beyt Dwarka',
        'nageshwar'   => 'Nageshwar',
        'gomti-ghat'  => 'Gomti Ghat',
    ];

    /** All landing-page slugs (used by the sitemap). */
    public static function slugs(): array
    {
        $out = [];
        foreach (self::SERVICES as $s => $_) {
            foreach (self::LOCATIONS as $l => $__) {
                $out[] = "{$s}-in-{$l}";
            }
        }
        return $out;
    }

    public function show(array $params): string
    {
        $slug = strtolower(trim($params['slug'] ?? ''));
        // Parse "{service}-in-{location}".
        if (!preg_match('/^(.*)-in-(' . implode('|', array_keys(self::LOCATIONS)) . ')$/', $slug, $m)) {
            http_response_code(404);
            return $this->view('errors/404', []);
        }
        $serviceSlug = $m[1];
        $locSlug = $m[2];
        if (!isset(self::SERVICES[$serviceSlug])) {
            http_response_code(404);
            return $this->view('errors/404', []);
        }

        [$serviceLabel, $catSlug, $phrase, $titlePhrase, $selfDrive] = self::SERVICES[$serviceSlug];
        $location = self::LOCATIONS[$locSlug];
        $siteName = setting('site_name', 'Dwarka Rental');

        $vehicles = Database::fetchAll(
            "SELECT v.*, c.name AS category_name FROM {p}vehicles v
             LEFT JOIN {p}categories c ON c.id=v.category_id
             WHERE v.status='active' AND (c.slug=? OR ?='') ORDER BY v.price_day ASC LIMIT 8",
            [$catSlug, $catSlug]
        );

        // Real numbers from the live fleet — shown in the Google title/snippet and on the page.
        $sym = setting('currency_symbol', '₹');
        $fmt = static fn($n): string => $sym . number_format((float)$n, 0);
        $dayPrices  = array_filter(array_map(static fn($v) => (float)$v['price_day'], $vehicles));
        $hourPrices = array_filter(array_map(static fn($v) => (float)$v['price_hour'], $vehicles));
        $deposits   = array_map(static fn($v) => (float)$v['deposit'], $vehicles);
        $minDay  = $dayPrices ? min($dayPrices) : 0;
        $maxDay  = $dayPrices ? max($dayPrices) : 0;
        $minHour = $hourPrices ? min($hourPrices) : 0;
        $names   = array_slice(array_values(array_unique(array_map(static fn($v) => (string)$v['name'], $vehicles))), 0, 3);
        $nameList = implode(', ', $names);
        $lower   = strtolower($serviceLabel);

        if ($minDay > 0) {
            $title = "{$titlePhrase} in {$location} @ {$fmt($minDay)}/Day — Price & Online Booking | {$siteName}";
            $metaDesc = ucfirst($phrase) . " in {$location} from {$fmt($minDay)} per day"
                . ($minHour > 0 ? " ({$fmt($minHour)}/hour)" : '') . '. '
                . ($nameList !== '' ? "{$nameList} available. " : '')
                . 'Pickup near Dwarkadhish Temple, Gomti Ghat & bus stand. No hidden charges — check price & book online in 2 minutes.';
        } else {
            $title = "{$titlePhrase} in {$location} — Price & Online Booking | {$siteName}";
            $metaDesc = ucfirst($phrase) . " in {$location}, Devbhoomi Dwarka. Verified vehicles, pickup near Dwarkadhish Temple, Gomti Ghat & bus stand. No hidden charges — check price & book online in 2 minutes.";
        }

        // FAQs answer the exact things people search ("price per day", "near me", documents).
        $faqs = [];
        if ($minDay > 0) {
            $range = $maxDay > $minDay ? "{$fmt($minDay)} to {$fmt($maxDay)} per day" : "{$fmt($minDay)} per day";
            $faqs[] = [
                "What is the {$lower} price in {$location}?",
                ucfirst($phrase) . " in {$location} costs {$range}"
                . ($minHour > 0 ? ", and hourly rent starts at {$fmt($minHour)} per hour" : '')
                . '. The exact price of every vehicle is shown in the price list on this page.',
            ];
        }
        $faqs[] = [
            "How do I book {$phrase} in {$location}?",
            "Choose a vehicle on this page, select your pickup date and time, and confirm the booking online. It takes about 2 minutes and you get the booking confirmation instantly.",
        ];
        $faqs[] = $selfDrive && $catSlug !== 'cycle'
            ? ["Which documents are required for {$lower}?", 'A valid driving licence and a government photo ID (Aadhaar) are required for self-drive vehicles.']
            : ["Which documents are required for {$lower}?", 'Carry a government photo ID (Aadhaar) for verification at pickup.'];
        if ($vehicles && $selfDrive) {
            $maxDep = max($deposits);
            $faqs[] = [
                'Is there a security deposit?',
                $maxDep > 0
                    ? 'A refundable security deposit of up to ' . $fmt($maxDep) . ' is taken at pickup and returned when you bring the vehicle back. The deposit for each vehicle is shown in the price list.'
                    : 'No security deposit is charged on the vehicles listed on this page.',
            ];
        }
        $faqs[] = [
            "Where is the pickup point near me in {$location}?",
            "Pickup is available near Dwarkadhish Temple, Gomti Ghat and the bus stand. After booking you get the exact pickup location and contact number.",
        ];

        $ld = [
            ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(static fn($f) => [
                '@type' => 'Question', 'name' => $f[0],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]],
            ], $faqs)],
            ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => base_url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Vehicles', 'item' => base_url('/vehicles')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => "{$serviceLabel} in {$location}", 'item' => base_url('/rent/' . $slug)],
            ]],
        ];
        $meta = '';
        foreach ($ld as $block) {
            $meta .= '<script type="application/ld+json">' . json_encode($block, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
        }

        return $this->view('front/landing', [
            'title'        => $title,
            'meta'         => $meta,
            'metaDesc'     => $metaDesc,
            'pageHasFaq'   => true,
            'faqs'         => $faqs,
            'minDay'       => $minDay,
            'minHour'      => $minHour,
            'selfDrive'    => $selfDrive,
            'serviceLabel' => $serviceLabel,
            'phrase'       => $phrase,
            'location'     => $location,
            'locSlug'      => $locSlug,
            'serviceSlug'  => $serviceSlug,
            'vehicles'     => $vehicles,
            'services'     => self::SERVICES,
            'locations'    => self::LOCATIONS,
        ], 'front');
    }
}
