<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Seeder;

class PosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Electronics', 'slug' => 'electronics', 'description' => 'Electronic devices and accessories', 'color' => '#3b82f6', 'sort_order' => 1],
            ['name' => 'Clothing', 'slug' => 'clothing', 'description' => 'Apparel and fashion items', 'color' => '#ec4899', 'sort_order' => 2],
            ['name' => 'Food & Beverages', 'slug' => 'food-beverages', 'description' => 'Food items and drinks', 'color' => '#22c55e', 'sort_order' => 3],
            ['name' => 'Home & Garden', 'slug' => 'home-garden', 'description' => 'Home improvement and garden supplies', 'color' => '#f59e0b', 'sort_order' => 4],
            ['name' => 'Sports', 'slug' => 'sports', 'description' => 'Sports equipment and accessories', 'color' => '#8b5cf6', 'sort_order' => 5],
        ];

        $createdCategories = [];
        foreach ($categories as $category) {
            $createdCategories[$category['slug']] = Category::create($category);
        }

        $products = [
            // Electronics
            ['category_id' => $createdCategories['electronics']->id, 'name' => 'Wireless Mouse', 'sku' => 'ELEC-001', 'barcode' => '1234567890001', 'description' => 'Ergonomic wireless mouse with USB receiver', 'price' => 29.99, 'cost_price' => 15.00, 'stock_quantity' => 50],
            ['category_id' => $createdCategories['electronics']->id, 'name' => 'USB-C Cable', 'sku' => 'ELEC-002', 'barcode' => '1234567890002', 'description' => '6ft braided USB-C charging cable', 'price' => 12.99, 'cost_price' => 5.00, 'stock_quantity' => 100],
            ['category_id' => $createdCategories['electronics']->id, 'name' => 'Bluetooth Headphones', 'sku' => 'ELEC-003', 'barcode' => '1234567890003', 'description' => 'Over-ear noise cancelling headphones', 'price' => 89.99, 'cost_price' => 45.00, 'stock_quantity' => 25],
            ['category_id' => $createdCategories['electronics']->id, 'name' => 'Laptop Stand', 'sku' => 'ELEC-004', 'barcode' => '1234567890004', 'description' => 'Adjustable aluminum laptop stand', 'price' => 39.99, 'cost_price' => 20.00, 'stock_quantity' => 30],

            // Clothing
            ['category_id' => $createdCategories['clothing']->id, 'name' => 'Cotton T-Shirt', 'sku' => 'CLT-001', 'barcode' => '1234567890005', 'description' => '100% cotton basic t-shirt', 'price' => 19.99, 'cost_price' => 8.00, 'stock_quantity' => 200],
            ['category_id' => $createdCategories['clothing']->id, 'name' => 'Denim Jeans', 'sku' => 'CLT-002', 'barcode' => '1234567890006', 'description' => 'Classic fit blue jeans', 'price' => 49.99, 'cost_price' => 25.00, 'stock_quantity' => 80],
            ['category_id' => $createdCategories['clothing']->id, 'name' => 'Winter Jacket', 'sku' => 'CLT-003', 'barcode' => '1234567890007', 'description' => 'Waterproof winter jacket', 'price' => 79.99, 'cost_price' => 40.00, 'stock_quantity' => 40],
            ['category_id' => $createdCategories['clothing']->id, 'name' => 'Running Shoes', 'sku' => 'CLT-004', 'barcode' => '1234567890008', 'description' => 'Comfortable running sneakers', 'price' => 59.99, 'cost_price' => 30.00, 'stock_quantity' => 60],

            // Food & Beverages
            ['category_id' => $createdCategories['food-beverages']->id, 'name' => 'Coffee Beans (1lb)', 'sku' => 'FB-001', 'barcode' => '1234567890009', 'description' => 'Premium arabica coffee beans', 'price' => 14.99, 'cost_price' => 7.00, 'stock_quantity' => 75],
            ['category_id' => $createdCategories['food-beverages']->id, 'name' => 'Green Tea (Box)', 'sku' => 'FB-002', 'barcode' => '1234567890010', 'description' => '20 bags of Japanese green tea', 'price' => 8.99, 'cost_price' => 4.00, 'stock_quantity' => 90],
            ['category_id' => $createdCategories['food-beverages']->id, 'name' => 'Organic Honey', 'sku' => 'FB-003', 'barcode' => '1234567890011', 'description' => 'Pure organic honey 500g', 'price' => 12.99, 'cost_price' => 6.00, 'stock_quantity' => 50],
            ['category_id' => $createdCategories['food-beverages']->id, 'name' => 'Dark Chocolate', 'sku' => 'FB-004', 'barcode' => '1234567890012', 'description' => '70% cocoa dark chocolate bar', 'price' => 4.99, 'cost_price' => 2.00, 'stock_quantity' => 120],

            // Home & Garden
            ['category_id' => $createdCategories['home-garden']->id, 'name' => 'LED Light Bulb', 'sku' => 'HG-001', 'barcode' => '1234567890013', 'description' => '10W energy efficient LED bulb', 'price' => 7.99, 'cost_price' => 3.00, 'stock_quantity' => 150],
            ['category_id' => $createdCategories['home-garden']->id, 'name' => 'Plant Pot (Medium)', 'sku' => 'HG-002', 'barcode' => '1234567890014', 'description' => 'Ceramic plant pot with drainage', 'price' => 11.99, 'cost_price' => 5.00, 'stock_quantity' => 45],
            ['category_id' => $createdCategories['home-garden']->id, 'name' => 'Garden Trowel', 'sku' => 'HG-003', 'barcode' => '1234567890015', 'description' => 'Stainless steel garden trowel', 'price' => 9.99, 'cost_price' => 4.00, 'stock_quantity' => 35],
            ['category_id' => $createdCategories['home-garden']->id, 'name' => 'Watering Can', 'sku' => 'HG-004', 'barcode' => '1234567890016', 'description' => '2-liter plastic watering can', 'price' => 13.99, 'cost_price' => 6.00, 'stock_quantity' => 40],

            // Sports
            ['category_id' => $createdCategories['sports']->id, 'name' => 'Yoga Mat', 'sku' => 'SPT-001', 'barcode' => '1234567890017', 'description' => 'Non-slip yoga mat 6mm', 'price' => 24.99, 'cost_price' => 10.00, 'stock_quantity' => 55],
            ['category_id' => $createdCategories['sports']->id, 'name' => 'Dumbbell Set', 'sku' => 'SPT-002', 'barcode' => '1234567890018', 'description' => 'Adjustable dumbbell set 5-20kg', 'price' => 69.99, 'cost_price' => 35.00, 'stock_quantity' => 20],
            ['category_id' => $createdCategories['sports']->id, 'name' => 'Basketball', 'sku' => 'SPT-003', 'barcode' => '1234567890019', 'description' => 'Official size basketball', 'price' => 19.99, 'cost_price' => 9.00, 'stock_quantity' => 30],
            ['category_id' => $createdCategories['sports']->id, 'name' => 'Water Bottle', 'sku' => 'SPT-004', 'barcode' => '1234567890020', 'description' => '750ml insulated water bottle', 'price' => 16.99, 'cost_price' => 7.00, 'stock_quantity' => 70],
        ];

        foreach ($products as $product) {
            Product::create($product);
        }

        $customers = [
            ['name' => 'John Smith', 'email' => 'john.smith@example.com', 'phone' => '555-0101', 'address' => '123 Main St, City, ST 12345', 'loyalty_points' => 150, 'store_credit' => 25.00],
            ['name' => 'Sarah Johnson', 'email' => 'sarah.j@example.com', 'phone' => '555-0102', 'address' => '456 Oak Ave, City, ST 12346', 'loyalty_points' => 320, 'store_credit' => 0],
            ['name' => 'Mike Williams', 'email' => 'mike.w@example.com', 'phone' => '555-0103', 'address' => '789 Pine Rd, City, ST 12347', 'loyalty_points' => 50, 'store_credit' => 10.00],
            ['name' => 'Emily Brown', 'email' => 'emily.b@example.com', 'phone' => '555-0104', 'address' => '321 Elm St, City, ST 12348', 'loyalty_points' => 480, 'store_credit' => 50.00],
            ['name' => 'David Lee', 'email' => 'david.l@example.com', 'phone' => '555-0105', 'address' => '654 Maple Dr, City, ST 12349', 'loyalty_points' => 0, 'store_credit' => 0],
            ['name' => 'Lisa Garcia', 'email' => 'lisa.g@example.com', 'phone' => '555-0106', 'address' => '987 Cedar Ln, City, ST 12350', 'loyalty_points' => 210, 'store_credit' => 15.00],
            ['name' => 'James Martinez', 'email' => 'james.m@example.com', 'phone' => '555-0107', 'address' => '147 Birch Blvd, City, ST 12351', 'loyalty_points' => 90, 'store_credit' => 0],
            ['name' => 'Jennifer Davis', 'email' => 'jennifer.d@example.com', 'phone' => '555-0108', 'address' => '253 Walnut Way, City, ST 12352', 'loyalty_points' => 600, 'store_credit' => 75.00],
            ['name' => 'Robert Wilson', 'email' => 'robert.w@example.com', 'phone' => '555-0109', 'address' => '369 Spruce St, City, ST 12353', 'loyalty_points' => 125, 'store_credit' => 5.00],
            ['name' => 'Amanda Taylor', 'email' => 'amanda.t@example.com', 'phone' => '555-0110', 'address' => '741 Ash Ave, City, ST 12354', 'loyalty_points' => 35, 'store_credit' => 0],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}
