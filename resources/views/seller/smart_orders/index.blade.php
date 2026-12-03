<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>नजदीकी ऑर्डर व लाइव बिडिंग इनबॉक्स - VyaparIndia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">

    <header class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <a href="{{ route('seller.dashboard') }}" class="h-9 w-9 rounded-xl bg-blue-600 text-white font-black flex items-center justify-center text-base">V</a>
                <div>
                    <span class="font-black text-gray-900 text-base">VyaparIndia</span>
                    <span class="ml-2 text-xs font-bold text-amber-800 bg-amber-50 px-2.5 py-0.5 rounded-full border border-amber-200">🔥 Smart Orders &amp; Bidding</span>
                </div>
            </div>
            <div class="flex items-center gap-2.5">
                <a href="{{ route('smart_order.index') }}" target="_blank" class="px-3 py-1.5 rounded-xl bg-indigo-50 text-indigo-700 text-xs font-bold border border-indigo-200">
                    + Customer Demo Test
                </a>
                <a href="{{ route('seller.dashboard') }}" class="text-xs font-bold text-gray-600 hover:text-blue-600">Dashboard</a>
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        <!-- Section 1: Direct Nearest Express Orders (Self-Delivery) -->
        <div class="bg-white rounded-3xl border border-gray-200 p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-black text-gray-900">⚡ आपके नजदीकी डायरेक्ट ऑर्डर (Self-Delivery Orders)</h2>
                    <p class="text-xs text-gray-500">ग्राहक ने आपके पास के स्टोर से सीधा ऑर्डर या आपका बिड Accept किया है — इसे Accept करके खुद डिलीवर करें।</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-black border border-emerald-200">{{ $expressOrders->count() }} ऑर्डर्स</span>
            </div>

            <div class="space-y-3">
                @forelse($expressOrders as $ord)
                    <div class="p-4 rounded-2xl border border-gray-200 bg-slate-50/60 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-black text-xs bg-indigo-100 text-indigo-800 px-2 py-0.5 rounded">{{ $ord->rfq_number }}</span>
                                <span class="font-black text-sm text-gray-900">{{ $ord->customer_name }} ({{ $ord->customer_phone }})</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-100 text-amber-800">{{ $ord->status }}</span>
                            </div>
                            <p class="text-xs text-gray-600">📍 {{ $ord->customer_address }} {{ $ord->city }} {{ $ord->pincode }}</p>
                            <div class="text-xs font-bold text-gray-800">
                                आइटम्स: {{ count($ord->items ?? []) }} | बिल राशि: <span class="text-emerald-700">₹{{ number_format($ord->winningBid?->final_bid_amount ?: $ord->reference_total, 2) }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <form action="{{ route('seller.smart_orders.status', $ord->id) }}" method="POST" class="flex items-center gap-2">
                                @csrf
                                <button type="submit" name="status" value="accepted" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black transition">✅ Accept</button>
                                <button type="submit" name="status" value="dispatched" class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-black transition">🚚 Out for Delivery</button>
                                <button type="submit" name="status" value="delivered" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black transition">🎉 Delivered</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs font-bold text-gray-400 bg-slate-50 rounded-2xl">
                        अभी कोई डायरेक्ट Express ऑर्डर नहीं आया है।
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Section 2: Open Reverse-Bidding RFQs -->
        <div class="bg-white rounded-3xl border border-indigo-200 p-6 shadow-xs space-y-5">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-lg font-black text-gray-900">🏆 ओपन लाइव बिडिंग लिस्ट (कम भाव लगाकर ऑर्डर जीतें!)</h2>
                    <p class="text-xs text-gray-500">यहाँ ग्राहक की पूरी लिस्ट है। अभी के सबसे कम बिड से नीचे अपना बिड (एक्स्ट्रा छूट के साथ) लगाएं — ग्राहक Accept करते ही ऑर्डर आपका!</p>
                </div>
                <span class="px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 text-xs font-black border border-indigo-200">{{ $openRfqs->count() }} लाइव लिस्ट</span>
            </div>

            <div class="space-y-4">
                @forelse($openRfqs as $rfq)
                    @php
                        $lowestBid = $rfq->bids->first();
                        $myBid = $rfq->bids->firstWhere('seller_id', $seller->id);
                        $refTotal = $lowestBid ? (float)$lowestBid->final_bid_amount : (float)$rfq->reference_total;
                    @endphp
                    <div class="rounded-2xl border-2 border-indigo-100 p-5 space-y-4 bg-gradient-to-b from-white to-slate-50">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-gray-100">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-black text-xs bg-slate-900 text-white px-2.5 py-0.5 rounded">{{ $rfq->rfq_number }}</span>
                                    <span class="font-black text-sm text-gray-900">{{ $rfq->customer_name }} • {{ $rfq->city }}</span>
                                    <span class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-full">{{ count($rfq->items ?? []) }} आइटम्स</span>
                                </div>
                                <div class="text-xs text-gray-500 mt-1">
                                    अनुमानित बिल: <b>₹{{ number_format($rfq->reference_total, 2) }}</b>
                                    @if($lowestBid)
                                        | 🔥 अभी का सबसे कम बिड: <b class="text-rose-600">₹{{ number_format($lowestBid->final_bid_amount, 2) }}</b> ({{ $lowestBid->seller_store_name }})
                                    @endif
                                </div>
                            </div>
                            @if($myBid)
                                <div class="text-xs font-black text-emerald-700 bg-emerald-50 px-3 py-1.5 rounded-xl border border-emerald-200">
                                    आपका पिछला बिड: ₹{{ number_format($myBid->final_bid_amount, 2) }}
                                </div>
                            @endif
                        </div>

                        <!-- Items Preview -->
                        <div class="flex flex-wrap gap-1.5 text-[11px]">
                            @foreach($rfq->items ?? [] as $it)
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-gray-200 font-bold text-gray-700">
                                    {{ $it['name'] ?? '' }} × {{ $it['qty'] ?? 1 }}
                                </span>
                            @endforeach
                        </div>

                        <!-- Submit Lower Bid Form -->
                        <form action="{{ route('seller.smart_orders.bid', $rfq->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-5 gap-2.5 pt-2 items-end">
                            @csrf
                            <div>
                                <label class="text-[10px] font-bold text-gray-500 block mb-1">आपका बेस बिल (₹)</label>
                                <input type="number" step="0.01" name="base_total" value="{{ $myBid ? $myBid->base_total : $refTotal }}" required class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-black">
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-emerald-700 block mb-1">एक्स्ट्रा छूट दें (₹ Less)</label>
                                <input type="number" step="1" name="extra_discount" value="{{ $myBid ? $myBid->extra_discount : 50 }}" min="0" class="w-full px-3 py-2 rounded-xl border border-emerald-300 bg-emerald-50/40 text-xs font-black text-emerald-800">
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-gray-500 block mb-1">डिलीवरी समय (मिनट)</label>
                                <input type="number" name="delivery_eta_minutes" value="{{ $myBid ? $myBid->delivery_eta_minutes : 40 }}" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs font-bold">
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-gray-500 block mb-1">व्यापारी नोट</label>
                                <input type="text" name="seller_note" value="{{ $myBid ? $myBid->seller_note : 'फ्री होम डिलीवरी व असली क्वालिटी' }}" class="w-full px-3 py-2 rounded-xl border border-gray-300 text-xs">
                            </div>
                            <button type="submit" class="py-2.5 px-4 rounded-xl bg-gradient-to-r from-rose-600 to-amber-600 hover:from-rose-700 hover:to-amber-700 text-white text-xs font-black shadow-md transition cursor-pointer">
                                🔥 कम रेट बिड भेजें
                            </button>
                        </form>
                    </div>
                @empty
                    <div class="p-8 text-center text-xs font-bold text-gray-400 bg-slate-50 rounded-2xl">
                        अभी कोई ओपन रिवर्स-बिडिंग लिस्ट नहीं है।
                    </div>
                @endforelse
            </div>
        </div>

    </main>
</body>
</html>
