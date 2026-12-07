<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // ── Product publishing / website metadata ───────────────────────────
        if (!Schema::hasTable('ecom_products')) {
            Schema::create('ecom_products', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('slug')->unique();
                $table->decimal('website_price', 12, 2)->nullable();
                $table->decimal('sale_price', 12, 2)->nullable();
                $table->text('website_description')->nullable();
                $table->string('seo_title')->nullable();
                $table->text('seo_description')->nullable();
                $table->json('images')->nullable();
                $table->boolean('is_published')->default(false)->index();
                $table->boolean('is_featured')->default(false)->index();
                $table->boolean('is_new_arrival')->default(false)->index();
                $table->boolean('is_best_seller')->default(false)->index();
                $table->boolean('is_trending')->default(false)->index();
                $table->boolean('allow_piece_sale')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // ── Category presentation ───────────────────────────────────────────
        if (!Schema::hasTable('ecom_categories')) {
            Schema::create('ecom_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('category_id')->unique()->constrained()->cascadeOnDelete();
                $table->string('slug')->unique();
                $table->string('image')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_visible')->default(true)->index();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // ── Homepage banners ────────────────────────────────────────────────
        if (!Schema::hasTable('ecom_banners')) {
            Schema::create('ecom_banners', function (Blueprint $table) {
                $table->id();
                $table->string('type', 30)->default('hero')->index(); // hero, promo, editorial
                $table->string('position', 30)->default('home')->index();
                $table->string('kicker')->nullable();
                $table->string('title');
                $table->string('subtitle')->nullable();
                $table->string('button_text')->nullable();
                $table->string('button_link')->nullable();
                $table->string('image')->nullable();
                $table->string('mobile_image')->nullable();
                $table->string('theme', 30)->nullable(); // light, dark, gradient
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        // ── Homepage sections ───────────────────────────────────────────────
        if (!Schema::hasTable('ecom_sections')) {
            Schema::create('ecom_sections', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('title')->nullable();
                $table->string('subtitle')->nullable();
                $table->integer('sort_order')->default(0);
                $table->integer('limit_count')->default(8);
                $table->string('style', 30)->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        // ── Coupons ─────────────────────────────────────────────────────────
        if (!Schema::hasTable('ecom_coupons')) {
            Schema::create('ecom_coupons', function (Blueprint $table) {
                $table->id();
                $table->string('code')->unique();
                $table->string('name')->nullable();
                $table->string('type', 20)->default('percent'); // percent, fixed
                $table->decimal('value', 12, 2)->default(0);
                $table->decimal('min_order', 12, 2)->default(0);
                $table->decimal('max_discount', 12, 2)->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->integer('usage_limit')->nullable();
                $table->integer('used_count')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // ── Customer accounts (separate guard, optional) ────────────────────
        if (!Schema::hasTable('ecom_customers')) {
            Schema::create('ecom_customers', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('phone')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ecom_password_reset_tokens')) {
            Schema::create('ecom_password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (!Schema::hasTable('ecom_addresses')) {
            Schema::create('ecom_addresses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ecom_customer_id')->constrained('ecom_customers')->cascadeOnDelete();
                $table->string('label')->nullable();
                $table->string('name');
                $table->string('phone');
                $table->string('city');
                $table->text('address');
                $table->boolean('is_default')->default(false);
                $table->timestamps();
            });
        }

        // ── Website orders ──────────────────────────────────────────────────
        if (!Schema::hasTable('ecom_orders')) {
            Schema::create('ecom_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_number')->unique();
                $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
                $table->foreignId('ecom_customer_id')->nullable()->constrained('ecom_customers')->nullOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->string('customer_name');
                $table->string('phone');
                $table->string('email')->nullable();
                $table->string('city');
                $table->text('address');
                $table->text('notes')->nullable();
                $table->decimal('subtotal', 12, 2)->default(0);
                $table->decimal('discount', 12, 2)->default(0);
                $table->decimal('shipping', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->string('coupon_code')->nullable();
                $table->string('payment_method')->default('Cash on Delivery');
                $table->string('payment_status')->default('unpaid');
                $table->string('status')->default('pending')->index();
                $table->boolean('stock_reserved')->default(false);
                $table->timestamp('reserved_at')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ecom_order_items')) {
            Schema::create('ecom_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ecom_order_id')->constrained('ecom_orders')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
                $table->string('product_name');
                $table->string('variant_name')->nullable();
                $table->string('sku')->nullable();
                $table->string('item_type', 20)->default('normal'); // normal, set, piece, volume
                $table->string('unit', 20)->default('pc');
                $table->decimal('unit_quantity', 12, 2)->default(1);
                $table->decimal('base_quantity', 12, 2)->default(1);
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->decimal('discount', 12, 2)->default(0);
                $table->decimal('total', 12, 2)->default(0);
                $table->decimal('set_size', 12, 2)->nullable();
                $table->timestamps();
            });
        }

        // ── Reviews / social proof ──────────────────────────────────────────
        if (!Schema::hasTable('ecom_reviews')) {
            Schema::create('ecom_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->foreignId('ecom_customer_id')->nullable()->constrained('ecom_customers')->nullOnDelete();
                $table->string('name');
                $table->string('email')->nullable();
                $table->unsignedTinyInteger('rating')->default(5);
                $table->string('title')->nullable();
                $table->text('comment');
                $table->boolean('is_approved')->default(false)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ecom_testimonials')) {
            Schema::create('ecom_testimonials', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('designation')->nullable();
                $table->text('quote');
                $table->string('image')->nullable();
                $table->unsignedTinyInteger('rating')->default(5);
                $table->boolean('is_active')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ecom_gallery')) {
            Schema::create('ecom_gallery', function (Blueprint $table) {
                $table->id();
                $table->string('title')->nullable();
                $table->string('image');
                $table->string('link')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ecom_subscribers')) {
            Schema::create('ecom_subscribers', function (Blueprint $table) {
                $table->id();
                $table->string('email')->unique();
                $table->timestamps();
            });
        }

        // ── Link website orders into the existing sales module ─────────────
        if (!Schema::hasColumn('sales', 'channel')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->string('channel', 20)->default('pos')->index()->after('invoice_number');
            });
        }
        if (!Schema::hasColumn('sales', 'ecom_order_id')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->unsignedBigInteger('ecom_order_id')->nullable()->index()->after('channel');
            });
        }
        if (!Schema::hasColumn('sales', 'website_reference')) {
            Schema::table('sales', function (Blueprint $table) {
                $table->string('website_reference')->nullable()->index()->after('ecom_order_id');
            });
        }

        // ── Default homepage sections ───────────────────────────────────────
        if (Schema::hasTable('ecom_sections') && DB::table('ecom_sections')->count() === 0) {
            $sections = [
                ['key' => 'hero', 'title' => 'The New Season', 'subtitle' => 'Quiet luxury, tailored for every day.', 'sort_order' => 1, 'limit_count' => 5],
                ['key' => 'categories', 'title' => 'Shop by Category', 'subtitle' => 'Find your silhouette', 'sort_order' => 2, 'limit_count' => 6],
                ['key' => 'new_arrivals', 'title' => 'New Arrivals', 'subtitle' => 'Freshly curated for the season', 'sort_order' => 3, 'limit_count' => 8],
                ['key' => 'featured_collections', 'title' => 'Featured Collections', 'subtitle' => 'The pieces defining the moment', 'sort_order' => 4, 'limit_count' => 4],
                ['key' => 'best_sellers', 'title' => 'Best Sellers', 'subtitle' => 'Loved by our community', 'sort_order' => 5, 'limit_count' => 8],
                ['key' => 'volume_collections', 'title' => 'Volume Collections', 'subtitle' => 'Choose your volume, own the look', 'sort_order' => 6, 'limit_count' => 8],
                ['key' => 'set_collections', 'title' => 'The Set Edit', 'subtitle' => 'Complete looks, effortlessly composed', 'sort_order' => 7, 'limit_count' => 8],
                ['key' => 'trending', 'title' => 'Trending Now', 'subtitle' => 'What the season is wearing', 'sort_order' => 8, 'limit_count' => 8],
                ['key' => 'promo', 'title' => 'The Atelier Sale', 'subtitle' => 'Considered pieces, exceptional value', 'sort_order' => 9, 'limit_count' => 2],
                ['key' => 'brand_story', 'title' => 'Our Story', 'subtitle' => 'Crafted with intention', 'sort_order' => 10, 'limit_count' => 1],
                ['key' => 'testimonials', 'title' => 'Words From Our Clients', 'subtitle' => 'The people who wear us', 'sort_order' => 11, 'limit_count' => 6],
                ['key' => 'gallery', 'title' => 'The Journal', 'subtitle' => 'Follow the world of the atelier', 'sort_order' => 12, 'limit_count' => 6],
                ['key' => 'newsletter', 'title' => 'Join the Inner Circle', 'subtitle' => 'Private previews and considered edits, delivered.', 'sort_order' => 13, 'limit_count' => 1],
            ];
            foreach ($sections as $section) {
                DB::table('ecom_sections')->insert($section + [
                    'style' => null,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // ── Sync existing real products into the website catalogue ──────────
        if (Schema::hasTable('ecom_products') && DB::table('ecom_products')->count() === 0) {
            $autoPublish = DB::table('settings')->where('key', 'ecom_auto_publish')->value('value');
            $publish = $autoPublish === null ? true : (string) $autoPublish === '1';
            $used = [];
            foreach (DB::table('products')->orderBy('id')->get() as $product) {
                $slug = \Illuminate\Support\Str::slug($product->name) ?: 'product';
                $base = $slug;
                $i = 2;
                while (in_array($slug, $used) || DB::table('ecom_products')->where('slug', $slug)->exists()) {
                    $slug = $base . '-' . $i++;
                }
                $used[] = $slug;
                DB::table('ecom_products')->insert([
                    'product_id' => $product->id,
                    'slug' => $slug,
                    'is_published' => $publish,
                    'allow_piece_sale' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('sales', 'website_reference')) {
            Schema::table('sales', fn (Blueprint $t) => $t->dropColumn('website_reference'));
        }
        if (Schema::hasColumn('sales', 'ecom_order_id')) {
            Schema::table('sales', fn (Blueprint $t) => $t->dropColumn('ecom_order_id'));
        }
        if (Schema::hasColumn('sales', 'channel')) {
            Schema::table('sales', fn (Blueprint $t) => $t->dropColumn('channel'));
        }

        Schema::dropIfExists('ecom_subscribers');
        Schema::dropIfExists('ecom_gallery');
        Schema::dropIfExists('ecom_testimonials');
        Schema::dropIfExists('ecom_reviews');
        Schema::dropIfExists('ecom_order_items');
        Schema::dropIfExists('ecom_orders');
        Schema::dropIfExists('ecom_addresses');
        Schema::dropIfExists('ecom_password_reset_tokens');
        Schema::dropIfExists('ecom_customers');
        Schema::dropIfExists('ecom_coupons');
        Schema::dropIfExists('ecom_sections');
        Schema::dropIfExists('ecom_banners');
        Schema::dropIfExists('ecom_categories');
        Schema::dropIfExists('ecom_products');
    }
};
