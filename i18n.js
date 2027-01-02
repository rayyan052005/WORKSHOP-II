/**
 * UniFood 4-Language Internationalization Engine
 * Supported languages: English (en), Bahasa Melayu (ms), Tamil (ta), Mandarin (zh)
 * Automatically translates static HTML, placeholders, select options, and dynamic JS-rendered UI.
 */
(function () {
    const STORAGE_KEY = 'unifood_lang';
    const SUPPORTED = ['en', 'ms', 'ta', 'zh'];

    const DICT = {
        // ===== NAVIGATION & SIDEBAR =====
        'UTeM Campus Dining': {
            ms: 'Makanan Kampus UTeM',
            ta: 'UTeM வளாக உணவு',
            zh: 'UTeM 校园餐饮'
        },
        'Admin dashboard': {
            ms: 'Papan Pemuka Admin',
            ta: 'நிர்வாக பலகை',
            zh: '管理员控制台'
        },
        'Browse food': {
            ms: 'Teroka makanan',
            ta: 'உணவுகளைப் பார்க்க',
            zh: '浏览美食'
        },
        'Campus map': {
            ms: 'Peta kampus',
            ta: 'வளாக வரைபடம்',
            zh: '校园地图'
        },
        'My orders': {
            ms: 'Pesanan saya',
            ta: 'எனது ஆர்டர்கள்',
            zh: '我的订单'
        },
        'Saved': {
            ms: 'Disimpan',
            ta: 'சேமித்தவை',
            zh: '已收藏'
        },
        'Vendor portal': {
            ms: 'Portal peniaga',
            ta: 'விற்பனையாளர் பக்கம்',
            zh: '商家中心'
        },
        'Rider portal': {
            ms: 'Portal penghantar',
            ta: 'டெலிவரி பக்கம்',
            zh: '骑手中心'
        },
        'E-Wallet': {
            ms: 'E-Dompet',
            ta: 'மின்-பணப்பை',
            zh: '电子钱包'
        },
        'Wallet': {
            ms: 'Dompet',
            ta: 'பணப்பை',
            zh: '钱包'
        },
        'Pickup': {
            ms: 'Ambil Sendiri',
            ta: 'சுய எடுத்துக்கொள்ளல்',
            zh: '自取'
        },
        'Delivery': {
            ms: 'Penghantaran',
            ta: 'டெலிவரி',
            zh: '配送'
        },
        'Bring your own container': {
            ms: 'Bawa bekas sendiri',
            ta: 'சொந்தப் பாத்திரம் கொண்டு வாருங்கள்',
            zh: '自带环保餐盒'
        },
        'Use a reusable container at self-pickup to get RM 0.50 off your order.': {
            ms: 'Guna bekas guna semula semasa ambil sendiri untuk diskaun RM 0.50.',
            ta: 'சுய எடுத்துக்கொள்ளலில் மறுபயன்பாட்டுப் பாத்திரம் கொண்டு வந்தால் RM 0.50 தள்ளுபடி.',
            zh: '自取时携带环保餐盒，即可立减 RM 0.50。'
        },
        'RM 0.50 discount · Pickup only': {
            ms: 'Diskaun RM 0.50 · Ambil sendiri sahaja',
            ta: 'RM 0.50 தள்ளுபடி · சுய எடுப்பு மட்டும்',
            zh: '立减 RM 0.50 · 仅限自取'
        },
        'Pickup only': { ms: 'Ambil sendiri sahaja', ta: 'சுய எடுப்பு மட்டும்', zh: '仅限自取' },
        'Print receipt': { ms: 'Cetak resit', ta: 'ரசீது அச்சிடு', zh: '打印收据' },
        'Sales analytics': { ms: 'Analisis jualan', ta: 'விற்பனை பகுப்பாய்வு', zh: '销售分析' },
        'Off': { ms: 'Tutup', ta: 'நிறுத்தம்', zh: '关闭' },
        'Active (-RM 0.50)': { ms: 'Aktif (-RM 0.50)', ta: 'செயலில் (-RM 0.50)', zh: '已启用 (-RM 0.50)' },
        'Edit': { ms: 'Sunting', ta: 'திருத்து', zh: '编辑' },
        'Administrator': { ms: 'Pentadbir', ta: 'நிர்வாகி', zh: '管理员' },
        'Student': { ms: 'Pelajar', ta: 'மாணவர்', zh: '学生' },
        'Campus Runner': { ms: 'Penghantar Kampus', ta: 'வளாக ரன்னர்', zh: '校园骑手' },
        'Admin': { ms: 'Admin', ta: 'நிர்வாகி', zh: '管理' },

        // ===== EXPLORE / INDEX PAGE =====
        'Order campus food': {
            ms: 'Pesan makanan kampus',
            ta: 'வளாக உணவு ஆர்டர்',
            zh: '点购校园美食'
        },
        'Pick up between classes or request student runner delivery across UTeM.': {
            ms: 'Ambil antara waktu kuliah atau guna penghantaran pelajar di seluruh UTeM.',
            ta: 'வகுப்புகளுக்கு இடையே எடுக்கலாம் அல்லது UTeM முழுவதும் டெலிவரி பெறலாம்.',
            zh: '课间快捷自取，或由 UTeM 校园骑手直接送到您的宿舍与学院。'
        },
        'Campus cafe map': {
            ms: 'Peta kafeteria kampus',
            ta: 'வளாக உணவக வரைபடம்',
            zh: '校园食堂地图'
        },
        'How it works': {
            ms: 'Cara ia berfungsi',
            ta: 'எப்படி செயல்படுகிறது',
            zh: '使用指南'
        },
        'Self-pickup & campus delivery': {
            ms: 'Ambil sendiri & penghantaran kampus',
            ta: 'சுய எடுத்துக்கொள்ளல் & வளாக டெலிவரி',
            zh: '自取与校园配送'
        },
        'Skip the cafeteria queue': {
            ms: 'Elak beratur panjang di kafeteria',
            ta: 'உணவக வரிசையைத் தவிர்க்கவும்',
            zh: '告别食堂排长队'
        },
        'between classes.': {
            ms: 'antara waktu kuliah.',
            ta: 'வகுப்புகளுக்கு இடையே.',
            zh: '课间轻松享美食。'
        },
        'Order ahead from verified UTeM stalls and collect at the counter, or have a student runner deliver to your faculty or residential college.': {
            ms: 'Pesan awal dari gerai UTeM yang disahkan dan ambil di kaunter, atau minta penghantar pelajar hantar ke fakulti atau kolej kediaman anda.',
            ta: 'அங்கீகரிக்கப்பட்ட UTeM கடைகளில் முன்கூட்டியே ஆர்டர் செய்து பெற்றுக்கொள்ளுங்கள் அல்லது மாணவர் டெலிவரி பெறுங்கள்.',
            zh: '提前向 UTeM 认证档口下单到柜台取餐，或由学生骑手送至您的学院或宿舍。'
        },
        'Browse menu': {
            ms: 'Lihat menu',
            ta: 'மெனுவைப் பார்க்க',
            zh: '浏览菜单'
        },
        'Campus Service Rates': {
            ms: 'Kadar Perkhidmatan Kampus',
            ta: 'வளாக சேவை கட்டணங்கள்',
            zh: '校园服务费用'
        },
        'Self-pickup': { ms: 'Ambil sendiri', ta: 'சுய எடுப்பு', zh: '到店自取' },
        'Complimentary': { ms: 'Percuma', ta: 'இலவசம்', zh: '免费' },
        'Campus runner': { ms: 'Penghantar kampus', ta: 'வளாக ரன்னர்', zh: '校园骑手' },
        'From RM 2.00': { ms: 'Dari RM 2.00', ta: 'RM 2.00 முதல்', zh: 'RM 2.00 起' },
        'Own container (Pickup)': { ms: 'Bekas sendiri (Ambil sendiri)', ta: 'சொந்தப் பாத்திரம் (சுய எடுப்பு)', zh: '自带餐盒（仅限自取）' },
        'UTeM Kampus Induk · Cafe Map': {
            ms: 'UTeM Kampus Induk · Peta Kafeteria',
            ta: 'UTeM முதன்மை வளாகம் · உணவக வரைபடம்',
            zh: 'UTeM 主校区 · 食堂地图'
        },
        'Select a cafeteria below to inspect stalls, hours, and campus location.': {
            ms: 'Pilih kafeteria di bawah untuk melihat gerai, waktu operasi dan lokasi.',
            ta: 'கடைகள், நேரம் மற்றும் இடத்தைப் பார்க்க கீழே உள்ள உணவகத்தைத் தேர்ந்தெடுக்கவும்.',
            zh: '点击下方食堂查看档口、营业时间与位置。'
        },
        'Satellite': { ms: 'Satelit', ta: 'செயற்கைக்கோள்', zh: '卫星图' },
        'Layout': { ms: 'Pelan', ta: 'வரைபடம்', zh: '平面图' },
        'Google Maps ↗': { ms: 'Google Maps ↗', ta: 'கூகுள் மேப்ஸ் ↗', zh: '谷歌地图 ↗' },
        'All (8)': { ms: 'Semua (8)', ta: 'அனைத்தும் (8)', zh: '全部 (8)' },
        'Residential': { ms: 'Kolej Kediaman', ta: 'விடுதிகள்', zh: '宿舍区' },
        'Faculties': { ms: 'Fakulti', ta: 'பீடங்கள்', zh: '学院区' },
        'Cafes & Library': { ms: 'Kafe & Perpustakaan', ta: 'கஃபே & நூலகம்', zh: '咖啡馆与图书馆' },
        'Hours': { ms: 'Waktu Operasi', ta: 'நேரம்', zh: '营业时间' },
        'Walk time': { ms: 'Masa Jalan', ta: 'நடை நேரம்', zh: '步行时间' },
        'Stalls': { ms: 'Gerai', ta: 'கடைகள்', zh: '档口' },
        'Stalls:': { ms: 'Gerai:', ta: 'கடைகள்:', zh: '档口：' },
        'Verified': { ms: 'Disahkan', ta: 'சரிபார்க்கப்பட்டது', zh: '已认证' },
        'Popular here:': { ms: 'Pilihan popular:', ta: 'பிரபலமானது:', zh: '人气推荐：' },
        'Order from this cafe': { ms: 'Pesan dari kafe ini', ta: 'இங்கிருந்து ஆர்டர் செய்க', zh: '在此食堂下单' },
        'View menu': { ms: 'Lihat menu', ta: 'மெனு பார்க்க', zh: '查看菜单' },
        'Search dishes or stalls...': {
            ms: 'Cari hidangan atau gerai...',
            ta: 'உணவுகள் அல்லது கடைகளைத் தேடுங்கள்...',
            zh: '搜索菜品或档口...'
        },
        'Popular first': { ms: 'Paling popular', ta: 'பிரபலமானவை', zh: '人气优先' },
        'Price: Low to High': { ms: 'Harga: Rendah ke Tinggi', ta: 'விலை: குறைவிலிருந்து அதிகம்', zh: '价格：从低到高' },
        'Price: High to Low': { ms: 'Harga: Tinggi ke Rendah', ta: 'விலை: அதிகத்திலிருந்து குறைவு', zh: '价格：从高到低' },
        'Fastest pickup': { ms: 'Paling pantas', ta: 'விரைவான தயாரிப்பு', zh: '最快出餐' },
        'Highest rated': { ms: 'Penilaian tertinggi', ta: 'அதிக மதிப்பீடு', zh: '评分最高' },
        'All stalls': { ms: 'Semua gerai', ta: 'அனைத்து கடைகள்', zh: '全部档口' },
        'All food': { ms: 'Semua makanan', ta: 'அனைத்து உணவுகள்', zh: '全部美食' },
        'Local': { ms: 'Tempatan', ta: 'உள்ளூர்', zh: '本地风味' },
        'Western': { ms: 'Barat', ta: 'மேற்கத்திய', zh: '西餐' },
        'Healthy': { ms: 'Sihat', ta: 'ஆரோக்கியமான', zh: '健康轻食' },
        'Drinks': { ms: 'Minuman', ta: 'பானங்கள்', zh: '饮品' },
        'Snacks': { ms: 'Snek', ta: 'சிற்றுண்டிகள்', zh: '小吃烘焙' },
        'Menu': { ms: 'Menu', ta: 'மெனு', zh: '精选菜单' },
        'Reset filters': { ms: 'Set semula penapis', ta: 'வடிகட்டியை மீட்டமை', zh: '重置筛选' },
        '+ Add': { ms: '+ Tambah', ta: '+ சேர்', zh: '+ 加入' },
        'Review': { ms: 'Ulasan', ta: 'மதிப்பீடு', zh: '评价' },
        'Sold out': { ms: 'Habis dijual', ta: 'விற்றுத் தீர்ந்தது', zh: '已售罄' },
        'Add to bag': { ms: 'Tambah ke beg', ta: 'பையில் சேர்', zh: '加入购物袋' },
        'Write a review': { ms: 'Tulis ulasan', ta: 'மதிப்பீடு எழுதுக', zh: '写评价' },
        'Order & receive to review': { ms: 'Terima pesanan untuk mengulas', ta: 'டெலிவரிக்குப் பின் மதிப்பிடலாம்', zh: '收货后可评价' },

        // ===== BAG DRAWER & CHECKOUT =====
        'Your bag': { ms: 'Beg anda', ta: 'உங்கள் பை', zh: '您的购物袋' },
        'Self Pickup (Free)': { ms: 'Ambil Sendiri (Percuma)', ta: 'சுய எடுப்பு (இலவசம்)', zh: '到店自取 (免费)' },
        'Delivery (+RM 2.00)': { ms: 'Penghantaran (+RM 2.00)', ta: 'டெலிவரி (+RM 2.00)', zh: '校园配送 (+RM 2.00)' },
        'Choose your pickup time:': { ms: 'Pilih masa pengambilan:', ta: 'எடுக்கும் நேரத்தைத் தேர்ந்தெடுக்கவும்:', zh: '选择自取时间：' },
        'Select drop-off location:': { ms: 'Pilih lokasi penghantaran:', ta: 'டெலிவரி இடத்தைத் தேர்ந்தெடுக்கவும்:', zh: '选择送达地点：' },
        'Room, floor, or landmark note...': { ms: 'Nota bilik, tingkat atau mercu tanda...', ta: 'அறை, தளம் அல்லது அடையாளக் குறிப்பு...', zh: '房间号、楼层或地标备注...' },
        'Bring my own container': { ms: 'Bawa bekas sendiri', ta: 'சொந்தப் பாத்திரம் கொண்டு வருகிறேன்', zh: '我将自带环保餐盒' },
        'Promo code': { ms: 'Kod promosi', ta: 'சலுகைக் குறியீடு', zh: '优惠码' },
        'Enter code (e.g. MIRUL2)': { ms: 'Masukkan kod (cth. MIRUL2)', ta: 'குறியீட்டை உள்ளிடவும் (எ.கா. MIRUL2)', zh: '输入优惠码（如 MIRUL2）' },
        'Apply': { ms: 'Guna', ta: 'பயன்படுத்து', zh: '使用' },
        'Remove': { ms: 'Buang', ta: 'நீக்கு', zh: '移除' },
        'Subtotal': { ms: 'Subjumlah', ta: 'கூட்டுத்தொகை', zh: '小计' },
        'Own container discount': { ms: 'Diskaun bekas sendiri', ta: 'சொந்தப் பாத்திர தள்ளுபடி', zh: '自带餐盒优惠' },
        'Promo discount': { ms: 'Diskaun promosi', ta: 'சலுகைத் தள்ளுபடி', zh: '优惠券折扣' },
        'Self-pickup fee': { ms: 'Caj ambil sendiri', ta: 'சுய எடுப்பு கட்டணம்', zh: '自取费用' },
        'Campus delivery fee': { ms: 'Caj penghantaran kampus', ta: 'வளாக டெலிவரி கட்டணம்', zh: '校园配送费' },
        'Free': { ms: 'Percuma', ta: 'இலவசம்', zh: '免费' },
        'Total': { ms: 'Jumlah', ta: 'மொத்தம்', zh: '总计' },
        'UniFood E-Wallet': { ms: 'E-Dompet UniFood', ta: 'UniFood மின்-பணப்பை', zh: 'UniFood 电子钱包' },
        'Top up': { ms: 'Tambah nilai', ta: 'பணம் சேர்', zh: '充值' },
        'Pay with E-Wallet': { ms: 'Bayar dengan E-Dompet', ta: 'மின்-பணப்பையில் செலுத்துக', zh: '电子钱包支付' },
        'Place pickup order': { ms: 'Buat pesanan ambil sendiri', ta: 'சுய எடுப்பு ஆர்டர் செய்க', zh: '提交自取订单' },
        'Place delivery order': { ms: 'Buat pesanan penghantaran', ta: 'டெலிவரி ஆர்டர் செய்க', zh: '提交配送订单' },
        'Your bag is empty': { ms: 'Beg anda kosong', ta: 'உங்கள் பை காலியாக உள்ளது', zh: '您的购物袋是空的' },
        'Add dishes from the menu for self-pickup or campus delivery.': {
            ms: 'Tambah hidangan dari menu untuk ambil sendiri atau penghantaran kampus.',
            ta: 'மெனுவிலிருந்து உணவுகளைத் தேர்ந்தெடுத்து சேர்க்கவும்.',
            zh: '从菜单中添加餐品以选择自取或校园配送。'
        },

        // ===== MODALS (WALLET, PROFILE, CHAT, REVIEW) =====
        'Account balance & transactions': { ms: 'Baki akaun & transaksi', ta: 'கணக்கு இருப்பு & பரிவர்த்தனைகள்', zh: '账户余额与交易记录' },
        'Available balance': { ms: 'Baki tersedia', ta: 'கிடைக்கும் இருப்பு', zh: '可用余额' },
        'Add funds': { ms: 'Tambah dana', ta: 'பணம் சேர்க்கவும்', zh: '快速充值' },
        'Custom amount (RM)': { ms: 'Jumlah lain (RM)', ta: 'தொகை (RM)', zh: '自定义金额 (RM)' },
        'Recent transactions': { ms: 'Transaksi terkini', ta: 'சமீபத்திய பரிவர்த்தனைகள்', zh: '近期交易' },
        'Refresh': { ms: 'Muat semula', ta: 'புதுப்பி', zh: '刷新' },
        'Edit profile': { ms: 'Sunting profil', ta: 'சுயவிவரத்தைத் திருத்து', zh: '编辑资料' },
        'Update your account details and photo': { ms: 'Kemas kini maklumat akaun dan foto anda', ta: 'உங்கள் கணக்கு விவரம் மற்றும் படத்தைப் புதுப்பிக்கவும்', zh: '更新您的账户信息与头像' },
        'Upload photo': { ms: 'Muat naik foto', ta: 'படம் பதிவேற்று', zh: '上传头像' },
        'Full name': { ms: 'Nama penuh', ta: 'முழுப் பெயர்', zh: '全名' },
        'Email': { ms: 'E-mel', ta: 'மின்னஞ்சல்', zh: '电子邮箱' },
        'Phone number': { ms: 'Nombor telefon', ta: 'தொலைபேசி எண்', zh: '手机号码' },
        'Stall / Cafe name': { ms: 'Nama gerai / kafe', ta: 'கடை / கஃபே பெயர்', zh: '档口 / 店铺名称' },
        'Vehicle & plate number': { ms: 'Kenderaan & nombor plat', ta: 'வாகனம் & பதிவு எண்', zh: '车辆与车牌号' },
        'Campus location': { ms: 'Lokasi kampus', ta: 'வளாக இடம்', zh: '校区位置' },
        'Cancel': { ms: 'Batal', ta: 'ரத்து செய்', zh: '取消' },
        'Save changes': { ms: 'Simpan perubahan', ta: 'மாற்றங்களைச் சேமி', zh: '保存更改' },
        'Order chat': { ms: 'Sembang pesanan', ta: 'ஆர்டர் அரட்டை', zh: '订单聊天' },
        'Delivery conversation': { ms: 'Perbualan penghantaran', ta: 'டெலிவரி உரையாடல்', zh: '配送即时沟通' },
        'Write a message...': { ms: 'Tulis mesej...', ta: 'செய்தி எழுதுங்கள்...', zh: '输入消息...' },
        'Send': { ms: 'Hantar', ta: 'அனுப்பு', zh: '发送' },
        'Leave a review': { ms: 'Beri ulasan', ta: 'மதிப்பீடு வழங்கவும்', zh: '发表评价' },
        'Dish / Menu': { ms: 'Hidangan / Menu', ta: 'உணவு / மெனு', zh: '菜品 / 菜单' },
        'Select delivered dish': { ms: 'Pilih hidangan yang diterima', ta: 'பெறப்பட்ட உணவைத் தேர்ந்தெடுக்கவும்', zh: '选择已送达的菜品' },
        'Select delivered campus runner': { ms: 'Pilih penghantar kampus', ta: 'டெலிவரி ரன்னரைத் தேர்ந்தெடுக்கவும்', zh: '选择配送骑手' },
        'Rating': { ms: 'Penilaian', ta: 'மதிப்பீடு', zh: '星级评分' },
        'Comment (optional)': { ms: 'Ulasan (pilihan)', ta: 'கருத்து (விருப்பம்)', zh: '评价内容（选填）' },
        'Share notes on food quality, portion, or delivery speed...': {
            ms: 'Kongsi komen tentang kualiti makanan, saiz hidangan atau kelajuan penghantaran...',
            ta: 'உணவு தரம், அளவு அல்லது டெலிவரி வேகம் குறித்த கருத்தைப் பகிரவும்...',
            zh: '分享您对口味、份量或配送速度的体验...'
        },
        'Submit review': { ms: 'Hantar ulasan', ta: 'மதிப்பீட்டைச் சமர்ப்பி', zh: '提交评价' },
        'Reviews are only available after your order has been delivered. Once your order is marked delivered, eligible dishes and runners will appear here.': {
            ms: 'Ulasan hanya dibenarkan selepas pesanan anda dihantar. Setelah pesanan ditanda dihantar, hidangan dan penghantar yang layak akan dipaparkan di sini.',
            ta: 'உங்கள் ஆர்டர் டெலிவரி செய்யப்பட்ட பிறகே மதிப்பீடு வழங்க முடியும். டெலிவரி முடிந்ததும் தகுதியான உணவுகளும் ரன்னர்களும் இங்கே தோன்றும்.',
            zh: '仅在订单送达后才可进行评价。订单完成配送后，可评价的菜品和骑手将显示在这里。'
        },

        // ===== ORDERS & FAVORITES =====
        'Review delivered orders': { ms: 'Ulas pesanan diterima', ta: 'பெற்ற ஆர்டர்களை மதிப்பிடு', zh: '评价已送达订单' },
        '← Back to menu': { ms: '← Kembali ke menu', ta: '← மெனுவிற்குத் திரும்பு', zh: '← 返回菜单' },
        'Saved meals': { ms: 'Makanan disimpan', ta: 'சேமித்த உணவுகள்', zh: '已收藏美食' },
        'Meals you bookmarked for quick reordering.': { ms: 'Hidangan yang anda simpan untuk pesanan semula pantas.', ta: 'விரைவாக மீண்டும் ஆர்டர் செய்ய சேமித்த உணவுகள்.', zh: '您收藏的餐品，方便快速再次下单。' },
        '← Browse menu': { ms: '← Lihat menu', ta: '← மெனுவைப் பார்க்க', zh: '← 浏览菜单' },
        'No orders yet': { ms: 'Tiada pesanan lagi', ta: 'இன்னும் ஆர்டர்கள் இல்லை', zh: '暂无订单' },
        'No saved meals yet': { ms: 'Tiada makanan disimpan lagi', ta: 'சேமித்த உணவுகள் இல்லை', zh: '暂无收藏餐品' },
        'Chat with rider': { ms: 'Sembang penghantar', ta: 'ரன்னருடன் அரட்டை', zh: '联系骑手' },
        'Rate dish': { ms: 'Nilai hidangan', ta: 'உணவை மதிப்பிடு', zh: '评价菜品' },
        'Rate rider': { ms: 'Nilai penghantar', ta: 'ரன்னரை மதிப்பிடு', zh: '评价骑手' },
        'Reviews unlock after delivery': { ms: 'Ulasan dibuka selepas dihantar', ta: 'டெலிவரிக்குப் பின் மதிப்பிடலாம்', zh: '送达后解锁评价' },
        'Confirm delivered': { ms: 'Sahkan diterima', ta: 'பெற்றதை உறுதிசெய்', zh: '确认收货' },
        'Confirm picked up': { ms: 'Sahkan diambil', ta: 'எடுத்ததை உறுதிசெய்', zh: '确认已取餐' },
        'Reorder': { ms: 'Pesan semula', ta: 'மீண்டும் ஆர்டர்', zh: '再来一单' },

        // ===== LOGIN / REGISTER / OTP =====
        'Order ahead from campus stalls,': {
            ms: 'Pesan awal dari gerai kampus,',
            ta: 'வளாக கடைகளில் முன்கூட்டியே ஆர்டர் செய்து,',
            zh: '提前向校园档口下单，'
        },
        'skip the lunch rush.': {
            ms: 'elak kesesakan waktu makan.',
            ta: 'மதிய உணவு வரிசையைத் தவிர்க்கவும்.',
            zh: '告别午间排队烦恼。'
        },
        'Browse verified cafes across Kampus Induk, pay with your campus E-Wallet, and choose self-pickup or student runner delivery.': {
            ms: 'Layari kafeteria disahkan di seluruh Kampus Induk, bayar dengan E-Dompet kampus, dan pilih ambil sendiri atau penghantaran pelajar.',
            ta: 'முதன்மை வளாகத்தின் அங்கீகரிக்கப்பட்ட உணவகங்களைப் பார்த்து, மின்-பணப்பையில் செலுத்தி சுய எடுப்பு அல்லது டெலிவரி பெறுங்கள்.',
            zh: '浏览主校区认证食堂，使用校园电子钱包快捷支付，自由选择自取或学生骑手配送。'
        },
        '7 Campus Cafes': { ms: '8 Kafe Kampus', ta: '8 வளாக உணவகங்கள்', zh: '8 家校园食堂' },
        'Self-Pickup Free': { ms: 'Ambil Sendiri Percuma', ta: 'சுய எடுப்பு இலவசம்', zh: '自取免配送费' },
        'From RM 2.00': { ms: 'Dari RM 2.00', ta: 'RM 2.00 முதல்', zh: '配送费 RM 2.00 起' },
        'Distance-based UTeM delivery': { ms: 'Penghantaran UTeM ikut jarak', ta: 'தூர அடிப்படையில் UTeM டெலிவரி', zh: '按距离计费的 UTeM 校园配送' },
        'UniFood Account': { ms: 'Akaun UniFood', ta: 'UniFood கணக்கு', zh: 'UniFood 账户' },
        'Sign in': { ms: 'Log masuk', ta: 'உள்நுழைக', zh: '登录' },
        'Create account': { ms: 'Daftar akaun', ta: 'கணக்கு உருவாக்கு', zh: '注册账号' },
        'Create an account': { ms: 'Daftar akaun baharu', ta: 'புதிய கணக்கு உருவாக்கு', zh: '创建新账号' },
        'Order food, manage your stall, or deliver across campus.': {
            ms: 'Pesan makanan, urus gerai anda, atau hantar pesanan di sekitar kampus.',
            ta: 'உணவு ஆர்டர் செய்ய, கடையை நிர்வகிக்க அல்லது டெலிவரி செய்ய உள்நுழையவும்.',
            zh: '点餐、管理您的档口，或成为校园骑手接单配送。'
        },
        'Demo accounts': { ms: 'Akaun demo', ta: 'மாதிரி கணக்குகள்', zh: '演示账号' },
        'Email address': { ms: 'Alamat e-mel', ta: 'மின்னஞ்சல் முகவரி', zh: '电子邮箱' },
        'Password': { ms: 'Kata laluan', ta: 'கடவுச்சொல்', zh: '密码' },
        'Enter your password': { ms: 'Masukkan kata laluan anda', ta: 'உங்கள் கடவுச்சொல்லை உள்ளிடவும்', zh: '请输入密码' },
        'Show': { ms: 'Tunjuk', ta: 'காட்டு', zh: '显示' },
        'Hide': { ms: 'Sembunyi', ta: 'மறை', zh: '隐藏' },
        'New to UniFood?': { ms: 'Baru di UniFood?', ta: 'UniFood-க்கு புதியவரா?', zh: '还没有账号？' },
        'Already have an account?': { ms: 'Sudah ada akaun?', ta: 'ஏற்கனவே கணக்கு உள்ளதா?', zh: '已有账号？' },
        'Register as a customer, stall vendor, or campus rider.': {
            ms: 'Daftar sebagai pelanggan, peniaga gerai, atau penghantar kampus.',
            ta: 'வாடிக்கையாளர், கடை விற்பனையாளர் அல்லது வளாக ரன்னராக பதிவு செய்யவும்.',
            zh: '注册成为顾客、档口商家或校园骑手。'
        },
        'Account type': { ms: 'Jenis akaun', ta: 'கணக்கு வகை', zh: '账户类型' },
        'Customer': { ms: 'Pelanggan', ta: 'வாடிக்கையாளர்', zh: '顾客' },
        'Order meals': { ms: 'Pesan makanan', ta: 'உணவு ஆர்டர்', zh: '点购美食' },
        'Vendor': { ms: 'Peniaga', ta: 'விற்பனையாளர்', zh: '商家' },
        'Run a stall': { ms: 'Urus gerai', ta: 'கடை நடத்துக', zh: '经营档口' },
        'Rider': { ms: 'Penghantar', ta: 'ரன்னர்', zh: '骑手' },
        'Deliver orders': { ms: 'Hantar pesanan', ta: 'ஆர்டர் டெலிவரி', zh: '配送订单' },
        'Password (min. 6 characters)': { ms: 'Kata laluan (min. 6 aksara)', ta: 'கடவுச்சொல் (குறைந்தது 6 எழுத்துகள்)', zh: '密码（至少 6 位）' },
        'Send verification code': { ms: 'Hantar kod pengesahan', ta: 'சரிபார்ப்புக் குறியீட்டை அனுப்பு', zh: '发送验证码' },
        'Verify your email': { ms: 'Sahkan e-mel anda', ta: 'உங்கள் மின்னஞ்சலைச் சரிபார்க்கவும்', zh: '验证您的电子邮箱' },
        '6-digit verification code': { ms: 'Kod pengesahan 6 digit', ta: '6 இலக்க சரிபார்ப்புக் குறியீடு', zh: '6 位数字验证码' },
        'Verify & activate account': { ms: 'Sahkan & aktifkan akaun', ta: 'சரிபார்த்து கணக்கை இயக்கு', zh: '验证并激活账号' },
        'Resend code': { ms: 'Hantar semula kod', ta: 'குறியீட்டை மீண்டும் அனுப்பு', zh: '重新发送验证码' },
        '← Change email': { ms: '← Tukar e-mel', ta: '← மின்னஞ்சலை மாற்று', zh: '← 更改邮箱' },

        // ===== VENDOR, RIDER & ADMIN PORTALS =====
        'Vendor Portal': { ms: 'Portal Peniaga', ta: 'விற்பனையாளர் பக்கம்', zh: '商家管理中心' },
        '+ Add dish': { ms: '+ Tambah menu', ta: '+ உணவு சேர்', zh: '+ 添加菜品' },
        'Open · Accepting orders': { ms: 'Buka · Menerima pesanan', ta: 'திறந்துள்ளது · ஆர்டர் ஏற்கப்படும்', zh: '营业中 · 接单中' },
        'Vendor E-Wallet': { ms: 'E-Dompet Peniaga', ta: 'விற்பனையாளர் பணப்பை', zh: '商家电子钱包' },
        'Kitchen queue': { ms: 'Giliran dapur', ta: 'சமையலறை வரிசை', zh: '后厨队列' },
        'Active orders': { ms: 'Pesanan aktif', ta: 'நடப்பு ஆர்டர்கள்', zh: '进行中订单' },
        'Deliveries': { ms: 'Penghantaran', ta: 'டெலிவரிகள்', zh: '配送单数' },
        'Runner deliveries': { ms: 'Penghantaran runner', ta: 'ரன்னர் டெலிவரிகள்', zh: '骑手配送订单' },
        'Customer rating': { ms: 'Penilaian pelanggan', ta: 'வாடிக்கையாளர் மதிப்பீடு', zh: '顾客评分' },
        'Orders': { ms: 'Pesanan', ta: 'ஆர்டர்கள்', zh: '订单管理' },
        'Promos': { ms: 'Promosi', ta: 'சலுகைகள்', zh: '优惠活动' },
        'Reviews': { ms: 'Ulasan', ta: 'மதிப்பீடுகள்', zh: '顾客评价' },
        'All': { ms: 'Semua', ta: 'அனைத்தும்', zh: '全部' },
        'Preparing': { ms: 'Sedang dimasak', ta: 'தயாராகிறது', zh: '备餐中' },
        'Ready': { ms: 'Sedia', ta: 'தயார்', zh: '已备好' },
        'Completed': { ms: 'Selesai', ta: 'முடிந்தது', zh: '已完成' },
        'Stall menu': { ms: 'Menu gerai', ta: 'கடை மெனு', zh: '档口菜单' },
        'Create stall promo': { ms: 'Cipta promosi gerai', ta: 'கடை சலுகை உருவாக்கு', zh: '创建档口优惠' },
        'Publish promo': { ms: 'Terbitkan promosi', ta: 'சலுகையை வெளியிடு', zh: '发布优惠' },
        'Customer reviews': { ms: 'Ulasan pelanggan', ta: 'வாடிக்கையாளர் மதிப்பீடுகள்', zh: '顾客评价' },
        'Change photo': { ms: 'Tukar foto', ta: 'படம் மாற்று', zh: '更换头像' },
        'On Duty': { ms: 'Bertugas', ta: 'பணியில்', zh: '接单中' },
        'Accepting delivery jobs': { ms: 'Menerima tugasan penghantaran', ta: 'டெலிவரி ஆர்டர்களை ஏற்கிறது', zh: '正在接收配送任务' },
        'Rider E-Wallet': { ms: 'E-Dompet Penghantar', ta: 'ரன்னர் மின்-பணப்பை', zh: '骑手电子钱包' },
        'In transit': { ms: 'Dalam perjalanan', ta: 'வழியில் உள்ளது', zh: '配送中' },
        'Active deliveries': { ms: 'Penghantaran aktif', ta: 'நடப்பு டெலிவரிகள்', zh: '当前配送' },
        'Available jobs': { ms: 'Tugasan tersedia', ta: 'கிடைக்கும் பணிகள்', zh: '待接订单' },
        'Available Jobs': { ms: 'Tugasan Tersedia', ta: 'கிடைக்கும் பணிகள்', zh: '待接单' },
        'Active Deliveries': { ms: 'Penghantaran Aktif', ta: 'நடப்பு டெலிவரிகள்', zh: '配送中' },
        'Ready for pickup': { ms: 'Sedia untuk diambil', ta: 'எடுக்கத் தயாராக உள்ளது', zh: '待取餐订单' },
        'Deliveries in progress': { ms: 'Penghantaran sedang berjalan', ta: 'நடைபெறும் டெலிவரிகள்', zh: '进行中的配送' },
        'Completed deliveries': { ms: 'Penghantaran selesai', ta: 'முடிந்த டெலிவரிகள்', zh: '已完成配送' },
        'System Administration': { ms: 'Pentadbiran Sistem', ta: 'அமைப்பு நிர்வாகம்', zh: '系统管理' },
        'Admin Dashboard': { ms: 'Papan Pemuka Admin', ta: 'நிர்வாக பலகை', zh: '管理员控制台' },
        'Manage users, vendor stalls, riders, menus, orders, E-Wallet balances, chats, and synced databases.': {
            ms: 'Urus pengguna, gerai peniaga, penghantar, menu, pesanan, baki E-Dompet, sembang dan pangkalan data terhubung.',
            ta: 'பயனர்கள், கடைகள், ரன்னர்கள், மெனுக்கள், ஆர்டர்கள், மின்-பணப்பைகள் மற்றும் தரவுத்தளங்களை நிர்வகிக்கவும்.',
            zh: '统一管理用户、商家档口、骑手、菜单、订单、电子钱包、聊天记录及多节点数据库同步。'
        },
        '+ Create account': { ms: '+ Cipta akaun', ta: '+ கணக்கு உருவாக்கு', zh: '+ 创建账号' },
        'Total order volume': { ms: 'Jumlah nilai pesanan', ta: 'மொத்த ஆர்டர் மதிப்பு', zh: '订单总金额' },
        'Total orders': { ms: 'Jumlah pesanan', ta: 'மொத்த ஆர்டர்கள்', zh: '总订单数' },
        'Vendor stalls': { ms: 'Gerai peniaga', ta: 'விற்பனைக் கடைகள்', zh: '入驻商家' },
        'Campus riders': { ms: 'Penghantar kampus', ta: 'வளாக ரன்னர்கள்', zh: '校园骑手' },
        'Total wallet balance': { ms: 'Jumlah baki dompet', ta: 'மொத்த பணப்பை இருப்பு', zh: '钱包总余额' },
        'Menus': { ms: 'Menu', ta: 'மெனுக்கள்', zh: '全部菜单' },
        'Users & Admins': { ms: 'Pengguna & Admin', ta: 'பயனர்கள் & நிர்வாகிகள்', zh: '用户与管理员' },
        'Vendors': { ms: 'Peniaga', ta: 'விற்பனையாளர்கள்', zh: '商家' },
        'Riders': { ms: 'Penghantar', ta: 'ரன்னர்கள்', zh: '骑手' },
        'E-Wallets': { ms: 'E-Dompet', ta: 'மின்-பணப்பைகள்', zh: '电子钱包' },
        'Order Chats': { ms: 'Sembang Pesanan', ta: 'ஆர்டர் அரட்டைகள்', zh: '订单聊天' },
        'Multi-DB Sync': { ms: 'Segerak Multi-DB', ta: 'தரவுத்தள ஒத்திசைவு', zh: '多库同步' },
        'Email & System': { ms: 'E-mel & Sistem', ta: 'மின்னஞ்சல் & அமைப்பு', zh: '邮件与系统' },
        'Close': { ms: 'Tutup', ta: 'மூடு', zh: '关闭' },
        'How UniFood works': { ms: 'Cara UniFood berfungsi', ta: 'UniFood எப்படி செயல்படுகிறது', zh: 'UniFood 使用说明' }
    };

    // Dynamic prefix/pattern translations (e.g. "Bag 2" -> "Beg 2" / "பை 2" / "购物袋 2")
    const PATTERNS = [
        {
            re: /^Bag (\d+)$/,
            ms: m => `Beg ${m[1]}`,
            ta: m => `பை ${m[1]}`,
            zh: m => `购物袋 ${m[1]}`
        },
        {
            re: /^✓ In bag \((\d+)\)$/,
            ms: m => `✓ Dalam beg (${m[1]})`,
            ta: m => `✓ பையில் (${m[1]})`,
            zh: m => `✓ 已加 (${m[1]})`
        },
        {
            re: /^(\d+) items? at (.+)\.$/,
            ms: m => `${m[1]} hidangan di ${m[2]}.`,
            ta: m => `${m[2]}-இல் ${m[1]} உணவுகள்.`,
            zh: m => `${m[2]} 共 ${m[1]} 款餐品。`
        },
        {
            re: /^(\d+) items? available for delivery\.$/,
            ms: m => `${m[1]} hidangan tersedia untuk penghantaran.`,
            ta: m => `டெலிவரிக்கு ${m[1]} உணவுகள் உள்ளன.`,
            zh: m => `共 ${m[1]} 款餐品支持配送。`
        },
        {
            re: /^Only (\d+) left$/,
            ms: m => `Tinggal ${m[1]} sahaja`,
            ta: m => `${m[1]} மட்டுமே உள்ளது`,
            zh: m => `仅剩 ${m[1]} 份`
        }
    ];

    function getCurrentLang() {
        let saved = localStorage.getItem(STORAGE_KEY) || '';
        if (!SUPPORTED.includes(saved)) {
            const cookieMatch = document.cookie.match(/(?:^|;\s*)unifood_lang=([a-z]{2})/);
            if (cookieMatch && SUPPORTED.includes(cookieMatch[1])) {
                saved = cookieMatch[1];
            } else {
                saved = 'en';
            }
        }
        return saved;
    }

    function translateString(raw, lang) {
        if (!raw || lang === 'en') return raw;
        const trimmed = raw.trim();
        if (!trimmed) return raw;

        if (DICT[trimmed] && DICT[trimmed][lang]) {
            const leading = raw.match(/^\s*/)[0];
            const trailing = raw.match(/\s*$/)[0];
            return leading + DICT[trimmed][lang] + trailing;
        }
        for (const p of PATTERNS) {
            const match = trimmed.match(p.re);
            if (match && p[lang]) {
                const leading = raw.match(/^\s*/)[0];
                const trailing = raw.match(/\s*$/)[0];
                return leading + p[lang](match) + trailing;
            }
        }
        return raw;
    }

    const origTextMap = new WeakMap();
    const origPlaceholderMap = new WeakMap();
    let isApplying = false;

    function translateNodeTree(root, lang) {
        if (!root) return;
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
            acceptNode(node) {
                const parent = node.parentElement;
                if (!parent) return NodeFilter.FILTER_REJECT;
                const tag = parent.tagName;
                if (tag === 'SCRIPT' || tag === 'STYLE' || tag === 'NOSCRIPT' || tag === 'CODE') {
                    return NodeFilter.FILTER_REJECT;
                }
                if (parent.closest && parent.closest('[data-no-i18n="true"]')) {
                    return NodeFilter.FILTER_REJECT;
                }
                return node.nodeValue && node.nodeValue.trim().length > 0
                    ? NodeFilter.FILTER_ACCEPT
                    : NodeFilter.FILTER_REJECT;
            }
        });

        let textNode;
        while ((textNode = walker.nextNode())) {
            if (!origTextMap.has(textNode)) {
                origTextMap.set(textNode, textNode.nodeValue);
            } else if (lang === 'en') {
                // Keep original English source text
            }
            const baseText = origTextMap.get(textNode);
            const nextText = (lang === 'en') ? baseText : translateString(baseText, lang);
            if (textNode.nodeValue !== nextText) {
                textNode.nodeValue = nextText;
            }
        }

        // Translate input/textarea placeholders
        const inputs = root.querySelectorAll ? root.querySelectorAll('input[placeholder], textarea[placeholder]') : [];
        inputs.forEach(el => {
            if (!origPlaceholderMap.has(el)) {
                origPlaceholderMap.set(el, el.getAttribute('placeholder') || '');
            }
            const basePh = origPlaceholderMap.get(el);
            const nextPh = (lang === 'en') ? basePh : translateString(basePh, lang);
            if (el.getAttribute('placeholder') !== nextPh) {
                el.setAttribute('placeholder', nextPh);
            }
        });
    }

    function applyUniFoodLanguage(lang) {
        if (!SUPPORTED.includes(lang)) lang = 'en';
        isApplying = true;
        try {
            document.documentElement.lang = lang;
            document.querySelectorAll('.unifood-lang-select').forEach(sel => {
                if (sel.value !== lang) sel.value = lang;
            });
            translateNodeTree(document.body, lang);
        } finally {
            isApplying = false;
        }
    }

    window.setUniFoodLanguage = function (lang) {
        if (!SUPPORTED.includes(lang)) lang = 'en';
        localStorage.setItem(STORAGE_KEY, lang);
        document.cookie = 'unifood_lang=' + lang + '; path=/; max-age=31536000; SameSite=Lax';
        applyUniFoodLanguage(lang);
    };

    window.getUniFoodLanguage = getCurrentLang;

    // Observe dynamic DOM updates (cards, modals, tables, badges) so they stay translated
    let obsTimer = null;
    const observer = new MutationObserver(() => {
        if (isApplying) return;
        const lang = getCurrentLang();
        if (lang === 'en') return;
        clearTimeout(obsTimer);
        obsTimer = setTimeout(() => {
            applyUniFoodLanguage(lang);
        }, 45);
    });

    document.addEventListener('DOMContentLoaded', () => {
        const lang = getCurrentLang();
        applyUniFoodLanguage(lang);
        if (document.body) {
            observer.observe(document.body, { childList: true, subtree: true, characterData: true });
        }
    });
})();
