<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::where('email', env('ADMIN_SEED_EMAIL', 'admin@furni.com'))->first()
            ?? User::first();

        if (! $owner) {
            return;
        }

        $categoryDefinitions = [
            'Living Room' => [
                'keywords' => 'sofa, armchair, lounge chair, daybed, living room',
                'description' => 'Low-profile sofas, sculpted lounge chairs, and quiet seating crafted in solid oak and natural bouclé.',
                'image' => 'images/catalog/soren-boucle-sofa.jpg',
            ],
            'Dining Room' => [
                'keywords' => 'dining table, dining chair, walnut, oak, paper cord',
                'description' => 'Generous solid timber tables and tactile woven seating shaped for lingering meals.',
                'image' => 'images/catalog/solis-dining-table.jpg',
            ],
            'Tables' => [
                'keywords' => 'coffee table, side table, desk, travertine, oak',
                'description' => 'Travertine plinths, fluted side tables, and streamlined writing desks for everyday rituals.',
                'image' => 'images/catalog/tova-travertine-coffee-table.jpg',
            ],
            'Bedroom' => [
                'keywords' => 'bed frame, nightstand, linen, birch, bedroom',
                'description' => 'Restful platform beds and calm bedside storage in oiled birch, white oak, and washed linen.',
                'image' => 'images/catalog/fjord-platform-bed.jpg',
            ],
            'Lighting' => [
                'keywords' => 'pendant lamp, table lamp, floor lantern, alabaster, linen',
                'description' => 'Diffused architectural light through pleated linen, translucent alabaster, and rice paper.',
                'image' => 'images/catalog/lumi-linen-pendant.jpg',
            ],
            'Storage' => [
                'keywords' => 'sideboard, credenza, bookshelf, console, ash, oak',
                'description' => 'Slatted oak sideboards, open ash shelving, and slender entryway consoles with honest joinery.',
                'image' => 'images/catalog/eik-slatted-sideboard.jpg',
            ],
            'Decor' => [
                'keywords' => 'wool rug, mirror, stoneware, vase, ceramic, objects',
                'description' => 'Hand-knotted wool rugs, solid oak mirrors, and matte stoneware vessels that soften a room.',
                'image' => 'images/catalog/kera-stoneware-vases.jpg',
            ],
        ];

        $categories = [];
        foreach ($categoryDefinitions as $title => $meta) {
            $categories[$title] = Category::updateOrCreate(
                ['title' => $title],
                [
                    'parent_id' => 0,
                    'keywords' => $meta['keywords'],
                    'description' => $meta['description'],
                    'image' => $meta['image'],
                    'status' => true,
                ]
            );
        }

        $products = [
            // Living Room (5)
            [
                'title' => 'Nordic Oak Lounge Chair',
                'category' => 'Living Room',
                'keywords' => 'chair, oak, lounge, linen',
                'description' => 'Sculptural Scandinavian oak lounge chair with generous woven linen cushioning.',
                'detail' => 'Dimensions: 74 W × 78 D × 72 H cm (seat 41 cm). Frame crafted from FSC-certified European white oak finished in matte natural soap oil. Removable oatmeal Belgian linen covers with feather-wrapped high-resilience foam core. Assembled with traditional mortise-and-tenon joinery.',
                'image' => 'images/catalog/nordic-oak-lounge-chair.jpg',
                'price' => 480.00,
                'stock' => 24,
                'minstock' => 5,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Kruzo Aero Accent Armchair',
                'category' => 'Living Room',
                'keywords' => 'armchair, modern, wool, taupe',
                'description' => 'Curved-backrest accent armchair tailored in warm olive-taupe wool bouclé.',
                'detail' => 'Dimensions: 76 W × 74 D × 77 H cm (seat 43 cm). Bent-ply internal shell wrapped in recycled wool-blend upholstery on stained dark oak legs. Designed to anchor a reading corner or pair beside a low sofa without visual bulk.',
                'image' => 'images/catalog/kruzo-aero-accent-armchair.jpg',
                'price' => 590.00,
                'stock' => 18,
                'minstock' => 4,
                'discount' => 15,
                'status' => true,
            ],
            [
                'title' => 'Soren Three-Seat Bouclé Sofa',
                'category' => 'Living Room',
                'keywords' => 'sofa, boucle, ivory, oak',
                'description' => 'Low-profile architectural sofa upholstered in tactile warm ivory bouclé.',
                'detail' => 'Dimensions: 232 W × 96 D × 74 H cm (seat 40 cm). Solid kiln-dried beech inner frame resting on a recessed natural white oak plinth. Multi-density foam and duck-down seat cushions deliver structured support that softens gracefully with daily use.',
                'image' => 'images/catalog/soren-boucle-sofa.jpg',
                'price' => 2190.00,
                'stock' => 8,
                'minstock' => 2,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Alva Modular Linen Sectional',
                'category' => 'Living Room',
                'keywords' => 'sectional, modular, sofa, linen, beige',
                'description' => 'Deep L-shaped modular sofa dressed in breathable sand-beige Belgian linen.',
                'detail' => 'Dimensions: 296 W × 172 D × 72 H cm (seat 41 cm). Configurable four-module system joined by concealed steel alligator clips. Fully removable slipcovers are dry-clean safe and woven from heavyweight 480 gsm European flax linen.',
                'image' => 'images/catalog/alva-modular-sectional.jpg',
                'price' => 3250.00,
                'stock' => 6,
                'minstock' => 2,
                'discount' => 10,
                'status' => true,
            ],
            [
                'title' => 'Vester Solid Oak Daybed',
                'category' => 'Living Room',
                'keywords' => 'daybed, oak, leather, bench',
                'description' => 'Minimalist Nordic oak daybed finished with a vegetable-tanned leather bolster.',
                'detail' => 'Dimensions: 196 W × 82 D × 42 H cm. Crafted from solid European oak slats and cylindrical turned legs. Tufted undyed wool-linen mattress topped with a full-grain cognac saddle leather bolster cushion that develops a rich patina over time.',
                'image' => 'images/catalog/vester-oak-daybed.jpg',
                'price' => 1420.00,
                'stock' => 10,
                'minstock' => 2,
                'discount' => 0,
                'status' => true,
            ],

            // Dining Room (4)
            [
                'title' => 'Solis Six-Seat Dining Table',
                'category' => 'Dining Room',
                'keywords' => 'dining, walnut, table, wood',
                'description' => 'Spacious solid American walnut dining table with softly bevelled edges.',
                'detail' => 'Dimensions: 210 L × 95 W × 75 H cm. Constructed from book-matched solid walnut planks finished with zero-VOC plant-based hardwax oil. Sculpted tapered legs sit slightly inset to comfortably accommodate six to eight guests.',
                'image' => 'images/catalog/solis-dining-table.jpg',
                'price' => 1680.00,
                'stock' => 12,
                'minstock' => 3,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Klara Spindle Dining Chair',
                'category' => 'Dining Room',
                'keywords' => 'dining chair, spindle, oak',
                'description' => 'Timeless solid oak spindle-back dining chair shaped for effortless posture.',
                'detail' => 'Dimensions: 51 W × 53 D × 79 H cm (seat 45 cm). Steam-bent crest rail unites eleven turned oak spindles above a subtly saddled seat. Lightweight, stack-friendly profile finished in satin clear oil for easy household care.',
                'image' => 'images/catalog/klara-spindle-chair.jpg',
                'price' => 265.00,
                'stock' => 34,
                'minstock' => 8,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Maren Wishbone Cord Chair',
                'category' => 'Dining Room',
                'keywords' => 'wishbone, chair, paper cord, oak',
                'description' => 'Nordic dining chair featuring a steam-bent frame and hand-woven paper cord seat.',
                'detail' => 'Dimensions: 55 W × 51 D × 76 H cm (seat 45 cm). Over 120 metres of waxed natural three-ply Danish paper cord are hand-laced across a solid oak frame. Supports natural micro-movement through long evenings around the table.',
                'image' => 'images/catalog/maren-wishbone-chair.jpg',
                'price' => 340.00,
                'stock' => 28,
                'minstock' => 6,
                'discount' => 12,
                'status' => true,
            ],
            [
                'title' => 'Linden Round Pedestal Table',
                'category' => 'Dining Room',
                'keywords' => 'round table, dining, fluted, oak',
                'description' => 'Four-seat round pale oak dining table anchored by a fluted architectural column.',
                'detail' => 'Dimensions: Ø 120 × 75 H cm. Quartersawn pale oak top pairs with a weighted cylindrical base milled with fine vertical flutes. Ideal for intimate kitchens and open-plan dining nooks.',
                'image' => 'images/catalog/linden-round-table.jpg',
                'price' => 1190.00,
                'stock' => 9,
                'minstock' => 2,
                'discount' => 0,
                'status' => true,
            ],

            // Tables (3)
            [
                'title' => 'Tova Travertine Coffee Table',
                'category' => 'Tables',
                'keywords' => 'coffee table, travertine, stone, low',
                'description' => 'Low sculptural coffee table carved from honed beige Roman travertine.',
                'detail' => 'Dimensions: 130 L × 70 W × 32 H cm. Pill-shaped stone slab rests on twin inset travertine plinths. Unfilled porous texture is lightly sealed against moisture while retaining the stone’s tactile mineral character.',
                'image' => 'images/catalog/tova-travertine-coffee-table.jpg',
                'price' => 890.00,
                'stock' => 11,
                'minstock' => 3,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Oslo Fluted Side Table',
                'category' => 'Tables',
                'keywords' => 'side table, fluted, oak, drum',
                'description' => 'Compact cylindrical oak side table with crisp vertical reeded detailing.',
                'detail' => 'Dimensions: Ø 42 × 48 H cm. Turned from solid white oak staves and sealed with matte hardwax oil. Weighted low center of gravity makes it steady beside deep lounge seating or as a sculptural plant stand.',
                'image' => 'images/catalog/oslo-fluted-side-table.jpg',
                'price' => 295.00,
                'stock' => 26,
                'minstock' => 6,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Aarhus Oak Writing Desk',
                'category' => 'Tables',
                'keywords' => 'desk, office, oak, drawers',
                'description' => 'Quiet Scandinavian home office desk in white oak with concealed drawers.',
                'detail' => 'Dimensions: 140 W × 65 D × 74 H cm. Two flush soft-close drawers lined in natural ash keep cables and stationery tucked away. Integrated rear cable trough keeps the desktop serene.',
                'image' => 'images/catalog/aarhus-writing-desk.jpg',
                'price' => 780.00,
                'stock' => 14,
                'minstock' => 3,
                'discount' => 10,
                'status' => true,
            ],

            // Bedroom (3)
            [
                'title' => 'Fjord Platform Bed Frame',
                'category' => 'Bedroom',
                'keywords' => 'bed, bedroom, birch, platform',
                'description' => 'Low-profile Nordic birch platform bed with integrated floating headboard.',
                'detail' => 'Dimensions: 172 W × 214 L × 88 H cm (Queen mattress fit). Precision-cut interlocking joinery eliminates hardware squeaks and removes the need for a box spring. Breathable solid spruce slat roll included.',
                'image' => 'images/catalog/fjord-platform-bed.jpg',
                'price' => 1240.00,
                'stock' => 14,
                'minstock' => 3,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Nora Upholstered Linen Bed',
                'category' => 'Bedroom',
                'keywords' => 'bed, linen, upholstered, sand',
                'description' => 'Softly padded queen bed frame tailored in warm sand washed flax linen.',
                'detail' => 'Dimensions: 178 W × 218 L × 106 H cm (Queen mattress fit). Deeply cushioned headboard encourages comfortable evening reading. Elevated on slender solid oak legs for effortless airflow and cleaning underneath.',
                'image' => 'images/catalog/nora-linen-bed.jpg',
                'price' => 1560.00,
                'stock' => 7,
                'minstock' => 2,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Birk Oak Bedside Table',
                'category' => 'Bedroom',
                'keywords' => 'nightstand, bedside, oak, drawer',
                'description' => 'Minimalist oak nightstand pairing one slatted drawer with an open lower shelf.',
                'detail' => 'Dimensions: 48 W × 40 D × 52 H cm. Soft-close drawer glides quietly on concealed steel runners. Slatted oak front echoes the texture of Nordic architectural panelling while concealing chargers and bedside essentials.',
                'image' => 'images/catalog/birk-oak-nightstand.jpg',
                'price' => 320.00,
                'stock' => 22,
                'minstock' => 5,
                'discount' => 0,
                'status' => true,
            ],

            // Lighting (3)
            [
                'title' => 'Lumi Pleated Linen Pendant',
                'category' => 'Lighting',
                'keywords' => 'pendant, lamp, linen, lighting',
                'description' => 'Airy drum pendant shaded in pleated oatmeal linen with brushed brass canopy.',
                'detail' => 'Dimensions: Ø 58 × 28 H cm. Includes 2.5 m woven natural cotton cord and E27 ceramic socket (max 40 W LED warm bulb recommended). Casts a soft, glare-free pool of light across dining tables and living spaces.',
                'image' => 'images/catalog/lumi-linen-pendant.jpg',
                'price' => 285.00,
                'stock' => 30,
                'minstock' => 6,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Kobe Alabaster Table Lamp',
                'category' => 'Lighting',
                'keywords' => 'table lamp, alabaster, stone, warm',
                'description' => 'Sculptural domed table lamp milled from solid translucent Spanish alabaster.',
                'detail' => 'Dimensions: Ø 24 × 31 H cm. Natural veining makes every shade unique when illuminated. Equipped with an inline brass rotary dimmer and fabric-braided cord.',
                'image' => 'images/catalog/kobe-alabaster-lamp.jpg',
                'price' => 360.00,
                'stock' => 15,
                'minstock' => 4,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Hana Rice Paper Floor Lantern',
                'category' => 'Lighting',
                'keywords' => 'floor lamp, lantern, rice paper, tripod',
                'description' => 'Tall minimalist mulberry paper floor lantern supported on a dark oak tripod.',
                'detail' => 'Dimensions: Ø 38 × 148 H cm. Hand-formed washi paper shade diffuses light into an inviting atmospheric glow reminiscent of calm Nordic winter evenings. Foot-operated dimmer switch included.',
                'image' => 'images/catalog/hana-floor-lantern.jpg',
                'price' => 240.00,
                'stock' => 20,
                'minstock' => 5,
                'discount' => 20,
                'status' => true,
            ],

            // Storage (3)
            [
                'title' => 'Eik Tambour Slatted Sideboard',
                'category' => 'Storage',
                'keywords' => 'sideboard, credenza, tambour, oak',
                'description' => 'Wide white oak sideboard featuring fluid slatted sliding tambour doors.',
                'detail' => 'Dimensions: 180 W × 45 D × 76 H cm. Curved corners soften the architectural footprint while six adjustable interior shelves organize tableware, records, or linens. Integrated cord apertures support media use.',
                'image' => 'images/catalog/eik-slatted-sideboard.jpg',
                'price' => 1490.00,
                'stock' => 8,
                'minstock' => 2,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Viga Open Ash Bookshelf',
                'category' => 'Storage',
                'keywords' => 'bookshelf, bookcase, ash, storage',
                'description' => 'Tall architectural open-frame shelving unit crafted from pale oiled ash.',
                'detail' => 'Dimensions: 108 W × 36 D × 198 H cm. Five generous display tiers anchored by subtle diagonal brass tension rods on the rear frame. Wall-anchoring kit included for safe placement.',
                'image' => 'images/catalog/viga-ash-bookshelf.jpg',
                'price' => 940.00,
                'stock' => 11,
                'minstock' => 3,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Sora Entryway Console Table',
                'category' => 'Storage',
                'keywords' => 'console, hallway, oak, entryway',
                'description' => 'Narrow solid oak hallway console paired with a slatted lower shoe shelf.',
                'detail' => 'Dimensions: 135 W × 32 D × 80 H cm. Proportioned specifically for serene entryways and behind-sofa placement. Matte oil finish highlights the straight grain of quarter-sawn European oak.',
                'image' => 'images/catalog/sora-entryway-console.jpg',
                'price' => 540.00,
                'stock' => 16,
                'minstock' => 4,
                'discount' => 0,
                'status' => true,
            ],

            // Decor (3)
            [
                'title' => 'Hygge Hand-Knotted Wool Rug',
                'category' => 'Decor',
                'keywords' => 'rug, wool, ivory, area rug',
                'description' => 'Plush undyed New Zealand wool area rug in warm ivory and oatmeal tones.',
                'detail' => 'Dimensions: 200 × 300 cm. Hand-knotted on traditional vertical looms with zero synthetic dyes. Thick 18 mm looped pile softens acoustics and warms hardwood or stone floors.',
                'image' => 'images/catalog/hygge-wool-rug.jpg',
                'price' => 690.00,
                'stock' => 13,
                'minstock' => 3,
                'discount' => 15,
                'status' => true,
            ],
            [
                'title' => 'Arko Arched Oak Floor Mirror',
                'category' => 'Decor',
                'keywords' => 'mirror, arched, floor mirror, oak',
                'description' => 'Full-length leaning arched mirror framed in slender solid natural oak.',
                'detail' => 'Dimensions: 72 W × 185 H cm. Low-iron silvered glass provides distortion-free reflection and amplifies daylight inside bedrooms or entry corridors. Ships with optional brass anti-tip wall tether.',
                'image' => 'images/catalog/arko-oak-mirror.jpg',
                'price' => 420.00,
                'stock' => 17,
                'minstock' => 4,
                'discount' => 0,
                'status' => true,
            ],
            [
                'title' => 'Kera Stoneware Vase Trio',
                'category' => 'Decor',
                'keywords' => 'vase, ceramic, stoneware, decor',
                'description' => 'Set of three wheel-thrown matte stoneware vessels in chalk, sand, and raw clay.',
                'detail' => 'Heights: 16 cm, 22 cm, and 29 cm. Unglazed exterior finish paired with a watertight clear interior glaze suitable for fresh stems or dried architectural branches. Each piece exhibits subtle kiln variations.',
                'image' => 'images/catalog/kera-stoneware-vases.jpg',
                'price' => 145.00,
                'stock' => 40,
                'minstock' => 8,
                'discount' => 0,
                'status' => true,
            ],
        ];

        foreach ($products as $item) {
            $categoryTitle = $item['category'];
            unset($item['category']);

            Product::updateOrCreate(
                ['title' => $item['title']],
                array_merge($item, [
                    'category_id' => $categories[$categoryTitle]->id,
                    'user_id' => $owner->id,
                ])
            );
        }
    }
}
