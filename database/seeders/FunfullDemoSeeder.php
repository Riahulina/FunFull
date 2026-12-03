<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\CatalogCategory;
use App\Models\Complaint;
use App\Models\FlashSale;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PlatformReview;
use App\Models\Product;
use App\Models\ProductReport;
use App\Models\Promo;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Store;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\Warning;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Data demo dalam jumlah banyak. Semua akun memakai password: password123
 *
 *  Admin     : admin@funfull.test
 *  Seller    : dita@funfull.test, bakery@funfull.test, drink@funfull.test, + toko lain (seller1..@funfull.test)
 *  Menunggu  : snack@funfull.test (pendaftaran belum diverifikasi)
 *  Pelanggan : alya@funfull.test, rizky@funfull.test, nadia@funfull.test, + pelanggan1..@funfull.test
 *
 * Jalankan: php artisan migrate:fresh --seed   (JANGAN di database produksi)
 */
class FunfullDemoSeeder extends Seeder
{
    private const PELANGGAN_TAMBAHAN = 45;
    private const JUMLAH_PESANAN = 420;
    private const RENTANG_HARI = 30;

    /** Kumpulan foto makanan Unsplash. */
    private const IMG = [
        'burger' => '1568901346375-23c9450c58cd', 'burger2' => '1550547660-d9450f859349', 'pizza' => '1571407970349-bc81e7e96d47',
        'pizza2' => '1565299624946-b28f40a0ae38', 'fries' => '1576107232684-1279f390859f', 'nugget' => '1562967914-608f82629710',
        'coffee' => '1461023058943-07fcbe16d735', 'coffee2' => '1509042239860-f550ce710b93', 'cake' => '1578985545062-69928b1d9587',
        'cake2' => '1565958011703-44f9829ba187', 'pancake' => '1528207776546-365bb710ee93', 'pancake2' => '1567620905732-2d1ec7ab7445',
        'juice' => '1600271886742-f049cd451bba', 'matcha' => '1515823064-d6e0c04616a7', 'drinks' => '1544145945-f90425340c7e',
        'salad' => '1512621776951-a57141f2eefd', 'bowl' => '1546069901-ba9599a7e63c', 'salad2' => '1540189549336-e6e99c3679fe',
        'satay' => '1555939594-58d7cb561ad1', 'dimsum' => '1563245372-f21724e3856d', 'ramen' => '1569718212165-3a8278d5f624',
        'donut' => '1551024601-bec78aea704b', 'icecream' => '1563805042-7684c019e1cb', 'food' => '1504674900247-0877df9cc836',
        'rice' => '1547592180-85f173990554', 'eggs' => '1482049016688-2d3e1b311543',
    ];

