<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        // SQLite does not support CREATE OR REPLACE VIEW
        if ($driver === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_sales_summary');
            DB::statement("
                CREATE VIEW v_sales_summary AS
                SELECT
                    o.tenant_id,
                    t.name AS tenant_name,
                    COUNT(o.id) AS total_orders,
                    COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_revenue,
                    COALESCE(AVG(CASE WHEN o.status != 'cancelled' THEN o.total_amount END), 0) AS average_order_value
                FROM tenants t
                LEFT JOIN orders o ON o.tenant_id = t.id
                WHERE t.deleted_at IS NULL
                GROUP BY o.tenant_id, t.id, t.name
            ");
        } elseif ($driver === 'pgsql') {
            DB::statement("
                CREATE OR REPLACE VIEW v_sales_summary AS
                SELECT
                    o.tenant_id,
                    t.name AS tenant_name,
                    COUNT(o.id) AS total_orders,
                    COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_revenue,
                    COALESCE(AVG(CASE WHEN o.status != 'cancelled' THEN o.total_amount END), 0) AS average_order_value
                FROM tenants t
                LEFT JOIN orders o ON o.tenant_id = t.id
                WHERE t.deleted_at IS NULL
                GROUP BY o.tenant_id, t.id, t.name
            ");
        }

        if ($driver === 'sqlite') {
            DB::statement('DROP VIEW IF EXISTS v_top_products');
            DB::statement("
                CREATE VIEW v_top_products AS
                SELECT
                    p.id AS product_id,
                    p.tenant_id,
                    p.category_id,
                    p.name AS product_name,
                    c.name AS category_name,
                    t.name AS tenant_name,
                    COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN oi.quantity ELSE 0 END), 0) AS total_qty_sold,
                    COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN oi.subtotal ELSE 0 END), 0) AS total_sales
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                INNER JOIN tenants t ON t.id = p.tenant_id
                LEFT JOIN order_items oi ON oi.product_id = p.id
                LEFT JOIN orders o ON o.id = oi.order_id
                WHERE p.deleted_at IS NULL
                GROUP BY p.id, p.tenant_id, p.category_id, p.name, c.name, t.name
            ");

            DB::statement("
                CREATE TRIGGER IF NOT EXISTS trg_products_non_negative_stock
                BEFORE UPDATE ON products
                FOR EACH ROW
                WHEN NEW.stock < 0
                BEGIN
                    SELECT RAISE(ABORT, 'Stok produk tidak boleh negatif.');
                END;
            ");

            DB::statement("
                CREATE TRIGGER IF NOT EXISTS trg_audit_products_update
                AFTER UPDATE ON products
                FOR EACH ROW
                WHEN OLD.price != NEW.price OR OLD.stock != NEW.stock
                BEGIN
                    INSERT INTO audit_logs (table_name, record_id, action, old_values, new_values, created_at)
                    VALUES (
                        'products',
                        NEW.id,
                        'db_trigger_update',
                        json_object('price', OLD.price, 'stock', OLD.stock),
                        json_object('price', NEW.price, 'stock', NEW.stock),
                        CURRENT_TIMESTAMP
                    );
                END;
            ");
        } elseif ($driver === 'pgsql') {
            DB::statement("
                CREATE OR REPLACE VIEW v_top_products AS
                SELECT
                    p.id AS product_id,
                    p.tenant_id,
                    p.category_id,
                    p.name AS product_name,
                    c.name AS category_name,
                    t.name AS tenant_name,
                    COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN oi.quantity ELSE 0 END), 0) AS total_qty_sold,
                    COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN oi.subtotal ELSE 0 END), 0) AS total_sales
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                INNER JOIN tenants t ON t.id = p.tenant_id
                LEFT JOIN order_items oi ON oi.product_id = p.id
                LEFT JOIN orders o ON o.id = oi.order_id
                WHERE p.deleted_at IS NULL
                GROUP BY p.id, p.tenant_id, p.category_id, p.name, c.name, t.name
            ");

            DB::unprepared("
                CREATE OR REPLACE FUNCTION fn_trg_products_non_negative_stock()
                RETURNS TRIGGER AS $$
                BEGIN
                    IF NEW.stock < 0 THEN
                        RAISE EXCEPTION 'Stok produk tidak boleh negatif.';
                    END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;

                DROP TRIGGER IF EXISTS trg_products_non_negative_stock ON products;
                CREATE TRIGGER trg_products_non_negative_stock
                BEFORE UPDATE ON products
                FOR EACH ROW
                EXECUTE FUNCTION fn_trg_products_non_negative_stock();

                CREATE OR REPLACE FUNCTION fn_trg_audit_products_update()
                RETURNS TRIGGER AS $$
                BEGIN
                    IF OLD.price IS DISTINCT FROM NEW.price OR OLD.stock IS DISTINCT FROM NEW.stock THEN
                        INSERT INTO audit_logs (table_name, record_id, action, old_values, new_values, created_at)
                        VALUES (
                            'products',
                            NEW.id,
                            'db_trigger_update',
                            json_build_object('price', OLD.price, 'stock', OLD.stock)::json,
                            json_build_object('price', NEW.price, 'stock', NEW.stock)::json,
                            NOW()
                        );
                    END IF;
                    RETURN NEW;
                END;
                $$ LANGUAGE plpgsql;

                DROP TRIGGER IF EXISTS trg_audit_products_update ON products;
                CREATE TRIGGER trg_audit_products_update
                AFTER UPDATE ON products
                FOR EACH ROW
                EXECUTE FUNCTION fn_trg_audit_products_update();
            ");
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::unprepared('
                DROP TRIGGER IF EXISTS trg_audit_products_update ON products;
                DROP TRIGGER IF EXISTS trg_products_non_negative_stock ON products;
                DROP FUNCTION IF EXISTS fn_trg_audit_products_update();
                DROP FUNCTION IF EXISTS fn_trg_products_non_negative_stock();
            ');
        } else {
            DB::statement('DROP TRIGGER IF EXISTS trg_audit_products_update');
            DB::statement('DROP TRIGGER IF EXISTS trg_products_non_negative_stock');
        }

        DB::statement('DROP VIEW IF EXISTS v_top_products');
        DB::statement('DROP VIEW IF EXISTS v_sales_summary');
    }
};
