<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VyaparIndia - India's Smart B2B & D2C Business Marketplace</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @include('components.pwa-meta')
</head>
<body class="bg-gray-50 text-gray-800 antialiased min-h-screen flex flex-col">

    <!-- Top Header -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                
                <!-- Logo -->
                <div class="flex items-center gap-3">
                    <a href="{{ route('home') }}" class="h-10 w-10 rounded-2xl bg-blue-600 text-white font-black flex items-center justify-center text-lg shadow-sm">
                        V
                    </a>
                    <div>
                        <span class="font-black text-gray-900 text-lg tracking-tight">VyaparIndia</span>
                        <span class="hidden sm:inline-block ml-2 text-[10px] font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-full">B2B & D2C Network</span>
                    </div>
                </div>

                <!-- Navigation Actions -->
                <div class="flex items-center gap-2 sm:gap-3">
                    <a href="{{ route('app.download') }}" class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-black transition flex items-center gap-1.5 border border-emerald-300 shadow-2xs" title="Download Android App">
                        <i class="fa-brands fa-android text-emerald-600 text-sm"></i>
                        <span class="hidden sm:inline">ऐप डाउनलोड</span>
                        <span class="sm:hidden">App</span>
                    </a>
                    @guest
                        <a href="{{ route('login') }}" class="px-4 py-2 text-xs font-bold text-gray-700 hover:text-blue-600 transition">
                            Login
                        </a>
                        <a href="{{ route('register', ['role' => 'seller']) }}" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-600/20 transition">
                            Seller Registration
                        </a>
                    @else
                        @if(Auth::user()->is_seller())
                            <a href="{{ route('seller.dashboard') }}" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-xs font-black shadow-md shadow-blue-600/30 transition flex items-center gap-2">
                                <i class="fa-solid fa-gauge-high text-amber-300"></i>
                                <span>सेलर डैशबोर्ड (Dashboard)</span>
                            </a>
                        @elseif(Auth::user()->is_admin())
                            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2 rounded-xl bg-gray-900 text-white text-xs font-black">
                                Admin Dashboard
                            </a>
                        @else
                            <a href="{{ route('seller.dashboard') }}" class="px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-black">
                                <span>डैशबोर्ड (Dashboard)</span>
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-rose-600 hover:text-rose-700 ml-2">
                                Logout
                            </button>
                        </form>
                    @endguest
                </div>
            </div>
        </div>
    </header>

    <!-- ⚡ Blinkit-Style Live GPS Delivery Banner -->
    <div class="bg-gradient-to-r from-amber-400 via-yellow-300 to-amber-400 text-slate-950 px-4 py-2 border-b border-amber-500/30 shadow-2xs">
        <div class="max-w-7xl mx-auto flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex items-center gap-2 font-black">
                <span class="px-2 py-0.5 rounded-lg bg-slate-950 text-amber-300 text-[10px] uppercase tracking-wider">⚡ Express</span>
                <span id="blinkitBannerText">नजदीकी दुकान से 20-30 मिनट में डिलीवरी — अपनी लोकेशन चुनें</span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="detectBlinkitGps()" class="px-3 py-1 rounded-xl bg-slate-950 hover:bg-slate-800 text-white text-[11px] font-black transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-location-crosshairs text-amber-400"></i>
                    <span>📍 Live GPS से नजदीकी दुकान देखें</span>
                </button>
                <a href="{{ route('smart_order.index') }}" class="px-3 py-1 rounded-xl bg-white/90 hover:bg-white text-slate-950 text-[11px] font-black border border-slate-950/15 transition">
                    🏆 Smart Bid / List Order
                </a>
            </div>
        </div>
    </div>

    <!-- Hero Search Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-blue-950 text-white py-12 sm:py-16 px-4 sm:px-6 relative overflow-hidden">
        <div class="max-w-5xl mx-auto space-y-6 text-center relative z-10">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-xs font-bold backdrop-blur-xs text-amber-300">
                <i class="fa-solid fa-location-dot"></i>
                <span>Find Factories, Wholesalers & Hardware Stores Near You</span>
            </div>

            <h1 class="text-3xl sm:text-5xl font-black tracking-tight leading-tight max-w-3xl mx-auto">
                Search Products, Materials & Verified Local Dealers
            </h1>
            <p class="text-xs sm:text-base text-slate-300 max-w-2xl mx-auto">
                Apne shahar, pincode ya GPS location ke mutabiq factory rates par samaan dhoondhein aur seedhe WhatsApp ya store se order karein.
            </p>

            <!-- Comprehensive GPS & Location Search Bar -->
            <form action="{{ route('search') }}" method="GET" class="bg-white rounded-2xl sm:rounded-3xl p-2 sm:p-3 shadow-2xl max-w-4xl mx-auto text-gray-800 grid grid-cols-1 sm:grid-cols-12 gap-2 text-left">
                
                <!-- Keyword Input with Blinkit Instant Search -->
                <div class="sm:col-span-4 relative flex items-center">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 text-gray-400 text-sm"></i>
                    <input type="text" name="query" id="homeSearchInput" autocomplete="off" oninput="runHomeInstantSearch(this.value)" placeholder="Product, CPVC pipe, saree..." class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-900 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <div id="homeInstantDropdown" class="hidden absolute left-0 right-0 top-full mt-1.5 bg-white rounded-2xl shadow-2xl border border-gray-200 z-50 max-h-80 overflow-y-auto divide-y divide-gray-100 text-left"></div>
                </div>

                <!-- Category Input with Datalist -->
                <div class="sm:col-span-3">
                    <input list="home_category_datalist" name="category" placeholder="All Categories (Type / Pick)" class="w-full px-3 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-800 focus:outline-none focus:ring-1 focus:ring-blue-500 bg-white">
                    <datalist id="home_category_datalist">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->name }}">({{ $cat->products_count }} items)</option>
                        @endforeach
                    </datalist>
                </div>

                <!-- Location / Pincode / GPS -->
                <div class="sm:col-span-3 relative flex items-center">
                    <i class="fa-solid fa-location-crosshairs absolute left-3.5 text-gray-400 text-sm"></i>
                    <input type="text" name="location" id="location_input" placeholder="City or Pincode" class="w-full pl-9 pr-8 py-2.5 rounded-xl border border-gray-200 text-xs font-bold text-gray-900 focus:outline-none focus:ring-1 focus:ring-blue-500">
                    <button type="button" onclick="detectGPSLocation()" class="absolute right-2 text-blue-600 hover:text-blue-800 p-1" title="Detect GPS Location">
                        <i class="fa-solid fa-crosshairs text-sm" id="gps_icon"></i>
                    </button>
                </div>

                <!-- Submit Button -->
                <div class="sm:col-span-2">
                    <button type="submit" class="w-full h-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-extrabold text-xs shadow-md transition flex items-center justify-center gap-1.5">
                        <span>Search</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </button>
                </div>
            </form>

        </div>
    </div>

    <!-- Category Pills Bar -->
    <div class="bg-white border-b border-gray-200 py-3 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center gap-2 overflow-x-auto scrollbar-none text-xs">
            <span class="text-gray-400 font-bold uppercase tracking-wider text-[10px] shrink-0 mr-2">Top Categories:</span>
            @foreach($categories as $cat)
                <a href="{{ route('search', ['category_id' => $cat->id]) }}" class="px-3.5 py-1.5 rounded-full bg-gray-100 hover:bg-blue-50 hover:text-blue-700 hover:border-blue-200 border border-gray-200 text-gray-700 font-bold whitespace-nowrap transition">
                    {{ $cat->name }}
                    @if($cat->products_count > 0)
                        <span class="ml-1 text-[10px] text-gray-400">({{ $cat->products_count }})</span>
                    @endif
                </a>
            @endforeach
        </div>
    </div>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-12 flex-1">
        
        <!-- 🚀 Seller Growth Spotlight: Mini-Website Builder & B2B Dropshipping Hub -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Card 1: Free Digital Mini-Website for Sellers -->
            <div class="relative bg-gradient-to-br from-blue-900 via-indigo-950 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl overflow-hidden flex flex-col justify-between border border-blue-800/40 group hover:border-blue-500/50 transition duration-300">
                <div class="absolute -right-10 -bottom-10 w-44 h-44 bg-blue-500/10 rounded-full blur-2xl pointer-events-none"></div>
                
                <div class="space-y-4 relative z-10">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                            <i class="fa-solid fa-sparkles text-amber-300"></i> Free Digital Storefront
                        </span>
                        <span class="text-[11px] font-bold text-slate-400">Zero Commission</span>
                    </div>

                    <h3 class="text-xl sm:text-2xl font-black text-white leading-tight">
                        अपनी दूकान या फर्म का पर्सनल वेब स्टोर और कैटलॉग बनाएं
                    </h3>

                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        2 मिनट में अपनी वेबसाइट लिंक पाएं (उदा. <code class="text-blue-300 font-mono">vyaparindia.online/your-firm</code>)। व्हाट्सएप आर्डर, गूगल मैप लोकेशन, गूगल रिव्यूज और डायरेक्ट UPI पेमेंट लें — बिना किसी एजेंसी फीस के!
                    </p>

                    <div class="grid grid-cols-2 gap-2 pt-1 text-xs text-slate-200">
                        <div class="flex items-center gap-2">
                            <i class="fa-brands fa-whatsapp text-emerald-400"></i>
                            <span>1-Click WhatsApp Orders</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-brands fa-google text-amber-400"></i>
                            <span>Google Reviews Link</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-qrcode text-indigo-400"></i>
                            <span>Direct UPI & Bank Pay</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-globe text-blue-400"></i>
                            <span>Custom Domain Ready</span>
                        </div>
                    </div>
                </div>

                <div class="pt-6 relative z-10">
                    <a href="{{ route('register', ['role' => 'seller']) }}" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-6 py-3 rounded-2xl bg-blue-600 hover:bg-blue-500 font-extrabold text-white text-xs shadow-lg shadow-blue-600/30 hover:shadow-blue-600/50 transition transform active:scale-98">
                        <span>अपना फ्री स्टोर बनाएं (Create Store)</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>

            <!-- Card 2: Wholesale & Reseller Network (Seller Growth Engine) -->
            <div class="relative bg-gradient-to-br from-slate-900 via-emerald-950 to-slate-900 rounded-3xl p-6 sm:p-8 text-white shadow-xl overflow-hidden flex flex-col justify-between border border-emerald-800/40 group hover:border-emerald-500/50 transition duration-300">
                <div class="absolute -right-10 -bottom-10 w-44 h-44 bg-emerald-500/10 rounded-full blur-2xl pointer-events-none"></div>

                <div class="space-y-4 relative z-10">
                    <div class="flex items-center justify-between">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            <i class="fa-solid fa-truck-fast text-emerald-300"></i> B2B Dropship & Reseller Hub
                        </span>
                        <span class="text-[11px] font-bold text-slate-400">Pan-India Reach</span>
                    </div>

                    <h3 class="text-xl sm:text-2xl font-black text-white leading-tight">
                        अपने माल को पूरे भारत के रीसेलर्स से बिकवाएं और व्यापार 10x बढ़ाएं
                    </h3>

                    <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">
                        क्या आप मैन्युफैक्चरर या थोक व्यापारी हैं? VyaparIndia Dropship नेटवर्क पर अपना कैटलॉग जोड़ें। पूरे भारत के रीसेलर्स और दुकानदार आपका माल प्रमोट करेंगे और आपको सीधे थोक ऑर्डर्स मिलेंगे!
                    </p>

                    <div class="grid grid-cols-2 gap-2 pt-1 text-xs text-slate-200">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-users text-emerald-400"></i>
                            <span>अपनी रीसेलर आर्मी बनाएं</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-boxes-stacked text-amber-400"></i>
                            <span>ऑटोमैटिक थोक ऑर्डर्स</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-handshake-angle text-indigo-400"></i>
                            <span>फैक्ट्री डायरेक्ट डिस्पैच</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-shield-halved text-blue-400"></i>
                            <span>100% सुरक्षित भुगतान (COD/Prepaid)</span>
                        </div>
                    </div>
                </div>

                <div class="pt-6 relative z-10">
                    <a href="{{ route('register', ['role' => 'seller']) }}" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-500 font-extrabold text-white text-xs shadow-lg shadow-emerald-600/30 hover:shadow-emerald-600/50 transition transform active:scale-98">
                        <span>सप्लायर बनकर माल जोड़ें (Join as Supplier)</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>

        </div>

        @if(!empty($personalizedFeed['has_history']))
            <!-- 🧠 Smart Returning Visitor Personalization Feed -->
            <div class="bg-gradient-to-br from-indigo-50/70 via-white to-emerald-50/50 rounded-3xl border border-indigo-200 p-5 sm:p-7 space-y-6 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-600 text-white text-[10px] font-black uppercase tracking-wider mb-1">
                            <i class="fa-solid fa-sparkles text-amber-300"></i> Smart AI Feed
                        </div>
                        <h2 class="text-lg sm:text-xl font-black text-gray-900">✨ आपकी पसंद के अनुसार (Recommended For You)</h2>
                        <p class="text-xs text-gray-500">आपके पिछले देखे गए प्रोडक्ट्स, दुकानों, पसंदीदा रंग और विशलिस्ट के आधार पर तैयार</p>
                    </div>
                    @if(!empty($personalizedFeed['top_colors']) || !empty($personalizedFeed['top_brands']))
                        <div class="flex flex-wrap items-center gap-1.5">
                            @foreach($personalizedFeed['top_colors'] ?? [] as $clr)
                                <span class="px-2.5 py-1 rounded-full bg-white border border-indigo-200 text-[10px] font-black text-indigo-800">🎨 {{ $clr }}</span>
                            @endforeach
                            @foreach($personalizedFeed['top_brands'] ?? [] as $brd)
                                <span class="px-2.5 py-1 rounded-full bg-white border border-emerald-200 text-[10px] font-black text-emerald-800">🏷️ {{ $brd }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if(!empty($personalizedFeed['visited_shops']))
                    <div class="space-y-2">
                        <h3 class="text-xs font-black text-gray-700 uppercase tracking-wider">🏪 आपकी देखी हुई दुकानें (Recently Visited Shops)</h3>
                        <div class="flex flex-wrap gap-2.5">
                            @foreach($personalizedFeed['visited_shops'] as $vs)
                                <a href="{{ route('minisite.show', $vs['slug']) }}" class="flex items-center gap-2 px-3.5 py-2 rounded-2xl bg-white border border-gray-200 hover:border-indigo-400 shadow-2xs transition text-xs font-bold text-gray-800">
                                    <i class="fa-solid fa-store text-indigo-600"></i>
                                    <span>{{ $vs['title'] }}</span>
                                    @if(!empty($vs['city']))
                                        <span class="text-[10px] text-gray-400">({{ $vs['city'] }})</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(!empty($personalizedFeed['recommended_products']) && $personalizedFeed['recommended_products']->isNotEmpty())
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
                        @foreach($personalizedFeed['recommended_products']->take(8) as $recProd)
                            <a href="{{ route('public.product', $recProd->id) }}" class="bg-white rounded-2xl border border-gray-200 hover:border-indigo-400 p-3 shadow-2xs hover:shadow-md transition flex flex-col justify-between gap-2">
                                <div class="aspect-square rounded-xl bg-gray-50 overflow-hidden flex items-center justify-center">
                                    <img src="{{ $recProd->image_url ?? '/images/placeholder-product.png' }}" alt="{{ $recProd->name }}" class="w-full h-full object-contain">
                                </div>
                                <div class="space-y-1">
                                    <div class="text-[10px] font-bold text-indigo-600 truncate">{{ $recProd->category?->name ?? 'Hardware' }}</div>
                                    <div class="text-xs font-black text-gray-900 line-clamp-2">{{ $recProd->name }}</div>
                                    <div class="text-sm font-black text-emerald-700">₹{{ number_format($recProd->price, 2) }}</div>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif

                @if(!empty($personalizedFeed['recently_viewed_products']) && $personalizedFeed['recently_viewed_products']->isNotEmpty())
                    <div class="space-y-2 pt-2 border-t border-indigo-100">
                        <h3 class="text-xs font-black text-gray-700 uppercase tracking-wider">👀 आपने पिछली बार देखा था (Recently Viewed)</h3>
                        <div class="flex items-center gap-3 overflow-x-auto pb-1">
                            @foreach($personalizedFeed['recently_viewed_products']->take(6) as $rvProd)
                                <a href="{{ route('public.product', $rvProd->id) }}" class="min-w-[160px] max-w-[160px] bg-white rounded-2xl border border-gray-200 hover:border-indigo-400 p-2.5 shadow-2xs transition shrink-0">
                                    <div class="text-[11px] font-bold text-gray-900 truncate">{{ $rvProd->name }}</div>
                                    <div class="text-xs font-black text-emerald-700 mt-0.5">₹{{ number_format($rvProd->price, 2) }}</div>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @endif

        <!-- Featured Local Shops / Sellers Section -->
        @if($featuredSellers->isNotEmpty())
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-xl font-black text-gray-900">Verified Local Shops & Distributors</h2>
                        <p class="text-xs text-gray-500">Connect directly with factory suppliers and local hardware dealers</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($featuredSellers as $seller)
                        @php
                            $sp = $seller->sellerProfile;
                            $page = $seller->sellerPage;
                            $shopName = $page->page_title ?? $sp->company_name ?? $seller->name;
                            $city = $page->city ?? $sp->city ?? 'India';
                            $radius = $sp->dispatch_radius ?? 25;
                        @endphp
                        <div class="bg-white rounded-3xl border border-gray-200 p-5 shadow-xs hover:border-blue-400 hover:shadow-md transition flex flex-col justify-between space-y-3">
                            <div class="flex items-start gap-3">
                                <div class="h-11 w-11 rounded-2xl bg-indigo-50 text-indigo-700 flex items-center justify-center font-black text-sm shrink-0 border border-indigo-100">
                                    {{ strtoupper(substr($shopName, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-extrabold text-sm text-gray-900 truncate">{{ $shopName }}</h3>
                                    <div class="text-[11px] text-gray-500 flex items-center gap-1 mt-0.5">
                                        <i class="fa-solid fa-location-dot text-rose-500 text-[10px]"></i>
                                        <span>{{ $city }}</span>
                                        <span class="text-gray-300">•</span>
                                        <span class="text-emerald-700 font-bold">~{{ $radius }}km Delivery</span>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-gray-100 flex items-center justify-between">
                                @if($page)
                                    <a href="{{ route('minisite.show', $page->slug) }}" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1">
                                        <span>Visit Storefront</span>
                                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">Verified Profile</span>
                                @endif

                                @if($page && $page->whatsapp_number)
                                    <a href="https://wa.me/{{ $page->clean_whatsapp_number }}" target="_blank" class="h-7 w-7 rounded-lg bg-emerald-50 text-emerald-600 hover:bg-emerald-100 flex items-center justify-center text-xs transition" title="WhatsApp Shop">
                                        <i class="fa-brands fa-whatsapp text-sm"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Trending Products Grid -->
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-black text-gray-900">Trending Commercial Products</h2>
                    <p class="text-xs text-gray-500">Live stock available from manufacturers and wholesalers</p>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                @forelse($products as $product)
                    <div class="bg-white rounded-2xl border border-gray-200 hover:border-gray-300 hover:shadow-lg transition-all flex flex-col overflow-hidden group">
                        
                        <!-- Image -->
                        <a href="{{ route('product.show', $product->slug) }}" class="relative block aspect-square bg-gray-100 overflow-hidden">
                            @if($product->image_url)
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-full h-full object-contain p-2 group-hover:scale-105 transition-transform duration-300">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-gray-300">
                                    <i class="fa-solid fa-cube text-4xl"></i>
                                </div>
                            @endif

                            @if($product->category)
                                <span class="absolute top-2.5 left-2.5 bg-white/90 backdrop-blur-xs text-gray-800 text-[10px] font-bold px-2 py-0.5 rounded-md shadow-xs">
                                    {{ $product->category->name }}
                                </span>
                            @endif
                        </a>

                        <!-- Body -->
                        <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                            <div>
                                <a href="{{ route('product.show', $product->slug) }}" class="font-bold text-xs sm:text-sm text-gray-900 hover:text-blue-600 line-clamp-2 transition-colors">
                                    {{ $product->name }}
                                </a>
                                
                                <div class="mt-1 text-[11px] text-gray-500 flex items-center gap-1">
                                    <i class="fa-solid fa-store text-gray-400 text-[10px]"></i>
                                    <span class="truncate">{{ $product->seller->sellerProfile->company_name ?? $product->seller->name ?? 'Verified Seller' }}</span>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-gray-100 flex items-baseline justify-between">
                                <div>
                                    <span class="text-base font-black text-gray-900">₹{{ number_format($product->price, 2) }}</span>
                                    @if($product->mrp)
                                        <span class="text-[11px] text-gray-400 line-through ml-1">₹{{ number_format($product->mrp, 2) }}</span>
                                    @endif
                                </div>

                                @if($product->seller && $product->seller->sellerPage)
                                    <a href="{{ route('minisite.product', ['sellerPage' => $product->seller->sellerPage->slug, 'productSlug' => $product->slug]) }}" class="px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 hover:bg-blue-100 text-[11px] font-bold transition">
                                        View
                                    </a>
                                @endif
                            </div>
                        </div>

                    </div>
                @empty
                    <div class="col-span-full py-16 text-center text-gray-400">
                        <i class="fa-solid fa-box-open text-4xl mb-2"></i>
                        <p class="font-bold text-gray-600">No products listed yet</p>
                    </div>
                @endforelse
            </div>
        </div>

    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-200 py-6 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-500">
            <div>
                © {{ date('Y') }} <strong>VyaparIndia</strong>. All rights reserved. B2B, Mini-Websites & Dropshipping Ecosystem.
            </div>
            <div class="flex flex-wrap items-center gap-4 sm:gap-6">
                <a href="{{ route('about') }}" class="hover:text-blue-600 transition">About Us</a>
                <a href="{{ route('help') }}" class="hover:text-blue-600 transition">Help & Support</a>
                <a href="{{ route('privacy') }}" class="hover:text-blue-600 transition">Privacy Policy</a>
                <a href="{{ route('terms') }}" class="hover:text-blue-600 transition">Terms of Service</a>
                <a href="{{ route('login') }}" class="text-blue-600 font-bold hover:underline">Seller Hub</a>
            </div>
        </div>
    </footer>

    <!-- GPS Auto-Detection Script -->
    <script>
        function detectGPSLocation() {
            const gpsIcon = document.getElementById('gps_icon');
            const locInput = document.getElementById('location_input');

            if (!navigator.geolocation) {
                alert('Geolocation is not supported by your browser.');
                return;
            }

            gpsIcon.className = "fa-solid fa-spinner fa-spin text-blue-600 text-sm";

            navigator.geolocation.getCurrentPosition(
                async (pos) => {
                    const lat = pos.coords.latitude;
                    const lon = pos.coords.longitude;

                    try {
                        // OpenStreetMap free reverse geocoder
                        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}`);
                        const data = await res.json();
                        const city = data.address.city || data.address.town || data.address.state_district || 'My Location';
                        const postcode = data.address.postcode || '';
                        
                        locInput.value = postcode ? `${city} (${postcode})` : city;
                        gpsIcon.className = "fa-solid fa-check text-emerald-600 text-sm";
                    } catch (e) {
                        locInput.value = "Current Location";
                        gpsIcon.className = "fa-solid fa-crosshairs text-sm";
                    }
                },
                (err) => {
                    alert('Unable to retrieve location. Please type your city or pincode manually.');
                    gpsIcon.className = "fa-solid fa-crosshairs text-sm";
                },
                { timeout: 10000 }
            );
        }

        // ⚡ Blinkit Live GPS Nearest Store Banner
        async function detectBlinkitGps() {
            const txt = document.getElementById('blinkitBannerText');
            if (!navigator.geolocation) {
                txt.textContent = 'GPS उपलब्ध नहीं है — कृपया सर्च बार में शहर/पिनकोड डालें।';
                return;
            }
            txt.textContent = '📍 आपकी लोकेशन और सबसे नजदीकी दुकान खोजी जा रही है...';
            navigator.geolocation.getCurrentPosition(async (pos) => {
                try {
                    const res = await fetch(`{{ route('api.blinkit.nearest_store') }}?lat=${pos.coords.latitude}&lng=${pos.coords.longitude}`);
                    const data = await res.json();
                    if (data.success && data.store) {
                        txt.innerHTML = `${data.store.badge_text} &nbsp;<a href="${data.store.store_url}" class="underline font-black text-indigo-950">दुकान खोलें &rarr;</a>`;
                    } else {
                        txt.textContent = '⚡ आपके नजदीकी शहर की दुकानें तैयार हैं!';
                    }
                } catch (e) {
                    txt.textContent = '⚡ एक्सप्रेस डिलीवरी उपलब्ध है!';
                }
            }, () => {
                txt.textContent = '⚠️ लोकेशन अनुमति नहीं मिली — शहर/पिनकोड से खोजें।';
            });
        }

        // 🔍 Blinkit Instant Search Auto-Suggest
        let homeSearchTimer = null;
        function runHomeInstantSearch(q) {
            clearTimeout(homeSearchTimer);
            const dd = document.getElementById('homeInstantDropdown');
            if (!q || q.trim().length < 2) {
                dd.classList.add('hidden');
                dd.innerHTML = '';
                return;
            }
            homeSearchTimer = setTimeout(async () => {
                try {
                    const res = await fetch(`{{ route('api.blinkit.instant_search') }}?q=${encodeURIComponent(q.trim())}`);
                    const data = await res.json();
                    const items = data.items || [];
                    if (items.length === 0) {
                        dd.classList.add('hidden');
                        return;
                    }
                    dd.innerHTML = items.map(it => `
                        <a href="${it.url}" class="flex items-center gap-3 p-2.5 hover:bg-indigo-50 transition">
                            <img src="${it.image_url}" class="w-10 h-10 rounded-lg object-contain bg-gray-50 border border-gray-200 shrink-0">
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-black text-gray-900 truncate">${it.name}</div>
                                <div class="text-[10px] text-gray-500 truncate">${it.store_name}</div>
                            </div>
                            <div class="text-right shrink-0">
                                <div class="text-xs font-black text-emerald-700">₹${it.price.toFixed(0)}</div>
                                <span class="text-[9px] font-bold ${it.in_stock ? 'text-emerald-600' : 'text-rose-500'}">${it.in_stock ? 'In Stock' : 'Out'}</span>
                            </div>
                        </a>
                    `).join('');
                    dd.classList.remove('hidden');
                } catch (e) {}
            }, 220);
        }

        document.addEventListener('click', (e) => {
            const dd = document.getElementById('homeInstantDropdown');
            const inp = document.getElementById('homeSearchInput');
            if (dd && inp && !dd.contains(e.target) && e.target !== inp) {
                dd.classList.add('hidden');
            }
        });
    </script>

    @include('components.ai-copilot-widget')
</body>
</html>