    /**
     * [pemilik, email, nama toko, kategori utama, status, deskripsi, menu[]]
     * menu: [kategori, nama, harga, harga coret|null, stok, foto, deskripsi]
     */
    private function storesData(): array
    {
        return [
            ['Dita Ayu', 'dita@funfull.test', 'Dita Kitchen', 'Makanan Utama', 'aktif', 'Burger juicy, pizza keju melimpah, dan camilan hangat setiap hari.', [
                ['Makanan Utama', 'Chicken Burger', 25000, null, 45, 'burger', 'Burger ayam juicy dengan sayuran segar.'],
                ['Makanan Utama', 'Double Beef Burger', 38000, 42000, 25, 'burger2', 'Dua lapis daging sapi, keju leleh, dan saus spesial.'],
                ['Makanan Utama', 'Cheese Pizza', 35000, 40000, 20, 'pizza', 'Pizza dengan keju melimpah dan topping lezat.'],
                ['Makanan Utama', 'Pizza Pepperoni', 42000, null, 18, 'pizza2', 'Pizza tipis dengan pepperoni dan mozzarella.'],
                ['Camilan', 'French Fries', 16000, null, 60, 'fries', 'Kentang goreng renyah dengan saus pilihan.'],
                ['Camilan', 'Chicken Nugget', 18000, null, 40, 'nugget', 'Nugget ayam homemade isi 6.'],
                ['Minuman', 'Iced Coffee', 18000, null, 35, 'coffee', 'Kopi dingin dengan rasa creamy dan nikmat.'],
                ['Paket Promo', 'Paket Burger + Es Teh', 32000, 38000, 25, 'burger2', 'Burger ayam plus es teh manis, lebih hemat.'],
                ['Paket Promo', 'Paket Pizza Duo', 65000, 80000, 10, 'pizza', 'Dua pizza keju untuk berbagi dengan teman.'],
            ]],
            ['Sinta Rahma', 'bakery@funfull.test', 'Sweet Bakery', 'Camilan', 'aktif', 'Kue dan pancake rumahan yang manisnya pas.', [
                ['Camilan', 'Chocolate Cake', 20000, 25000, 18, 'cake', 'Kue cokelat lembut dengan rasa manis yang pas.'],
                ['Camilan', 'Red Velvet Slice', 24000, null, 15, 'cake2', 'Red velvet lembut dengan cream cheese frosting.'],
                ['Camilan', 'Strawberry Pancake', 22000, null, 15, 'pancake', 'Pancake lembut dengan topping strawberry.'],
                ['Camilan', 'Honey Pancake', 21000, null, 20, 'pancake2', 'Pancake madu dengan butter dan buah segar.'],
                ['Camilan', 'Donat Glaze (isi 3)', 15000, 18000, 30, 'donut', 'Donat empuk dengan glaze aneka rasa.'],
                ['Minuman', 'Hot Chocolate', 17000, null, 25, 'coffee2', 'Cokelat panas kental dengan marshmallow.'],
                ['Paket Promo', 'Paket Pancake Duo', 40000, 44000, 10, 'pancake2', 'Dua pancake pilihan untuk berbagi.'],
            ]],
            ['Bima Aditya', 'drink@funfull.test', 'Fresh Drink Bar', 'Minuman', 'aktif', 'Jus buah segar dan aneka minuman dingin.', [
                ['Minuman', 'Fresh Orange Juice', 15000, null, 40, 'juice', 'Jus jeruk segar untuk menemani harimu.'],
                ['Minuman', 'Matcha Latte', 22000, null, 30, 'matcha', 'Matcha creamy dengan susu segar.'],
                ['Minuman', 'Mix Berry Smoothie', 24000, 27000, 25, 'drinks', 'Smoothie stroberi, blueberry, dan yogurt.'],
                ['Minuman', 'Kopi Susu Gula Aren', 18000, null, 50, 'coffee2', 'Espresso, susu segar, dan gula aren asli.'],
                ['Minuman', 'Es Teh Lemon', 10000, null, 80, 'drinks', 'Teh dingin dengan perasan lemon segar.'],
                ['Camilan', 'Es Krim Vanilla Cup', 14000, null, 30, 'icecream', 'Es krim vanilla lembut dua scoop.'],
            ]],
            ['Fajar Ramadhan', 'snack@funfull.test', 'Snack Corner 99', 'Camilan', 'menunggu', 'Aneka camilan pedas dan gurih.', []],
            ['Rudi Hartono', 'seller1@funfull.test', 'Warung Nasi Bu Ijah', 'Makanan Utama', 'aktif', 'Masakan rumahan khas Nusantara, porsi kenyang harga bersahabat.', [
                ['Makanan Utama', 'Nasi Goreng Spesial', 22000, null, 50, 'rice', 'Nasi goreng telur, ayam suwir, dan kerupuk.'],
                ['Makanan Utama', 'Nasi Ayam Bakar', 27000, 30000, 30, 'food', 'Ayam bakar bumbu kecap dengan sambal terasi.'],
                ['Makanan Utama', 'Sate Ayam (10 tusuk)', 28000, null, 30, 'satay', 'Sate ayam bumbu kacang dengan lontong.'],
                ['Makanan Utama', 'Nasi Telur Balado', 15000, null, 40, 'eggs', 'Telur balado pedas manis dengan nasi hangat.'],
                ['Minuman', 'Es Jeruk Peras', 9000, null, 60, 'juice', 'Jeruk peras segar dengan es batu.'],
                ['Paket Promo', 'Paket Hemat Nasi + Es Teh', 25000, 30000, 30, 'rice', 'Nasi goreng spesial + es teh manis.'],
            ]],
            ['Lina Marlina', 'seller2@funfull.test', 'Ramen Ichiban Medan', 'Makanan Utama', 'aktif', 'Ramen kuah kaldu kental dan dimsum hangat.', [
                ['Makanan Utama', 'Ramen Ayam Shoyu', 35000, null, 25, 'ramen', 'Ramen kuah shoyu dengan chashu ayam dan telur.'],
                ['Makanan Utama', 'Spicy Miso Ramen', 38000, 42000, 25, 'ramen', 'Ramen miso pedas level 1-5.'],
                ['Camilan', 'Dimsum Ayam (isi 4)', 20000, null, 40, 'dimsum', 'Siomay ayam udang kukus.'],
                ['Camilan', 'Gyoza Goreng', 22000, null, 30, 'dimsum', 'Gyoza ayam renyah dengan saus cuka.'],
                ['Minuman', 'Ocha Dingin', 8000, null, 100, 'matcha', 'Teh hijau Jepang tanpa gula.'],
                ['Paket Promo', 'Paket Ramen + Dimsum', 50000, 55000, 15, 'ramen', 'Satu ramen pilihan dan dimsum ayam.'],
            ]],
            ['Hendra Gunawan', 'seller3@funfull.test', 'Healthy Bowl Co.', 'Aneka Kuliner', 'aktif', 'Menu sehat rendah kalori untuk gaya hidup aktif.', [
                ['Makanan Utama', 'Chicken Salad Bowl', 32000, null, 20, 'salad', 'Salad sayur segar dengan dada ayam panggang.'],
                ['Makanan Utama', 'Poke Bowl Salmon', 45000, 50000, 15, 'bowl', 'Nasi, salmon, alpukat, edamame, dan saus wijen.'],
                ['Makanan Utama', 'Vegan Buddha Bowl', 35000, null, 15, 'salad2', 'Quinoa, buncis, sayur panggang, dan hummus.'],
                ['Minuman', 'Green Detox Juice', 20000, null, 30, 'drinks', 'Bayam, apel hijau, nanas, dan jahe.'],
                ['Minuman', 'Cold Brew Coffee', 22000, null, 25, 'coffee', 'Cold brew 12 jam, tanpa gula.'],
            ]],
            ['Maya Sari', 'seller4@funfull.test', 'Kopi Sore', 'Minuman', 'aktif', 'Kedai kopi kekinian dengan camilan teman ngopi.', [
                ['Minuman', 'Es Kopi Susu', 18000, null, 60, 'coffee2', 'Kopi susu signature Kopi Sore.'],
                ['Minuman', 'Caramel Macchiato', 26000, 29000, 30, 'coffee', 'Espresso, susu, dan saus karamel.'],
                ['Minuman', 'Matcha Frappe', 25000, null, 25, 'matcha', 'Matcha blended dengan whipped cream.'],
                ['Camilan', 'Croffle Gula Aren', 20000, null, 25, 'pancake', 'Croissant waffle renyah dengan saus gula aren.'],
                ['Camilan', 'Pisang Goreng Keju', 15000, null, 30, 'pancake2', 'Pisang goreng crispy taburan keju.'],
                ['Paket Promo', 'Paket Ngopi Berdua', 34000, 40000, 20, 'coffee2', 'Dua es kopi susu + satu croffle.'],
            ]],
            ['Agus Salim', 'seller5@funfull.test', 'Martabak Bang Agus', 'Camilan', 'aktif', 'Martabak manis & telur legendaris sejak 2010.', [
                ['Camilan', 'Martabak Manis Cokelat Keju', 35000, null, 20, 'pancake2', 'Martabak tebal isi cokelat dan keju.'],
                ['Camilan', 'Martabak Telur Spesial', 38000, null, 20, 'eggs', 'Martabak telur bebek dengan daging cincang.'],
                ['Camilan', 'Terang Bulan Mini (isi 6)', 25000, 28000, 25, 'pancake', 'Terang bulan mini aneka topping.'],
                ['Minuman', 'Teh Tarik', 12000, null, 40, 'coffee2', 'Teh tarik manis hangat atau dingin.'],
            ]],
            ['Putri Ananda', 'seller6@funfull.test', 'Bakso Mas Joko', 'Makanan Utama', 'aktif', 'Bakso urat dan mie ayam dengan kuah kaldu sapi.', [
                ['Makanan Utama', 'Bakso Urat Jumbo', 25000, null, 40, 'ramen', 'Bakso urat besar dengan mie dan bihun.'],
                ['Makanan Utama', 'Mie Ayam Bakso', 22000, null, 40, 'ramen', 'Mie ayam manis gurih dengan bakso halus.'],
                ['Makanan Utama', 'Mie Ayam Pangsit', 20000, null, 40, 'dimsum', 'Mie ayam dengan pangsit goreng renyah.'],
                ['Minuman', 'Es Teh Manis', 6000, null, 100, 'drinks', 'Teh manis dingin.'],
                ['Paket Promo', 'Paket Bakso Kenyang', 28000, 32000, 25, 'ramen', 'Bakso urat jumbo + es teh manis.'],
            ]],
            ['Toni Wijaya', 'seller7@funfull.test', 'Geprek Juara', 'Makanan Utama', 'ditangguhkan', 'Ayam geprek sambal bawang level pedas.', [
                ['Makanan Utama', 'Ayam Geprek Original', 18000, null, 30, 'food', 'Ayam crispy geprek sambal bawang.'],
                ['Makanan Utama', 'Ayam Geprek Mozarella', 25000, null, 20, 'food', 'Ayam geprek dengan lelehan mozzarella.'],
            ]],
            ['Wulan Dari', 'seller8@funfull.test', 'Dapur Dessert Wulan', 'Camilan', 'menunggu', 'Dessert box dan puding homemade.', []],
        ];
    }

