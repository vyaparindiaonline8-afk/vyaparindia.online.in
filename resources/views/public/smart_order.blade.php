<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>स्मार्ट हाइपरलोकल ऑर्डर व लाइव बिडिंग - VyaparIndia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">

    <header class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <div class="h-9 w-9 rounded-xl bg-blue-600 text-white font-black flex items-center justify-center text-base shadow-sm">V</div>
                <div>
                    <span class="font-black text-gray-900 text-base tracking-tight">VyaparIndia</span>
                    <span class="ml-1.5 text-[11px] font-black text-indigo-700 bg-indigo-50 px-2.5 py-0.5 rounded-full border border-indigo-200">⚡ Smart Hybrid Order</span>
                </div>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">Marketplace</a>
            </div>
        </div>
    </header>

    <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-600"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <!-- Hero Banner -->
        <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-blue-950 rounded-3xl p-6 sm:p-8 text-white shadow-xl">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-black border border-emerald-500/30 mb-3">
                <i class="fa-solid fa-bolt"></i> हाइपरलोकल स्मार्ट ऑर्डर इंजन
            </div>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight">
                छोटे ऑर्डर सबसे नजदीकी दुकान से • बड़े ऑर्डर पर लाइव बिडिंग!
            </h1>
            <p class="text-xs sm:text-sm text-slate-300 mt-2 max-w-3xl leading-relaxed">
                अपना सामान चुनें या पूरी लिस्ट लिखें। छोटा ऑर्डर होने पर वह अपने-आप सबसे नजदीकी दुकान को जाएगा और वही डिलीवर करेगा। बड़ा ऑर्डर या लिस्ट होने पर AI सभी दुकानों के भाव तुलना करके बताएगा और व्यापारी भी और कम रेट पर बिड करेंगे — आप जिसका बिड चुनेंगे, वही पूरा ऑर्डर पहुँचाएगा!
            </p>
        </div>

        <form action="{{ route('smart_order.submit') }}" method="POST" id="smartOrderForm" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            @csrf
            <input type="hidden" name="items_json" id="itemsJsonInput" value="[]">
            <input type="hidden" name="latitude" id="latInput">
            <input type="hidden" name="longitude" id="lngInput">

            <!-- Left Column: Items / List Builder -->
            <div class="lg:col-span-7 space-y-5">
                <div class="bg-white rounded-3xl border border-gray-200 p-5 sm:p-6 shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-black text-gray-900">1. सामान चुनें या लिस्ट लिखें</h2>
                        <button type="button" onclick="loadSampleList()" class="px-3 py-1 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-black border border-indigo-200 transition">
                            📝 राशन/हार्डवेयर उदाहरण भरें
                        </button>
                    </div>

                    <!-- Quick Add Row -->
                    <div class="grid grid-cols-12 gap-2">
                        <input type="text" id="quickItemName" placeholder="आइटम का नाम (जैसे Surf Excel 1kg, CPVC Pipe)" class="col-span-6 px-3 py-2 rounded-xl border border-gray-300 text-xs font-bold focus:outline-none focus:border-indigo-500">
                        <input type="number" id="quickItemQty" value="1" min="1" placeholder="Qty" class="col-span-2 px-2.5 py-2 rounded-xl border border-gray-300 text-xs font-bold text-center">
                        <input type="number" id="quickItemRate" placeholder="अनुमानित ₹" class="col-span-2 px-2.5 py-2 rounded-xl border border-gray-300 text-xs font-bold">
                        <button type="button" onclick="addQuickItem()" class="col-span-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-black text-xs transition">
                            + जोड़ें
                        </button>
                    </div>

                    <!-- Selected Cart Items -->
                    <div id="basketListContainer" class="space-y-2 max-h-56 overflow-y-auto">
                        <div class="text-center py-4 text-xs text-gray-400 font-bold bg-slate-50 rounded-2xl border border-dashed border-gray-200" id="emptyBasketHint">
                            ऊपर से आइटम जोड़ें या नीचे सीधे पूरी लिस्ट लिखें 👇
                        </div>
                    </div>

                    <!-- Bulk Raw List Textarea -->
                    <div class="space-y-1 pt-2 border-t border-gray-100">
                        <label class="text-xs font-black text-gray-700 block">
                            या अपनी पूरी लिस्ट एक साथ लिखें / पेस्ट करें (AI खुद पढ़कर रेट निकालेगा):
                        </label>
                        <textarea name="raw_list" id="rawListTextarea" rows="5" placeholder="उदाहरण:&#10;5 Surf Excel 1kg&#10;2 Tata Salt 1kg&#10;10 CPVC Pipe 1 inch&#10;5 Elbow 1 inch" class="w-full px-3.5 py-2.5 rounded-2xl border border-gray-300 text-xs font-medium focus:outline-none focus:border-indigo-500"></textarea>
                    </div>
                </div>

                <!-- Quick Click from Master / Store Products -->
                @if($catalogSamples->isNotEmpty() || $masterSamples->isNotEmpty())
                    <div class="bg-white rounded-3xl border border-gray-200 p-5 shadow-xs space-y-3">
                        <h3 class="text-xs font-black text-gray-800 uppercase tracking-wider">⚡ 1-क्लिक में लोकप्रिय प्रोडक्ट्स जोड़ें</h3>
                        <div class="flex flex-wrap gap-2">
                            @foreach($catalogSamples->take(10) as $p)
                                <button type="button" onclick="pushItemToBasket({{ json_encode($p->name) }}, 1, {{ (float)$p->price }})" class="px-3 py-1.5 rounded-xl bg-slate-50 hover:bg-indigo-50 border border-gray-200 hover:border-indigo-300 text-[11px] font-bold text-gray-800 transition">
                                    + {{ Str::limit($p->name, 28) }} (₹{{ number_format($p->price, 0) }})
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- Right Column: Customer Location, Mode & Submit -->
            <div class="lg:col-span-5 space-y-5">
                <div class="bg-white rounded-3xl border border-gray-200 p-5 sm:p-6 shadow-xs space-y-4">
                    <h2 class="text-base font-black text-gray-900">2. डिलीवरी पता व ऑर्डर मोड चुनें</h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] font-bold text-gray-600 block mb-1">आपका नाम <span class="text-rose-500">*</span></label>
                            <input type="text" name="customer_name" required value="{{ old('customer_name', auth()->user()->name ?? '') }}" placeholder="नाम लिखें" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="text-[11px] font-bold text-gray-600 block mb-1">मोबाइल / WhatsApp <span class="text-rose-500">*</span></label>
                            <input type="text" name="customer_phone" required value="{{ old('customer_phone', auth()->user()->phone ?? '') }}" placeholder="10 अंकों का नंबर" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-bold">
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-[11px] font-bold text-gray-600 block mb-1">शहर (City)</label>
                            <input type="text" name="city" value="{{ old('city', 'Sarangarh') }}" placeholder="जैसे Sarangarh" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="text-[11px] font-bold text-gray-600 block mb-1">पिनकोड (Pincode)</label>
                            <input type="text" name="pincode" value="{{ old('pincode', '496445') }}" placeholder="496445" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-bold">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-[11px] font-bold text-gray-600">पूरा पता (Address)</label>
                            <button type="button" onclick="detectLocation()" class="text-[10px] font-black text-blue-600 hover:underline flex items-center gap-1" id="gpsBtn">
                                <i class="fa-solid fa-location-crosshairs"></i> GPS लोकेशन लें
                            </button>
                        </div>
                        <textarea name="customer_address" rows="2" placeholder="मकान नं., गली, मोहल्ला..." class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-medium"></textarea>
                    </div>

                    <!-- Mode Selector -->
                    <div class="space-y-2 pt-2 border-t border-gray-100">
                        <label class="text-xs font-black text-gray-800 block">ऑर्डर कैसे भेजना है?</label>

                        <label class="flex items-start gap-2.5 p-3 rounded-2xl border-2 border-indigo-200 bg-indigo-50/40 cursor-pointer has-checked:border-indigo-600 has-checked:bg-indigo-50">
                            <input type="radio" name="order_mode" value="auto" checked class="mt-0.5 accent-indigo-600">
                            <div>
                                <div class="text-xs font-black text-indigo-950">🤖 Smart Auto (सबसे बेस्ट)</div>
                                <div class="text-[11px] text-gray-600">छोटा ऑर्डर (≤₹1500) सीधे नजदीकी दुकान को; बड़ा ऑर्डर लाइव बिडिंग में!</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 p-3 rounded-2xl border-2 border-gray-200 cursor-pointer has-checked:border-emerald-600 has-checked:bg-emerald-50">
                            <input type="radio" name="order_mode" value="nearest_express" class="mt-0.5 accent-emerald-600">
                            <div>
                                <div class="text-xs font-black text-emerald-950">⚡ Nearest Shop Express (तुरंत डिलीवरी)</div>
                                <div class="text-[11px] text-gray-600">सीधे सबसे पास वाली दुकान को ऑर्डर जाएगा और वही डिलीवर करेगी।</div>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 p-3 rounded-2xl border-2 border-gray-200 cursor-pointer has-checked:border-amber-600 has-checked:bg-amber-50">
                            <input type="radio" name="order_mode" value="reverse_bid" class="mt-0.5 accent-amber-600">
                            <div>
                                <div class="text-xs font-black text-amber-950">🏆 Live Reverse Bidding (सबसे सस्ता चुनें)</div>
                                <div class="text-[11px] text-gray-600">AI सभी दुकानों के भाव बताएगा और व्यापारी और कम रेट पर बिड करेंगे!</div>
                            </div>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-3.5 rounded-2xl bg-gradient-to-r from-indigo-600 to-emerald-600 hover:from-indigo-700 hover:to-emerald-700 text-white font-black text-sm shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>ऑर्डर / लाइव बिडिंग शुरू करें &rarr;</span>
                    </button>
                </div>
            </div>
        </form>

    </main>

    <script>
        let basketItems = [];

        function renderBasket() {
            const container = document.getElementById('basketListContainer');
            const hint = document.getElementById('emptyBasketHint');
            document.getElementById('itemsJsonInput').value = JSON.stringify(basketItems);

            if (basketItems.length === 0) {
                container.innerHTML = '';
                if (hint) {
                    container.appendChild(hint);
                    hint.classList.remove('hidden');
                }
                return;
            }

            container.innerHTML = '';
            basketItems.forEach((it, idx) => {
                const div = document.createElement('div');
                div.className = 'flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-gray-200 text-xs';
                div.innerHTML = `
                    <div class="font-bold text-gray-900 truncate pr-2">${it.name} <span class="text-gray-500 font-normal">x ${it.qty}</span></div>
                    <div class="flex items-center gap-2 shrink-0">
                        <span class="font-black text-emerald-700">₹${(it.qty * it.rate).toFixed(0)}</span>
                        <button type="button" onclick="basketItems.splice(${idx}, 1); renderBasket();" class="text-rose-500 hover:text-rose-700"><i class="fa-solid fa-trash-can"></i></button>
                    </div>
                `;
                container.appendChild(div);
            });
        }

        function pushItemToBasket(name, qty, rate) {
            basketItems.push({ name, qty: qty || 1, rate: rate || 100 });
            renderBasket();
        }

        function addQuickItem() {
            const name = document.getElementById('quickItemName').value.trim();
            const qty = parseFloat(document.getElementById('quickItemQty').value) || 1;
            const rate = parseFloat(document.getElementById('quickItemRate').value) || 100;
            if (!name) return;
            pushItemToBasket(name, qty, rate);
            document.getElementById('quickItemName').value = '';
        }

        function loadSampleList() {
            document.getElementById('rawListTextarea').value = "10 CPVC Pipe 1 inch\n15 Elbow 1 inch\n5 Ball Valve 1 inch\n2 Solvent Cement 100ml\n10 Socket 1 inch";
        }

        function detectLocation() {
            if (!navigator.geolocation) return alert('GPS not supported');
            const btn = document.getElementById('gpsBtn');
            btn.textContent = '📍 लोकेशन मिल रही है...';
            navigator.geolocation.getCurrentPosition(pos => {
                document.getElementById('latInput').value = pos.coords.latitude;
                document.getElementById('lngInput').value = pos.coords.longitude;
                btn.innerHTML = '<i class="fa-solid fa-check text-emerald-600"></i> GPS लोकेशन जुड़ गई!';
            }, () => {
                btn.textContent = 'GPS उपलब्ध नहीं';
            });
        }
    </script>
</body>
</html>
