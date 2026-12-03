<!DOCTYPE html>
<html lang="hi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>लाइव ऑर्डर व बिडिंग तुलना ({{ $rfq->rfq_number }}) - VyaparIndia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen">

    <header class="bg-white border-b border-gray-200 sticky top-0 z-30 shadow-xs">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="{{ route('smart_order.index') }}" class="flex items-center gap-2.5">
                <div class="h-9 w-9 rounded-xl bg-blue-600 text-white font-black flex items-center justify-center text-base">V</div>
                <div>
                    <span class="font-black text-gray-900 text-sm sm:text-base">{{ $rfq->rfq_number }}</span>
                    <span class="ml-1.5 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $rfq->order_mode === 'nearest_express' ? '⚡ Nearest Express' : '🏆 Live Reverse Bidding' }}
                    </span>
                </div>
            </a>
            <button type="button" onclick="window.location.reload()" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                <i class="fa-solid fa-rotate"></i> ताज़ा भाव देखें
            </button>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold">
                {{ session('error') }}
            </div>
        @endif

        <!-- Status Summary Card -->
        <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-blue-950 rounded-3xl p-6 text-white shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="text-xs font-black uppercase tracking-wider text-emerald-300">
                    स्टेटस: {{ strtoupper($rfq->status) }}
                </span>
                <h1 class="text-xl sm:text-2xl font-black">{{ $rfq->customer_name }} • {{ $rfq->city }}</h1>
                <p class="text-xs text-slate-300">
                    कुल {{ count($rfq->items ?? []) }} आइटम्स | अनुमानित संदर्भ बिल: <strong>₹{{ number_format($rfq->reference_total, 2) }}</strong>
                </p>
            </div>

            @if($rfq->assignedSeller)
                <div class="bg-white/10 border border-white/20 rounded-2xl p-4 text-xs space-y-1">
                    <div class="text-emerald-300 font-black uppercase text-[10px]">डिलीवरी करने वाली दुकान</div>
                    <div class="text-sm font-black">{{ $rfq->assignedSeller->sellerPage->page_title ?? $rfq->assignedSeller->name }}</div>
                    <div class="text-slate-300">स्टेटस: <strong>{{ ucfirst($rfq->status) }}</strong> (Self-Delivery)</div>
                </div>
            @endif
        </div>

        <!-- Live Seller Bids & AI Store Comparison -->
        <div class="bg-white rounded-3xl border border-gray-200 p-5 sm:p-6 shadow-xs space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base sm:text-lg font-black text-gray-900">🏆 दुकानों के लाइव रेट व बिड्स (सबसे सस्ता ऊपर)</h2>
                    <p class="text-xs text-gray-500">व्यापारी इस पूरे बिल पर एक्स्ट्रा छूट देकर कम बिड लगा सकते हैं — आप जिसका बिड Accept करेंगे वही पूरा ऑर्डर पहुँचाएगा।</p>
                </div>
            </div>

            <div class="space-y-3">
                @forelse($rfq->bids as $idx => $bid)
                    @php
                        $isWinner = $bid->status === 'won';
                        $isCheapest = ($idx === 0);
                    @endphp
                    <div class="rounded-2xl border-2 {{ $isWinner ? 'border-emerald-500 bg-emerald-50/40' : ($isCheapest ? 'border-indigo-400 bg-indigo-50/20' : 'border-gray-200') }} p-4 flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-black text-sm text-gray-900">{{ $bid->seller_store_name }}</span>
                                @if($isWinner)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-600 text-white">✅ कन्फर्म विनर</span>
                                @elseif($isCheapest)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-400 text-slate-950">🔥 सबसे सस्ता (Lowest)</span>
                                @endif
                                @if($bid->distance_km)
                                    <span class="text-[11px] font-bold text-gray-500"><i class="fa-solid fa-location-dot text-rose-500"></i> {{ $bid->distance_km }} km दूर</span>
                                @endif
                                <span class="text-[11px] font-bold text-emerald-700"><i class="fa-solid fa-clock"></i> ~{{ $bid->delivery_eta_minutes }} मिनट डिलीवरी</span>
                            </div>
                            <p class="text-xs text-gray-600">{{ $bid->seller_note }}</p>
                            @if($bid->extra_discount > 0)
                                <div class="text-[11px] font-black text-emerald-700">
                                    🎉 व्यापारी ने पूरे बिल पर ₹{{ number_format($bid->extra_discount, 2) }} की एक्स्ट्रा छूट दी है!
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-4 shrink-0">
                            <div class="text-right">
                                <div class="text-[10px] font-bold text-gray-400 uppercase">कुल फाइनल बिल</div>
                                <div class="text-xl font-black text-gray-900">₹{{ number_format($bid->final_bid_amount, 2) }}</div>
                            </div>

                            @if(!in_array($rfq->status, ['accepted', 'dispatched', 'delivered']))
                                <form action="{{ route('smart_order.accept_bid', [$rfq->rfq_number, $bid->id]) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black shadow-md transition cursor-pointer">
                                        ✅ Accept &amp; ऑर्डर करें
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs font-bold text-gray-400 bg-slate-50 rounded-2xl">
                        अभी नजदीकी व्यापारियों के बिड आने बाकी हैं। कृपया थोड़ी देर में रिफ्रेश करें।
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Requested Items Summary -->
        <div class="bg-white rounded-3xl border border-gray-200 p-5 sm:p-6 shadow-xs space-y-3">
            <h3 class="text-sm font-black text-gray-900">📋 आपकी ऑर्डर लिस्ट ({{ count($rfq->items ?? []) }} आइटम्स)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 font-black uppercase text-[10px] border-y border-gray-200">
                            <th class="py-2 px-3">#</th>
                            <th class="py-2 px-3">आइटम</th>
                            <th class="py-2 px-3 text-center">मात्रा</th>
                            <th class="py-2 px-3 text-right">अनुमानित रेट</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($rfq->items ?? [] as $i => $it)
                            <tr>
                                <td class="py-2 px-3 font-bold text-gray-400">{{ $i + 1 }}</td>
                                <td class="py-2 px-3 font-bold text-gray-900">{{ $it['name'] ?? '' }}</td>
                                <td class="py-2 px-3 text-center font-bold">{{ $it['qty'] ?? 1 }} {{ $it['unit'] ?? 'pcs' }}</td>
                                <td class="py-2 px-3 text-right font-bold text-gray-700">₹{{ number_format($it['estimated_rate'] ?? 0, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    </main>
</body>
</html>