    private function img(string $key): string
    {
        return 'https://images.unsplash.com/photo-'.(self::IMG[$key] ?? self::IMG['food']).'?w=600&auto=format&fit=crop&q=80';
    }

    private function user(string $name, string $email, string $role, ?string $phone = null, ?Carbon $created = null): User
    {
        $u = User::firstOrNew(['email' => $email]);
        $u->fill(['name' => $name, 'phone' => $phone, 'password' => 'password123']);
        $u->role = $role;
        $u->status = 'aktif';
        $u->save();
        if ($created) {
            if ($created->isFuture()) $created = now()->subMinutes(mt_rand(5, 180));
            $u->created_at = $created;
            $u->last_login_at = $created->copy()->addDays(random_int(0, 5))->min(now());
            $u->saveQuietly();
        }
        return $u;
    }

    public function run(): void
    {
        mt_srand(2026);
        $faker = Faker::create('id_ID');
        $faker->seed(2026);
        Setting::put([
            'telepon' => '0811-2233-4455',
            'instagram' => 'https://instagram.com/funfull.id', 'facebook' => 'https://facebook.com/funfull.id', 'tiktok' => 'https://tiktok.com/@funfull.id',
            // CONTOH untuk demo — isi resmi harus disusun pihak berwenang
            'syarat' => "1. Akun Funfull digunakan untuk memesan makanan dari toko mitra.\n2. Pembayaran online wajib diselesaikan sebelum batas waktu; pesanan yang tidak dibayar dibatalkan otomatis.\n3. Pengaduan dan pengajuan refund diajukan melalui halaman Lacak Pesanan dan diputuskan oleh toko.\n4. Seller wajib menjaga kesesuaian foto, harga, dan deskripsi menu.\n5. Funfull dapat menonaktifkan akun atau menyembunyikan menu yang melanggar ketentuan.",
            'privasi' => "1. Funfull menyimpan nama, email, nomor telepon, dan riwayat pesanan untuk memproses transaksi.\n2. Nomor telepon dan alamat hanya dibagikan ke toko yang menerima pesananmu.\n3. Aktivitas akun (login, transaksi) dicatat untuk keamanan.\n4. Data rekening Seller tidak ditampilkan kepada Admin maupun pelanggan.",
        ] + Setting::DEFAULTS);

        $admin = $this->user('Admin Funfull', 'admin@funfull.test', 'admin', '081100000000', now()->subDays(60));
        $admin->forceFill(['admin_role' => 'Super Admin'])->saveQuietly();
        foreach ([
            ['Admin Moderasi', 'moderator@funfull.test', 'Moderator Konten', 'aktif'],
            ['Bagas Prakoso', 'operasional@funfull.test', 'Admin Operasional', 'aktif'],
            ['Larasati Dewi', 'keuangan@funfull.test', 'Admin Keuangan', 'aktif'],
            ['Taufik Hidayat', 'taufik@funfull.test', 'Moderator Konten', 'nonaktif'],
        ] as $i => [$name, $email, $role, $status]) {
            $this->user($name, $email, 'admin', '08110000000'.($i + 1), now()->subDays(45 - $i * 5))
                ->forceFill(['admin_role' => $role, 'status' => $status])->saveQuietly();
        }

        // ---------------------------------------------------------- MASTER KATEGORI
        foreach ([
            ['makanan-utama', 'Makanan Utama', 'Menu utama mengenyangkan dari berbagai toko', 'plate', 'orange', 1],
            ['camilan', 'Camilan', 'Jajanan ringan, kue, dan snack favorit', 'snack', 'yellow', 2],
            ['minuman', 'Minuman', 'Minuman segar, kopi, teh, dan jus buah', 'drink', 'green', 3],
            ['paket-promo', 'Paket Promo', 'Paket bundling hemat makanan dan minuman', 'gift', 'blue', 4],
        ] as [$slug, $name, $tagline, $icon, $tone, $sort]) {
            CatalogCategory::updateOrCreate(['slug' => $slug], compact('name', 'tagline', 'icon', 'tone', 'sort') + ['is_active' => true]);
        }

        // ---------------------------------------------------------- PELANGGAN
        $customers = collect([
            ['Alya Putri', 'alya@funfull.test', '081234567890'],
            ['Rizky Pratama', 'rizky@funfull.test', '081399881122'],
            ['Nadia Safitri', 'nadia@funfull.test', '085722334455'],
        ])->map(fn ($c) => $this->user($c[0], $c[1], 'customer', $c[2], now()->subDays(40)));

        for ($i = 1; $i <= self::PELANGGAN_TAMBAHAN; $i++) {
            $customers->push($this->user(
                $faker->name(), 'pelanggan'.$i.'@funfull.test', 'customer',
                '08'.$faker->numerify('##########'),
                now()->subDays(random_int(0, self::RENTANG_HARI))->setTime(random_int(7, 22), random_int(0, 59))
            ));
        }
        // dua akun pelanggan nonaktif untuk contoh moderasi
        $customers->slice(-2)->each(fn ($u) => $u->forceFill(['status' => 'nonaktif', 'status_reason' => 'Terindikasi spam pesanan palsu.'])->saveQuietly());
        $activeCustomers = $customers->filter->isActive()->values();

        // ---------------------------------------------------------- TOKO & MENU
        $stores = collect();
        foreach ($this->storesData() as $idx => [$owner, $email, $storeName, $mainCat, $status, $desc, $menus]) {
            $created = now()->subDays($status === 'menunggu' ? random_int(0, 2) : 35 - $idx * 2);
            $user = $this->user($owner, $email, 'seller', '0812'.random_int(10000000, 99999999), $created);
            $store = Store::where('user_id', $user->id)->first() ?? new Store();
            $store->fill([
                'name' => $storeName, 'owner_name' => $owner, 'phone' => $user->phone,
                'address' => $faker->streetAddress().', Medan', 'hours' => ['08.00 - 21.00 WIB', '10.00 - 22.00 WIB', '07.00 - 20.00 WIB'][$idx % 3],
                'main_category' => $mainCat, 'description' => $desc, 'is_open' => $idx !== 6,
                'bank_name' => ['Bank BCA', 'Bank Mandiri', 'Bank BRI', 'DANA'][$idx % 4], 'bank_account' => (string) random_int(1000000000, 9999999999), 'bank_holder' => $owner,
                'notification_prefs' => ['sound' => true, 'auto_accept' => false, 'daily_email' => (bool) ($idx % 2)],
            ]);
            $store->user_id = $user->id;
            $store->status = $status;
            $store->status_reason = $status === 'ditangguhkan' ? 'Banyak pengaduan pesanan tidak sesuai.' : null;
            $store->verified_at = in_array($status, ['aktif', 'ditangguhkan']) ? $created->copy()->addDay() : null;
            $store->save();
            $store->created_at = $created;
            $store->saveQuietly();

            if ($menus) {
                $store->ensureDefaultCategories();
                $cats = $store->categories()->pluck('id', 'name');
                foreach ($menus as [$cat, $name, $price, $compare, $stock, $img, $mdesc]) {
                    $p = Product::where('store_id', $store->id)->where('name', $name)->first() ?? new Product();
                    $p->fill([
                        'name' => $name, 'category_id' => $cats[$cat] ?? null, 'description' => $mdesc, 'price' => $price, 'compare_price' => $compare,
                        'stock' => $stock, 'is_available' => mt_rand(1, 12) !== 1, 'image' => $this->img($img),
                        'badge' => mt_rand(1, 6) === 1 ? 'Best Seller' : null,
                    ]);
                    $p->store_id = $store->id;
                    $p->save();
                }
            }
            $stores->push($store);
        }
        $activeStores = $stores->where('status', 'aktif')->values();
        $byName = $stores->keyBy('name');

        // ---------------------------------------------------------- PROMO
        $promos = [
            ['Sweet Bakery', 'CAKE20', 'Diskon 20% Sweet Bakery', 'Menu Murah', 'persen', 20, 20000, 15000, 60],
            ['Dita Kitchen', 'HEMAT6K', 'Potongan Rp6.000 Dita Kitchen', 'Voucher Toko', 'nominal', 6000, 40000, null, 100],
            ['Warung Nasi Bu Ijah', 'MAKANSIANG', 'Makan Siang Hemat 15%', 'Voucher Toko', 'persen', 15, 25000, 10000, 80],
            ['Ramen Ichiban Medan', 'RAMEN10K', 'Potongan Ramen Rp10.000', 'Paket Hemat', 'nominal', 10000, 50000, null, 40],
            ['Kopi Sore', 'NGOPISORE', 'Ngopi Sore Diskon 25%', 'Menu Murah', 'persen', 25, 30000, 12000, 0],
            ['Healthy Bowl Co.', 'SEHAT15', 'Hidup Sehat 15%', 'Voucher Toko', 'persen', 15, 30000, 15000, 50],
            ['Martabak Bang Agus', 'MARTABAK5', 'Potongan Martabak Rp5.000', 'Voucher Toko', 'nominal', 5000, 30000, null, 30],
            ['Fresh Drink Bar', 'SEGAR10', 'Minuman Segar 10%', 'Menu Murah', 'persen', 10, 15000, 5000, 100],
            ['Bakso Mas Joko', 'BAKSOMURAH', 'Promo Bakso Akhir Bulan', 'Paket Hemat', 'nominal', 4000, 25000, null, 20],
        ];
        foreach ($promos as $i => [$storeName, $code, $title, $label, $type, $value, $min, $max, $quota]) {
            $promo = Promo::where('code', $code)->first() ?? new Promo();
            $promo->forceFill([
                'store_id' => $byName[$storeName]->id, 'title' => $title, 'code' => $code, 'label' => $label, 'type' => $type, 'value' => $value,
                'min_order' => $min, 'max_discount' => $max, 'quota' => $quota, 'used' => 0,
                'starts_at' => today()->subDays(3 + $i), 'ends_at' => $i === 8 ? today()->subDay() : today()->addDays(7 + $i * 3), 'is_active' => $i !== 7,
            ])->save();
        }

        // voucher platform (disubsidi Funfull, berlaku semua toko)
        foreach ([
            ['FUNFULL25', 'Promo Funfull Spesial Desember', 'Voucher Toko', 'persen', 25, 30000, 15000, 600, -5, 25, true],
            ['MURAH10', 'Menu Murah Akhir Bulan', 'Menu Murah', 'nominal', 10000, 50000, null, 400, -2, 10, true],
            ['BERDUA20', 'Paket Hemat Berdua', 'Paket Hemat', 'persen', 20, 40000, 20000, 150, -30, -3, false],
        ] as [$code, $title, $label, $type, $value, $min, $max, $quota, $start, $end, $active]) {
            $promo = Promo::where('code', $code)->first() ?? new Promo();
            $promo->forceFill([
                'store_id' => null, 'title' => $title, 'code' => $code, 'label' => $label, 'type' => $type, 'value' => $value,
                'min_order' => $min, 'max_discount' => $max, 'quota' => $quota, 'used' => $active ? mt_rand(10, 120) : $quota,
                'starts_at' => today()->addDays($start), 'ends_at' => today()->addDays($end), 'is_active' => $active,
            ])->save();
        }

        // ---------------------------------------------------------- FLASH SALE
        $flash = [
            ['Chicken Burger', 17000, 30, 3, -1, 5], ['Fresh Orange Juice', 9900, 50, 5, -0.5, 3], ['Nasi Goreng Spesial', 15000, 40, 3, -2, 6],
            ['Spicy Miso Ramen', 29000, 20, 2, -1, 4], ['Es Kopi Susu', 12000, 60, 4, -3, 2], ['Chocolate Cake', 14000, 25, 3, -1, 8],
            ['Martabak Manis Cokelat Keju', 26000, 15, 2, -0.2, 7],
            ['Matcha Latte', 15000, 20, 2, 20, 23], ['Poke Bowl Salmon', 35000, 15, 2, 26, 30], ['Bakso Urat Jumbo', 18000, 30, 3, 44, 47],
            ['Double Beef Burger', 29000, 20, 2, -50, -46],
        ];
        foreach ($flash as [$productName, $price, $quota, $max, $startH, $endH]) {
            $p = Product::where('name', $productName)->first();
            if (! $p) continue;
            $fs = FlashSale::where('product_id', $p->id)->where('flash_price', $price)->first() ?? new FlashSale();
            $fs->forceFill([
                'store_id' => $p->store_id, 'product_id' => $p->id, 'flash_price' => $price, 'quota' => $quota,
                'sold' => $endH < 0 ? $quota : random_int(0, (int) ($quota * 0.6)), 'max_per_order' => $max,
                'starts_at' => now()->addMinutes((int) ($startH * 60)), 'ends_at' => now()->addMinutes((int) ($endH * 60)), 'is_active' => true,
            ])->save();
        }

        // ---------------------------------------------------------- PESANAN
        if (Order::count() === 0) {
            $this->seedOrders($activeStores, $activeCustomers, $faker);
        }

        // ---------------------------------------------------------- FAVORIT
        $allProducts = Product::where('moderation_status', '!=', 'disembunyikan')->pluck('id');
        foreach ($activeCustomers as $i => $u) {
            $u->favoriteProducts()->syncWithoutDetaching($allProducts->random(min($allProducts->count(), $i < 3 ? 6 : mt_rand(0, 5)))->all());
        }

        // ---------------------------------------------------------- PENGADUAN SELLER → ADMIN
        foreach ([
            ['Dita Kitchen', 'Kendala transaksi', 'Ada pesanan QRIS yang sudah dibayar pelanggan tapi status di panel masih belum bayar.', 'ditinjau', 'Sedang kami cek bersama tim pembayaran.'],
            ['Kopi Sore', 'Pelanggan bermasalah', 'Satu pelanggan sering memesan lalu tidak mengambil pesanan (pickup).', 'baru', null],
            ['Warung Nasi Bu Ijah', 'Kendala aplikasi', 'Foto menu kadang tidak muncul di halaman katalog.', 'selesai', 'Sudah diperbaiki, foto perlu diunggah ulang dengan ukuran di bawah 2 MB.'],
        ] as [$storeName, $title, $desc, $status, $resp]) {
            $st = $byName[$storeName];
            $c = new Complaint(['title' => $title, 'description' => $desc, 'refund_amount' => 0]);
            $c->forceFill(['code' => 'GS'.strtoupper(Str::random(6)), 'order_id' => null, 'user_id' => $st->user_id, 'store_id' => $st->id, 'reporter_type' => 'seller', 'status' => $status, 'admin_response' => $resp]);
            $c->created_at = now()->subDays(mt_rand(0, 6));
            $c->save();
        }

        // ---------------------------------------------------------- ULASAN PLATFORM
        $platformTexts = [
            [5, 'Pesan makan jadi gampang', 'Aplikasinya simpel, flash sale-nya seru banget!'],
            [4, 'Mantap', 'Banyak pilihan toko, tinggal tambah fitur lacak kurir.'],
            [5, 'Langganan tiap hari', 'Makan siang di kantor jadi praktis, voucher tokonya sering ada.'],
            [4, 'Bagus', 'Tampilan rapi dan mudah dipakai, kadang toko favorit tutup lebih awal.'],
            [5, 'Flash sale juara', 'Dapat kopi setengah harga waktu flash sale, mantap!'],
            [3, 'Cukup baik', 'Semoga metode pembayaran online segera aktif semua.'],
            [5, 'Suka banget', 'Bisa lihat ulasan pelanggan lain sebelum pesan, jadi nggak salah pilih.'],
            [4, 'Membantu', 'Riwayat pesanan dan lacak pesanannya jelas.'],
            [5, 'Rekomended', 'Martabaknya sampai masih hangat, sistem pickup-nya cepat.'],
            [2, 'Perlu perbaikan', 'Sempat salah input alamat dan susah mengubahnya.'],
            [5, 'Top', 'Sudah ajak teman-teman kampus pakai Funfull.'],
            [4, 'Oke punya', 'Promo hemat sering muncul di jam makan siang.'],
        ];
        foreach ($activeCustomers->take(count($platformTexts)) as $i => $u) {
            [$r, $t, $c] = $platformTexts[$i];
            $this->platformReview($u, $r, $t, $c, $i === 9 ? 'disembunyikan' : 'tayang', now()->subDays(random_int(0, 25)));
        }
        foreach ([
            ['Dita Kitchen', 5, 'Membantu usaha saya', 'Pesanan masuk lebih banyak sejak gabung Funfull.'],
            ['Kopi Sore', 5, 'Dashboard seller lengkap', 'Laporan penjualan dan ekspor CSV sangat membantu pembukuan.'],
            ['Ramen Ichiban Medan', 4, 'Fitur flash sale efektif', 'Menu baru cepat dikenal pelanggan lewat flash sale.'],
            ['Warung Nasi Bu Ijah', 5, 'Mudah dipakai', 'Saya yang gaptek pun bisa kelola menu sendiri.'],
        ] as [$storeName, $r, $t, $c]) {
            $this->platformReview($byName[$storeName]->user, $r, $t, $c, 'tayang', now()->subDays(random_int(0, 20)));
        }

        // ---------------------------------------------------------- LAPORAN PRODUK & PERINGATAN
        $reported = Product::whereIn('name', ['Ayam Geprek Mozarella', 'Spicy Miso Ramen', 'Donat Glaze (isi 3)'])->get();
        foreach ($reported as $i => $p) {
            foreach ($activeCustomers->slice($i * 2, 2) as $u) {
                $r = new ProductReport(['user_id' => $u->id, 'reason' => ['Foto tidak sesuai dengan produk yang diterima.', 'Porsi jauh lebih kecil dari deskripsi.', 'Harga coret menyesatkan.'][$i]]);
                $r->product_id = $p->id;
                $r->save();
            }
            $p->forceFill(['moderation_status' => 'dilaporkan', 'moderation_reason' => 'Dilaporkan pelanggan'])->saveQuietly();
        }
        $hidden = Product::where('name', 'Ayam Geprek Original')->first();
        $hidden?->forceFill(['moderation_status' => 'disembunyikan', 'moderation_reason' => 'Toko ditangguhkan.'])->saveQuietly();

        foreach ([[$byName['Geprek Juara'], 'Banyak pengaduan pesanan tidak sesuai dalam seminggu terakhir.'], [$byName['Bakso Mas Joko'], 'Mohon perbarui foto menu agar sesuai produk asli.']] as [$s, $reason]) {
            $w = new Warning(['recipient_id' => $s->user_id, 'admin_id' => $admin->id, 'reason' => $reason]);
            $w->subject()->associate($s);
            $w->save();
            UserNotification::send($s->user_id, 'Peringatan dari Admin Funfull', $reason, '/seller');
        }

        // notifikasi admin
        foreach ($stores->where('status', 'menunggu') as $s) {
            UserNotification::send($admin->id, 'Pendaftaran Seller baru', $s->name.' menunggu verifikasi.', '/admin/pengguna/seller');
        }

        DB::transaction(fn () => Product::all()->each->recalculateRating());
        $this->seedActivity($admin, $customers, $stores);
    }

