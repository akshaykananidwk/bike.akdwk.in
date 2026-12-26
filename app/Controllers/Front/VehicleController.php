<?php
namespace App\Controllers\Front;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Lang;
use App\Services\Availability;

class VehicleController extends Controller
{
    public function index(): string
    {
        $category = Request::query('category', '');
        $transmission = Request::query('transmission', '');
        $fuel = Request::query('fuel', '');
        $sort = Request::query('sort', '');
        $pickup = Request::query('pickup', '');
        $drop = Request::query('drop', '');

        $where = "v.status='active'";
        $params = [];
        if ($category !== '') {
            $where .= " AND c.slug = ?";
            $params[] = $category;
        }
        if (in_array($transmission, ['gear','non_gear','manual','automatic'], true)) {
            $where .= " AND v.transmission = ?";
            $params[] = $transmission;
        }
        if (in_array($fuel, ['petrol','diesel','ev','cng','none'], true)) {
            $where .= " AND v.fuel = ?";
            $params[] = $fuel;
        }
        $order = match ($sort) {
            'price_low'  => 'v.price_day ASC',
            'price_high' => 'v.price_day DESC',
            default      => 'v.sort_order ASC, v.id DESC',
        };

        $vehicles = Database::fetchAll(
            "SELECT v.*, c.name AS category_name, c.name_gu AS category_name_gu, c.slug AS category_slug,
                    (SELECT AVG(r.rating) FROM {p}reviews r WHERE r.vehicle_id=v.id AND r.status='approved') AS avg_rating,
                    (SELECT COUNT(*) FROM {p}reviews r WHERE r.vehicle_id=v.id AND r.status='approved') AS review_count
             FROM {p}vehicles v LEFT JOIN {p}categories c ON c.id=v.category_id
             WHERE {$where} ORDER BY {$order}",
            $params
        );

        // If a time window was provided, annotate availability.
        if ($pickup && $drop) {
            foreach ($vehicles as &$v) {
                $v['available_now'] = Availability::availableUnits((int)$v['id'], $pickup, $drop) > 0;
            }
            unset($v);
        }

        $categories = Database::fetchAll("SELECT * FROM {p}categories WHERE status='active' ORDER BY sort_order");

        return $this->view('front/vehicles', [
            'title'      => __('vehicles') . ' — ' . setting('site_name', 'Dwarka Rental'),
            'vehicles'   => $vehicles,
            'categories' => $categories,
            'filters'    => compact('category', 'transmission', 'fuel', 'sort', 'pickup', 'drop'),
            'gu'         => Lang::isGujarati(),
        ], 'front');
    }

    public function show(array $params): string
    {
        $id = (int)($params['id'] ?? 0);
        $vehicle = Database::fetch(
            "SELECT v.*, c.name AS category_name, c.name_gu AS category_name_gu, a.name AS agency_name, a.mobile AS agency_mobile
             FROM {p}vehicles v
             LEFT JOIN {p}categories c ON c.id=v.category_id
             LEFT JOIN {p}agencies a ON a.id=v.agency_id
             WHERE v.id=? AND v.status='active'",
            [$id]
        );
        if (!$vehicle) {
            http_response_code(404);
            return $this->view('errors/404', []);
        }
        $images = Database::fetchAll("SELECT * FROM {p}vehicle_images WHERE vehicle_id=? ORDER BY sort_order", [$id]);

        // Real customer ratings (never invented).
        $rating  = \App\Services\ReviewService::vehicleRating($id);
        $reviews = Database::fetchAll(
            "SELECT * FROM {p}reviews WHERE vehicle_id=? AND status='approved' ORDER BY id DESC LIMIT 10",
            [$id]
        );

        $ld = [
            '@context' => 'https://schema.org', '@type' => 'Product',
            'name' => $vehicle['name'], 'description' => strip_tags((string)$vehicle['description']),
            'offers' => ['@type' => 'Offer', 'price' => $vehicle['price_day'], 'priceCurrency' => setting('currency_code', 'INR')],
        ];
        if ($rating['count'] > 0) {
            $ld['aggregateRating'] = ['@type' => 'AggregateRating', 'ratingValue' => $rating['avg'], 'reviewCount' => $rating['count']];
        }
        $sym = setting('currency_symbol', '₹');
        $dayPrice = $sym . number_format((float)$vehicle['price_day'], 0);
        $about = trim(preg_replace('/\s+/', ' ', strip_tags((string)$vehicle['description'])));
        $metaDesc = "{$vehicle['name']} on rent in Dwarka at {$dayPrice} per day"
            . ((float)$vehicle['price_hour'] > 0 ? ' (' . $sym . number_format((float)$vehicle['price_hour'], 0) . '/hour)' : '')
            . '. Pickup near Dwarkadhish Temple. Book online in 2 minutes.'
            . ($about !== '' ? ' ' . mb_substr($about, 0, 80) : '');
        $meta = '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE) . '</script>';

        return $this->view('front/vehicle_detail', [
            'title'   => $vehicle['name'] . ' on Rent in Dwarka @ ' . $dayPrice . '/Day — ' . setting('site_name', 'Dwarka Rental'),
            'meta'    => $meta,
            'metaDesc' => $metaDesc,
            'vehicle' => $vehicle,
            'images'  => $images,
            'rating'  => $rating,
            'reviews' => $reviews,
            'gu'      => Lang::isGujarati(),
        ], 'front');
    }
}
