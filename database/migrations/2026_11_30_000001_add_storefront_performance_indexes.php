<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the storefront's hot lookups. Most of these tables only had a PRIMARY key,
 * so every eager load (`where product_id in (...)`), cart lookup and slug lookup was a full scan.
 * Idempotent: an index is only created if it does not exist yet.
 */
return new class extends Migration
{
    /** [table, index name, column list SQL] — TEXT columns use a prefix length. */
    private array $indexes = [
        ['products',              'hm_products_slug',            'slug(191)'],
        ['products',              'hm_products_listing',         'published, auction_product'],
        ['products',              'hm_products_category',        'category_id'],
        ['products',              'hm_products_brand',           'brand_id'],
        ['products',              'hm_products_user',            'user_id'],
        ['products',              'hm_products_featured',        'featured'],
        ['products',              'hm_products_best_selling',    'best_selling, num_of_sale'],
        ['product_stocks',        'hm_product_stocks_product',   'product_id, variant'],
        ['product_translations',  'hm_product_tr_product',       'product_id, lang'],
        ['product_taxes',         'hm_product_taxes_product',    'product_id'],
        ['carts',                 'hm_carts_user',               'user_id'],
        ['carts',                 'hm_carts_temp_user',          'temp_user_id'],
        ['reviews',               'hm_reviews_product',          'product_id, status'],
        ['categories',            'hm_categories_parent',        'parent_id'],
        ['category_translations', 'hm_category_tr_category',     'category_id, lang'],
        ['brand_translations',    'hm_brand_tr_brand',           'brand_id, lang'],
        ['translations',          'hm_translations_lang_key',    'lang, lang_key(191)'],
        ['order_details',         'hm_order_details_order',      'order_id'],
        ['order_details',         'hm_order_details_product',    'product_id'],
        ['business_settings',     'hm_business_settings_type',   'type'],
        ['wishlists',             'hm_wishlists_user',           'user_id'],
    ];

    public function up(): void
    {
        foreach ($this->indexes as [$table, $name, $columns]) {
            if (Schema::hasTable($table) && !$this->indexExists($table, $name)) {
                DB::statement("CREATE INDEX `{$name}` ON `{$table}` ({$columns})");
            }
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as [$table, $name]) {
            if (Schema::hasTable($table) && $this->indexExists($table, $name)) {
                DB::statement("DROP INDEX `{$name}` ON `{$table}`");
            }
        }
    }

    private function indexExists(string $table, string $name): bool
    {
        return count(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$name])) > 0;
    }
};