    private function platformReview(User $u, int $rating, string $title, string $comment, string $status, Carbon $at): void
    {
        $pr = PlatformReview::where('user_id', $u->id)->first() ?? new PlatformReview();
        $pr->fill(['rating' => $rating, 'title' => $title, 'comment' => $comment]);
        $pr->user_id = $u->id;
        $pr->status = $status;
        $pr->created_at = $at;
        $pr->save();
    }

    private function seedOrders($stores, $customers, $faker): void
    {
        $comments = [
            5 => ['Enak banget, porsinya pas!', 'Pasti pesan lagi!', 'Masih hangat waktu diambil, mantap.', 'Rasanya juara, packing rapi.', 'Favorit keluarga!'],
            4 => ['Rasanya mantap, pengemasan rapi.', 'Enak, cuma agak lama nunggunya.', 'Porsi cukup, harga oke.', 'Recommended!'],
            3 => ['Lumayan, tapi agak lama.', 'Rasa standar, porsi sedikit.', 'Cukup enak, saus kurang banyak.'],
            2 => ['Kurang hangat waktu sampai.', 'Pesanan sempat tertukar.'],
            1 => ['Tidak sesuai foto sama sekali.', 'Kecewa, rasanya hambar.'],
        ];
        $replies = ['Terima kasih kak, ditunggu pesanan berikutnya!', 'Terima kasih ulasannya, kami tingkatkan lagi ya.', 'Maaf atas ketidaknyamanannya kak, masukan kami catat.'];
        $statusPool = array_merge(array_fill(0, 14, 'selesai'), ['dibatalkan', 'dibatalkan']);
        $methods = ['qris', 'qris', 'qris', 'bca', 'bri', 'dana', 'shopeepay', 'cod', 'cod'];
        $notes = [null, null, null, 'Tidak pedas ya.', 'Saus dipisah.', 'Extra sambal.', 'Es sedikit saja.', 'Tolong dibungkus rapi.'];
        $products = Product::with('category')->whereIn('store_id', $stores->pluck('id'))->get()->groupBy('store_id');
        $complaintTitles = ['Pesanan tidak sesuai', 'Pesanan kurang / tidak lengkap', 'Kualitas makanan buruk', 'Pesanan terlambat'];
        $seq = 0;

        for ($i = 0; $i < self::JUMLAH_PESANAN; $i++) {
            // lebih banyak pesanan di hari-hari terbaru & jam makan
            $daysAgo = (int) floor(pow(mt_rand(0, 1000) / 1000, 1.6) * self::RENTANG_HARI);
            $created = now()->subDays($daysAgo)->setTime([11, 12, 12, 13, 18, 19, 19, 20, 15, 9][mt_rand(0, 9)], mt_rand(0, 59));
            if ($created->isFuture()) $created = now()->subMinutes(mt_rand(5, 300));

            $store = $stores[mt_rand(0, $stores->count() - 1)];
            $menu = $products[$store->id];
            $customer = $customers[mt_rand(0, $customers->count() - 1)];

            $status = $daysAgo === 0
                ? ['menunggu', 'menunggu', 'diproses', 'diproses', 'siap', 'selesai', 'selesai', 'dibatalkan'][mt_rand(0, 7)]
                : $statusPool[mt_rand(0, count($statusPool) - 1)];

            $items = [];
            foreach ($menu->random(min($menu->count(), mt_rand(1, 3))) as $p) {
                $qty = mt_rand(1, 3);
                $items[] = ['product_id' => $p->id, 'product_name' => $p->name, 'category_name' => $p->category?->name, 'image' => $p->image, 'price' => $p->price, 'qty' => $qty, 'subtotal' => $p->price * $qty];
            }
            $subtotal = array_sum(array_column($items, 'subtotal'));
            $discount = mt_rand(1, 8) === 1 ? min($subtotal, 5000) : 0;
            $method = $methods[mt_rand(0, count($methods) - 1)];
            $type = mt_rand(1, 3) === 1 ? 'delivery' : 'pickup';

            $order = new Order([
                'code' => 'FO-'.$created->format('ymd').str_pad((string) (++$seq), 4, '0', STR_PAD_LEFT).strtoupper(Str::random(1)),
                'checkout_group' => (string) Str::uuid(),
                'user_id' => $customer->id, 'store_id' => $store->id,
                'customer_name' => $customer->name, 'customer_phone' => $customer->phone,
                'order_type' => $type, 'address' => $type === 'delivery' ? $faker->streetAddress().', Medan' : null,
                'note' => $notes[mt_rand(0, count($notes) - 1)],
                'payment_method' => $method,
                'payment_status' => $status === 'dibatalkan' ? 'belum_bayar' : ($method === 'cod' && $status !== 'selesai' ? 'belum_bayar' : ($status === 'menunggu' && mt_rand(0, 1) ? 'belum_bayar' : 'lunas')),
                'status' => $status, 'subtotal' => $subtotal, 'discount' => $discount, 'service_fee' => 2000, 'total' => $subtotal - $discount + 2000,
                'promo_code' => $discount ? 'PROMO' : null,
                'accepted_at' => in_array($status, ['diproses', 'siap', 'selesai']) ? $created->copy()->addMinutes(mt_rand(1, 5)) : null,
                'ready_at' => in_array($status, ['siap', 'selesai']) ? $created->copy()->addMinutes(mt_rand(10, 20)) : null,
                'completed_at' => $status === 'selesai' ? $created->copy()->addMinutes(mt_rand(20, 45)) : null,
                'paid_at' => $status !== 'dibatalkan' ? $created->copy()->addMinutes(1) : null,
                'cancelled_at' => $status === 'dibatalkan' ? $created->copy()->addMinutes(mt_rand(1, 6)) : null,
                'cancel_reason' => $status === 'dibatalkan' ? ['Dibatalkan oleh pelanggan.', 'Dibatalkan toko: stok habis.', 'Dibatalkan toko: toko segera tutup.'][mt_rand(0, 2)] : null,
            ]);
            $order->created_at = $created;
            $order->updated_at = $created;
            $order->save();
            $created_items = $order->items()->createMany($items);

            // satu payment per checkout (di data demo: satu pesanan per checkout)
            $payStatus = match (true) {
                $method === 'cod' => 'cod',
                $order->payment_status === 'lunas' => 'lunas',
                $status === 'dibatalkan' => 'dibatalkan',
                default => 'menunggu',
            };
            $payment = new Payment([
                'code' => 'PAY-'.$created->format('ymd').strtoupper(Str::random(6)),
                'checkout_group' => $order->checkout_group, 'user_id' => $customer->id, 'method' => $method,
                'amount' => $order->total, 'status' => $payStatus, 'provider' => $method === 'cod' ? null : 'manual',
                'expires_at' => $payStatus === 'menunggu' ? now()->addMinutes(mt_rand(20, 60)) : null,
                'paid_at' => $payStatus === 'lunas' ? $order->paid_at : null,
            ]);
            $payment->created_at = $created;
            $payment->save();
            $order->forceFill(['payment_id' => $payment->id])->saveQuietly();

            if ($status !== 'dibatalkan') {
                foreach ($items as $it) Product::whereKey($it['product_id'])->increment('sold_count', $it['qty']);
            }

            if ($status === 'selesai') {
                foreach ($created_items as $item) {
                    if (mt_rand(1, 100) > 55) continue;
                    $rating = [5, 5, 5, 5, 4, 4, 4, 3, 3, 2, 1][mt_rand(0, 10)];
                    $rv = new Review(['rating' => $rating, 'comment' => mt_rand(1, 6) === 1 ? null : $comments[$rating][mt_rand(0, count($comments[$rating]) - 1)]]);
                    $hasReply = mt_rand(1, 100) <= 60;
                    $rv->forceFill([
                        'user_id' => $customer->id, 'store_id' => $store->id, 'product_id' => $item->product_id, 'order_id' => $order->id, 'order_item_id' => $item->id,
                        'status' => $rating <= 1 && mt_rand(0, 1) ? 'dilaporkan' : 'tayang',
                        'report_reason' => null,
                        'reply' => $hasReply ? $replies[$rating >= 4 ? mt_rand(0, 1) : 2] : null,
                        'replied_at' => $hasReply ? $created->copy()->addHours(mt_rand(2, 30)) : null,
                    ]);
                    if ($rv->status === 'dilaporkan') $rv->report_reason = 'Ulasan tidak sesuai dengan pesanan yang diterima.';
                    $rv->created_at = $created->copy()->addHours(mt_rand(1, 20));
                    $rv->saveQuietly();
                }

                // pengaduan ±5% pesanan selesai
                if (mt_rand(1, 100) <= 5) {
                    $refund = mt_rand(0, 2) ? min($order->total, mt_rand(1, 4) * 5000) : 0;
                    $open = $daysAgo <= 3;
                    $c = new Complaint([
                        'title' => $complaintTitles[mt_rand(0, 3)],
                        'description' => ['Burger yang diterima tanpa saus padahal sudah diminta.', 'Minuman tumpah di kemasan.', 'Menu yang datang berbeda dengan yang dipesan.', 'Pesanan baru siap 1 jam kemudian.', 'Porsi lebih sedikit dari biasanya.'][mt_rand(0, 4)],
                        'refund_amount' => $refund,
                    ]);
                    $decided = $refund ? (mt_rand(0, 1) ? 'refund_disetujui' : 'refund_ditolak') : 'selesai';
                    $c->forceFill([
                        'code' => 'G'.strtoupper(Str::random(6)), 'order_id' => $order->id, 'user_id' => $customer->id, 'store_id' => $store->id,
                        'status' => $open ? (mt_rand(0, 1) ? 'baru' : 'ditinjau') : $decided,
                        'seller_response' => $open ? null : ($decided === 'refund_ditolak' ? 'Pesanan sudah sesuai foto saat diserahkan.' : 'Mohon maaf kak, sudah kami tindak lanjuti.'),
                        'decided_at' => $open ? null : $created->copy()->addDay(),
                    ]);
                    $c->created_at = $created->copy()->addHours(2);
                    $c->save();
                    if ($c->status === 'refund_disetujui') {
                        $c->forceFill(['refund_status' => 'menunggu_proses'])->saveQuietly();
                        $order->forceFill(['payment_status' => $method === 'cod' ? 'lunas' : 'menunggu_refund'])->saveQuietly();
                    }
                }
            }
        }

        // pastikan akun demo utama punya beberapa pesanan & ada pengaduan terbuka di Dita Kitchen
        $alya = User::where('email', 'alya@funfull.test')->first();
        $ditaOrder = Order::where('store_id', $stores->firstWhere('name', 'Dita Kitchen')->id)->where('status', 'selesai')->latest()->first();
        if ($alya && $ditaOrder && ! $ditaOrder->complaints()->exists()) {
            $ditaOrder->forceFill(['user_id' => $alya->id, 'customer_name' => $alya->name, 'customer_phone' => $alya->phone])->saveQuietly();
            Review::where('order_id', $ditaOrder->id)->update(['user_id' => $alya->id]);
            $c = new Complaint(['title' => 'Pesanan tidak sesuai', 'description' => 'Burger yang diterima tanpa saus padahal sudah diminta.', 'refund_amount' => 10000]);
            $c->forceFill(['code' => 'G'.strtoupper(Str::random(6)), 'order_id' => $ditaOrder->id, 'user_id' => $alya->id, 'store_id' => $ditaOrder->store_id, 'status' => 'baru']);
            $c->save();
        }
    }

