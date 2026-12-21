<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontRedesignTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_seeder_is_idempotent_and_assets_exist(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(CatalogSeeder::class);

        $firstCategoryCount = Category::count();
        $firstProductCount = Product::count();

        $this->assertGreaterThanOrEqual(7, $firstCategoryCount);
        $this->assertGreaterThanOrEqual(24, $firstProductCount);
        $this->assertSame($firstProductCount, Product::distinct('title')->count('title'));

        // Running twice must not duplicate records
        $this->seed(CatalogSeeder::class);
        $this->assertSame($firstCategoryCount, Category::count());
        $this->assertSame($firstProductCount, Product::count());

        foreach (Category::all() as $category) {
            $this->assertNotNull($category->image);
            $this->assertFileExists(public_path($category->image), "Missing category image: {$category->image}");
        }

        foreach (Product::all() as $product) {
            $this->assertNotNull($product->image);
            $this->assertFileExists(public_path($product->image), "Missing product image: {$product->image}");
        }
    }

    public function test_homepage_renders_editorial_sections_without_slider_or_backticks(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(CatalogSeeder::class);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Quiet forms for')
            ->assertSee('Shop Collection')
            ->assertSee('Shop by Room')
            ->assertSee('Signature Best Sellers')
            ->assertSee('New Arrivals')
            ->assertSee('The Quiet Sanctuary Edit')
            ->assertSee('Made Slowly, Built to Stay')
            ->assertSee('Notes From the Studio')
            ->assertSee('Soren Three-Seat Bouclé Sofa')
            ->assertDontSee('testimonial-slider')
            ->assertDontSee('```');
    }

    public function test_catalogue_supports_search_sale_filter_sorting_and_category_routes(): void
    {
        $living = Category::factory()->create(['title' => 'Living Room', 'status' => true]);
        $lighting = Category::factory()->create(['title' => 'Lighting', 'status' => true]);

        Product::factory()->create([
            'category_id' => $living->id,
            'title' => 'Budget Oak Stool',
            'price' => 150.00,
            'discount' => 0,
            'status' => true,
        ]);
        Product::factory()->create([
            'category_id' => $living->id,
            'title' => 'Heirloom Boucle Sofa',
            'price' => 2400.00,
            'discount' => 15,
            'status' => true,
        ]);
        Product::factory()->create([
            'category_id' => $lighting->id,
            'title' => 'Linen Drum Lamp',
            'price' => 280.00,
            'discount' => 0,
            'status' => true,
        ]);

        // Search
        $this->get('/products?search=Boucle')
            ->assertOk()
            ->assertSee('Heirloom Boucle Sofa')
            ->assertDontSee('Linen Drum Lamp');

        // Sale filter
        $this->get('/products?sale=1')
            ->assertOk()
            ->assertSee('Heirloom Boucle Sofa')
            ->assertDontSee('Budget Oak Stool');

        // Sort price ascending
        $this->get('/products?sort=price_asc')
            ->assertOk()
            ->assertSeeInOrder(['Budget Oak Stool', 'Linen Drum Lamp', 'Heirloom Boucle Sofa']);

        // Sort price descending
        $this->get('/products?sort=price_desc')
            ->assertOk()
            ->assertSeeInOrder(['Heirloom Boucle Sofa', 'Linen Drum Lamp', 'Budget Oak Stool']);

        // Category route
        $this->get("/category/{$lighting->id}")
            ->assertOk()
            ->assertSee('Linen Drum Lamp')
            ->assertDontSee('Budget Oak Stool');
    }

    public function test_product_detail_page_renders_info_stock_form_and_related_products(): void
    {
        $category = Category::factory()->create(['title' => 'Living Room', 'status' => true]);
        $product = Product::factory()->create([
            'category_id' => $category->id,
            'title' => 'Flagship Oak Chair',
            'description' => 'Hand-finished European oak armchair.',
            'detail' => 'Dimensions: 74 x 78 x 72 cm.',
            'price' => 500.00,
            'discount' => 10,
            'stock' => 12,
            'status' => true,
        ]);
        $related = Product::factory()->create([
            'category_id' => $category->id,
            'title' => 'Matching Oak Footstool',
            'status' => true,
        ]);

        $this->get("/product/{$product->id}")
            ->assertOk()
            ->assertSee('Flagship Oak Chair')
            ->assertSee('Hand-finished European oak armchair.')
            ->assertSee('450.00')
            ->assertSee('Save 10%')
            ->assertSee('12 available')
            ->assertSee('Add to Bag')
            ->assertSee($related->title);
    }

    public function test_newsletter_subscription_validates_and_confirms(): void
    {
        $this->from('/')->post('/newsletter', ['email' => 'not-an-email'])
            ->assertRedirect('/')
            ->assertSessionHasErrors(['email']);

        $this->from('/')->post('/newsletter', ['email' => 'reader@example.com'])
            ->assertRedirect('/#newsletter')
            ->assertSessionHas('newsletter_success');
    }

    public function test_cart_uses_effective_discounted_price_and_checkout_renders(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->create([
            'title' => 'Discounted Table',
            'price' => 200.00,
            'discount' => 20,
            'stock' => 10,
            'status' => true,
        ]);

        // Add to cart -> effective price should be 160.00
        $this->actingAs($user)
            ->post("/cart/add/{$product->id}", ['quantity' => 2])
            ->assertRedirect(route('cart.index'));

        $cart = Cart::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(160.00, (float) $cart->price);
        $this->assertSame(2, (int) $cart->quantity);

        $this->actingAs($user)->get('/cart')
            ->assertOk()
            ->assertSee('Discounted Table')
            ->assertSee('320.00');

        $this->actingAs($user)->get('/checkout')
            ->assertOk()
            ->assertSee('Order Summary')
            ->assertSee('320.00');

        // Update quantity
        $this->actingAs($user)
            ->post("/cart/update/{$cart->id}", ['quantity' => 3])
            ->assertRedirect();
        $this->assertSame(3, (int) $cart->fresh()->quantity);

        // Remove item
        $this->actingAs($user)
            ->delete("/cart/remove/{$cart->id}")
            ->assertRedirect();
        $this->assertSame(0, Cart::where('user_id', $user->id)->count());
        $this->assertSame(0, Order::count());
    }
}
