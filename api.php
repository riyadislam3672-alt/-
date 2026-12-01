<?php
declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const DATA_FILE = __DIR__ . '/data/store.json';
const CATEGORIES = ['classic', 'digital', 'chronograph', 'smart', 'luxury'];
const ORDER_STATUSES = ['pending', 'confirmed', 'shipped', 'delivered', 'cancelled'];

final class ApiError extends RuntimeException
{
    public int $status;

    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}

function respond(array $payload, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function nowIso(): string
{
    return gmdate('c');
}

function createInitialStore(): array
{
    $now = nowIso();
    $vendors = [
        ['id' => 'v-mirpurtime', 'name' => 'মিরপুর টাইম হাউস', 'tagline' => 'বাজেট ও স্পোর্টস ঘড়ির বিশ্বস্ত শপ', 'location' => 'মিরপুর-১০, ঢাকা', 'whatsapp' => '8801711000111', 'verified' => true, 'rating' => 4.8, 'protectionNote' => 'অরিজিনাল পণ্য ও ৭ দিনের রিপ্লেসমেন্ট গ্যারান্টি', 'joinedAt' => $now],
        ['id' => 'v-somoyghor', 'name' => 'সময়ঘর কালেকশন', 'tagline' => 'প্রিমিয়াম ক্রোনোগ্রাফ ও অটোমেটিক স্টোর', 'location' => 'বায়তুল মোকাররম, ঢাকা', 'whatsapp' => '8801722000222', 'verified' => true, 'rating' => 4.9, 'protectionNote' => 'ভেন্ডর সুরক্ষা ও ২ বছরের সার্ভিস ওয়ারেন্টি', 'joinedAt' => $now],
        ['id' => 'v-ctgchronos', 'name' => 'চট্টগ্রাম ক্রোনোস', 'tagline' => 'স্মার্টওয়াচ ও এলিগ্যান্ট ড্রেস কালেকশন', 'location' => 'জিইসি মোড়, চট্টগ্রাম', 'whatsapp' => '8801733000333', 'verified' => true, 'rating' => 4.9, 'protectionNote' => 'সারাদেশে ক্যাশ অন ডেলিভারি ও যাচাইকৃত স্টোর', 'joinedAt' => $now],
    ];
    $users = [
        ['id' => 'u-owner', 'name' => 'মার্কেটপ্লেস অ্যাডমিন', 'email' => 'owner@ghorihat.com', 'role' => 'owner', 'passwordHash' => password_hash('owner2026', PASSWORD_DEFAULT)],
        ['id' => 'u-somoyghor', 'name' => 'রাফি আহমেদ (সময়ঘর)', 'email' => 'somoyghor@ghorihat.com', 'role' => 'vendor', 'vendorId' => 'v-somoyghor', 'passwordHash' => password_hash('vendor123', PASSWORD_DEFAULT)],
        ['id' => 'u-mirpur', 'name' => 'তানভীর হাসান (মিরপুর টাইম)', 'email' => 'mirpur@ghorihat.com', 'role' => 'vendor', 'vendorId' => 'v-mirpurtime', 'passwordHash' => password_hash('vendor123', PASSWORD_DEFAULT)],
        ['id' => 'u-ctg', 'name' => 'নাবিল চৌধুরী (চট্টগ্রাম ক্রোনোস)', 'email' => 'ctg@ghorihat.com', 'role' => 'vendor', 'vendorId' => 'v-ctgchronos', 'passwordHash' => password_hash('vendor123', PASSWORD_DEFAULT)],
    ];
    $products = [
        ['id'=>'w-200-ivory','vendorId'=>'v-mirpurtime','title'=>'ক্লাসিক স্লিম ডেইলি অ্যানালগ','brand'=>'TimeCraft BD','category'=>'classic','price'=>200,'originalPrice'=>280,'stock'=>48,'visualStyle'=>'svg-ivory','caseSize'=>'৩৮ মিমি স্লিম','movement'=>'জাপানি কোয়ার্টজ','strap'=>'সফট পিউ লেদার','waterResistance'=>'দৈনন্দিন স্প্ল্যাশ প্রুফ','warranty'=>'৩ মাসের ভেন্ডর গ্যারান্টি','description'=>'প্রতিদিনের অফিস, ক্লাস বা ক্যাজুয়াল ব্যবহারের জন্য হালকা ও পরিচ্ছন্ন ডায়ালের সাশ্রয়ী অ্যানালগ ঘড়ি।','featured'=>true],
        ['id'=>'w-350-digital','vendorId'=>'v-mirpurtime','title'=>'ট্রেইল রানার ডিজিটাল স্পোর্টস','brand'=>'PulseTrack','category'=>'digital','price'=>350,'originalPrice'=>480,'stock'=>35,'visualStyle'=>'photo','imageUrl'=>'assets/images/watch_digital_sport_1796132858783.jpg','caseSize'=>'৪৪ মিমি রাগেড','movement'=>'ডিজিটাল এলসিডি','strap'=>'টেক্সচার্ড রেজিন','waterResistance'=>'৩০ মিটার (রেইন প্রুফ)','warranty'=>'৬ মাসের ভেন্ডর গ্যারান্টি','description'=>'স্টপওয়াচ, ডে-ডেট অ্যালার্ম ও নাইট ব্যাকলাইটসহ রাফ অ্যান্ড টাফ ডিজিটাল স্পোর্টস ঘড়ি।','featured'=>true],
        ['id'=>'w-650-classic','vendorId'=>'v-somoyghor','title'=>'এলিভে ব্ল্যাক ডায়াল মিনিমালিস্ট','brand'=>'Elevé Studio','category'=>'classic','price'=>650,'originalPrice'=>850,'stock'=>26,'visualStyle'=>'photo','imageUrl'=>'assets/images/watch_budget_classic_1796132857895.jpg','caseSize'=>'৪০ মিমি ব্রাশড','movement'=>'কোয়ার্টজ ডেট ডিসপ্লে','strap'=>'স্টিচড ব্ল্যাক লেদার','waterResistance'=>'৩০ মিটার ওয়াটার রেজিস্ট্যান্ট','warranty'=>'১ বছরের সার্ভিস ওয়ারেন্টি','description'=>'ম্যাট ব্ল্যাক ডায়াল, তারিখ ইন্ডিকেটর এবং স্টিচড কালো লেদার স্ট্র্যাপে পরিপাটি ফর্মাল লুক।','featured'=>true],
        ['id'=>'w-1250-field','vendorId'=>'v-mirpurtime','title'=>'ফিল্ড কমান্ডার অলিভ অ্যানালগ','brand'=>'Ranger Gear','category'=>'digital','price'=>1250,'originalPrice'=>1550,'stock'=>19,'visualStyle'=>'svg-olive','caseSize'=>'৪২ মিমি ম্যাট অ্যালয়','movement'=>'হাই-টর্ক কোয়ার্টজ','strap'=>'হেভি নাইলন ন্যাটো','waterResistance'=>'৫০ মিটার ওয়াটারপ্রুফ','warranty'=>'১ বছরের ভেন্ডর ওয়ারেন্টি','description'=>'ভ্রমণ ও আউটডোর ব্যবহারের জন্য লুমিনাস হ্যান্ডস ও টেকসই ন্যাটো স্ট্র্যাপযুক্ত ফিল্ড ঘড়ি।','featured'=>false],
        ['id'=>'w-2400-smart','vendorId'=>'v-ctgchronos','title'=>'হরিজন জি-২ অ্যামোলেড স্মার্টওয়াচ','brand'=>'Horizon Tech','category'=>'smart','price'=>2400,'originalPrice'=>2950,'stock'=>22,'visualStyle'=>'photo','imageUrl'=>'assets/images/watch_smart_amoled_1796132859066.jpg','caseSize'=>'৪৫ মিমি অ্যালুমিনিয়াম','movement'=>'১.৪৩" অ্যামোলেড স্মার্ট','strap'=>'সফট সিলিকন','waterResistance'=>'আইপি৬৮ ওয়াটারপ্রুফ','warranty'=>'১ বছরের রিপ্লেসমেন্ট ওয়ারেন্টি','description'=>'ব্লুটুথ কলিং, হার্ট রেট, স্টেপ কাউন্টার এবং এক চার্জে ৭ দিনের ব্যাটারি ব্যাকআপ।','featured'=>true],
        ['id'=>'w-3800-chrono','vendorId'=>'v-somoyghor','title'=>'নেভি সানরে স্টিল ক্রোনোগ্রাফ','brand'=>'Chronos Works','category'=>'chronograph','price'=>3800,'originalPrice'=>4600,'stock'=>14,'visualStyle'=>'photo','imageUrl'=>'assets/images/watch_chronograph_steel_1796132859065.jpg','caseSize'=>'৪২ মিমি ৩১৬এল স্টিল','movement'=>'সাব-ডায়াল ক্রোনোগ্রাফ','strap'=>'সলিড স্টেইনলেস স্টিল','waterResistance'=>'৫০ মিটার ওয়াটার রেজিস্ট্যান্ট','warranty'=>'২ বছরের সার্ভিস ওয়ারেন্টি','description'=>'ডিপ নেভি সানরে ডায়াল, কার্যকরী ৩টি সাব-ডায়াল ও ট্যাকিমিটার বেজেলসহ স্টেইনলেস স্টিল ক্রোনোগ্রাফ।','featured'=>true],
        ['id'=>'w-5500-bauhaus','vendorId'=>'v-ctgchronos','title'=>'বাউহাউস মিলানিজ মেশ ড্রেস','brand'=>'Nordic Line','category'=>'classic','price'=>5500,'originalPrice'=>6400,'stock'=>11,'visualStyle'=>'svg-bauhaus','caseSize'=>'৪০ মিমি আল্ট্রা-থিন','movement'=>'সুইস রন্ডা কোয়ার্টজ','strap'=>'মিলানিজ স্টিল মেশ','waterResistance'=>'৫০ মিটার ওয়াটারপ্রুফ','warranty'=>'২ বছরের অফিসিয়াল ওয়ারেন্টি','description'=>'মিনিমাল আর্কিটেকচারাল ডায়াল, স্যাফায়ার-কোটেড গ্লাস ও অ্যাডজাস্টেবল স্টিল মেশ ব্রেসলেট।','featured'=>false],
        ['id'=>'w-12500-diver','vendorId'=>'v-ctgchronos','title'=>'মেরিনার এমেরাল্ড ডাইভার অটো','brand'=>'Oceania Automatic','category'=>'luxury','price'=>12500,'originalPrice'=>13900,'stock'=>6,'visualStyle'=>'svg-diver','caseSize'=>'৪১ মিমি সিরামিক বেজেল','movement'=>'সেইকো এনএইচ৩৫ অটো','strap'=>'ব্রাশড অয়েস্টার স্টিল','waterResistance'=>'১০০ মিটার ডাইভ রেটেড','warranty'=>'২ বছরের ফুল ভেন্ডর সুরক্ষা','description'=>'ইউনিডিরেকশনাল সিরামিক বেজেল, স্যাফায়ার ক্রিস্টাল এবং ৪১ ঘণ্টা পাওয়ার রিজার্ভের ডাইভার অটোমেটিক।','featured'=>true],
        ['id'=>'w-15000-heritage','vendorId'=>'v-somoyghor','title'=>'হেরিটেজ রোজ-গোল্ড অটোমেটিক','brand'=>'Glashütte Tribute','category'=>'luxury','price'=>15000,'originalPrice'=>16800,'stock'=>5,'visualStyle'=>'photo','imageUrl'=>'assets/images/watch_automatic_luxury_1796132860322.jpg','caseSize'=>'৪০.৫ মিমি রোজ-গোল্ড','movement'=>'জাপানি মিয়োটা অটোমেটিক','strap'=>'জেনুইন ক্রোকো লেদার','waterResistance'=>'৫০ মিটার স্যাফায়ার কেস','warranty'=>'৩ বছরের প্রিমিয়াম ওয়ারেন্টি','description'=>'রোজ-গোল্ড ফিনিশ, গিলোশে ক্রিম ডায়াল, এক্সিবিশন কেসব্যাক ও হ্যান্ড-ক্রাফ্টেড ব্রাউন লেদার স্ট্র্যাপের ফ্ল্যাগশিপ ঘড়ি।','featured'=>true],
    ];
    foreach ($products as &$product) {
        $product['createdAt'] = $now;
        $product['updatedAt'] = $now;
    }
    unset($product);

    return [
        'settings' => ['brandNameBn'=>'ঘড়িহাট','brandNameEn'=>'GhoriHat','whatsappNumber'=>'8801700000000','dhakaDeliveryCharge'=>60,'outsideDhakaDeliveryCharge'=>120,'supportPhone'=>'+880 1700-000000'],
        'vendors' => $vendors,
        'users' => $users,
        'watches' => $products,
        'orders' => [],
    ];
}

function ensureDataFile(): void
{
    if (!is_dir(__DIR__ . '/data') && !mkdir(__DIR__ . '/data', 0750, true) && !is_dir(__DIR__ . '/data')) {
        throw new RuntimeException('ডেটা ফোল্ডার তৈরি করা যায়নি।');
    }
    $denyFile = __DIR__ . '/data/.htaccess';
    if (!file_exists($denyFile)) {
        file_put_contents($denyFile, "Require all denied\n");
    }
    if (!file_exists(DATA_FILE)) {
        $handle = fopen(DATA_FILE, 'c+');
        if ($handle === false) {
            throw new RuntimeException('ডেটা ফাইল তৈরি করা যায়নি।');
        }
        flock($handle, LOCK_EX);
        if (filesize(DATA_FILE) === 0) {
            $encoded = json_encode(createInitialStore(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            if ($encoded === false || fwrite($handle, $encoded) === false) {
                flock($handle, LOCK_UN);
                fclose($handle);
                throw new RuntimeException('প্রাথমিক ডেটা সংরক্ষণ করা যায়নি।');
            }
            fflush($handle);
        }
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function readStore(): array
{
    ensureDataFile();
    $handle = fopen(DATA_FILE, 'rb');
    if ($handle === false || !flock($handle, LOCK_SH)) {
        throw new RuntimeException('ডেটা পড়া যাচ্ছে না।');
    }
    $raw = stream_get_contents($handle);
    flock($handle, LOCK_UN);
    fclose($handle);
    $store = json_decode($raw ?: '', true);
    if (!is_array($store) || !isset($store['watches'], $store['users'], $store['vendors'])) {
        throw new RuntimeException('ডেটা ফাইলটি সঠিকভাবে পড়া যায়নি।');
    }
    return $store;
}

function updateStore(callable $callback): mixed
{
    ensureDataFile();
    $handle = fopen(DATA_FILE, 'c+');
    if ($handle === false || !flock($handle, LOCK_EX)) {
        throw new RuntimeException('ডেটা আপডেট করা যাচ্ছে না।');
    }
    rewind($handle);
    $store = json_decode(stream_get_contents($handle) ?: '', true);
    if (!is_array($store) || !isset($store['watches'], $store['users'], $store['vendors'])) {
        flock($handle, LOCK_UN);
        fclose($handle);
        throw new RuntimeException('ডেটা ফাইলটি সঠিকভাবে পড়া যায়নি।');
    }
    try {
        $result = $callback($store);
        $encoded = json_encode($store, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new RuntimeException('ডেটা JSON করা যায়নি: ' . json_last_error_msg());
        }
        rewind($handle);
        if (!ftruncate($handle, 0) || fwrite($handle, $encoded) === false) {
            throw new RuntimeException('ডেটা সংরক্ষণ করা যায়নি।');
        }
        fflush($handle);
        return $result;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function requestBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $body = json_decode($raw, true);
    if (!is_array($body)) {
        throw new ApiError('অনুরোধের তথ্য সঠিক নয়।');
    }
    return $body;
}

function authUser(array $store): ?array
{
    $id = $_SESSION['userId'] ?? null;
    if (!$id) {
        return null;
    }
    foreach ($store['users'] as $user) {
        if ($user['id'] === $id) {
            $safe = ['id'=>$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role']];
            if (!empty($user['vendorId'])) {
                $safe['vendorId'] = $user['vendorId'];
            }
            return $safe;
        }
    }
    return null;
}

function requireUser(array $store): array
{
    $user = authUser($store);
    if (!$user) {
        throw new ApiError('অনুগ্রহ করে ভেন্ডর বা অ্যাডমিন অ্যাকাউন্টে লগইন করুন।', 401);
    }
    return $user;
}

function cleanPhone(string $raw): string
{
    $digits = preg_replace('/\D+/', '', $raw) ?? '';
    if (str_starts_with($digits, '01') && strlen($digits) === 11) {
        return '88' . $digits;
    }
    return $digits !== '' ? $digits : '8801700000000';
}

function bengaliNumber(int|float|string $number): string
{
    $formatted = (string)number_format((float)$number, 0, '.', ',');
    $digits = ['০','১','২','৩','৪','৫','৬','৭','৮','৯'];
    return preg_replace_callback('/[0-9]/', static fn(array $match): string => $digits[(int)$match[0]], $formatted) ?? $formatted;
}

function textValue(array $data, string $key, string $fallback = ''): string
{
    return trim((string)($data[$key] ?? $fallback));
}

function requireOwner(array $user): void
{
    if ($user['role'] !== 'owner') {
        throw new ApiError('এই কাজটি কেবল ওয়েবসাইটের মালিক করতে পারবেন।', 403);
    }
}

function findWatchIndex(array $store, string $id): int
{
    foreach ($store['watches'] as $index => $watch) {
        if ($watch['id'] === $id) {
            return $index;
        }
    }
    return -1;
}

function handleRequest(): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $action = (string)($_GET['action'] ?? '');
    $id = (string)($_GET['id'] ?? '');
    $body = in_array($method, ['POST','PATCH','PUT','DELETE'], true) ? requestBody() : [];

    if ($method === 'GET' && $action === 'bootstrap') {
        $store = readStore();
        respond(['watches'=>$store['watches'],'vendors'=>$store['vendors'],'settings'=>$store['settings'],'currentUser'=>authUser($store)]);
    }

    if ($method === 'POST' && $action === 'login') {
        $result = updateStore(function (array &$store) use ($body): array {
            $email = strtolower(textValue($body, 'email'));
            $password = (string)($body['password'] ?? '');
            foreach ($store['users'] as $user) {
                if (strtolower($user['email']) === $email && password_verify($password, $user['passwordHash'])) {
                    $safe = ['id'=>$user['id'],'name'=>$user['name'],'email'=>$user['email'],'role'=>$user['role']];
                    if (!empty($user['vendorId'])) $safe['vendorId'] = $user['vendorId'];
                    return $safe;
                }
            }
            throw new ApiError('ইমেইল বা পাসওয়ার্ড সঠিক নয়।', 401);
        });
        session_regenerate_id(true);
        $_SESSION['userId'] = $result['id'];
        respond(['user'=>$result]);
    }

    if ($method === 'POST' && $action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', ['expires'=>time()-42000,'path'=>$params['path'],'domain'=>$params['domain'],'secure'=>$params['secure'],'httponly'=>true,'samesite'=>'Lax']);
        }
        session_destroy();
        respond(['ok'=>true]);
    }

    if ($method === 'POST' && $action === 'register-vendor') {
        $result = updateStore(function (array &$store) use ($body): array {
            $name = textValue($body, 'name');
            $shopName = textValue($body, 'shopName');
            $email = strtolower(textValue($body, 'email'));
            $password = (string)($body['password'] ?? '');
            if ($name === '' || $shopName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                throw new ApiError('নাম, দোকানের নাম, বৈধ ইমেইল এবং কমপক্ষে ৬ অক্ষরের পাসওয়ার্ড দিন।');
            }
            foreach ($store['users'] as $user) {
                if (strtolower($user['email']) === $email) throw new ApiError('এই ইমেইল দিয়ে আগেই অ্যাকাউন্ট খোলা হয়েছে।', 409);
            }
            $vendorId = 'v-' . bin2hex(random_bytes(4));
            $userId = 'u-' . bin2hex(random_bytes(4));
            $vendor = ['id'=>$vendorId,'name'=>$shopName,'tagline'=>'নতুন নিবন্ধিত ঘড়ির স্টোর','location'=>textValue($body,'location','বাংলাদেশ'),'whatsapp'=>cleanPhone(textValue($body,'whatsapp',$store['settings']['whatsappNumber'])),'verified'=>true,'rating'=>5.0,'protectionNote'=>'ভেন্ডর সুরক্ষা নীতিমালার আওতায় সুরক্ষিত স্টোর','joinedAt'=>nowIso()];
            $user = ['id'=>$userId,'name'=>$name,'email'=>$email,'role'=>'vendor','vendorId'=>$vendorId,'passwordHash'=>password_hash($password,PASSWORD_DEFAULT)];
            $store['vendors'][] = $vendor;
            $store['users'][] = $user;
            return ['user'=>['id'=>$userId,'name'=>$name,'email'=>$email,'role'=>'vendor','vendorId'=>$vendorId],'vendor'=>$vendor];
        });
        session_regenerate_id(true);
        $_SESSION['userId'] = $result['user']['id'];
        respond($result, 201);
    }

    if ($method === 'POST' && $action === 'orders') {
        $order = updateStore(function (array &$store) use ($body): array {
            $name = textValue($body, 'customerName');
            $phone = textValue($body, 'customerPhone');
            $address = textValue($body, 'address');
            if ($name === '' || $phone === '' || $address === '') throw new ApiError('অনুগ্রহ করে আপনার নাম, মোবাইল নম্বর এবং পূর্ণ ঠিকানা দিন।');
            if (!isset($body['items']) || !is_array($body['items']) || count($body['items']) === 0) throw new ApiError('অর্ডার করতে কমপক্ষে একটি ঘড়ি ব্যাগে যোগ করুন।');
            $zone = ($body['deliveryZone'] ?? '') === 'outside' ? 'outside' : 'dhaka';
            $items = [];
            $subtotal = 0;
            foreach ($body['items'] as $line) {
                $watchIndex = findWatchIndex($store, (string)($line['watchId'] ?? ''));
                if ($watchIndex < 0) throw new ApiError('নির্বাচিত ঘড়িটি আর স্টকে নেই।');
                $watch = $store['watches'][$watchIndex];
                $quantity = max(1, min(20, (int)($line['quantity'] ?? 1)));
                if ((int)$watch['stock'] < $quantity) throw new ApiError('নির্বাচিত ঘড়িটির পর্যাপ্ত স্টক নেই।');
                $vendorName = 'ভেরিফায়েড ভেন্ডর';
                foreach ($store['vendors'] as $vendor) if ($vendor['id'] === $watch['vendorId']) $vendorName = $vendor['name'];
                $lineTotal = (int)$watch['price'] * $quantity;
                $subtotal += $lineTotal;
                $items[] = ['watchId'=>$watch['id'],'title'=>$watch['title'],'vendorId'=>$watch['vendorId'],'vendorName'=>$vendorName,'unitPrice'=>(int)$watch['price'],'quantity'=>$quantity,'lineTotal'=>$lineTotal];
            }
            $delivery = (int)($zone === 'dhaka' ? $store['settings']['dhakaDeliveryCharge'] : $store['settings']['outsideDhakaDeliveryCharge']);
            $orderNumber = 'GH-' . (1001 + count($store['orders']));
            $zoneLabel = $zone === 'dhaka' ? 'ঢাকার ভিতরে' : 'ঢাকার বাইরে';
            $itemLines = [];
            foreach ($items as $index => $item) {
                $itemLines[] = ($index + 1) . '. ' . $item['title'] . ' (' . $item['vendorName'] . ")\n   পরিমাণ: " . bengaliNumber($item['quantity']) . 'টি × ৳' . bengaliNumber($item['unitPrice']) . ' = ৳' . bengaliNumber($item['lineTotal']);
            }
            $message = implode("\n", array_filter([
                '*নতুন অর্ডার — ' . $store['settings']['brandNameBn'] . '* (' . $orderNumber . ')',
                '━━━━━━━━━━━━━━━━━━',
                'ক্রেতা: ' . $name,
                'মোবাইল: ' . $phone,
                'ডেলিভারি এলাকা: ' . $zoneLabel . (textValue($body,'district') !== '' ? ' (' . textValue($body,'district') . ')' : ''),
                'ঠিকানা: ' . $address,
                textValue($body,'note') !== '' ? 'নোট: ' . textValue($body,'note') : '',
                '━━━━━━━━━━━━━━━━━━',
                '*ঘড়ির তালিকা:*',
                implode("\n", $itemLines),
                '━━━━━━━━━━━━━━━━━━',
                'ঘড়ির মোট দাম: ৳' . bengaliNumber($subtotal),
                'ডেলিভারি চার্জ (' . $zoneLabel . '): ৳' . bengaliNumber($delivery),
                '*সর্বমোট বিল: ৳' . bengaliNumber($subtotal + $delivery) . '*',
            ]));
            $order = ['id'=>'ord-'.bin2hex(random_bytes(4)),'orderNumber'=>$orderNumber,'customerName'=>$name,'customerPhone'=>$phone,'deliveryZone'=>$zone,'district'=>textValue($body,'district',$zoneLabel),'address'=>$address,'note'=>textValue($body,'note'),'items'=>$items,'subtotal'=>$subtotal,'deliveryCharge'=>$delivery,'total'=>$subtotal+$delivery,'status'=>'pending','whatsappMessage'=>$message,'whatsappUrl'=>'https://wa.me/'.cleanPhone($store['settings']['whatsappNumber']).'?text='.rawurlencode($message),'createdAt'=>nowIso()];
            array_unshift($store['orders'], $order);
            return $order;
        });
        respond(['order'=>$order], 201);
    }

    $response = updateStore(function (array &$store) use ($method, $action, $id, $body): array {
        $user = requireUser($store);

        if ($method === 'POST' && $action === 'watches') {
            $price = filter_var($body['price'] ?? null, FILTER_VALIDATE_INT);
            if (textValue($body,'title') === '' || textValue($body,'brand') === '' || $price === false || $price < 50 || $price > 500000) {
                throw new ApiError('সঠিক নাম, ব্র্যান্ড ও দাম (৳৫০ - ৳৫,০০,০০০) উল্লেখ করুন।');
            }
            $vendorIds = array_column($store['vendors'], 'id');
            $vendorId = $user['role'] === 'owner' && in_array((string)($body['vendorId'] ?? ''), $vendorIds, true)
                ? (string)$body['vendorId']
                : ($user['vendorId'] ?? ($vendorIds[0] ?? ''));
            if ($vendorId === '') throw new ApiError('ভেন্ডর পাওয়া যায়নি।');
            $category = in_array($body['category'] ?? '', CATEGORIES, true) ? $body['category'] : 'classic';
            $original = filter_var($body['originalPrice'] ?? 0, FILTER_VALIDATE_INT);
            $stock = filter_var($body['stock'] ?? 10, FILTER_VALIDATE_INT);
            $watch = ['id'=>'w-'.bin2hex(random_bytes(4)),'vendorId'=>$vendorId,'title'=>textValue($body,'title'),'brand'=>textValue($body,'brand'),'category'=>$category,'price'=>$price,'originalPrice'=>$original !== false && $original > $price ? $original : null,'stock'=>$stock !== false && $stock >= 0 ? $stock : 10,'visualStyle'=>textValue($body,'visualStyle','photo'),'imageUrl'=>textValue($body,'imageUrl','assets/images/watch_budget_classic_1796132857895.jpg'),'caseSize'=>textValue($body,'caseSize','৪০ মিমি'),'movement'=>textValue($body,'movement','কোয়ার্টজ'),'strap'=>textValue($body,'strap','লেদার / স্টিল'),'waterResistance'=>textValue($body,'waterResistance','৩০ মিটার'),'warranty'=>textValue($body,'warranty','১ বছরের ভেন্ডর ওয়ারেন্টি'),'description'=>textValue($body,'description','উন্নত মানের যাচাইকৃত ঘড়ি।'),'featured'=>!empty($body['featured']),'createdAt'=>nowIso(),'updatedAt'=>nowIso()];
            array_unshift($store['watches'], $watch);
            return ['status'=>201,'payload'=>['watch'=>$watch]];
        }

        if (in_array($method, ['PATCH','DELETE'], true) && $action === 'watches') {
            $index = findWatchIndex($store, $id);
            if ($index < 0) throw new ApiError('ঘড়িটি পাওয়া যায়নি।', 404);
            $existing = $store['watches'][$index];
            if ($user['role'] !== 'owner' && $existing['vendorId'] !== ($user['vendorId'] ?? null)) throw new ApiError('আপনি অন্য ভেন্ডরের ঘড়ি পরিবর্তন করতে পারবেন না।', 403);
            if ($method === 'DELETE') {
                array_splice($store['watches'], $index, 1);
                return ['status'=>200,'payload'=>['ok'=>true]];
            }
            $price = isset($body['price']) ? filter_var($body['price'], FILTER_VALIDATE_INT) : (int)$existing['price'];
            if ($price === false || $price < 50 || $price > 500000) throw new ApiError('দাম ৳৫০ থেকে ৳৫,০০,০০০-এর মধ্যে হতে হবে।');
            $original = isset($body['originalPrice']) ? filter_var($body['originalPrice'], FILTER_VALIDATE_INT) : ($existing['originalPrice'] ?? null);
            $stock = isset($body['stock']) ? filter_var($body['stock'], FILTER_VALIDATE_INT) : (int)$existing['stock'];
            if ($stock === false || $stock < 0) throw new ApiError('স্টক শূন্য বা তার বেশি হতে হবে।');
            $existing['title'] = textValue($body,'title',$existing['title']);
            $existing['price'] = $price;
            $existing['originalPrice'] = $original !== false && $original > $price ? $original : null;
            $existing['stock'] = $stock;
            $existing['updatedAt'] = nowIso();
            $store['watches'][$index] = $existing;
            return ['status'=>200,'payload'=>['watch'=>$existing]];
        }

        if ($method === 'GET' && $action === 'orders') {
            if ($user['role'] === 'owner') return ['status'=>200,'payload'=>['orders'=>$store['orders']]];
            $orders = [];
            foreach ($store['orders'] as $order) {
                $ownItems = array_values(array_filter($order['items'], fn($item) => $item['vendorId'] === ($user['vendorId'] ?? null)));
                if ($ownItems) {
                    $copy = $order;
                    $copy['items'] = $ownItems;
                    $copy['subtotal'] = array_sum(array_column($ownItems, 'lineTotal'));
                    $orders[] = $copy;
                }
            }
            return ['status'=>200,'payload'=>['orders'=>$orders]];
        }

        if ($method === 'PATCH' && $action === 'order-status') {
            foreach ($store['orders'] as &$order) {
                if ($order['id'] !== $id) continue;
                $belongs = $user['role'] === 'owner' || count(array_filter($order['items'], fn($item) => $item['vendorId'] === ($user['vendorId'] ?? null))) > 0;
                if (!$belongs) throw new ApiError('এই অর্ডারটি পরিবর্তনের অনুমতি নেই।', 403);
                if (!in_array($body['status'] ?? '', ORDER_STATUSES, true)) throw new ApiError('অবৈধ স্ট্যাটাস।');
                $order['status'] = $body['status'];
                $updated = $order;
                unset($order);
                return ['status'=>200,'payload'=>['order'=>$updated]];
            }
            unset($order);
            throw new ApiError('অর্ডারটি পাওয়া যায়নি।', 404);
        }

        if ($method === 'PATCH' && $action === 'settings') {
            requireOwner($user);
            $dhaka = filter_var($body['dhakaDeliveryCharge'] ?? $store['settings']['dhakaDeliveryCharge'], FILTER_VALIDATE_INT);
            $outside = filter_var($body['outsideDhakaDeliveryCharge'] ?? $store['settings']['outsideDhakaDeliveryCharge'], FILTER_VALIDATE_INT);
            if ($dhaka === false || $outside === false || $dhaka < 0 || $outside < 0) throw new ApiError('ডেলিভারি চার্জ শূন্য বা তার বেশি হতে হবে।');
            $store['settings']['whatsappNumber'] = cleanPhone(textValue($body,'whatsappNumber',$store['settings']['whatsappNumber']));
            $store['settings']['dhakaDeliveryCharge'] = $dhaka;
            $store['settings']['outsideDhakaDeliveryCharge'] = $outside;
            return ['status'=>200,'payload'=>['settings'=>$store['settings']]];
        }

        if ($method === 'PATCH' && $action === 'verify-vendor') {
            requireOwner($user);
            foreach ($store['vendors'] as &$vendor) {
                if ($vendor['id'] === $id) {
                    $vendor['verified'] = !$vendor['verified'];
                    $updated = $vendor;
                    unset($vendor);
                    return ['status'=>200,'payload'=>['vendor'=>$updated]];
                }
            }
            unset($vendor);
            throw new ApiError('ভেন্ডর পাওয়া যায়নি।', 404);
        }

        throw new ApiError('অনুরোধটি পাওয়া যায়নি।', 404);
    });

    respond($response['payload'], $response['status']);
}

try {
    handleRequest();
} catch (ApiError $error) {
    respond(['error'=>$error->getMessage()], $error->status);
} catch (Throwable $error) {
    error_log('GhoriHat API error: ' . $error->getMessage());
    respond(['error'=>'সার্ভারে সমস্যা হয়েছে। অনুগ্রহ করে পরে আবার চেষ্টা করুন।'], 500);
}