    private function seedActivity(User $admin, $customers, $stores): void
    {
        $rows = [];
        $push = function (?User $u, string $action, ?string $target, ?string $desc, Carbon $at) use (&$rows) {
            $rows[] = [
                'user_id' => $u?->id, 'actor_name' => $u?->name ?? 'Tamu', 'actor_role' => $u?->role ?? 'guest',
                'action' => $action, 'target' => $target, 'description' => $desc,
                'ip_address' => '10.0.'.mt_rand(0, 9).'.'.mt_rand(2, 250),
                'user_agent' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/131', 'Mozilla/5.0 (Linux; Android 14) Chrome/131 Mobile', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0) Safari/604.1'][mt_rand(0, 2)],
                'created_at' => $at,
            ];
        };

        foreach ($customers as $c) {
            $push($c, 'Registrasi', $c->email, 'Pendaftaran akun pelanggan', $c->created_at);
            for ($k = 0; $k < mt_rand(1, 4); $k++) {
                $push($c, 'Login', $c->email, 'Login sebagai Pelanggan', now()->subDays(mt_rand(0, 25))->subMinutes(mt_rand(0, 900)));
            }
        }
        foreach ($stores as $s) {
            $push($s->user, 'Pendaftaran seller', $s->name, 'Toko menunggu verifikasi Admin', $s->created_at);
            if ($s->verified_at) $push($admin, 'Seller: Aktif', 'S'.$s->id.' · '.$s->name, 'Data toko lengkap dan valid.', $s->verified_at);
            if ($s->status === 'ditangguhkan') $push($admin, 'Seller: Ditangguhkan', 'S'.$s->id.' · '.$s->name, $s->status_reason, now()->subDays(2));
            for ($k = 0; $k < mt_rand(2, 5); $k++) {
                $push($s->user, ['Login', 'Ubah menu', 'Ubah status pesanan', 'Balas ulasan', 'Ekspor laporan'][mt_rand(0, 4)], $s->name, null, now()->subDays(mt_rand(0, 20))->subMinutes(mt_rand(0, 900)));
            }
        }
        foreach (Order::latest()->limit(60)->get() as $o) {
            $push($o->user ?? null, 'Buat pesanan', '#'.$o->code, 'Pesanan · '.(Order::PAYMENT_METHODS[$o->payment_method] ?? $o->payment_method), $o->created_at);
        }
        for ($k = 0; $k < 8; $k++) {
            $push(null, 'Login gagal', 'tamu'.$k.'@contoh.test', 'Email atau password salah', now()->subDays(mt_rand(0, 15)));
        }
        $push($admin, 'Pengaturan', 'Platform', 'Perubahan pengaturan sistem', now()->subDays(5));

        foreach (array_chunk($rows, 200) as $chunk) ActivityLog::insert($chunk);
    }
}
