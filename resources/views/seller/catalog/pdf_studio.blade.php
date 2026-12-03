<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Side-by-Side PDF Studio & AI Catalog Copilot - VyaparIndia</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Mozilla PDF.js for Native Client-Side PDF Rendering -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <!-- SheetJS for Native .xlsx Excel Export -->
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <style>
        .crop-canvas-container {
            cursor: crosshair;
            position: relative;
            user-select: none;
            display: inline-block;
        }
        .crop-selection-box {
            position: absolute;
            border: 2px dashed #4f46e5;
            background: rgba(79, 70, 229, 0.22);
            pointer-events: none;
            box-shadow: 0 0 16px rgba(79, 70, 229, 0.45);
            border-radius: 6px;
        }
        @keyframes pulseGlow {
            0% { transform: scale(0.96); opacity: 0; }
            50% { transform: scale(1.03); }
            100% { transform: scale(1); opacity: 1; }
        }
        .new-crop-glow {
            animation: pulseGlow 0.4s ease-out forwards;
            border-color: #10b981 !important;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.3) !important;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: rgba(0,0,0,0.03); }
        ::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.2); border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: rgba(0,0,0,0.35); }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen pb-20">

    <!-- Hidden Local PDF File Input -->
    <input type="file" id="pdfFileInput" accept="application/pdf" class="hidden" onchange="handleLocalPdfSelect(this.files)">

    <!-- Top Sticky Header -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-40 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                
                <div class="flex items-center gap-3">
                    <a href="{{ route('seller.catalog.gallery') }}" class="h-9 w-9 rounded-xl bg-gray-100 text-gray-700 hover:bg-gray-200 flex items-center justify-center text-sm transition">
                        <i class="fa-solid fa-arrow-left"></i>
                    </a>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-black text-gray-900 text-base tracking-tight">Interactive PDF Studio</span>
                            <span class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2.5 py-0.5 rounded-full border border-indigo-200 flex items-center gap-1.5">
                                <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Side-by-Side Live Workspace</span>
                            </span>
                        </div>
                        <p class="text-[11px] text-gray-500">
                            PDF select karein, rectangle drag karke crop karein — turant Bagal Gallery me save ho jayegi!
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <!-- AI Copilot Button -->
                    <button type="button" onclick="toggleAiDrawer()" class="px-3.5 py-2.5 rounded-xl bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white font-extrabold text-xs shadow-md shadow-indigo-600/25 flex items-center gap-1.5 transition active:scale-95">
                        <i class="fa-solid fa-wand-magic-sparkles text-amber-300"></i>
                        <span>AI Copilot</span>
                        <span id="aiHeaderStatusDot" class="h-2 w-2 rounded-full bg-amber-400"></span>
                    </button>

                    <!-- Open PDF Button -->
                    <button type="button" onclick="document.getElementById('pdfFileInput').click()" class="px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold text-xs shadow-md shadow-indigo-600/30 flex items-center gap-2 transition active:scale-95">
                        <i class="fa-solid fa-folder-open"></i>
                        <span>Open PDF</span>
                    </button>

                    <!-- Staged Excel Header Button -->
                    <button type="button" onclick="openStagedExcelModal()" id="btnStagedExcelBadge" class="hidden px-3.5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md shadow-emerald-600/25 flex items-center gap-1.5 transition active:scale-95" title="View Staged Excel Sheet">
                        <i class="fa-solid fa-table-list text-amber-300"></i>
                        <span>📊 Staged Sheet</span>
                        <span id="stagedExcelCountPill" class="px-1.5 py-0.5 rounded-md bg-white/20 text-[10px] font-black">0</span>
                    </button>

                    <a href="{{ route('seller.catalog.gallery') }}" class="px-3.5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 font-bold text-xs transition flex items-center gap-1.5">
                        <i class="fa-solid fa-images text-blue-600"></i>
                        <span>Media Vault</span>
                    </a>
                    
                    <a href="{{ route('seller.catalog.excel_mapper') }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-extrabold text-xs shadow-md shadow-emerald-600/20 flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-table-cells"></i>
                        <span>Excel Mapper</span>
                    </a>
                </div>
            </div>

            <!-- Suite Navigation Tabs -->
            <div class="flex items-center gap-6 border-t border-gray-100 pt-2 pb-1 overflow-x-auto">
                <a href="{{ route('seller.catalog.gallery') }}" class="pb-2 text-xs font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-2 whitespace-nowrap transition">
                    <i class="fa-solid fa-images"></i>
                    <span>1. Bulk Media Vault & Gallery</span>
                </a>
                <a href="{{ route('seller.catalog.pdf_studio') }}" class="pb-2 text-xs font-extrabold border-b-2 border-indigo-600 text-indigo-600 flex items-center gap-2 whitespace-nowrap">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>2. Side-by-Side PDF Studio</span>
                    <span id="navPageCountBadge" class="px-2 py-0.5 rounded-full text-[10px] bg-indigo-100 text-indigo-700 font-bold">Ready</span>
                </a>
                <a href="{{ route('seller.catalog.excel_mapper') }}" class="pb-2 text-xs font-bold border-b-2 border-transparent text-gray-500 hover:text-gray-900 flex items-center gap-2 whitespace-nowrap transition">
                    <i class="fa-solid fa-table-cells"></i>
                    <span>3. Excel Multi-Row Mapper</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Workspace Container -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5">
        
        <!-- Staged Sheet Recovery Alert -->
        <div id="stagedRecoveryBanner" class="hidden mb-4 p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-cloud-arrow-down text-emerald-600 text-base"></i>
                <span><b>Pichla Data Surakshit Hai:</b> Aapki pichli session ke <b id="stagedRecoveryCount" class="font-black text-emerald-700">0</b> items Staged Excel Sheet me maujood hain!</span>
            </div>
            <button type="button" onclick="openStagedExcelModal()" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition flex items-center gap-1 cursor-pointer">
                <span>Right Tab Kholein</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </button>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start" id="mainWorkspaceGrid">
            
            <!-- LEFT COLUMN: PDF View / Canvas & Tools -->
            <div id="pdfWorkspaceCol" class="lg:col-span-7 space-y-4 transition-all duration-300">
                
                <!-- STATE A: No PDF Loaded Yet (Drop Zone & File Selector) -->
                <div id="dropZoneContainer" class="bg-white rounded-3xl border-2 border-dashed border-indigo-300 hover:border-indigo-500 p-10 text-center transition cursor-pointer shadow-xs" onclick="document.getElementById('pdfFileInput').click()">
                    <div class="h-20 w-20 mx-auto rounded-3xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-4xl mb-4 shadow-inner">
                        <i class="fa-solid fa-file-pdf"></i>
                    </div>
                    <h3 class="text-lg font-black text-gray-900 mb-1">Apne Computer Se PDF Brochure Chunein</h3>
                    <p class="text-xs text-gray-500 max-w-md mx-auto mb-5 leading-relaxed">
                        Aapke computer me jahan bhi PDF catalog rakha hai (jaise Documents me <span class="font-mono text-indigo-600 font-bold">Plasto 2024.pdf</span> ya koi bhi PDF), use yahan select karein ya drag karke drop karein.
                    </p>
                    <div class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-indigo-600 text-white font-extrabold text-xs shadow-lg shadow-indigo-600/30 hover:bg-indigo-700 transition">
                        <i class="fa-solid fa-folder-open"></i>
                        <span>Choose PDF File from System</span>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-3">Supports any PDF catalog up to 100+ pages with instant zoom & crop</p>
                </div>

                <!-- STATE B: PDF Loaded Active Canvas Toolbar -->
                <div id="pdfActiveToolbar" class="bg-white p-3.5 rounded-2xl border border-gray-200 shadow-xs flex flex-wrap items-center justify-between gap-3 hidden">
                    
                    <div class="flex items-center gap-2 flex-wrap">
                        <!-- Prev / Next Controls -->
                        <button type="button" onclick="prevPdfPage()" id="btnPrevPage" class="h-9 w-9 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 flex items-center justify-center text-xs font-bold transition disabled:opacity-40" title="Previous Page">
                            <i class="fa-solid fa-chevron-left"></i>
                        </button>
                        
                        <!-- Page Selector Dropdown -->
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold text-gray-600">Page:</span>
                            <select id="pdfPageSelect" onchange="jumpToPdfPage(this.value)" class="px-3 py-1.5 rounded-xl border border-gray-300 text-xs font-extrabold text-gray-800 bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                <!-- Populated dynamically by PDF.js -->
                            </select>
                            <span class="text-xs text-gray-500 font-bold" id="pdfTotalPagesText">of 0</span>
                        </div>

                        <button type="button" onclick="nextPdfPage()" id="btnNextPage" class="h-9 w-9 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 flex items-center justify-center text-xs font-bold transition disabled:opacity-40" title="Next Page">
                            <i class="fa-solid fa-chevron-right"></i>
                        </button>

                        <!-- Zoom Controls -->
                        <div class="flex items-center bg-gray-100 p-0.5 rounded-xl ml-1">
                            <button type="button" onclick="adjustZoom(-0.2)" class="h-7 w-7 rounded-lg hover:bg-white text-gray-600 text-xs font-bold transition" title="Zoom Out">-</button>
                            <span class="text-[11px] font-black text-gray-700 px-2" id="zoomText">100%</span>
                            <button type="button" onclick="adjustZoom(0.2)" class="h-7 w-7 rounded-lg hover:bg-white text-gray-600 text-xs font-bold transition" title="Zoom In">+</button>
                        </div>

                        <!-- Auto-Fit Width Button -->
                        <button type="button" onclick="fitCanvasToWidth()" class="px-2.5 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition flex items-center gap-1" title="Fit to Container Width (Poori Width Dikhe)">
                            <i class="fa-solid fa-arrows-left-right"></i>
                            <span>Fit Width</span>
                        </button>

                        <!-- Fit Entire Page Button -->
                        <button type="button" onclick="fitCanvasToPage()" class="px-2.5 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition flex items-center gap-1" title="Fit Entire Page (Poora Page Ek Sath Dikhe)">
                            <i class="fa-solid fa-file-lines"></i>
                            <span>Fit Page</span>
                        </button>

                        <!-- 📊 Convert Current Page to Excel (Free & AI Modes) -->
                        <button type="button" onclick="toggleTextDrawer(true)" class="px-3 py-1.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black transition flex items-center gap-1.5 shadow-sm active:scale-95" title="Is current page ka text aur table Excel Sheet me convert karein">
                            <i class="fa-solid fa-file-excel text-amber-300"></i>
                            <span>Convert Page to Excel</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[9px] bg-white/20 text-white font-mono font-bold">0 Tokens / AI</span>
                        </button>

                        <!-- ⚡ NEW: 1-Click Autonomous Page Ingestion (Photos + Specs Auto-Crop & Extract) -->
                        <button type="button" onclick="openAiAutonomousPageModal()" id="btnHeaderAutonomousExtract" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-violet-600 via-purple-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white text-xs font-black transition flex items-center gap-1.5 shadow-md shadow-purple-600/30 active:scale-95 border border-purple-300/40 cursor-pointer" title="AI is page ki sabhi photos khud kaatega, naam/model/rate link karega aur examination grid dikhayega">
                            <i class="fa-solid fa-bolt text-amber-300 animate-pulse"></i>
                            <span>⚡ Is Page ko AI Extract</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[9px] bg-amber-400 text-slate-950 font-black">Photos + Text</span>
                        </button>

                        <!-- 📑 Manual All-Pages Grid Selector (Remove Company/Blank Pages, Send Selected to AI) -->
                        <button type="button" onclick="openAllPagesGridModal()" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-sky-600 to-blue-700 hover:from-sky-700 hover:to-blue-800 text-white text-xs font-black transition flex items-center gap-1.5 shadow-md shadow-blue-600/25 active:scale-95 cursor-pointer" title="Sare pages ek sath dekhein, company/blank pages hatayein aur baki AI ko bhejein">
                            <i class="fa-solid fa-table-cells-large text-sky-200"></i>
                            <span>📑 Sare Pages Dekhein & Chunein</span>
                        </button>

                        <!-- 🚀 1-Click Auto All Pages -> Skip Noise & Download Excel (.xlsx) -->
                        <button type="button" onclick="startAutonomousAllPagesScan()" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-amber-500 via-orange-500 to-rose-500 hover:from-amber-600 hover:to-rose-600 text-white text-xs font-black transition flex items-center gap-1.5 shadow-md shadow-orange-500/30 active:scale-95 cursor-pointer" title="1-Click me poora PDF scan karein: Company details/blank pages auto-skip honge aur Excel (.xlsx) ban jayegi">
                            <i class="fa-solid fa-robot text-white"></i>
                            <span>🚀 1-Click Auto PDF &rarr; Excel</span>
                        </button>

                        <!-- ✅ Manual Step-by-Step Page-by-Page Review, Edit & Approve -> Next Page -->
                        <button type="button" onclick="openStepByStepApproveModal()" class="px-3.5 py-1.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-700 hover:from-emerald-700 hover:to-teal-800 text-white text-xs font-black transition flex items-center gap-1.5 shadow-md shadow-emerald-600/25 active:scale-95 cursor-pointer" title="Har page ka Image + Text Excel table me dekhein, edit/approve karein, fir Next Page par jayein (100% Accuracy)">
                            <i class="fa-solid fa-check-double text-amber-300"></i>
                            <span>✅ Page-by-Page Approve</span>
                        </button>

                        <!-- 📥 Accumulated Staged Excel Sheet Badge & Trigger -->
                        <button type="button" onclick="openStagedExcelModal()" id="btnStagedExcelBadge" class="hidden px-3 py-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-black transition flex items-center gap-1.5 shadow-sm active:scale-95 animate-pulse" title="View & Download Accumulated Staged Excel Sheet">
                            <i class="fa-solid fa-list-check"></i>
                            <span>Staged Sheet</span>
                            <span class="px-1.5 py-0.5 rounded-md text-[9px] bg-white text-amber-900 font-mono font-bold" id="stagedExcelCountPill">0 Items</span>
                        </button>

                        <!-- Layout Toggle: Split vs Full Page -->
                        <button type="button" onclick="toggleLayoutMode()" id="btnLayoutToggle" class="px-2.5 py-1.5 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-extrabold transition flex items-center gap-1 border border-indigo-200" title="Toggle Full Page Wide View">
                            <i class="fa-solid fa-expand" id="layoutToggleIcon"></i>
                            <span id="layoutToggleText">Full View</span>
                        </button>
                    </div>

                    <!-- Right actions: File Info & Switch PDF -->
                    <div class="flex items-center gap-2">
                        <span id="activeFileNameBadge" class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2.5 py-1 rounded-xl border border-indigo-200 max-w-[160px] truncate" title="Active PDF">
                            catalog.pdf
                        </span>
                        <button type="button" onclick="document.getElementById('pdfFileInput').click()" class="px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition flex items-center gap-1">
                            <i class="fa-solid fa-rotate"></i>
                            <span>Change PDF</span>
                        </button>
                    </div>

                </div>

                <!-- STATE C: Canvas Container & Crop Area -->
                <div id="pdfCanvasCard" class="bg-white rounded-3xl border border-gray-200 p-4 shadow-sm space-y-4 hidden">
                    
                    <div class="flex items-center justify-between text-xs pb-1 border-b border-gray-100">
                        <span class="font-bold text-indigo-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-crosshairs animate-pulse"></i>
                            <span>Product ke chaaron taraf square box drag karein — direct <b>"Save Photo"</b> dabayein (Naam likhna optional hai):</span>
                        </span>
                        <span class="text-gray-400 font-mono text-[11px]" id="cropCoordsText">No region selected</span>
                    </div>

                    <!-- Big Canvas Viewport with 4-Way Scroll & Generous Height (No Flex Clipping Bug) -->
                    <div class="border rounded-2xl bg-slate-900/5 overflow-auto max-h-[84vh] p-6 text-center shadow-inner relative" id="canvasScrollArea">
                        
                        <div class="crop-canvas-container inline-block text-left align-top mx-auto" id="cropCanvasWrapper">
                            <canvas id="pdfPageCanvas" class="block shadow-md bg-white rounded-lg"></canvas>
                            
                            <!-- Visual Selection Box on Canvas -->
                            <div class="crop-selection-box hidden" id="cropSelectionBox"></div>

                            <!-- ⚡ Floating Instant Action Bubble (Appears right on square when mouse released) -->
                            <div id="cropActionBubble" onmousedown="event.stopPropagation()" onmouseup="event.stopPropagation()" onclick="event.stopPropagation()" class="absolute z-30 bg-gray-900/95 text-white p-2.5 rounded-2xl shadow-2xl border border-white/20 flex items-center gap-2 backdrop-blur-md hidden transition-all">
                                <button type="button" onclick="extractAndPushToGallery()" id="btnBubbleSave" class="px-3.5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-gray-950 font-black text-xs flex items-center gap-1.5 transition shadow-lg shadow-emerald-500/30 whitespace-nowrap active:scale-95 cursor-pointer" title="Sirf Photo ko Crop karke Gallery me save karein">
                                    <i class="fa-solid fa-bolt text-sm"></i>
                                    <span>⚡ Save Photo</span>
                                </button>
                                <button type="button" onclick="extractBoxToExcel()" id="btnBubbleExtractText" class="px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-500 text-white font-black text-xs flex items-center gap-1.5 transition shadow-lg shadow-indigo-600/30 whitespace-nowrap active:scale-95 cursor-pointer" title="Box ke andar ka text / table nikalkar Excel Mapper me bhejein (Left/Right Column safe)">
                                    <i class="fa-solid fa-table-cells"></i>
                                    <span>📋 Box &rarr; Excel</span>
                                </button>
                                <input type="text" id="bubbleTitleInput" placeholder="(Optional Naam/Category)" class="px-3 py-1.5 rounded-xl bg-white/10 text-white placeholder-gray-400 text-xs border border-white/20 focus:outline-none focus:ring-2 focus:ring-emerald-400 w-36 font-medium" onkeydown="if(event.key === 'Enter') extractAndPushToGallery()">
                                <button type="button" onclick="resetCropBox()" class="h-8 w-8 rounded-xl hover:bg-white/20 text-gray-400 hover:text-white flex items-center justify-center text-xs cursor-pointer" title="Cancel Selection">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                            </div>

                        </div>

                    </div>

                    <!-- Bottom Action Bar -->
                    <div class="bg-slate-50 p-4 rounded-2xl border border-gray-200 flex flex-wrap items-center justify-between gap-3" id="bottomCropBar">
                        <div class="flex items-center gap-2 flex-1 min-w-[240px]">
                            <label class="text-xs font-bold text-gray-700 whitespace-nowrap">Product Name (Optional):</label>
                            <input type="text" id="cropProductTitle" placeholder="(Optional) e.g. CPVC Elbow, UPVC Tee... Khaali chhodne par bhi save ho jayega" class="w-full px-3 py-2 text-xs rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-600 bg-white font-medium" oninput="syncTitles(this.value)">
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" id="btnExtractToGallery" onclick="extractAndPushToGallery()" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-md shadow-emerald-600/30 flex items-center gap-2 transition active:scale-95 cursor-pointer">
                                <i class="fa-solid fa-bolt"></i>
                                <span>Save Crop To Gallery</span>
                            </button>
                            <button type="button" onclick="resetCropBox()" class="px-3 py-2.5 rounded-xl bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-bold transition">
                                Reset Box
                            </button>
                        </div>
                    </div>

                </div>

            </div>

            <!-- RIGHT COLUMN: Interactive Side-by-Side Workstation (AI Copilot + Staged Sheet + Media Vault) -->
            <div id="galleryCol" class="lg:col-span-5 space-y-4 transition-all duration-300">
                
                <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden sticky top-20 flex flex-col h-[85vh]">
                    
                    <!-- 1. Workstation Tab Navigation Bar -->
                    <div class="p-2 border-b border-gray-200 bg-slate-900 text-white flex items-center justify-between shrink-0">
                        <div class="flex items-center gap-1 bg-white/10 p-1 rounded-xl">
                            <!-- Tab 1: AI Copilot -->
                            <button type="button" onclick="switchRightPanelTab('ai')" id="tabBtnRightAi" class="px-3 py-1.5 rounded-lg text-xs font-black transition flex items-center gap-1.5 bg-indigo-600 text-white shadow-xs cursor-pointer">
                                <i class="fa-solid fa-robot text-amber-300"></i>
                                <span>AI Copilot</span>
                            </button>
                            <!-- Tab 2: Staged Excel Sheet -->
                            <button type="button" onclick="switchRightPanelTab('sheet')" id="tabBtnRightSheet" class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-gray-300 hover:text-white cursor-pointer">
                                <i class="fa-solid fa-file-excel text-emerald-400"></i>
                                <span>Staged Excel</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[9px] bg-emerald-500 text-white font-mono font-bold" id="rightTabStagedCount">0</span>
                            </button>
                            <!-- Tab 3: Media Gallery Vault -->
                            <button type="button" onclick="switchRightPanelTab('gallery')" id="tabBtnRightGallery" class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-gray-300 hover:text-white cursor-pointer">
                                <i class="fa-solid fa-images text-indigo-300"></i>
                                <span>Media Vault</span>
                                <span class="px-1.5 py-0.2 rounded-full text-[9px] bg-white/20 text-gray-300 font-mono" id="rightTabGalleryCount">{{ count($galleryImages) }}</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-1.5">
                            <!-- Toggle Split Width (7:5 vs 6:6) -->
                            <button type="button" onclick="toggle5050Split()" id="btn5050Split" class="h-8 px-2 rounded-xl bg-white/10 hover:bg-white/20 text-gray-200 text-xs font-bold transition flex items-center gap-1 cursor-pointer" title="Toggle 50/50 Side-by-Side Split">
                                <i class="fa-solid fa-table-columns text-amber-300"></i>
                                <span class="text-[10px]" id="splitModeText">50/50</span>
                            </button>
                            <!-- API Key button -->
                            <button type="button" onclick="toggleApiKeyPanel()" class="h-8 w-8 rounded-xl bg-white/10 hover:bg-white/20 text-gray-200 flex items-center justify-center text-xs transition cursor-pointer" title="API Key Setup">
                                <i class="fa-solid fa-key text-amber-400"></i>
                            </button>
                        </div>
                    </div>

                    <!-- 2. TAB 1: AI Copilot (Side-by-Side, Zero Clashing, Never Disappears) -->
                    <div id="rightTabContentAi" class="flex-1 flex flex-col min-h-0 bg-white">
                        <!-- API Key Configuration Dropdown Panel -->
                        <div id="apiKeyPanel" class="p-3 bg-indigo-50 border-b border-indigo-100 space-y-2.5 hidden shrink-0">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black text-indigo-900 flex items-center gap-1.5">
                                    <i class="fa-solid fa-key text-indigo-600"></i>
                                    <span>AI API Key (OpenAI / Gemini)</span>
                                </span>
                                <span id="keyStatusPill" class="px-2 py-0.5 rounded-md text-[9px] font-bold bg-indigo-100 text-indigo-800">⚡ Server Key Auto</span>
                            </div>
                            <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-2 text-[10px] text-emerald-800 leading-relaxed">
                                <i class="fa-solid fa-circle-check text-emerald-600 mr-1"></i>
                                Server me <b>OPENAI_KEY</b> ya <b>OPENAI_API_KEY</b> maujood hai toh yahan key dalna zaroori nahi hai.
                            </div>
                            <div class="flex items-center gap-1.5">
                                <input type="password" id="geminiApiKeyInput" placeholder="sk-... ya AIza... (Paste Key)" class="flex-1 px-2.5 py-1.5 text-xs rounded-xl border border-indigo-200 bg-white focus:outline-none focus:ring-2 focus:ring-indigo-600 font-mono">
                                <button type="button" onclick="saveGeminiApiKey()" class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold shadow-sm transition cursor-pointer">
                                    Save
                                </button>
                                <button type="button" onclick="clearGeminiApiKey()" class="px-2 py-1.5 text-rose-600 text-[10px] hover:underline cursor-pointer">Clear</button>
                            </div>
                        </div>

                        <!-- Active Page Context Badge -->
                        <div class="px-3 py-1.5 bg-slate-50 border-b border-gray-100 flex items-center justify-between text-[11px] shrink-0">
                            <span class="font-bold text-gray-700 flex items-center gap-1">
                                <i class="fa-solid fa-file-lines text-indigo-600"></i>
                                <span id="aiPageContextStatus">Page 1 Active</span>
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[9px] bg-indigo-100 text-indigo-800 font-mono font-bold" id="aiModelBadge">OpenAI / Gemini</span>
                        </div>

                        <!-- AI Quick Action Chips -->
                        <div class="p-2 border-b border-gray-100 bg-gray-50/80 flex items-center gap-1.5 overflow-x-auto text-[11px] whitespace-nowrap shrink-0">
                            <button type="button" onclick="askAiPrompt('Is page ke sabhi products identify karke unke standard names list karo.')" class="px-2.5 py-1 rounded-lg bg-white border border-gray-200 hover:bg-indigo-50 text-gray-700 font-medium transition cursor-pointer">
                                🔍 Products pehchano
                            </button>
                            <button type="button" onclick="askAiPrompt('Is page ke sabhi items ke sizes aur rates/MRP table format me extract karo.')" class="px-2.5 py-1 rounded-lg bg-white border border-gray-200 hover:bg-indigo-50 text-gray-700 font-medium transition cursor-pointer">
                                📏 Sizes & Rates Table
                            </button>
                            <button type="button" onclick="askAiPrompt('Agar me crop kar raha hu, to product card title aur HSN code suggest karo.')" class="px-2.5 py-1 rounded-lg bg-white border border-gray-200 hover:bg-indigo-50 text-gray-700 font-medium transition cursor-pointer">
                                💡 HSN & Title
                            </button>
                        </div>

                        <!-- Chat Message Stream (Scrollable) -->
                        <div class="flex-1 p-3.5 overflow-y-auto space-y-3" id="aiChatMessages">
                            <!-- Welcome Message from AI -->
                            <div class="flex items-start gap-2.5">
                                <div class="h-7 w-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs shrink-0 mt-0.5">
                                    <i class="fa-solid fa-robot"></i>
                                </div>
                                <div class="bg-gray-100 text-gray-800 p-3 rounded-2xl rounded-tl-sm text-xs leading-relaxed max-w-[90%] space-y-1">
                                    <p class="font-bold text-gray-900">Namaste! Mai aapka AI Catalog Copilot hu.</p>
                                    <p>Left side me PDF dekhein aur mujhse table nikalwayein:</p>
                                    <ul class="list-disc list-inside text-gray-600 space-y-0.5 text-[11px]">
                                        <li>Is page ke sabhi items aur rates ka neat table banao</li>
                                        <li>Table ke neeche <b>"इस टेबल को एक्सेल शीट में जोड़ें"</b> dabayein</li>
                                        <li>Dono side-by-side khule rahenge — koi popup gayab nahi hoga!</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- Chat Input Bar -->
                        <div class="p-2.5 border-t border-gray-200 bg-white shrink-0">
                            <div class="flex items-center gap-2">
                                <input type="text" id="aiChatInput" placeholder="AI se poochein (e.g. Is page ke sabhi items batao)..." class="flex-1 px-3 py-2 text-xs rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-600 font-medium" onkeydown="if(event.key === 'Enter') sendAiMessage()">
                                <button type="button" onclick="sendAiMessage()" id="btnSendAi" class="h-8 w-8 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white flex items-center justify-center text-xs transition shadow-sm active:scale-95 cursor-pointer">
                                    <i class="fa-solid fa-paper-plane"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 3. TAB 2: Staged Excel Sheet (Live Side-by-Side Comparison & Inline Editing) -->
                    <div id="rightTabContentSheet" class="flex-1 flex flex-col min-h-0 bg-white hidden">
                        <!-- Top Toolbar of Staged Sheet -->
                        <div class="p-2.5 bg-slate-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
                            <div class="flex items-center gap-1.5 text-xs font-black text-gray-800">
                                <i class="fa-solid fa-file-excel text-emerald-600"></i>
                                <span id="rightTabStagedCountText">0 Items Staged</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="downloadStagedExcelAsCsv()" class="px-2.5 py-1.5 rounded-lg bg-white border border-emerald-300 hover:bg-emerald-50 text-emerald-800 font-extrabold text-[11px] flex items-center gap-1 transition shadow-2xs cursor-pointer">
                                    <i class="fa-solid fa-download text-emerald-600"></i>
                                    <span>CSV</span>
                                </button>
                                <button type="button" onclick="openStagedInExcelMapper()" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px] flex items-center gap-1 transition shadow-xs active:scale-95 cursor-pointer">
                                    <i class="fa-solid fa-table-cells"></i>
                                    <span>Open Mapper &rarr;</span>
                                </button>
                                <button type="button" onclick="clearStagedExcelRows()" class="h-7 w-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center text-xs transition cursor-pointer" title="Clear Sheet">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Hint banner -->
                        <div class="px-3 py-1.5 bg-amber-50/70 border-b border-amber-200 text-[10px] text-amber-900 flex items-center gap-1.5 shrink-0">
                            <i class="fa-solid fa-pencil text-amber-600"></i>
                            <span>Aap kisi bhi Name ya Rate par click karke use turant yahan edit/theek kar sakte hain!</span>
                        </div>

                        <!-- Staged Rows Table Preview (Scrollable) -->
                        <div class="flex-1 overflow-y-auto overflow-x-auto min-h-0">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead class="bg-gray-100 text-[10px] font-black text-gray-600 uppercase border-b border-gray-200 sticky top-0 z-10">
                                    <tr>
                                        <th class="p-2 border-r border-gray-200">P.</th>
                                        <th class="p-2 border-r border-gray-200">Product Name</th>
                                        <th class="p-2 border-r border-gray-200">Description / Specs</th>
                                        <th class="p-2 border-r border-gray-200">Size</th>
                                        <th class="p-2 border-r border-gray-200">MRP</th>
                                        <th class="p-2 border-r border-gray-200">Code</th>
                                        <th class="p-2 text-center">Del</th>
                                    </tr>
                                </thead>
                                <tbody id="rightTabStagedTableBody" class="divide-y divide-gray-100 text-[11px]">
                                    <!-- Populated dynamically -->
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 4. TAB 3: Media Vault Gallery -->
                    <div id="rightTabContentGallery" class="flex-1 flex flex-col min-h-0 bg-white p-3.5 space-y-3 hidden overflow-y-auto">
                        <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                            <div>
                                <h3 class="text-xs font-black text-gray-900">Media Vault Gallery</h3>
                                <p class="text-[10px] text-gray-500">Cropped photos kram-anusar</p>
                            </div>
                            <a href="{{ route('seller.catalog.gallery') }}" target="_blank" class="h-7 w-7 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 flex items-center justify-center text-xs transition" title="Open Full Vault">
                                <i class="fa-solid fa-up-right-from-square"></i>
                            </a>
                        </div>
                        <div class="space-y-2.5 overflow-y-auto pr-1 divide-y divide-gray-100/50" id="sideGalleryList">
                            @forelse($galleryImages as $gImg)
                                @php
                                    $cardFolder = $gImg['folder'] ?? $gImg['category'] ?? 'General';
                                @endphp
                                <div class="gallery-item-card flex items-center gap-3 p-2.5 rounded-2xl bg-gray-50 hover:bg-indigo-50/50 border border-gray-200 transition group" id="card_img_{{ $gImg['id'] }}" data-img-url="{{ $gImg['url'] }}">
                                    <div class="h-14 w-14 rounded-xl bg-white border border-gray-200 p-1 flex items-center justify-center shrink-0 overflow-hidden shadow-2xs">
                                        <img src="{{ $gImg['asset_url'] }}" alt="{{ $gImg['name'] }}" class="max-h-full max-w-full object-contain" onerror="this.onerror=null; this.parentElement.innerHTML='<i class=\'fa-solid fa-image text-gray-300 text-lg\'></i>';">
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-xs font-bold text-gray-900 truncate" id="card_name_{{ $gImg['id'] }}" title="{{ $gImg['name'] }}">
                                            {{ $gImg['name'] }}
                                        </h4>
                                        <div class="flex items-center gap-1.5 text-[10px] text-gray-500 mt-0.5 flex-wrap">
                                            <span class="px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-100 text-indigo-700 font-bold" id="card_folder_{{ $gImg['id'] }}">
                                                {{ $cardFolder }}
                                            </span>
                                            <span>{{ $gImg['size_kb'] }} KB</span>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <button type="button" onclick="openEditCropModal('{{ $gImg['id'] }}', '{{ addslashes($gImg['name']) }}', '{{ addslashes($cardFolder) }}', '{{ $gImg['url'] }}', '{{ $gImg['asset_url'] }}')" title="Edit Details & Folder" class="h-8 w-8 rounded-xl bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-700 flex items-center justify-center text-xs transition cursor-pointer">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>
                                        <a href="{{ route('seller.catalog.excel_mapper') }}?assign_img={{ urlencode($gImg['url']) }}" title="Assign to Excel Rows" class="h-8 w-8 rounded-xl bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-700 flex items-center justify-center text-xs transition">
                                            <i class="fa-solid fa-arrow-right"></i>
                                        </a>
                                        <button type="button" onclick="deleteSideGalleryImage('{{ $gImg['url'] }}', '{{ $gImg['id'] }}', '{{ addslashes($gImg['name']) }}')" title="Delete from Vault" class="h-8 w-8 rounded-xl bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-600 flex items-center justify-center text-xs transition cursor-pointer">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </div>
                                </div>
                            @empty
                                <div class="py-12 text-center space-y-2" id="sideGalleryEmptyPrompt">
                                    <div class="h-12 w-12 mx-auto rounded-2xl bg-gray-100 text-gray-400 flex items-center justify-center text-lg">
                                        <i class="fa-solid fa-images"></i>
                                    </div>
                                    <h4 class="text-xs font-bold text-gray-700">Gallery abhi khali hai</h4>
                                    <p class="text-[11px] text-gray-400 max-w-xs mx-auto">
                                        Left side me PDF par rectangle box drag karein aur "Save Photo" dabayein.
                                    </p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                </div>

            </div>

        </div>

    </div>

    <!-- Hidden Native Crop Canvas for Generating Exact Snippets -->
    <canvas id="hiddenCropCanvas" style="display: none;"></canvas>

    <!-- Notification Toast -->
    <div id="toastNotification" class="fixed bottom-6 right-6 z-50 bg-gray-900 text-white px-5 py-3 rounded-2xl shadow-2xl flex items-center gap-3 text-xs font-bold transition-all duration-300 opacity-0 pointer-events-none transform translate-y-4">
        <i class="fa-solid fa-circle-check text-emerald-400 text-sm" id="toastIcon"></i>
        <span id="toastMsg">Notification message</span>
    </div>

    <!-- ======================================================= -->
    <!-- 📄 CONVERT CURRENT PAGE TO EXCEL SLIDE-OVER DRAWER       -->
    <!-- ======================================================= -->
    <div id="textDrawerOverlay" class="fixed top-16 right-4 bottom-4 w-full max-w-lg z-40 hidden flex justify-end pointer-events-none transition-all duration-300">
        <div class="w-full bg-white h-full shadow-2xl rounded-3xl border border-gray-200 flex flex-col pointer-events-auto overflow-hidden" onclick="event.stopPropagation()">
            
            <!-- Drawer Header -->
            <div class="p-4 border-b border-gray-200 bg-slate-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="h-9 w-9 rounded-xl bg-gradient-to-br from-emerald-600 to-teal-700 flex items-center justify-center text-sm shadow-md">
                        <i class="fa-solid fa-file-excel text-amber-300"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-black tracking-tight">Convert Page to Excel</h3>
                            <span class="px-2 py-0.5 rounded-full text-[10px] bg-white/10 text-emerald-300 font-mono font-bold" id="extractedLineCountBadge">0 Lines</span>
                        </div>
                        <p class="text-[11px] text-gray-400" id="textDrawerPageContext">Page 1</p>
                    </div>
                </div>

                <button type="button" onclick="toggleTextDrawer(false)" class="h-8 w-8 rounded-xl bg-white/10 hover:bg-white/20 text-gray-300 flex items-center justify-center text-sm transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Tab Switcher: Free Native vs AI Smart Table -->
            <div class="flex border-b border-gray-200 bg-gray-50 p-1.5 gap-1.5">
                <button type="button" onclick="switchTextDrawerTab('native')" id="tabBtnNative" class="flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 bg-white text-indigo-700 shadow-2xs border border-gray-200">
                    <i class="fa-solid fa-bolt text-amber-500"></i>
                    <span>Free Text Lines</span>
                    <span class="px-1.5 py-0.5 rounded text-[9px] bg-emerald-100 text-emerald-800 font-mono">0 Tokens</span>
                </button>
                <button type="button" onclick="switchTextDrawerTab('ai')" id="tabBtnAi" class="flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 text-gray-600 hover:text-gray-900">
                    <i class="fa-solid fa-wand-magic-sparkles text-violet-600"></i>
                    <span>AI Smart Table</span>
                    <span class="px-1.5 py-0.5 rounded text-[9px] bg-violet-100 text-violet-800 font-mono">Single Page</span>
                </button>
            </div>

            <!-- TAB 1: Free Native PDF.js Lines Extractor (0 AI Tokens) -->
            <div id="nativeDrawerTabContent" class="flex-1 flex flex-col min-h-0">
                <!-- ⚡ Box Mode Active Banner (Visible when user used 'Box -> Excel') -->
                <div id="drawerBoxModeBanner" class="hidden px-3.5 py-2 bg-indigo-50 border-b border-indigo-200 flex items-center justify-between text-xs">
                    <div class="flex items-center gap-2 text-indigo-900 font-extrabold text-[11px]">
                        <i class="fa-solid fa-crop-simple text-indigo-600"></i>
                        <span id="drawerBoxModeText">Selected Box Text (Middle image/Side column safe)</span>
                    </div>
                    <button type="button" onclick="resetToFullPageExtraction()" class="px-2 py-0.5 rounded-lg bg-white border border-indigo-200 hover:bg-indigo-100 text-indigo-700 font-bold text-[10px]">
                        Switch to Full Page
                    </button>
                </div>

                <!-- Category Input & Noise Filter Bar -->
                <div class="px-3.5 py-2 bg-slate-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2 flex-1 min-w-[200px]">
                        <label class="font-bold text-gray-700 whitespace-nowrap text-[11px]">Set Category:</label>
                        <input type="text" id="textDrawerCategoryInput" placeholder="e.g. CPVC, Hardware, Brass..." value="General Hardware" class="px-2.5 py-1 text-xs rounded-xl border border-gray-300 bg-white font-bold text-gray-800 focus:outline-none focus:ring-2 focus:ring-emerald-500 w-full max-w-[210px]" title="Ye Category sabhi extracted rows ko assign hogi">
                    </div>
                    <label class="flex items-center gap-1.5 text-[11px] font-semibold text-gray-600 cursor-pointer select-none">
                        <input type="checkbox" id="textDrawerFilterNoise" checked onchange="toggleNoiseFiltering()" class="rounded text-indigo-600 cursor-pointer">
                        <span>Filter Noise ("Available" etc.)</span>
                    </label>
                </div>

                <!-- Toolbar Actions: Select All, Copy, Send -->
                <div class="p-3 bg-violet-50 border-b border-violet-100 flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="toggleSelectAllTextLines(true)" class="px-2.5 py-1 rounded-lg bg-white border border-violet-200 hover:bg-violet-100 text-violet-800 font-bold text-[11px]">
                            Select All
                        </button>
                        <button type="button" onclick="toggleSelectAllTextLines(false)" class="px-2.5 py-1 rounded-lg bg-white border border-gray-200 hover:bg-gray-100 text-gray-600 font-medium text-[11px]">
                            Clear
                        </button>
                        <span class="text-[11px] font-bold text-violet-900 ml-1" id="selectedLineCountText">0 Selected</span>
                    </div>

                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="copySelectedLinesToClipboard()" class="px-3 py-1.5 rounded-xl bg-white border border-violet-300 hover:bg-violet-100 text-violet-800 font-extrabold text-[11px] flex items-center gap-1">
                            <i class="fa-solid fa-copy"></i>
                            <span>Copy</span>
                        </button>
                        <button type="button" onclick="sendSelectedLinesToExcelMapper()" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-[11px] flex items-center gap-1.5 shadow-sm active:scale-95">
                            <i class="fa-solid fa-table-cells"></i>
                            <span>Send to Excel Mapper &rarr;</span>
                        </button>
                    </div>
                </div>

                <!-- Hint text -->
                <div class="px-4 py-2 bg-gray-50 border-b border-gray-100 text-[11px] text-gray-600 flex items-center gap-1.5">
                    <i class="fa-solid fa-circle-info text-indigo-600"></i>
                    <span>Lines select karein aur <b>"Send to Excel Mapper"</b> dabayein — bina kisi AI token ke turant table ban jayega!</span>
                </div>

                <!-- Extracted Lines List -->
                <div class="flex-1 p-4 overflow-y-auto space-y-1.5" id="extractedLinesList">
                    <p class="text-xs text-gray-400 text-center py-8">PDF load hone par is page ke sabhi text lines yahan dikhenge...</p>
                </div>
            </div>

            <!-- TAB 2: AI Smart Table Extractor (Single Page Token-Conserving) -->
            <div id="aiDrawerTabContent" class="flex-1 flex flex-col min-h-0 hidden p-4 space-y-4 overflow-y-auto">
                <!-- Token Safe Guarantee Banner -->
                <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-2xl text-xs text-emerald-900 space-y-1">
                    <div class="flex items-center gap-2 font-black text-emerald-800">
                        <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                        <span>100% Token Protection Active</span>
                    </div>
                    <p class="text-[11px] text-emerald-700 leading-relaxed">
                        AI sirf samne khule hue <b class="underline">Page <span id="aiActivePageNum">1</span></b> ka text padhega. Baki pages ko bilkul scan nahi karega taaki aapke tokens bilkul waste na hon.
                    </p>
                </div>

                <!-- AI Extract Button -->
                <div class="text-center space-y-2 pt-2">
                    <button type="button" onclick="runAiPageTableExtraction()" id="btnRunAiExtract" class="w-full py-3 px-4 rounded-2xl bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white font-black text-xs shadow-lg shadow-violet-600/30 transition flex items-center justify-center gap-2 active:scale-95 cursor-pointer">
                        <i class="fa-solid fa-wand-magic-sparkles text-amber-300"></i>
                        <span id="btnRunAiExtractText">✨ AI se Is Page ka Table Excel me Nikalein</span>
                    </button>
                    <p class="text-[10px] text-gray-400">Current page se Product Name, Size, MRP aur Category automatic table me convert honge</p>
                </div>

                <!-- Loading State -->
                <div id="aiExtractLoading" class="hidden text-center py-8 space-y-2">
                    <i class="fa-solid fa-circle-notch fa-spin text-2xl text-indigo-600"></i>
                    <p class="text-xs font-bold text-gray-700">AI current page ko analyze kar raha hai...</p>
                    <p class="text-[11px] text-gray-400">Tokens bachane ke liye sirf Page <span id="aiLoadingPageNum">1</span> scan ho raha hai</p>
                </div>

                <!-- Extracted AI Table Result Preview -->
                <div id="aiExtractResultArea" class="hidden space-y-3">
                    <div class="flex items-center justify-between pb-1 border-b border-gray-100">
                        <span class="text-xs font-black text-gray-900" id="aiResultRowCount">0 Items Extracted</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] bg-violet-100 text-violet-800 font-mono font-bold" id="aiResultProviderBadge">AI</span>
                    </div>

                    <div class="border border-gray-200 rounded-2xl overflow-hidden max-h-64 overflow-y-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-gray-100 text-[10px] font-black text-gray-600 uppercase border-b border-gray-200">
                                <tr>
                                    <th class="p-2">Product Name</th>
                                    <th class="p-2">Model No</th>
                                    <th class="p-2">Item Code</th>
                                    <th class="p-2">Size</th>
                                    <th class="p-2">MRP</th>
                                    <th class="p-2">Category</th>
                                </tr>
                            </thead>
                            <tbody id="aiTablePreviewBody" class="divide-y divide-gray-100 text-[11px]">
                                <!-- Populated dynamically -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-2 pt-1">
                        <!-- Direct Save & List in Store -->
                        <button type="button" onclick="directSaveAiTableToCatalog()" id="btnDirectSaveCatalog" class="w-full py-2.5 px-4 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black text-xs shadow-md transition flex items-center justify-center gap-2 active:scale-95 cursor-pointer">
                            <i class="fa-solid fa-cloud-arrow-up text-amber-300"></i>
                            <span>🚀 1-Click Save & List Products in Store</span>
                        </button>

                        <div class="grid grid-cols-2 gap-2">
                            <!-- Download CSV / Excel -->
                            <button type="button" onclick="downloadAiTableAsExcel()" class="py-2 px-3 rounded-xl bg-white hover:bg-gray-50 text-emerald-700 font-bold text-xs border border-emerald-300 transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer">
                                <i class="fa-solid fa-file-excel text-emerald-600"></i>
                                <span>📥 Download Excel</span>
                            </button>

                            <!-- Push to Excel Mapper -->
                            <button type="button" onclick="sendAiTableToExcelMapper()" class="py-2 px-3 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 font-bold text-xs border border-indigo-200 transition flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer" title="Spreadsheet me open karein taaki photos link kar sakein">
                                <i class="fa-solid fa-table-cells text-indigo-600"></i>
                                <span>✏️ Edit & Link Photos</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

        <!-- ======================================================= -->
    <!-- ⚡ AUTONOMOUS PAGE INGESTION EXAMINATION MODAL             -->
    <!-- (Photos + Details Auto-Crop, Review & 1-Click List)       -->
    <!-- ======================================================= -->
    <div id="aiAutonomousPageModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md z-50 hidden flex items-center justify-center p-3 sm:p-5 overflow-y-auto" onclick="closeAiAutonomousPageModal()">
        <div class="bg-white rounded-3xl max-w-5xl w-full shadow-2xl border border-purple-200 overflow-hidden flex flex-col my-auto max-h-[92vh] animate-in fade-in zoom-in duration-200" onclick="event.stopPropagation()">
            <!-- Modal Header -->
            <div class="p-4 sm:p-5 bg-gradient-to-r from-slate-950 via-purple-950 to-indigo-950 text-white flex items-center justify-between shrink-0 border-b border-purple-500/30">
                <div class="flex items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-slate-950 flex items-center justify-center text-xl font-black shadow-lg shadow-amber-500/30 shrink-0">
                        <i class="fa-solid fa-bolt"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="text-base sm:text-lg font-black tracking-tight">⚡ AI 1-Click Page Auto-Extract & Ingestion</h3>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-400 text-slate-950 font-mono" id="aiAutoPageBadge">Page 1</span>
                        </div>
                        <p class="text-xs text-purple-200 mt-0.5">
                            AI is page ki sabhi <strong>Product Photos खुद Crop करके Vault में सेव करेगा</strong> और साथ ही <strong>Model, Name, Size व Rate</strong> को ऑटो-लिंक करके लिस्ट तैयार करेगा।
                        </p>
                    </div>
                </div>
                <button type="button" onclick="closeAiAutonomousPageModal()" class="h-9 w-9 rounded-xl bg-white/10 hover:bg-white/20 text-gray-300 hover:text-white flex items-center justify-center text-sm transition cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Body: Loading State -->
            <div id="aiAutoModalLoading" class="py-16 text-center space-y-4 px-6">
                <div class="inline-block p-4 rounded-3xl bg-purple-50 text-purple-600 text-4xl shadow-inner animate-bounce">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
                <div class="space-y-1">
                    <h4 class="font-black text-sm text-gray-900" id="aiAutoLoadingTitle">AI Page Visuals & Text Inspect Kar Raha Hai...</h4>
                    <p class="text-xs text-gray-500 max-w-md mx-auto">
                        Computer Vision तकनीक से इस पेज पर मौजूद प्रोडक्ट्स की फोटो क्रॉप हो रही हैं और उनके मॉडल कोड्स व रेट्स एक साथ लिंक हो रहे हैं।
                    </p>
                </div>
                <div class="w-48 h-1.5 bg-gray-100 rounded-full mx-auto overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-purple-600 to-indigo-600 animate-pulse"></div>
                </div>
            </div>

            <!-- Modal Body: Examination Grid -->
            <div id="aiAutoModalContent" class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-4 hidden text-xs">
                <!-- Summary Bar -->
                <div class="flex items-center justify-between bg-gradient-to-r from-purple-50 via-indigo-50 to-purple-50 p-3 rounded-2xl border border-purple-200 flex-wrap gap-2">
                    <div class="flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-xl bg-purple-600 text-white font-black text-xs shadow-xs" id="aiAutoDetectedCount">0 Products Found</span>
                        <span class="text-gray-600 text-xs">सभी प्रोडक्ट्स की फोटो और डिटेल्स नीचे तैयार हैं। आप सीधे यहीं एडिट भी कर सकते हैं:</span>
                    </div>
                    <span class="text-[11px] font-bold text-purple-800 bg-white px-3 py-1 rounded-xl border border-purple-200" id="aiAutoProviderBadge">AI Engine</span>
                </div>

                <!-- Products Editable Table / Cards -->
                <div class="border border-gray-200 rounded-2xl overflow-hidden shadow-2xs bg-white">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-gray-100/90 text-[11px] font-black text-gray-700 uppercase border-b border-gray-200 sticky top-0 backdrop-blur-xs">
                            <tr>
                                <th class="p-3 w-10 text-center">#</th>
                                <th class="p-3 min-w-[80px]">फोटो (Auto-Crop)</th>
                                <th class="p-3 min-w-[200px]">Product Name (टाइटल)</th>
                                <th class="p-3 min-w-[100px]">Model No</th>
                                <th class="p-3 min-w-[90px]">Item Code / SKU</th>
                                <th class="p-3 min-w-[90px]">Size (आकार)</th>
                                <th class="p-3 min-w-[90px]">MRP (₹)</th>
                                <th class="p-3 min-w-[90px]">Selling Price (₹)</th>
                                <th class="p-3 min-w-[120px]">Category</th>
                                <th class="p-3 w-12 text-center">हटाएं</th>
                            </tr>
                        </thead>
                        <tbody id="aiAutoProductsTableBody" class="divide-y divide-gray-100 text-xs">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Modal Footer Actions -->
            <div id="aiAutoModalFooter" class="p-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between shrink-0 flex-wrap gap-2 hidden">
                <div class="text-xs text-gray-500">
                    <span class="font-black text-gray-900" id="aiAutoFooterCount">0</span> प्रोडक्ट्स Catalog & Inventory में सेव होने के लिए तैयार हैं।
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeAiAutonomousPageModal()" class="px-4 py-2 rounded-xl bg-white hover:bg-gray-100 text-gray-700 font-bold text-xs border border-gray-300 transition cursor-pointer">
                        रद्द करें (Cancel)
                    </button>
                    <button type="button" onclick="saveAutonomousProductsToCatalog(false)" id="btnAutoSaveDraft" class="px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 font-black text-xs border border-indigo-200 transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-table-cells text-indigo-600"></i>
                        <span>Excel Mapper me Kholein</span>
                    </button>
                    <button type="button" onclick="saveAutonomousProductsToCatalog(true)" id="btnAutoPublishLive" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black text-xs shadow-md shadow-emerald-600/30 transition flex items-center gap-2 active:scale-95 cursor-pointer">
                        <i class="fa-solid fa-cloud-arrow-up text-amber-300"></i>
                        <span>🚀 1-Click Confirm & List Products in Store</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

<!-- ======================================================= -->
    <!-- ✏️ EDIT CROP DETAILS MODAL (Product Name & Folder)      -->
    <!-- ======================================================= -->
    <div id="editCropModal" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4" onclick="closeEditCropModal()">
        <div class="bg-white rounded-3xl max-w-md w-full shadow-2xl border border-gray-100 overflow-hidden transform transition-all" onclick="event.stopPropagation()">
            <div class="p-4 bg-gradient-to-r from-slate-900 to-indigo-950 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="h-8 w-8 rounded-xl bg-indigo-600 flex items-center justify-center text-xs">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h4 class="text-sm font-bold">Edit Photo Details</h4>
                        <p class="text-[10px] text-gray-300">Naam aur Category/Folder update karein</p>
                    </div>
                </div>
                <button type="button" onclick="closeEditCropModal()" class="h-8 w-8 rounded-xl bg-white/10 hover:bg-white/20 text-gray-300 flex items-center justify-center text-xs transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="p-5 space-y-4">
                <!-- Thumbnail preview -->
                <div class="flex items-center gap-3 p-3 bg-gray-50 rounded-2xl border border-gray-200">
                    <div class="h-16 w-16 rounded-xl bg-white border border-gray-200 p-1 flex items-center justify-center overflow-hidden shrink-0 shadow-2xs">
                        <img id="editCropPreviewImg" src="" alt="Crop" class="max-h-full max-w-full object-contain">
                    </div>
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block">Media Vault Photo</span>
                        <p class="text-xs font-bold text-gray-800 truncate" id="editCropOriginalName"></p>
                    </div>
                </div>

                <input type="hidden" id="editCropImgId" value="">
                <input type="hidden" id="editCropImgUrl" value="">

                <!-- Title / Name -->
                <div>
                    <label class="block text-xs font-extrabold text-gray-700 mb-1">Product / Photo Title</label>
                    <input type="text" id="editCropTitleInput" class="w-full px-3.5 py-2 text-xs rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-600 font-bold text-gray-800" placeholder="e.g. CPVC Brass Elbow 90 Degree">
                </div>

                <!-- Folder / Category -->
                <div>
                    <label class="block text-xs font-extrabold text-gray-700 mb-1">Group / Folder / Category</label>
                    <select id="editCropFolderSelect" onchange="handleEditCropFolderChange(this.value)" class="w-full px-3.5 py-2 text-xs rounded-xl border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-600 font-bold text-gray-800 bg-white">
                        @foreach($folders ?? ['General'] as $f)
                            <option value="{{ $f }}">{{ $f }}</option>
                        @endforeach
                        <option value="__NEW__">➕ Naya Folder Banayein...</option>
                    </select>
                    <input type="text" id="editCropNewFolderInput" class="w-full px-3.5 py-2 text-xs rounded-xl border border-indigo-300 focus:outline-none focus:ring-2 focus:ring-indigo-600 font-bold text-indigo-900 mt-2 hidden" placeholder="Naye folder ka naam likhein...">
                </div>

                <!-- Action buttons -->
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100">
                    <button type="button" onclick="closeEditCropModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-gray-600 hover:bg-gray-100 transition">
                        Cancel
                    </button>
                    <button type="button" onclick="saveEditCropDetails()" id="btnSaveCropDetails" class="px-5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-md shadow-indigo-600/20 transition flex items-center gap-1.5 active:scale-95">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>Save Details</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ======================================================= -->
    <!-- 📊 ACCUMULATED STAGED EXCEL SHEET MODAL                 -->
    <!-- ======================================================= -->
    <div id="stagedExcelModal" class="fixed inset-0 bg-black/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4" onclick="closeStagedExcelModal()">
        <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-gray-100 overflow-hidden transform transition-all flex flex-col max-h-[85vh]" onclick="event.stopPropagation()">
            <div class="p-4 bg-gradient-to-r from-emerald-800 to-teal-900 text-white flex items-center justify-between shrink-0">
                <div class="flex items-center gap-2.5">
                    <div class="h-9 w-9 rounded-xl bg-white/20 flex items-center justify-center text-sm shadow-inner">
                        <i class="fa-solid fa-file-excel text-amber-300"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h4 class="text-sm font-black">Accumulated Staged Excel Sheet</h4>
                            <span class="px-2 py-0.5 rounded-full text-[10px] bg-white text-emerald-900 font-mono font-black" id="stagedModalBadgeCount">0 Items</span>
                        </div>
                        <p class="text-[11px] text-emerald-200">AI Copilot dwara alag-alag pages se extract kiye gaye sabhi products</p>
                    </div>
                </div>
                <button type="button" onclick="closeStagedExcelModal()" class="h-8 w-8 rounded-xl bg-white/10 hover:bg-white/20 text-gray-200 flex items-center justify-center text-xs transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="p-4 flex-1 overflow-y-auto space-y-3 min-h-0">
                <div class="border border-gray-200 rounded-2xl overflow-hidden max-h-72 overflow-y-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-gray-100 text-[10px] font-black text-gray-600 uppercase border-b border-gray-200 sticky top-0">
                            <tr>
                                <th class="p-2 border-r border-gray-200">Page</th>
                                <th class="p-2 border-r border-gray-200">Product Name</th>
                                <th class="p-2 border-r border-gray-200">Description / Specs</th>
                                <th class="p-2 border-r border-gray-200">Size / Variant</th>
                                <th class="p-2 border-r border-gray-200">MRP / Rate</th>
                                <th class="p-2">Code / SKU</th>
                            </tr>
                        </thead>
                        <tbody id="stagedModalTableBody" class="divide-y divide-gray-100 text-[11px]">
                            <!-- Populated dynamically -->
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-amber-50 rounded-2xl border border-amber-200 text-xs text-amber-900 flex items-start gap-2">
                    <i class="fa-solid fa-lightbulb text-amber-600 mt-0.5"></i>
                    <p class="text-[11px] leading-relaxed">
                        Aap alag-alag pages kholkar AI Copilot se items nikalte jayein aur <b>"इस टेबल को एक्सेल शीट में जोड़ें"</b> dabate jayein. Sare items yahan ikattha hote rahenge!
                    </p>
                </div>
            </div>

            <div class="p-4 bg-gray-50 border-t border-gray-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
                <button type="button" onclick="clearStagedExcelRows()" class="px-3 py-2 rounded-xl text-xs font-bold text-rose-600 hover:bg-rose-50 border border-rose-200 transition flex items-center gap-1.5 cursor-pointer">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Clear Sheet</span>
                </button>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="downloadStagedExcelAsXlsx()" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs transition flex items-center gap-1.5 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-file-excel text-amber-300"></i>
                        <span>📥 Download Excel (.xlsx)</span>
                    </button>
                    <button type="button" onclick="downloadStagedExcelAsCsv()" class="px-3 py-2 rounded-xl bg-white hover:bg-gray-100 text-emerald-800 font-bold text-xs border border-emerald-300 transition flex items-center gap-1.5 shadow-2xs cursor-pointer">
                        <i class="fa-solid fa-download text-emerald-600"></i>
                        <span>CSV</span>
                    </button>
                    <button type="button" onclick="openStagedInExcelMapper()" class="px-4 py-2 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white font-black text-xs shadow-md transition flex items-center gap-1.5 active:scale-95 cursor-pointer">
                        <i class="fa-solid fa-table-cells text-amber-300"></i>
                        <span>✏️ Open in Excel Mapper & Photos Link karein &rarr;</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Floating Trigger for AI Copilot (Bottom Left) -->
    <button type="button" onclick="toggleAiDrawer(true)" class="fixed bottom-6 left-6 z-40 bg-gradient-to-r from-violet-600 to-indigo-600 hover:from-violet-700 hover:to-indigo-700 text-white px-4 py-3 rounded-2xl shadow-xl flex items-center gap-2.5 text-xs font-black transition active:scale-95 border border-white/20">
        <i class="fa-solid fa-wand-magic-sparkles text-amber-300 animate-pulse text-sm"></i>
        <span>AI Catalog Copilot</span>
        <span id="floatingAiDot" class="h-2 w-2 rounded-full bg-amber-400"></span>
    </button>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        
        // PDF.js worker setup
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        let currentPdfDoc = null;
        let currentPdfPage = 1;
        let totalPdfPages = 0;
        let currentScale = 1.0; // Standard 100% initial render
        let isRenderingPage = false;
        let renderTaskPending = null;
        let isFullViewMode = false;
        let currentPageTextContent = '';
        let currentPageViewport = null;
        let currentPageRawItems = [];
        let rawFullPageLines = [];
        let isBoxExtractionActive = false;

        // Crop Selection state
        let isDragging = false;
        let startX = 0, startY = 0, currentX = 0, currentY = 0;
        let cropCoords = null; // { x, y, w, h } relative to displayed canvas

        const canvas = document.getElementById('pdfPageCanvas');
        const ctx = canvas.getContext('2d');
        const boxEl = document.getElementById('cropSelectionBox');
        const bubbleEl = document.getElementById('cropActionBubble');
        const wrapperEl = document.getElementById('cropCanvasWrapper');

        // Check stored Gemini API Key on load
        window.addEventListener('DOMContentLoaded', () => {
            initApiKeyStatus();
        });

        function initApiKeyStatus() {
            const storedKey = localStorage.getItem('vyapar_ai_api_key') || localStorage.getItem('vyapar_gemini_api_key');
            const statusPill = document.getElementById('keyStatusPill');
            const floatingDot = document.getElementById('floatingAiDot');

            if (storedKey && storedKey.trim().length > 8) {
                if (statusPill) {
                    statusPill.className = "px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-100 text-emerald-800";
                    statusPill.innerText = "🟢 Custom Key Active";
                }
                if (floatingDot) floatingDot.className = "h-2 w-2 rounded-full bg-emerald-400";
                const input = document.getElementById('geminiApiKeyInput');
                if (input) input.value = storedKey;
            } else {
                if (statusPill) {
                    statusPill.className = "px-2 py-0.5 rounded-md text-[10px] font-bold bg-indigo-100 text-indigo-800";
                    statusPill.innerText = "⚡ Server OPENAI_KEY Auto";
                }
                if (floatingDot) floatingDot.className = "h-2 w-2 rounded-full bg-emerald-400";
            }
        }

        function saveGeminiApiKey() {
            const input = document.getElementById('geminiApiKeyInput');
            const key = input.value.trim();
            if (!key) {
                alert('Kripya valid API Key (OpenAI ya Gemini) daalein.');
                return;
            }
            localStorage.setItem('vyapar_ai_api_key', key);
            localStorage.setItem('vyapar_gemini_api_key', key);
            initApiKeyStatus();
            toggleApiKeyPanel(false);
            showToast('AI API Key successfully saved!', 'success');
            appendAiSystemMessage('Shukriya! AI API Key connect ho gayi hai. Ab aap mujhse is PDF catalog ke baare me kuch bhi pooch sakte hain.');
        }

        function clearGeminiApiKey() {
            localStorage.removeItem('vyapar_ai_api_key');
            localStorage.removeItem('vyapar_gemini_api_key');
            const input = document.getElementById('geminiApiKeyInput');
            if (input) input.value = '';
            initApiKeyStatus();
            showToast('API Key cleared.', 'info');
        }

        function toggleApiKeyPanel(force) {
            const panel = document.getElementById('apiKeyPanel');
            if (typeof force === 'boolean') {
                panel.classList.toggle('hidden', !force);
            } else {
                panel.classList.toggle('hidden');
            }
        }

        let activeRightTab = 'ai';
        let is5050Mode = false;

        function switchRightPanelTab(tab) {
            activeRightTab = tab;
            const btnAi = document.getElementById('tabBtnRightAi');
            const btnSheet = document.getElementById('tabBtnRightSheet');
            const btnGallery = document.getElementById('tabBtnRightGallery');

            const contentAi = document.getElementById('rightTabContentAi');
            const contentSheet = document.getElementById('rightTabContentSheet');
            const contentGallery = document.getElementById('rightTabContentGallery');

            // Reset tab styles
            [btnAi, btnSheet, btnGallery].forEach(btn => {
                if (btn) {
                    btn.className = "px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 text-gray-300 hover:text-white cursor-pointer";
                }
            });
            [contentAi, contentSheet, contentGallery].forEach(c => {
                if (c) c.classList.add('hidden');
            });

            if (tab === 'ai') {
                if (btnAi) btnAi.className = "px-3 py-1.5 rounded-lg text-xs font-black transition flex items-center gap-1.5 bg-indigo-600 text-white shadow-xs cursor-pointer";
                if (contentAi) contentAi.classList.remove('hidden');
            } else if (tab === 'sheet') {
                if (btnSheet) btnSheet.className = "px-3 py-1.5 rounded-lg text-xs font-black transition flex items-center gap-1.5 bg-emerald-600 text-white shadow-xs cursor-pointer";
                if (contentSheet) contentSheet.classList.remove('hidden');
                renderRightTabStagedSheet();
            } else if (tab === 'gallery') {
                if (btnGallery) btnGallery.className = "px-3 py-1.5 rounded-lg text-xs font-black transition flex items-center gap-1.5 bg-blue-600 text-white shadow-xs cursor-pointer";
                if (contentGallery) contentGallery.classList.remove('hidden');
            }
        }

        function renderRightTabStagedSheet() {
            let staged = [];
            try {
                staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]');
            } catch(e) { staged = []; }

            const tbody = document.getElementById('rightTabStagedTableBody');
            const countText = document.getElementById('rightTabStagedCountText');
            const badgeCount = document.getElementById('rightTabStagedCount');

            if (badgeCount) badgeCount.innerText = staged.length;
            if (countText) countText.innerText = `${staged.length} Items Staged`;

            if (!tbody) return;

            if (staged.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="p-6 text-center text-gray-400 text-xs">Sheet abhi khali hai. "AI Copilot" tab me jakar items extract karein aur "इस टेबल को एक्सेल शीट में जोड़ें" dabayein.</td></tr>`;
                return;
            }

            tbody.innerHTML = staged.map((r, idx) => `
                <tr class="hover:bg-emerald-50/40">
                    <td class="p-2 border-r border-gray-100 font-bold text-indigo-700">P.${r.page || 1}</td>
                    <td class="p-2 border-r border-gray-100 font-bold text-gray-900 break-words" contenteditable="true" onblur="updateStagedRowField(${idx}, 'name', this.innerText)" title="Click to edit item name">${escapeHtml(r.name || '-')}</td>
                    <td class="p-2 border-r border-gray-100 text-gray-600 text-[11px]" contenteditable="true" onblur="updateStagedRowField(${idx}, 'description', this.innerText)" title="Click to edit description / series">${escapeHtml(r.description || '-')}</td>
                    <td class="p-2 border-r border-gray-100 text-indigo-600 font-medium" contenteditable="true" onblur="updateStagedRowField(${idx}, 'size', this.innerText)" title="Click to edit size">${escapeHtml(r.size || '-')}</td>
                    <td class="p-2 border-r border-gray-100 text-emerald-700 font-black font-mono" contenteditable="true" onblur="updateStagedRowField(${idx}, 'mrp', this.innerText)" title="Click to edit rate">${r.mrp ? '₹' + escapeHtml(String(r.mrp)) : '-'}</td>
                    <td class="p-2 border-r border-gray-100 font-mono text-gray-500" contenteditable="true" onblur="updateStagedRowField(${idx}, 'sku', this.innerText)" title="Click to edit code">${escapeHtml(r.sku || '-')}</td>
                    <td class="p-2 text-center">
                        <button type="button" onclick="deleteStagedRow(${idx})" class="h-6 w-6 rounded-md hover:bg-rose-50 text-rose-500 hover:text-rose-700 flex items-center justify-center text-[10px] transition cursor-pointer" title="Remove Item">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </td>
                </tr>
            `).join('');
        }

        function updateStagedRowField(index, field, value) {
            let staged = [];
            try {
                staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]');
            } catch(e) { staged = []; }

            if (staged[index]) {
                if (field === 'mrp') {
                    staged[index].mrp = value.replace(/[^\d.]/g, '');
                } else {
                    staged[index][field] = value.trim();
                }
                localStorage.setItem('vyapar_staged_excel_rows', JSON.stringify(staged));
                showToast(`Row #${index + 1} ${field} updated!`, 'info');
            }
        }

        function deleteStagedRow(index) {
            let staged = [];
            try {
                staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]');
            } catch(e) { staged = []; }

            if (staged[index]) {
                staged.splice(index, 1);
                localStorage.setItem('vyapar_staged_excel_rows', JSON.stringify(staged));
                renderRightTabStagedSheet();
                updateStagedExcelHeaderBadge();
                showToast('Item removed from staged sheet!', 'info');
            }
        }

        function toggle5050Split() {
            is5050Mode = !is5050Mode;
            const pdfCol = document.getElementById('pdfWorkspaceCol');
            const galleryCol = document.getElementById('galleryCol');
            const text = document.getElementById('splitModeText');

            if (is5050Mode) {
                if (pdfCol) pdfCol.className = "lg:col-span-6 space-y-4 transition-all duration-300";
                if (galleryCol) galleryCol.className = "lg:col-span-6 space-y-4 transition-all duration-300";
                if (text) text.innerText = "7:5 Split";
                showToast('50/50 Side-by-Side Split Active!', 'info');
            } else {
                if (pdfCol) pdfCol.className = "lg:col-span-7 space-y-4 transition-all duration-300";
                if (galleryCol) galleryCol.className = "lg:col-span-5 space-y-4 transition-all duration-300";
                if (text) text.innerText = "50/50";
                showToast('Standard 7:5 Split Active!', 'info');
            }
            setTimeout(fitCanvasToWidth, 60);
        }

        function toggleAiDrawer() {
            switchRightPanelTab('ai');
            const galleryCol = document.getElementById('galleryCol');
            if (galleryCol && galleryCol.classList.contains('hidden')) {
                toggleLayoutMode();
            }
            showToast('AI Catalog Copilot side panel active!', 'info');
        }

        // Drag & Drop Setup for the Drop Zone
        const dropZone = document.getElementById('dropZoneContainer');
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, e => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.add('border-indigo-600', 'bg-indigo-50/30');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, e => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.remove('border-indigo-600', 'bg-indigo-50/30');
            }, false);
        });

        dropZone.addEventListener('drop', e => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files && files.length > 0) {
                handleLocalPdfSelect(files);
            }
        });

        // Handle PDF File Selected from System
        function handleLocalPdfSelect(files) {
            if (!files || files.length === 0) return;
            const file = files[0];
            if (file.type !== 'application/pdf' && !file.name.toLowerCase().endsWith('.pdf')) {
                alert('Kripya sirf valid PDF file (.pdf) chunein.');
                return;
            }

            document.getElementById('activeFileNameBadge').innerText = file.name;
            showToast(`Loading "${file.name}"...`, 'info');

            const fileReader = new FileReader();
            fileReader.onload = function(e) {
                const typedarray = new Uint8Array(e.target.result);
                loadPdfFromTypedArray(typedarray);
            };
            fileReader.readAsArrayBuffer(file);
        }

        // Load PDF using PDF.js
        function loadPdfFromTypedArray(data) {
            pdfjsLib.getDocument({ data: data }).promise.then(pdfDoc => {
                currentPdfDoc = pdfDoc;
                totalPdfPages = pdfDoc.numPages;
                currentPdfPage = 1;

                // Update UI elements
                document.getElementById('dropZoneContainer').classList.add('hidden');
                document.getElementById('pdfActiveToolbar').classList.remove('hidden');
                document.getElementById('pdfCanvasCard').classList.remove('hidden');
                document.getElementById('navPageCountBadge').innerText = `${totalPdfPages} Pages Active`;
                document.getElementById('pdfTotalPagesText').innerText = `of ${totalPdfPages}`;

                // Populate page dropdown
                const select = document.getElementById('pdfPageSelect');
                select.innerHTML = '';
                for (let i = 1; i <= totalPdfPages; i++) {
                    const opt = document.createElement('option');
                    opt.value = i;
                    opt.innerText = `Page ${i}`;
                    select.appendChild(opt);
                }

                // Auto-fit to container width so all edges and sides are immediately visible
                fitCanvasToWidth();
                showToast(`PDF Loaded Successfully! (${totalPdfPages} Pages)`, 'success');
            }).catch(err => {
                console.error(err);
                alert('PDF load karne me samasya aayi: ' + err.message);
            });
        }

        // Render specific page on Canvas
        function renderPage(pageNum) {
            if (!currentPdfDoc) return;
            if (isRenderingPage) {
                renderTaskPending = pageNum;
                return;
            }
            isRenderingPage = true;

            // Clear previous crop
            resetCropBox();

            currentPdfDoc.getPage(pageNum).then(page => {
                const viewport = page.getViewport({ scale: currentScale });
                currentPageViewport = viewport;
                const outputScale = Math.max(2.0, window.devicePixelRatio || 2.0);

                canvas.width = Math.floor(viewport.width * outputScale);
                canvas.height = Math.floor(viewport.height * outputScale);
                canvas.style.width = Math.floor(viewport.width) + "px";
                canvas.style.height = Math.floor(viewport.height) + "px";

                const renderContext = {
                    canvasContext: ctx,
                    transform: [outputScale, 0, 0, outputScale, 0, 0],
                    viewport: viewport
                };

                const renderTask = page.render(renderContext);
                renderTask.promise.then(() => {
                    isRenderingPage = false;
                    if (renderTaskPending !== null) {
                        const nextP = renderTaskPending;
                        renderTaskPending = null;
                        renderPage(nextP);
                    }
                });

        function formatPdfTextLines(rawItems) {
            if (!rawItems || rawItems.length === 0) return '';
            const lineBuckets = {};
            rawItems.forEach(item => {
                if (!item || !item.str) return;
                const text = item.str.trim();
                if (!text) return;
                const y = item.transform ? Math.round(item.transform[5] / 4) * 4 : 0;
                const x = item.transform ? item.transform[4] : 0;
                if (!lineBuckets[y]) {
                    lineBuckets[y] = [];
                }
                lineBuckets[y].push({ text, x });
            });

            const sortedY = Object.keys(lineBuckets).map(Number).sort((a, b) => b - a);
            const lineTexts = [];
            sortedY.forEach(y => {
                const rowItems = lineBuckets[y].sort((a, b) => a.x - b.x);
                const line = rowItems.map(i => i.text).join('   ').trim();
                if (line) {
                    lineTexts.push(line);
                }
            });

            return lineTexts.join('\n');
        }

                // Extract Text content for AI context and Text Lines Drawer
                page.getTextContent().then(textContent => {
                    currentPageRawItems = textContent.items || [];
                    currentPageTextContent = formatPdfTextLines(currentPageRawItems);
                    const lineCount = currentPageTextContent ? currentPageTextContent.split('\n').length : 0;
                    document.getElementById('aiPageContextStatus').innerText = `Page ${pageNum} Active (${lineCount} lines)`;
                    renderPageTextLines(currentPageRawItems, pageNum);
                });

                // Update controls
                currentPdfPage = pageNum;
                document.getElementById('pdfPageSelect').value = pageNum;
                document.getElementById('btnPrevPage').disabled = (pageNum <= 1);
                document.getElementById('btnNextPage').disabled = (pageNum >= totalPdfPages);
            });
        }

        function prevPdfPage() {
            if (currentPdfPage > 1) {
                renderPage(currentPdfPage - 1);
            }
        }

        function nextPdfPage() {
            if (currentPdfPage < totalPdfPages) {
                renderPage(currentPdfPage + 1);
            }
        }

        function jumpToPdfPage(p) {
            const pageNum = parseInt(p);
            if (pageNum >= 1 && pageNum <= totalPdfPages) {
                renderPage(pageNum);
            }
        }

        function adjustZoom(delta) {
            let newScale = currentScale + delta;
            if (newScale < 0.35) newScale = 0.35;
            if (newScale > 3.5) newScale = 3.5;
            currentScale = newScale;
            document.getElementById('zoomText').innerText = `${Math.round(currentScale * 100)}%`;
            renderPage(currentPdfPage);
        }

        function fitCanvasToWidth() {
            if (!currentPdfDoc) return;
            const container = document.getElementById('canvasScrollArea');
            const availableWidth = Math.max(300, (container.clientWidth || (window.innerWidth * 0.6)) - 55);

            currentPdfDoc.getPage(currentPdfPage).then(page => {
                const unscaledViewport = page.getViewport({ scale: 1.0 });
                currentScale = Math.max(0.4, Math.min(3.0, availableWidth / unscaledViewport.width));
                document.getElementById('zoomText').innerText = `${Math.round(currentScale * 100)}%`;
                renderPage(currentPdfPage);
            });
        }

        function fitCanvasToPage() {
            if (!currentPdfDoc) return;
            const container = document.getElementById('canvasScrollArea');
            const availableWidth = Math.max(300, (container.clientWidth || (window.innerWidth * 0.6)) - 55);
            const availableHeight = Math.max(300, (container.clientHeight || (window.innerHeight * 0.78)) - 60);

            currentPdfDoc.getPage(currentPdfPage).then(page => {
                const unscaledViewport = page.getViewport({ scale: 1.0 });
                const scaleW = availableWidth / unscaledViewport.width;
                const scaleH = availableHeight / unscaledViewport.height;
                currentScale = Math.max(0.35, Math.min(scaleW, scaleH));
                document.getElementById('zoomText').innerText = `${Math.round(currentScale * 100)}%`;
                renderPage(currentPdfPage);
            });
        }

        // Toggle Split View vs Full Page Studio (Bracket Bada Karna)
        function toggleLayoutMode() {
            isFullViewMode = !isFullViewMode;
            const pdfCol = document.getElementById('pdfWorkspaceCol');
            const galleryCol = document.getElementById('galleryCol');
            const icon = document.getElementById('layoutToggleIcon');
            const text = document.getElementById('layoutToggleText');

            if (isFullViewMode) {
                pdfCol.className = "lg:col-span-12 space-y-4 transition-all duration-300";
                galleryCol.classList.add('hidden');
                icon.className = "fa-solid fa-compress";
                text.innerText = "Split View";
                setTimeout(fitCanvasToWidth, 50);
                showToast('Full Page View Enabled — Canvas Bracket Expanded!', 'info');
            } else {
                pdfCol.className = is5050Mode ? "lg:col-span-6 space-y-4 transition-all duration-300" : "lg:col-span-7 space-y-4 transition-all duration-300";
                galleryCol.className = is5050Mode ? "lg:col-span-6 space-y-4 transition-all duration-300" : "lg:col-span-5 space-y-4 transition-all duration-300";
                galleryCol.classList.remove('hidden');
                icon.className = "fa-solid fa-expand";
                text.innerText = "Full View";
                setTimeout(fitCanvasToWidth, 50);
            }
        }

        // ========================================================
        // CROP SELECTION WITH INSTANT FLOATING ACTION BUBBLE
        // ========================================================
        let cropItemCount = 1;

        wrapperEl.addEventListener('mousedown', e => {
            // Never trigger crop drag if clicked on the action bubble
            if (e.target.closest('#cropActionBubble')) return;

            const rect = canvas.getBoundingClientRect();
            startX = e.clientX - rect.left;
            startY = e.clientY - rect.top;
            isDragging = true;

            // Hide bubble while drawing
            bubbleEl.classList.add('hidden');

            boxEl.classList.remove('hidden');
            boxEl.style.left = startX + 'px';
            boxEl.style.top = startY + 'px';
            boxEl.style.width = '0px';
            boxEl.style.height = '0px';
        });

        window.addEventListener('mousemove', e => {
            if (!isDragging) return;
            const rect = canvas.getBoundingClientRect();
            currentX = Math.max(0, Math.min(e.clientX - rect.left, rect.width));
            currentY = Math.max(0, Math.min(e.clientY - rect.top, rect.height));

            const x = Math.min(startX, currentX);
            const y = Math.min(startY, currentY);
            const w = Math.abs(currentX - startX);
            const h = Math.abs(currentY - startY);

            boxEl.style.left = x + 'px';
            boxEl.style.top = y + 'px';
            boxEl.style.width = w + 'px';
            boxEl.style.height = h + 'px';

            cropCoords = { x, y, w, h };
            document.getElementById('cropCoordsText').innerText = `Selection: ${Math.round(w)} x ${Math.round(h)} px`;
        });

        window.addEventListener('mouseup', (e) => {
            if (!isDragging) return;
            isDragging = false;

            // If user drew a box of meaningful size (>= 10px by 10px)
            if (cropCoords && cropCoords.w >= 10 && cropCoords.h >= 10) {
                // Position Floating Action Bubble right under the square box
                const bubbleX = Math.max(10, Math.min(cropCoords.x, canvas.offsetWidth - 280));
                let bubbleY = cropCoords.y + cropCoords.h + 8;
                // If bubble goes beyond bottom of canvas, place it above selection
                if (bubbleY + 60 > canvas.offsetHeight) {
                    bubbleY = Math.max(10, cropCoords.y - 60);
                }

                bubbleEl.style.left = bubbleX + 'px';
                bubbleEl.style.top = bubbleY + 'px';
                bubbleEl.classList.remove('hidden');

                // Clear input so user can directly click Save (Name is 100% Optional)
                const bubbleInput = document.getElementById('bubbleTitleInput');
                if (bubbleInput) {
                    bubbleInput.value = '';
                    bubbleInput.placeholder = "(Optional Naam)";
                }

                // Highlight bottom bar as visual cue
                const bottomBar = document.getElementById('bottomCropBar');
                if (bottomBar) {
                    bottomBar.classList.add('ring-2', 'ring-emerald-400');
                    setTimeout(() => bottomBar.classList.remove('ring-2', 'ring-emerald-400'), 1000);
                }
            } else {
                resetCropBox();
            }
        });

        function syncTitles(val) {
            const bInput = document.getElementById('bubbleTitleInput');
            if (bInput) bInput.value = val;
        }

        document.getElementById('bubbleTitleInput')?.addEventListener('input', e => {
            const cInput = document.getElementById('cropProductTitle');
            if (cInput) cInput.value = e.target.value;
        });

        function resetCropBox() {
            boxEl.classList.add('hidden');
            bubbleEl.classList.add('hidden');
            cropCoords = null;
            document.getElementById('cropCoordsText').innerText = 'No region selected';
        }

        // ==========================================
        // EXTRACT & PUSH TO LIVE BAGAL GALLERY
        // ==========================================
        function extractAndPushToGallery() {
            if (!cropCoords || cropCoords.w < 10 || cropCoords.h < 10) {
                alert('Pehle mouse se PDF par product ke chaaron taraf rectangle box banayein.');
                return;
            }

            const inputTitle = (document.getElementById('bubbleTitleInput')?.value || '').trim();
            const bottomTitle = (document.getElementById('cropProductTitle')?.value || '').trim();
            
            // Name is NOT mandatory! If empty, auto-generate clean name
            const title = inputTitle || bottomTitle || `Crop ${cropItemCount++} (P${currentPdfPage})`;

            const btnMain = document.getElementById('btnExtractToGallery');
            const btnBubble = document.getElementById('btnBubbleSave');
            
            if (btnMain) btnMain.disabled = true;
            if (btnBubble) {
                btnBubble.disabled = true;
                btnBubble.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Saving...`;
            }

            try {
                // Displayed canvas size vs actual internal pixel resolution
                const rect = canvas.getBoundingClientRect();
                const scaleX = (rect.width > 0) ? (canvas.width / rect.width) : 1;
                const scaleY = (rect.height > 0) ? (canvas.height / rect.height) : 1;

                let actualX = Math.round(cropCoords.x * scaleX);
                let actualY = Math.round(cropCoords.y * scaleY);
                let actualW = Math.round(cropCoords.w * scaleX);
                let actualH = Math.round(cropCoords.h * scaleY);

                // CLAMP to guarantee drawImage never exceeds canvas bounds
                actualX = Math.max(0, Math.min(actualX, canvas.width - 1));
                actualY = Math.max(0, Math.min(actualY, canvas.height - 1));
                actualW = Math.max(1, Math.min(actualW, canvas.width - actualX));
                actualH = Math.max(1, Math.min(actualH, canvas.height - actualY));

                // Generate high-res cropped image snippet
                const cropCanvas = document.getElementById('hiddenCropCanvas');
                cropCanvas.width = actualW;
                cropCanvas.height = actualH;
                const cropCtx = cropCanvas.getContext('2d');

                cropCtx.drawImage(
                    canvas,
                    actualX, actualY, actualW, actualH,
                    0, 0, actualW, actualH
                );

                const base64Data = cropCanvas.toDataURL('image/png');

                // POST to backend API
                fetch("{{ route('seller.catalog.pdf_studio.crop') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({
                        image_data: base64Data,
                        title: title,
                        page: currentPdfPage
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (btnMain) btnMain.disabled = false;
                    if (btnBubble) {
                        btnBubble.disabled = false;
                        btnBubble.innerHTML = `<i class="fa-solid fa-bolt"></i> ⚡ Save Photo`;
                    }

                    if (data.success) {
                        showToast(`Photo "${data.image.name}" saved to Gallery!`, 'success');
                        appendCropToRightGallery(data.image);
                        resetCropBox();
                        const cInput = document.getElementById('cropProductTitle');
                        if (cInput) cInput.value = '';
                        const bInput = document.getElementById('bubbleTitleInput');
                        if (bInput) bInput.value = '';
                    } else {
                        alert(data.message || 'Photo save karne me samasya aayi.');
                    }
                })
                .catch(err => {
                    if (btnMain) btnMain.disabled = false;
                    if (btnBubble) {
                        btnBubble.disabled = false;
                        btnBubble.innerHTML = `<i class="fa-solid fa-bolt"></i> ⚡ Save Photo`;
                    }
                    console.error('Save error:', err);
                    alert('Network error while saving cropped photo.');
                });
            } catch (err) {
                if (btnMain) btnMain.disabled = false;
                if (btnBubble) {
                    btnBubble.disabled = false;
                    btnBubble.innerHTML = `<i class="fa-solid fa-bolt"></i> ⚡ Save Photo`;
                }
                console.error('Canvas extract error:', err);
                alert('Crop capture error: ' + err.message);
            }
        }

        // Prepend new image card to Right-Side Gallery live
        function appendCropToRightGallery(img) {
            const emptyPrompt = document.getElementById('sideGalleryEmptyPrompt');
            if (emptyPrompt) emptyPrompt.remove();

            // Cache to client localStorage so crops never get lost across restarts
            try {
                let cached = JSON.parse(localStorage.getItem('vyapar_cached_crops') || '[]');
                if (!cached.find(c => c.id === img.id || c.url === img.url)) {
                    cached.unshift(img);
                    if (cached.length > 500) cached.pop();
                    localStorage.setItem('vyapar_cached_crops', JSON.stringify(cached));
                }
            } catch(e) {}

            const list = document.getElementById('sideGalleryList');
            if (document.getElementById(`card_img_${img.id}`)) return;

            const countEl = document.getElementById('rightGalleryCount');
            if (countEl) {
                countEl.innerText = parseInt(countEl.innerText || 0) + 1;
            }

            const imgFolder = img.folder || img.category || 'General';

            const card = document.createElement('div');
            card.className = "gallery-item-card flex items-center gap-3 p-2.5 rounded-2xl bg-white border border-emerald-400 shadow-md new-crop-glow transition group";
            card.id = `card_img_${img.id}`;
            card.setAttribute('data-img-url', img.url);
            card.innerHTML = `
                <div class="h-14 w-14 rounded-xl bg-white border border-gray-200 p-1 flex items-center justify-center shrink-0 overflow-hidden shadow-2xs">
                    <img src="${img.asset_url}" alt="${escapeHtml(img.name)}" class="max-h-full max-w-full object-contain" onerror="this.onerror=null; this.parentElement.innerHTML='<i class=\\\'fa-solid fa-image text-gray-300 text-lg\\\'></i>';">
                </div>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs font-bold text-gray-900 truncate" id="card_name_${img.id}" title="${escapeHtml(img.name)}">
                        ${escapeHtml(img.name)}
                    </h4>
                    <div class="flex items-center gap-1.5 text-[10px] text-gray-500 mt-0.5 flex-wrap">
                        <span class="px-1.5 py-0.5 rounded bg-indigo-50 border border-indigo-100 text-indigo-700 font-bold" id="card_folder_${img.id}">
                            ${escapeHtml(imgFolder)}
                        </span>
                        <span>${img.size_kb} KB</span>
                        <span>•</span>
                        <span class="text-emerald-600 font-bold">New Crop</span>
                    </div>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                    <button type="button" onclick="openEditCropModal('${img.id}', '${(img.name || '').replace(/'/g, "\\'")}', '${imgFolder.replace(/'/g, "\\'")}', '${img.url}', '${img.asset_url}')" title="Edit Details & Folder" class="h-8 w-8 rounded-xl bg-indigo-50 hover:bg-indigo-600 hover:text-white text-indigo-700 flex items-center justify-center text-xs transition">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </button>
                    <a href="{{ route('seller.catalog.excel_mapper') }}?assign_img=${encodeURIComponent(img.url)}" title="Assign to Excel Rows" class="h-8 w-8 rounded-xl bg-emerald-50 hover:bg-emerald-600 hover:text-white text-emerald-700 flex items-center justify-center text-xs transition">
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                    <button type="button" onclick="deleteSideGalleryImage('${img.url}', '${img.id}', '${(img.name || '').replace(/'/g, "\\'")}')" title="Delete" class="h-8 w-8 rounded-xl bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-600 flex items-center justify-center text-xs transition">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            `;
            list.prepend(card);
        }

        // Delete Image from Gallery Vault
        function deleteSideGalleryImage(url, id, name) {
            if (!confirm(`Kya aap "${name}" photo ko Media Vault se delete karna chahte hain?`)) return;

            // Remove from client cache
            try {
                let cached = JSON.parse(localStorage.getItem('vyapar_cached_crops') || '[]');
                cached = cached.filter(c => c.url !== url && c.id !== id);
                localStorage.setItem('vyapar_cached_crops', JSON.stringify(cached));
            } catch(e) {}

            fetch("{{ route('seller.catalog.gallery.delete') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json"
                },
                body: JSON.stringify({ image_url: url })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const card = document.getElementById(`card_img_${id}`);
                    if (card) {
                        card.style.opacity = '0';
                        setTimeout(() => card.remove(), 250);
                    }
                    const countEl = document.getElementById('rightGalleryCount');
                    if (countEl) {
                        countEl.innerText = Math.max(0, parseInt(countEl.innerText || 1) - 1);
                    }
                    showToast('Image deleted from vault.', 'info');
                } else {
                    alert(data.message || 'Error deleting photo.');
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error while deleting image.');
            });
        }

        // ==========================================
        // ✏️ EDIT CROP DETAILS MODAL HANDLERS
        // ==========================================
        function openEditCropModal(id, name, folder, url, assetUrl) {
            document.getElementById('editCropImgId').value = id;
            document.getElementById('editCropImgUrl').value = url;
            document.getElementById('editCropTitleInput').value = name;
            document.getElementById('editCropOriginalName').innerText = name;
            
            const preview = document.getElementById('editCropPreviewImg');
            if (preview) {
                preview.src = assetUrl || url;
            }

            const sel = document.getElementById('editCropFolderSelect');
            if (sel) {
                let found = false;
                for (let i = 0; i < sel.options.length; i++) {
                    if (sel.options[i].value.toLowerCase() === (folder || 'General').toLowerCase()) {
                        sel.selectedIndex = i;
                        found = true;
                        break;
                    }
                }
                if (!found && folder) {
                    const opt = document.createElement('option');
                    opt.value = folder;
                    opt.text = folder;
                    sel.insertBefore(opt, sel.options[sel.options.length - 1]);
                    sel.value = folder;
                }
            }

            const newFolderInput = document.getElementById('editCropNewFolderInput');
            if (newFolderInput) {
                newFolderInput.classList.add('hidden');
                newFolderInput.value = '';
            }

            document.getElementById('editCropModal').classList.remove('hidden');
        }

        function closeEditCropModal() {
            const modal = document.getElementById('editCropModal');
            if (modal) modal.classList.add('hidden');
        }

        function handleEditCropFolderChange(val) {
            const newFolderInput = document.getElementById('editCropNewFolderInput');
            if (!newFolderInput) return;
            if (val === '__NEW__') {
                newFolderInput.classList.remove('hidden');
                newFolderInput.focus();
            } else {
                newFolderInput.classList.add('hidden');
            }
        }

        function saveEditCropDetails() {
            const id = document.getElementById('editCropImgId').value;
            const url = document.getElementById('editCropImgUrl').value;
            const name = document.getElementById('editCropTitleInput').value.trim();
            const sel = document.getElementById('editCropFolderSelect');
            let folder = sel ? sel.value : 'General';

            if (folder === '__NEW__') {
                folder = (document.getElementById('editCropNewFolderInput')?.value || '').trim() || 'General';
            }

            if (!name) {
                alert('Kripya product / photo ka naam dalein.');
                return;
            }

            const btnSave = document.getElementById('btnSaveCropDetails');
            if (btnSave) {
                btnSave.disabled = true;
                btnSave.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Saving...`;
            }

            fetch("{{ route('seller.catalog.gallery.update_details') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json"
                },
                body: JSON.stringify({
                    image_url: url,
                    name: name,
                    folder: folder
                })
            })
            .then(res => res.json())
            .then(data => {
                if (btnSave) {
                    btnSave.disabled = false;
                    btnSave.innerHTML = `<i class="fa-solid fa-floppy-disk"></i> Save Details`;
                }

                if (data.success) {
                    // Update DOM card
                    const nameEl = document.getElementById(`card_name_${id}`);
                    if (nameEl) {
                        nameEl.innerText = data.name;
                        nameEl.title = data.name;
                    }
                    const folderEl = document.getElementById(`card_folder_${id}`);
                    if (folderEl) {
                        folderEl.innerText = data.folder;
                    }

                    // Update localStorage cache
                    try {
                        let cached = JSON.parse(localStorage.getItem('vyapar_cached_crops') || '[]');
                        let found = cached.find(c => c.id === id || c.url === url);
                        if (found) {
                            found.name = data.name;
                            found.folder = data.folder;
                            found.category = data.folder;
                            localStorage.setItem('vyapar_cached_crops', JSON.stringify(cached));
                        }
                    } catch(e) {}

                    closeEditCropModal();
                    showToast('Photo details saved successfully!', 'success');
                } else {
                    alert(data.message || 'Error updating photo details.');
                }
            })
            .catch(err => {
                if (btnSave) {
                    btnSave.disabled = false;
                    btnSave.innerHTML = `<i class="fa-solid fa-floppy-disk"></i> Save Details`;
                }
                console.error(err);
                alert('Network error while updating details.');
            });
        }

        // ==========================================
        // 🤖 AI COPILOT CHAT INTEGRATION
        // ==========================================
        function askAiPrompt(promptText) {
            document.getElementById('aiChatInput').value = promptText;
            sendAiMessage();
        }

        function sendAiMessage() {
            const input = document.getElementById('aiChatInput');
            const userMsg = input.value.trim();
            if (!userMsg) return;

            input.value = '';

            // Append User Message to UI
            appendUserChatMessage(userMsg);

            const apiKey = localStorage.getItem('vyapar_ai_api_key') || localStorage.getItem('vyapar_gemini_api_key') || '';

            const btnSend = document.getElementById('btnSendAi');
            btnSend.disabled = true;

            // Show Typing indicator
            const typingBubble = appendAiTypingIndicator();

            // Capture high-res canvas image for Vision OCR (ensures scanned / photo catalog pages are fully readable)
            const canvas = document.getElementById('pdfPageCanvas');
            let pageImage = null;
            if (canvas && canvas.width > 50 && canvas.height > 50) {
                try {
                    pageImage = canvas.toDataURL('image/jpeg', 0.85);
                } catch (e) {
                    console.warn('Canvas capture for AI Copilot warning:', e);
                }
            }

            fetch("{{ route('seller.catalog.ai_copilot') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json"
                },
                body: JSON.stringify({
                    prompt: userMsg,
                    page: currentPdfPage,
                    page_text: currentPageTextContent || '',
                    page_image: pageImage,
                    api_key: apiKey
                })
            })
            .then(res => res.json())
            .then(data => {
                btnSend.disabled = false;
                typingBubble.remove();

                if (data.success && data.reply) {
                    appendAiChatMessage(data.reply);
                    if (data.provider) {
                        const badge = document.getElementById('aiModelBadge');
                        if (badge) badge.innerText = data.provider;
                    }
                } else {
                    const errMsg = data.message || 'Kuch takneeki samasya aayi. Kripya dobara try karein.';
                    appendAiChatMessage(`⚠️ **AI Notice**: ${errMsg}`);
                    if (errMsg.includes('API Key nahi mili') || errMsg.includes('key')) {
                        toggleApiKeyPanel(true);
                    }
                }
            })
            .catch(err => {
                btnSend.disabled = false;
                typingBubble.remove();
                console.error(err);
                appendAiChatMessage(`❌ **Network Error**: Server se connect nahi ho paya. Kripya internet ya server check karein.`);
            });
        }

        function appendUserChatMessage(text) {
            const container = document.getElementById('aiChatMessages');
            const div = document.createElement('div');
            div.className = "flex justify-end";
            div.innerHTML = `
                <div class="bg-indigo-600 text-white p-3 rounded-2xl rounded-tr-sm text-xs leading-relaxed max-w-[85%] font-medium">
                    ${escapeHtml(text)}
                </div>
            `;
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }

        window.aiExtractedTables = window.aiExtractedTables || [];

        function formatMarkdownWithTables(markdownText) {
            if (!markdownText) return '';
            const lines = markdownText.split('\n');
            let out = [];
            let inTable = false;
            let tableLines = [];

            function renderTableBlock(tblLines) {
                if (!tblLines || tblLines.length < 2) return '';
                const headerCells = tblLines[0].split('|').map(s => s.trim()).filter(s => s.length > 0);
                if (headerCells.length === 0) return '';

                let startIndex = 1;
                if (tblLines.length > 1 && /^[|\s\-:]+$/.test(tblLines[1])) {
                    startIndex = 2;
                }

                const dataRows = [];
                for (let i = startIndex; i < tblLines.length; i++) {
                    const rawLine = tblLines[i].trim();
                    if (!rawLine || /^[|\s\-:]+$/.test(rawLine)) continue;
                    let cells = rawLine.split('|').map(s => s.trim());
                    if (rawLine.startsWith('|')) cells.shift();
                    if (rawLine.endsWith('|')) cells.pop();
                    if (cells.length > 0) {
                        dataRows.push(cells);
                    }
                }

                if (dataRows.length === 0) return '';

                const tableIndex = window.aiExtractedTables.length;
                const structuredRows = dataRows.map((rowCells) => {
                    let rowObj = { page: currentPdfPage };
                    headerCells.forEach((h, cIdx) => {
                        const val = rowCells[cIdx] !== undefined ? rowCells[cIdx] : '';
                        const hLower = h.toLowerCase();
                        if (hLower.includes('desc') || hLower.includes('spec') || hLower.includes('series') || hLower.includes('model') || hLower.includes('feature')) {
                            rowObj.description = val;
                        } else if (hLower.includes('name') || hLower.includes('product') || hLower.includes('item') || hLower.includes('title')) {
                            rowObj.name = val;
                        } else if (hLower.includes('size') || hLower.includes('dimension') || hLower.includes('variant') || hLower.includes('meter') || hLower.includes('inch') || hLower.includes('mm')) {
                            rowObj.size = val;
                        } else if (hLower.includes('mrp') || hLower.includes('price') || hLower.includes('rate') || hLower.includes('cost')) {
                            rowObj.mrp = val.replace(/[^\d.]/g, '') || val;
                            rowObj.raw_rate = val;
                        } else if (hLower.includes('code') || hLower.includes('sku') || hLower.includes('cat') || hLower.includes('art')) {
                            rowObj.sku = val;
                        } else if (hLower.includes('pack')) {
                            rowObj.packing_1 = val;
                        }
                    });

                    // 5-column standard: | Product Name | Description / Series | Size / Dimension | MRP (INR) | Pack / Code |
                    if (!rowObj.name && rowCells[0]) rowObj.name = rowCells[0];
                    if (headerCells.length >= 5) {
                        if (!rowObj.description && rowCells[1]) rowObj.description = rowCells[1];
                        if (!rowObj.size && rowCells[2]) rowObj.size = rowCells[2];
                        if (!rowObj.mrp && rowCells[3]) rowObj.mrp = (rowCells[3] || '').replace(/[^\d.]/g, '') || rowCells[3];
                        if (!rowObj.sku && rowCells[4]) rowObj.sku = rowCells[4];
                    } else {
                        if (!rowObj.size && rowCells[1]) rowObj.size = rowCells[1];
                        if (!rowObj.mrp && rowCells[2]) rowObj.mrp = (rowCells[2] || '').replace(/[^\d.]/g, '') || rowCells[2];
                    }

                    return rowObj;
                });

                window.aiExtractedTables.push({
                    headers: headerCells,
                    rows: structuredRows,
                    page: currentPdfPage
                });

                let tableHtml = `
                    <div class="my-2.5 border border-gray-200 rounded-2xl overflow-hidden bg-white shadow-2xs">
                        <div class="max-h-60 overflow-y-auto overflow-x-auto">
                            <table class="w-full text-left text-xs border-collapse">
                                <thead class="bg-slate-100 text-[10px] font-black text-gray-700 uppercase border-b border-gray-200 sticky top-0 z-10">
                                    <tr>
                                        ${headerCells.map(h => `<th class="p-2 border-r border-gray-200 whitespace-nowrap">${escapeHtml(h)}</th>`).join('')}
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-[11px]">
                                    ${dataRows.map(row => `
                                        <tr class="hover:bg-indigo-50/40">
                                            ${row.map(cell => `<td class="p-2 border-r border-gray-100 whitespace-nowrap">${escapeHtml(cell)}</td>`).join('')}
                                        </tr>
                                    `).join('')}
                                </tbody>
                            </table>
                        </div>
                        <div class="p-2.5 bg-gradient-to-r from-emerald-50 via-teal-50 to-emerald-50 border-t border-emerald-200 flex items-center justify-between gap-2">
                            <div class="text-[11px] text-emerald-900 font-extrabold flex items-center gap-1.5">
                                <i class="fa-solid fa-file-excel text-emerald-600 text-sm"></i>
                                <span>${dataRows.length} Items (Page ${currentPdfPage})</span>
                            </div>
                            <button type="button" onclick="stageAiTableRows(this, ${tableIndex})" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs shadow-xs transition flex items-center gap-1.5 active:scale-95 cursor-pointer">
                                <i class="fa-solid fa-plus text-xs"></i>
                                <span>📥 इस टेबल को एक्सेल शीट में जोड़ें</span>
                            </button>
                        </div>
                    </div>
                `;
                return tableHtml;
            }

            for (let i = 0; i < lines.length; i++) {
                const line = lines[i].trim();
                if (line.startsWith('|') && line.includes('|', 1)) {
                    inTable = true;
                    tableLines.push(line);
                } else {
                    if (inTable) {
                        out.push(renderTableBlock(tableLines));
                        tableLines = [];
                        inTable = false;
                    }
                    if (line) {
                        out.push(escapeHtml(line)
                            .replace(/\*\*(.*?)\*\*/g, '<b>$1</b>')
                            .replace(/\*(.*?)\*/g, '<i>$1</i>')
                            .replace(/`(.*?)`/g, '<code class="bg-white/70 px-1 py-0.5 rounded text-indigo-700 font-mono text-[11px]">$1</code>')
                        );
                    } else {
                        out.push('');
                    }
                }
            }
            if (inTable && tableLines.length > 0) {
                out.push(renderTableBlock(tableLines));
            }

            return out.join('<br>').replace(/(<br>){3,}/g, '<br><br>');
        }

        function appendAiChatMessage(markdownText) {
            const container = document.getElementById('aiChatMessages');
            const div = document.createElement('div');
            div.className = "flex items-start gap-2.5";
            
            let formatted = formatMarkdownWithTables(markdownText);

            div.innerHTML = `
                <div class="h-7 w-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs shrink-0 mt-0.5">
                    <i class="fa-solid fa-robot"></i>
                </div>
                <div class="bg-gray-100 text-gray-800 p-3 rounded-2xl rounded-tl-sm text-xs leading-relaxed max-w-[92%] space-y-1">
                    <div>${formatted}</div>
                </div>
            `;
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }

        function stageAiTableRows(btn, tableIndex) {
            const tableData = window.aiExtractedTables ? window.aiExtractedTables[tableIndex] : null;
            if (!tableData || !tableData.rows || tableData.rows.length === 0) {
                alert('Table data uplabdh nahi hai.');
                return;
            }

            let staged = [];
            try {
                staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]');
            } catch(e) {
                staged = [];
            }

            tableData.rows.forEach(r => staged.push(r));
            localStorage.setItem('vyapar_staged_excel_rows', JSON.stringify(staged));
            syncStagedSheetToBackend(staged);

            updateStagedExcelHeaderBadge();
            const tabStagedCount = document.getElementById('rightTabStagedCount');
            if (tabStagedCount) tabStagedCount.innerText = staged.length;
            renderRightTabStagedSheet();
            renderStagedModalTable();

            // Automatically activate Staged Excel Sheet tab in right panel so user can see their rows
            switchRightPanelTab('sheet');
            if (isFullViewMode) {
                toggleLayoutMode();
            }
            const galleryCol = document.getElementById('galleryCol');
            if (galleryCol) galleryCol.classList.remove('hidden');

            if (btn) {
                btn.disabled = true;
                btn.className = "px-3 py-1.5 rounded-xl bg-gray-200 text-gray-700 font-bold text-xs cursor-default flex items-center gap-1.5";
                btn.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600"></i> <span>✅ शीट में जुड़ गया (${tableData.rows.length})</span>`;
            }

            showToast(`✅ ${tableData.rows.length} items एक्सेल शीट में जुड़ गए! कुल: ${staged.length} items`, 'success');
        }

        function syncStagedSheetToBackend(stagedRows) {
            try {
                fetch("{{ route('seller.catalog.pdf_studio.save_staged_draft') }}", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        "X-CSRF-TOKEN": csrfToken,
                        "Accept": "application/json"
                    },
                    body: JSON.stringify({ staged_rows: stagedRows })
                }).catch(e => console.warn('Draft sync warning', e));
            } catch(e) {}
        }

        function restoreStagedSheetFromBackend() {
            let localStaged = [];
            try {
                localStaged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]');
            } catch(e) { localStaged = []; }

            fetch("{{ route('seller.catalog.pdf_studio.get_staged_draft') }}")
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.rows && data.rows.length > 0) {
                        if (localStaged.length === 0) {
                            localStorage.setItem('vyapar_staged_excel_rows', JSON.stringify(data.rows));
                            updateStagedExcelHeaderBadge();
                            renderRightTabStagedSheet();
                            showDraftRecoveryBanner(data.rows.length);
                        } else {
                            showDraftRecoveryBanner(localStaged.length);
                        }
                    } else if (localStaged.length > 0) {
                        syncStagedSheetToBackend(localStaged);
                        showDraftRecoveryBanner(localStaged.length);
                    }
                })
                .catch(e => {
                    if (localStaged.length > 0) showDraftRecoveryBanner(localStaged.length);
                });
        }

        function showDraftRecoveryBanner(count) {
            const banner = document.getElementById('stagedRecoveryBanner');
            const cnt = document.getElementById('stagedRecoveryCount');
            if (banner && count > 0) {
                banner.classList.remove('hidden');
                if (cnt) cnt.innerText = count;
            }
        }

        function updateStagedExcelHeaderBadge() {
            let staged = [];
            try {
                staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]');
            } catch(e) { staged = []; }

            const badgeBtn = document.getElementById('btnStagedExcelBadge');
            const pill = document.getElementById('stagedExcelCountPill');
            const modalCount = document.getElementById('stagedModalBadgeCount');
            const tabStagedCount = document.getElementById('rightTabStagedCount');

            if (tabStagedCount) tabStagedCount.innerText = staged.length;

            if (staged.length > 0) {
                if (badgeBtn) badgeBtn.classList.remove('hidden');
                if (pill) pill.innerText = `${staged.length} Items`;
                if (modalCount) modalCount.innerText = `${staged.length} Items`;
                showDraftRecoveryBanner(staged.length);
            } else {
                if (badgeBtn) badgeBtn.classList.add('hidden');
                if (pill) pill.innerText = `0 Items`;
                if (modalCount) modalCount.innerText = `0 Items`;
                const banner = document.getElementById('stagedRecoveryBanner');
                if (banner) banner.classList.add('hidden');
            }
        }

        function renderStagedModalTable() {
            let staged = [];
            try {
                staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]');
            } catch(e) { staged = []; }

            const tbody = document.getElementById('stagedModalTableBody');
            const modalBadge = document.getElementById('stagedModalBadgeCount');
            if (modalBadge) modalBadge.innerText = `${staged.length} Items`;

            if (!tbody) return;

            if (staged.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" class="p-8 text-center text-gray-400">Sheet abhi khali hai. PDF pages se AI dwara extract karke "शीट में जोड़ें" dabayein.</td></tr>`;
                return;
            }

            tbody.innerHTML = staged.map((r, idx) => `
                <tr class="hover:bg-slate-50 transition">
                    <td class="p-2 border-r border-gray-100 font-bold text-indigo-700">P.${r.page || 1}</td>
                    <td class="p-2 border-r border-gray-100 font-bold text-gray-900">${escapeHtml(r.name || '-')}</td>
                    <td class="p-2 border-r border-gray-100 text-gray-600 text-[11px]">${escapeHtml(r.description || '-')}</td>
                    <td class="p-2 border-r border-gray-100 text-indigo-600 font-mono">${escapeHtml(r.size || '-')}</td>
                    <td class="p-2 border-r border-gray-100 font-mono font-bold text-emerald-700">${r.mrp ? '₹' + escapeHtml(String(r.mrp)) : '-'}</td>
                    <td class="p-2 font-mono text-gray-500">${escapeHtml(r.sku || '-')}</td>
                </tr>
            `).join('');
        }

        function openStagedExcelModal() {
            renderStagedModalTable();
            renderRightTabStagedSheet();
            switchRightPanelTab('sheet');

            // Open the center popup modal so user can view all accumulated items
            const modal = document.getElementById('stagedExcelModal');
            if (modal) modal.classList.remove('hidden');

            // Ensure right panel is also visible in split view
            if (isFullViewMode) {
                toggleLayoutMode();
            }
            const galleryCol = document.getElementById('galleryCol');
            if (galleryCol) galleryCol.classList.remove('hidden');

            showToast('Staged Excel Sheet open ho gayi hai!', 'info');
        }

        function closeStagedExcelModal() {
            const modal = document.getElementById('stagedExcelModal');
            if (modal) modal.classList.add('hidden');
        }

        function clearStagedExcelRows() {
            if (!confirm('Kya aap sachme staged Excel sheet ko khali karna chahte hain?')) return;
            localStorage.removeItem('vyapar_staged_excel_rows');
            syncStagedSheetToBackend([]);
            updateStagedExcelHeaderBadge();
            renderRightTabStagedSheet();
            renderStagedModalTable();
            showToast('Staged Excel Sheet reset ho gayi!', 'info');
        }

        function downloadStagedExcelAsCsv() {
            let staged = [];
            try {
                staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]');
            } catch(e) { staged = []; }

            if (staged.length === 0) {
                alert('Download karne ke liye koi items uplabdh nahi hain.');
                return;
            }

            const headers = ['Page', 'Product Name', 'Description / Series', 'Size / Variant', 'MRP (INR)', 'Item Code / SKU', 'Box Packing', 'Bag Packing'];
            const csvRows = [headers.join(',')];

            staged.forEach(r => {
                const escapeCsv = (val) => {
                    const s = String(val || '').replace(/"/g, '""');
                    return s.includes(',') || s.includes('"') || s.includes('\n') ? `"${s}"` : s;
                };

                csvRows.push([
                    escapeCsv(r.page || 1),
                    escapeCsv(r.name || ''),
                    escapeCsv(r.description || ''),
                    escapeCsv(r.size || ''),
                    escapeCsv(r.mrp || ''),
                    escapeCsv(r.sku || ''),
                    escapeCsv(r.packing_1 || ''),
                    escapeCsv(r.packing_2 || '')
                ].join(','));
            });

            const csvBlob = new Blob(["\uFEFF" + csvRows.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(csvBlob);
            link.download = `Catalog_Staged_Sheet_${Date.now()}.csv`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            showToast(`✅ ${staged.length} items ki Excel CSV download ho gayi!`, 'success');
        }

        function openStagedInExcelMapper() {
            let staged = [];
            try {
                staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]');
            } catch(e) { staged = []; }

            if (staged.length === 0) {
                alert('Excel Mapper me bhejne ke liye pehle items add karein.');
                return;
            }

            const lines = staged.map(r => {
                const parts = [r.name || 'Item'];
                if (r.description && r.description !== '-') parts.push(`(${r.description})`);
                if (r.size && r.size !== '-') parts.push(r.size);
                if (r.mrp && r.mrp !== '-') parts.push(`MRP ₹${r.mrp}`);
                if (r.sku && r.sku !== '-') parts.push(`Code: ${r.sku}`);
                return parts.join(' - ');
            });

            const defaultCat = (document.getElementById('textDrawerCategoryInput')?.value || '').trim() || 'General';

            const payload = {
                lines: lines,
                category: defaultCat,
                structured_rows: staged,
                page: currentPdfPage,
                timestamp: Date.now()
            };

            localStorage.setItem('vyapar_custom_excel_lines', JSON.stringify(payload));
            showToast(`Opening Excel Multi-Row Mapper with ${staged.length} items...`, 'success');

            setTimeout(() => {
                window.location.href = "{{ route('seller.catalog.excel_mapper') }}?source=pdf_lines";
            }, 300);
        }

        function appendAiSystemMessage(text) {
            appendAiChatMessage(text);
        }

        function appendAiTypingIndicator() {
            const container = document.getElementById('aiChatMessages');
            const div = document.createElement('div');
            div.className = "flex items-start gap-2.5";
            div.innerHTML = `
                <div class="h-7 w-7 rounded-lg bg-indigo-600 text-white flex items-center justify-center text-xs shrink-0 mt-0.5">
                    <i class="fa-solid fa-robot"></i>
                </div>
                <div class="bg-gray-100 text-gray-500 p-2.5 rounded-2xl rounded-tl-sm text-xs flex items-center gap-1.5">
                    <span class="animate-bounce">●</span>
                    <span class="animate-bounce delay-100">●</span>
                    <span class="animate-bounce delay-200">●</span>
                    <span class="ml-1 text-[11px] font-bold">AI analyzing page...</span>
                </div>
            `;
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
            return div;
        }

        function escapeHtml(str) {
            return (str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
        }

        function showToast(msg, type = 'success') {
            const toast = document.getElementById('toastNotification');
            const icon = document.getElementById('toastIcon');
            const msgEl = document.getElementById('toastMsg');

            msgEl.innerText = msg;
            if (type === 'success') {
                icon.className = "fa-solid fa-circle-check text-emerald-400 text-sm";
            } else {
                icon.className = "fa-solid fa-info-circle text-blue-400 text-sm";
            }

            toast.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-4');
            setTimeout(() => {
                toast.classList.add('opacity-0', 'pointer-events-none', 'translate-y-4');
            }, 3500);
        }

        // =======================================================
        // 📄 PDF TEXT & TABLE LINES EXTRACTOR FOR EXCEL MAPPER
        // =======================================================
        let currentExtractedLines = [];
        let selectedLineIndices = new Set();

        function toggleTextDrawer(show) {
            const drawer = document.getElementById('textDrawerOverlay');
            if (!drawer) return;
            if (show) {
                drawer.classList.remove('hidden');
                const pageContext = document.getElementById('textDrawerPageContext');
                if (pageContext) pageContext.innerText = `Page ${currentPdfPage}`;
                const activePageNum = document.getElementById('aiActivePageNum');
                if (activePageNum) activePageNum.innerText = currentPdfPage;
                const loadingPageNum = document.getElementById('aiLoadingPageNum');
                if (loadingPageNum) loadingPageNum.innerText = currentPdfPage;
                updateTextDrawerUI();
            } else {
                drawer.classList.add('hidden');
            }
        }

        function isNoiseCatalogLine(line) {
            if (!line) return true;
            const clean = line.trim();
            if (clean.length <= 1) return true;

            // Pure numbers or bullet symbols (e.g. "1", "2.", "•")
            if (/^[\d\.\-\*\•\(\)]+$/.test(clean)) return true;

            // Common non-product noise phrases
            const noisePatterns = [
                /^(available\s*(in)?|availability)[\s\:\-]*$/i,
                /^(sizes?|dimensions?|specifications?|description|particulars?|details?)[\s\:\-]*$/i,
                /^(mrp|rate|price|pkg|packing|std\s*pack|box\s*qty|carton\s*qty)[\s\:\-]*$/i,
                /^(sr\.?\s*no\.?|s\.?\s*no\.?|item\s*code|cat\.?\s*no\.?|code|product\s*name)[\s\:\-]*$/i,
                /^(page\s+\d+|price\s*list|w\.?e\.?f\.?|effective\s*from|all\s*rates\s*are|gst\s*extra|terms?\s*&?\s*conditions?)[\s\:\-0-9\/]*$/i,
                /^(hsn\s*code|hsn\s*:\s*\d+|sac\s*code)[\s\:\-0-9]*$/i
            ];

            for (const pat of noisePatterns) {
                if (pat.test(clean)) return true;
            }

            return false;
        }

        async function extractBoxToExcel() {
            if (!cropCoords || cropCoords.w < 10 || cropCoords.h < 10) {
                alert('Pehle mouse se PDF canvas par us table ya text area par rectangle box banayein.');
                return;
            }

            // If raw items not cached yet, try to load directly from PDF page
            if ((!currentPageRawItems || currentPageRawItems.length === 0) && pdfDoc) {
                try {
                    const page = await pdfDoc.getPage(currentPdfPage);
                    const textContent = await page.getTextContent();
                    if (textContent && textContent.items) {
                        currentPageRawItems = textContent.items;
                        currentPageViewport = page.getViewport({ scale: currentScale });
                    }
                } catch (e) {
                    console.warn('Could not re-fetch text content for box extraction:', e);
                }
            }

            if (!currentPageViewport || !currentPageRawItems || currentPageRawItems.length === 0) {
                alert('Is PDF page par koi selectable digital text nahi mila (ye page scanned image/photo ho sakta hai). Scanned photo ke liye kripya "AI Smart Extract" ya "Crop Image" tool use karein.');
                return;
            }

            const boxLeft = cropCoords.x;
            const boxRight = cropCoords.x + cropCoords.w;
            const boxTop = cropCoords.y;
            const boxBottom = cropCoords.y + cropCoords.h;

            // Filter items inside selection box
            const itemsInBox = [];
            currentPageRawItems.forEach(item => {
                if (!item || !item.str || !item.transform) return;
                const text = item.str.trim();
                if (!text) return;

                const [vx, vy] = currentPageViewport.convertToViewportPoint(item.transform[4], item.transform[5]);
                const textWidth = (item.width || 0) * (currentPageViewport.scale || 1.0);
                const textHeight = Math.abs(item.transform[0] || 12) * (currentPageViewport.scale || 1.0);

                const itemLeft = vx - 4;
                const itemRight = vx + Math.max(8, textWidth) + 4;
                const itemTop = vy - textHeight - 4;
                const itemBottom = vy + 4;

                if (itemLeft < boxRight && itemRight > boxLeft && itemTop < boxBottom && itemBottom > boxTop) {
                    itemsInBox.push({
                        text: text,
                        vx: vx,
                        vy: vy
                    });
                }
            });

            if (itemsInBox.length === 0) {
                alert('Chune gaye box ke andar koi text nahi mila! Kripya table ya text ke theek upar box banayein.');
                return;
            }

            // Cluster items in box by visual Y coordinate (screen CSS pixels, tolerance 6px)
            const lineBuckets = {};
            itemsInBox.forEach(item => {
                const yBucket = Math.round(item.vy / 6) * 6;
                if (!lineBuckets[yBucket]) {
                    lineBuckets[yBucket] = [];
                }
                lineBuckets[yBucket].push(item);
            });

            // Sort lines top to bottom (vy ascending on canvas)
            const sortedY = Object.keys(lineBuckets).map(Number).sort((a, b) => a - b);
            let boxLines = [];
            sortedY.forEach(y => {
                // Sort items in line left to right (vx ascending)
                const rowItems = lineBuckets[y].sort((a, b) => a.vx - b.vx);
                const lineText = rowItems.map(i => i.text).join(' ').trim();
                if (lineText.length > 0) {
                    boxLines.push(lineText);
                }
            });

            const filterNoise = document.getElementById('textDrawerFilterNoise')?.checked ?? true;
            if (filterNoise) {
                boxLines = boxLines.filter(l => !isNoiseCatalogLine(l));
            }

            if (boxLines.length === 0) {
                alert('Box ke text filter hone ke baad koi product line nahi bachi (sirf headers/noise the).');
                return;
            }

            isBoxExtractionActive = true;
            currentExtractedLines = boxLines;
            selectedLineIndices.clear();
            boxLines.forEach((_, idx) => selectedLineIndices.add(idx));

            // Sync title/category from bubble input if typed
            const bubbleTitle = (document.getElementById('bubbleTitleInput')?.value || '').trim();
            const catInput = document.getElementById('textDrawerCategoryInput');
            if (bubbleTitle && catInput) {
                catInput.value = bubbleTitle;
            }

            // Show Box Mode banner in drawer
            const boxBanner = document.getElementById('drawerBoxModeBanner');
            const boxBannerText = document.getElementById('drawerBoxModeText');
            if (boxBanner) boxBanner.classList.remove('hidden');
            if (boxBannerText) boxBannerText.innerText = `Box Selected: ${boxLines.length} Lines (Image & Side Column Ignored)`;

            toggleTextDrawer(true);
            updateTextDrawerUI();
            showToast(`Box ke andar se ${boxLines.length} lines extract ho gayi hain!`, 'success');
        }

        function resetToFullPageExtraction() {
            isBoxExtractionActive = false;
            const boxBanner = document.getElementById('drawerBoxModeBanner');
            if (boxBanner) boxBanner.classList.add('hidden');
            if (currentPageRawItems && currentPageRawItems.length > 0) {
                renderPageTextLines(currentPageRawItems, currentPdfPage);
            }
            showToast('Switched to Full Page Lines mode', 'info');
        }

        function toggleNoiseFiltering() {
            if (isBoxExtractionActive) {
                extractBoxToExcel();
            } else {
                renderPageTextLines(currentPageRawItems, currentPdfPage);
            }
        }

        function renderPageTextLines(items, pageNum) {
            if (isBoxExtractionActive) return; // Preserve active box extraction

            currentExtractedLines = [];
            selectedLineIndices.clear();

            const contextEl = document.getElementById('textDrawerPageContext');
            if (contextEl) contextEl.innerText = `Page ${pageNum} • ${items ? items.length : 0} Raw Items`;

            if (!items || items.length === 0) {
                updateTextDrawerUI();
                return;
            }

            // Cluster text items by visual Y coordinate (PDF coordinates, tolerance of 4px)
            const lineBuckets = {};
            items.forEach(item => {
                const text = (item.str || '').trim();
                if (!text) return;
                const y = item.transform ? Math.round(item.transform[5] / 4) * 4 : 0;
                const x = item.transform ? item.transform[4] : 0;
                if (!lineBuckets[y]) {
                    lineBuckets[y] = [];
                }
                lineBuckets[y].push({ text, x });
            });

            // Sort lines top to bottom (Y descending in PDF coordinate space)
            const sortedY = Object.keys(lineBuckets).map(Number).sort((a, b) => b - a);
            const filterNoise = document.getElementById('textDrawerFilterNoise')?.checked ?? true;
            
            sortedY.forEach(y => {
                // Sort items in this line left-to-right (X ascending)
                const rowItems = lineBuckets[y].sort((a, b) => a.x - b.x);
                const lineText = rowItems.map(i => i.text).join(' ').trim();
                if (lineText.length > 0) {
                    if (!filterNoise || !isNoiseCatalogLine(lineText)) {
                        currentExtractedLines.push(lineText);
                    }
                }
            });

            rawFullPageLines = currentExtractedLines;
            updateTextDrawerUI();
        }

        function updateTextDrawerUI() {
            const list = document.getElementById('extractedLinesList');
            const countBadge = document.getElementById('extractedLineCountBadge');
            const selCountText = document.getElementById('selectedLineCountText');

            if (countBadge) countBadge.innerText = `${currentExtractedLines.length} Lines`;
            if (selCountText) selCountText.innerText = `${selectedLineIndices.size} Selected`;

            if (!list) return;

            if (currentExtractedLines.length === 0) {
                list.innerHTML = `<div class="p-8 text-center text-gray-400 text-xs">Is page par koi valid product text line nahi mili.</div>`;
                return;
            }

            let html = '';
            currentExtractedLines.forEach((line, idx) => {
                const isSelected = selectedLineIndices.has(idx);
                const bgClass = isSelected ? 'bg-violet-50 border-violet-400 shadow-2xs' : 'bg-gray-50 border-gray-200 hover:bg-white hover:border-gray-300';
                
                html += `
                    <div class="flex items-start gap-2.5 p-2.5 rounded-xl border ${bgClass} transition cursor-pointer select-none" onclick="toggleLineSelect(${idx})">
                        <input type="checkbox" ${isSelected ? 'checked' : ''} onclick="event.stopPropagation(); toggleLineSelect(${idx})" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-violet-600 focus:ring-violet-500 cursor-pointer">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 mb-0.5">
                                <span class="px-1.5 py-0.5 rounded bg-white text-gray-500 font-mono text-[9px] font-bold border border-gray-200">#${idx + 1}</span>
                            </div>
                            <p class="text-xs font-medium text-gray-800 break-words leading-relaxed">${escapeHtml(line)}</p>
                        </div>
                    </div>
                `;
            });
            list.innerHTML = html;
        }

        function toggleLineSelect(idx) {
            if (selectedLineIndices.has(idx)) {
                selectedLineIndices.delete(idx);
            } else {
                selectedLineIndices.add(idx);
            }
            updateTextDrawerUI();
        }

        function toggleSelectAllTextLines(select) {
            if (select) {
                currentExtractedLines.forEach((_, idx) => selectedLineIndices.add(idx));
            } else {
                selectedLineIndices.clear();
            }
            updateTextDrawerUI();
        }

        function copySelectedLinesToClipboard() {
            let linesToCopy = [];
            if (selectedLineIndices.size > 0) {
                selectedLineIndices.forEach(idx => {
                    if (currentExtractedLines[idx]) linesToCopy.push(currentExtractedLines[idx]);
                });
            } else {
                linesToCopy = currentExtractedLines;
            }

            if (linesToCopy.length === 0) {
                alert('Copy karne ke liye koi text line available nahi hai.');
                return;
            }

            navigator.clipboard.writeText(linesToCopy.join('\n')).then(() => {
                showToast(`Copied ${linesToCopy.length} lines to clipboard!`, 'success');
            }).catch(err => {
                alert('Copy error: ' + err.message);
            });
        }

        function sendSelectedLinesToExcelMapper() {
            let linesToSend = [];
            if (selectedLineIndices.size > 0) {
                currentExtractedLines.forEach((line, idx) => {
                    if (selectedLineIndices.has(idx)) {
                        linesToSend.push(line);
                    }
                });
            } else {
                linesToSend = currentExtractedLines;
            }

            if (linesToSend.length === 0) {
                alert('Excel Mapper me bhejne ke liye pehle kam se kam 1 line select karein.');
                return;
            }

            const targetCategory = (document.getElementById('textDrawerCategoryInput')?.value || '').trim() || 'General Hardware';

            // Save to localStorage with category
            const payload = {
                lines: linesToSend,
                category: targetCategory,
                page: currentPdfPage,
                timestamp: Date.now()
            };
            localStorage.setItem('vyapar_custom_excel_lines', JSON.stringify(payload));
            
            showToast(`${linesToSend.length} lines saved in "${targetCategory}"! Opening Excel Multi-Row Mapper...`, 'success');

            setTimeout(() => {
                window.location.href = "{{ route('seller.catalog.excel_mapper') }}?source=pdf_lines";
            }, 400);
        }

        // ==========================================
        // 📊 CONVERT PAGE TO EXCEL TABS & AI EXTRACTOR
        // ==========================================
        let currentAiExtractedRows = [];

        function switchTextDrawerTab(tab) {
            const nativeTab = document.getElementById('nativeDrawerTabContent');
            const aiTab = document.getElementById('aiDrawerTabContent');
            const tabBtnNative = document.getElementById('tabBtnNative');
            const tabBtnAi = document.getElementById('tabBtnAi');

            if (tab === 'ai') {
                nativeTab.classList.add('hidden');
                aiTab.classList.remove('hidden');

                tabBtnAi.className = "flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 bg-white text-violet-700 shadow-2xs border border-gray-200";
                tabBtnNative.className = "flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 text-gray-600 hover:text-gray-900";

                // Update page badges
                const pageBadge = document.getElementById('aiActivePageNum');
                if (pageBadge) pageBadge.innerText = currentPdfPage;
                const loadingBadge = document.getElementById('aiLoadingPageNum');
                if (loadingBadge) loadingBadge.innerText = currentPdfPage;
            } else {
                aiTab.classList.add('hidden');
                nativeTab.classList.remove('hidden');

                tabBtnNative.className = "flex-1 py-2 px-3 rounded-xl text-xs font-black transition flex items-center justify-center gap-1.5 bg-white text-indigo-700 shadow-2xs border border-gray-200";
                tabBtnAi.className = "flex-1 py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 text-gray-600 hover:text-gray-900";
            }
        }

        function runAiPageTableExtraction() {
            const canvas = document.getElementById('pdfPageCanvas');
            let pageImage = null;
            if (canvas && canvas.width > 50 && canvas.height > 50) {
                try {
                    pageImage = canvas.toDataURL('image/jpeg', 0.85);
                } catch (e) {
                    console.warn('Canvas capture warning:', e);
                }
            }

            if (!pageImage && (!currentPageTextContent || currentPageTextContent.trim().length === 0)) {
                alert(`Page ${currentPdfPage} par koi readable text ya image nahi mili.`);
                return;
            }

            const btn = document.getElementById('btnRunAiExtract');
            const btnText = document.getElementById('btnRunAiExtractText');
            const loading = document.getElementById('aiExtractLoading');
            const resultArea = document.getElementById('aiExtractResultArea');

            btn.disabled = true;
            btnText.innerText = `AI Reading Page ${currentPdfPage}...`;
            loading.classList.remove('hidden');
            resultArea.classList.add('hidden');

            const apiKey = localStorage.getItem('vyapar_ai_api_key') || localStorage.getItem('vyapar_gemini_api_key') || '';

            const textPayload = (currentExtractedLines && currentExtractedLines.length > 0)
                ? currentExtractedLines.join("\n")
                : (currentPageTextContent || '');

            fetch("{{ route('seller.catalog.pdf_studio.ai_extract_table') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json"
                },
                body: JSON.stringify({
                    page: currentPdfPage,
                    page_text: textPayload,
                    page_image: pageImage,
                    api_key: apiKey
                })
            })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btnText.innerText = `✨ AI se Is Page ka Table Excel me Nikalein`;
                loading.classList.add('hidden');

                if (data.success && Array.isArray(data.rows) && data.rows.length > 0) {
                    currentAiExtractedRows = data.rows;
                    renderAiTablePreview(data.rows, data.provider);
                    resultArea.classList.remove('hidden');
                    showToast(`Page ${currentPdfPage} se ${data.rows.length} items extract ho gaye!`, 'success');
                } else {
                    const msg = data.message || 'AI table extract nahi kar paya.';
                    alert(msg);
                }
            })
            .catch(err => {
                btn.disabled = false;
                btnText.innerText = `✨ AI se Is Page ka Table Excel me Nikalein`;
                loading.classList.add('hidden');
                console.error(err);
                alert('Network error while extracting table with AI.');
            });
        }

        function renderAiTablePreview(rows, provider) {
            const countEl = document.getElementById('aiResultRowCount');
            if (countEl) countEl.innerText = `${rows.length} Items Detected`;

            const badge = document.getElementById('aiResultProviderBadge');
            if (badge && provider) badge.innerText = provider;

            const tbody = document.getElementById('aiTablePreviewBody');
            if (!tbody) return;

            tbody.innerHTML = '';
            rows.forEach((r, idx) => {
                const tr = document.createElement('tr');
                tr.className = "hover:bg-violet-50/50";
                tr.innerHTML = `
                    <td class="p-2 font-bold text-gray-900 break-words">${escapeHtml(r.name || r.product_name || '-')}</td>
                    <td class="p-2 font-mono text-purple-700 font-bold">${escapeHtml(r.model_no || '-')}</td>
                    <td class="p-2 font-mono text-blue-700 font-bold">${escapeHtml(r.item_code || r.sku || '-')}</td>
                    <td class="p-2 text-indigo-700 font-semibold">${escapeHtml(r.size || '-')}</td>
                    <td class="p-2 text-emerald-700 font-black font-mono">${r.mrp ? '₹' + escapeHtml(String(r.mrp)) : '-'}</td>
                    <td class="p-2 text-gray-500">${escapeHtml(r.category || '-')}</td>
                `;
                tbody.appendChild(tr);
            });
        }

        function sendAiTableToExcelMapper() {
            if (!currentAiExtractedRows || currentAiExtractedRows.length === 0) {
                alert('Excel Mapper me bhejne ke liye koi data available nahi hai.');
                return;
            }

            // Convert structured rows into clean formatted lines for Excel Mapper dynamic hydration
            const lines = currentAiExtractedRows.map(r => {
                const parts = [r.name || r.product_name];
                if (r.model_no && r.model_no !== '-') parts.push(`Model: ${r.model_no}`);
                if (r.item_code && r.item_code !== '-') parts.push(`Code: ${r.item_code}`);
                else if (r.sku && r.sku !== '-') parts.push(`Code: ${r.sku}`);
                if (r.size && r.size !== '-') parts.push(r.size);
                if (r.mrp && r.mrp !== '-') parts.push(`MRP ₹${r.mrp}`);
                return parts.join(' - ');
            });

            const defaultCat = (document.getElementById('textDrawerCategoryInput')?.value || '').trim() || (currentAiExtractedRows[0]?.category || 'General Hardware');

            const payload = {
                lines: lines,
                category: defaultCat,
                structured_rows: currentAiExtractedRows,
                page: currentPdfPage,
                timestamp: Date.now()
            };

            localStorage.setItem('vyapar_custom_excel_lines', JSON.stringify(payload));
            showToast(`${lines.length} items saved! Opening Excel Multi-Row Mapper...`, 'success');

            setTimeout(() => {
                window.location.href = "{{ route('seller.catalog.excel_mapper') }}?source=pdf_lines";
            }, 400);
        }

        function directSaveAiTableToCatalog() {
            if (!currentAiExtractedRows || currentAiExtractedRows.length === 0) {
                alert('Catalog me save karne ke liye koi data available nahi hai.');
                return;
            }

            const btn = document.getElementById('btnDirectSaveCatalog');
            const originalHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i> Products Save Ho Rahe Hain...`;
            }

            const defaultCat = (document.getElementById('textDrawerCategoryInput')?.value || '').trim() || (currentAiExtractedRows[0]?.category || 'General Hardware');

            const formattedRows = currentAiExtractedRows.map((r, idx) => {
                const mrp = parseFloat(r.mrp) || 100;
                const modelNo = (r.model_no && r.model_no !== '-') ? r.model_no : '';
                const itemCode = (r.item_code && r.item_code !== '-') ? r.item_code : '';
                const sku = itemCode || (r.sku && r.sku !== '-' ? r.sku : (modelNo ? `MOD-${modelNo}` : `ITM-${100 + idx}`));
                return {
                    product_name: r.name || r.product_name || `Item ${idx + 1}`,
                    model_no: modelNo,
                    product_code: sku,
                    category: (r.category && r.category !== '-') ? r.category : defaultCat,
                    group_type: (r.category && r.category !== '-') ? r.category : defaultCat,
                    size: (r.size && r.size !== '-') ? r.size : 'Standard',
                    packing_1: r.packing_1 || r.unit || '',
                    packing_2: r.packing_2 || '',
                    mrp: mrp,
                    purchase_cost: Math.round(mrp * 0.65),
                    retail_price: Math.round(mrp * 0.88),
                    cost_price_2: 0,
                    cost_price_3: 0,
                    hsn_code: (r.hsn_code && r.hsn_code !== '-') ? r.hsn_code.trim() : '',
                    stock: 100
                };
            });

            fetch("{{ route('seller.catalog.excel_mapper.create_sheet') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken,
                    "Accept": "application/json"
                },
                body: JSON.stringify({
                    sheet_name: `PDF Page ${currentPdfPage} Catalog (${formattedRows.length} Items)`,
                    rows: formattedRows,
                    grouped_cards: []
                })
            })
            .then(res => res.json())
            .then(data => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
                if (data.success) {
                    showToast(`🎉 Shabaash! ${formattedRows.length} products catalog list me save ho gaye!`, 'success');
                    if (data.redirect_url) {
                        setTimeout(() => {
                            window.location.href = data.redirect_url + (data.redirect_url.includes('?') ? '&' : '?') + 'mode=saved_job';
                        }, 500);
                    }
                } else {
                    alert(data.message || 'Error saving to catalog.');
                }
            })
            .catch(err => {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = originalHtml;
                }
                console.error(err);
                alert('Network error while saving to catalog.');
            });
        }

        function downloadAiTableAsExcel() {
            if (!currentAiExtractedRows || currentAiExtractedRows.length === 0) {
                alert('Download karne ke liye koi data nahi hai.');
                return;
            }

            const defaultCat = (document.getElementById('textDrawerCategoryInput')?.value || '').trim() || (currentAiExtractedRows[0]?.category || 'General Hardware');

            const headers = ['Product Name', 'Category', 'Size / Dimension', 'Box Packing', 'Bag Packing', 'MRP (INR)', 'Item Code / SKU', 'HSN Code'];
            const csvRows = [];
            csvRows.push(headers.join(','));

            currentAiExtractedRows.forEach(r => {
                const escapeCsv = (val) => {
                    const s = (val === null || val === undefined) ? '' : String(val).trim();
                    if (s.includes(',') || s.includes('"') || s.includes('\n')) {
                        return `"${s.replace(/"/g, '""')}"`;
                    }
                    return s;
                };

                const row = [
                    escapeCsv(r.name || ''),
                    escapeCsv((r.category && r.category !== '-') ? r.category : defaultCat),
                    escapeCsv((r.size && r.size !== '-') ? r.size : 'Standard'),
                    escapeCsv(r.packing_1 || r.pack1 || ''),
                    escapeCsv(r.packing_2 || r.pack2 || ''),
                    escapeCsv(r.mrp || '0'),
                    escapeCsv((r.sku && r.sku !== '-') ? r.sku : ''),
                    escapeCsv('39174000')
                ];
                csvRows.push(row.join(','));
            });

            const blob = new Blob(["\uFEFF" + csvRows.join("\r\n")], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', `Catalog_Page_${currentPdfPage}_Extracted.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            showToast(`Excel Sheet (.csv) download ho gayi!`, 'success');
        }

        // Restore cached crops on page load
        window.addEventListener('DOMContentLoaded', () => {
            try {
                const cached = JSON.parse(localStorage.getItem('vyapar_cached_crops') || '[]');
                if (cached.length > 0) {
                    cached.forEach(img => {
                        if (!document.getElementById(`card_img_${img.id}`)) {
                            appendCropToRightGallery(img);
                        }
                    });
                }
            } catch (e) {}

            try {
                updateStagedExcelHeaderBadge();
                restoreStagedSheetFromBackend();
            } catch (e) {}
        });
    </script>

    <!-- 📑 ALL PAGES GRID SELECTOR & BATCH AI EXCEL ENGINE MODAL -->
    <div id="allPagesGridModal" class="fixed inset-0 bg-slate-900/75 backdrop-blur-xs hidden items-center justify-center z-50 p-3 sm:p-6">
        <div class="bg-white rounded-3xl max-w-6xl w-full max-h-[92vh] flex flex-col shadow-2xl overflow-hidden border border-slate-200">
            <!-- Modal Header -->
            <div class="px-5 py-4 bg-gradient-to-r from-slate-900 via-indigo-950 to-blue-950 text-white flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center text-lg text-amber-300">
                        <i class="fa-solid fa-table-cells-large"></i>
                    </div>
                    <div>
                        <h3 class="font-black text-sm sm:text-base">📑 Sare Pages Ek Sath Dekhein & Unwanted Pages Hatayein</h3>
                        <p class="text-[11px] text-slate-300">Company details, cover ya khali pages ko uncheck karein — sirf chune hue pages AI ko jayenge!</p>
                    </div>
                </div>
                <button type="button" onclick="closeAllPagesGridModal()" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Controls Bar -->
            <div class="px-5 py-3 bg-slate-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2 shrink-0">
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                    <button type="button" onclick="gridSelectAll(true)" class="px-3 py-1.5 rounded-xl bg-white border border-gray-300 hover:bg-gray-100 text-gray-800 transition">
                        ✅ Sab Chunein
                    </button>
                    <button type="button" onclick="gridSelectAll(false)" class="px-3 py-1.5 rounded-xl bg-white border border-gray-300 hover:bg-gray-100 text-gray-800 transition">
                        ⬜ Sab Hatayein
                    </button>
                    <button type="button" onclick="gridAutoFilterNoise()" class="px-3 py-1.5 rounded-xl bg-amber-50 border border-amber-300 hover:bg-amber-100 text-amber-900 transition">
                        🤖 Company / Khali Pages Auto-Hatayein
                    </button>
                </div>
                <div class="text-xs font-black text-indigo-700 bg-indigo-50 px-3 py-1.5 rounded-xl border border-indigo-200" id="gridSelectedCountLabel">
                    0 Pages Selected
                </div>
            </div>

            <!-- Progress Bar (hidden until batch starts) -->
            <div id="batchAiProgressPanel" class="hidden px-5 py-3.5 bg-indigo-50 border-b border-indigo-200 space-y-2 shrink-0">
                <div class="flex items-center justify-between text-xs font-black text-indigo-950">
                    <span id="batchAiStatusText">AI scanning pages...</span>
                    <span id="batchAiPercentText">0%</span>
                </div>
                <div class="w-full h-2.5 bg-indigo-200 rounded-full overflow-hidden">
                    <div id="batchAiProgressBar" class="h-full bg-gradient-to-r from-indigo-600 to-emerald-500 transition-all duration-300" style="width: 0%"></div>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-[11px] font-bold text-slate-700" id="batchAiStatsLine">
                    <span>📦 Extracted: <b id="batchExtractedCount">0</b></span>
                    <span>⏭️ Skipped (Noise/Empty): <b id="batchSkippedCount">0</b></span>
                </div>
            </div>

            <!-- Pages Thumbnail Grid -->
            <div id="allPagesGridContainer" class="flex-1 overflow-y-auto p-5 grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4 bg-slate-100">
                <!-- Thumbnails rendered dynamically -->
            </div>

            <!-- Footer Actions -->
            <div class="px-5 py-3.5 bg-white border-t border-gray-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <span class="text-[11px] text-gray-500 font-medium">
                    💡 Tip: Har page se Product Name, Code, Size, MRP, Rate aur Cropped Photo URL Excel me aayega.
                </span>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="closeAllPagesGridModal()" class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold">
                        Band Karein
                    </button>
                    <button type="button" id="btnRunBatchAiScan" onclick="runBatchAiScanFromGrid()" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-emerald-600 hover:from-indigo-700 hover:to-emerald-700 text-white font-black text-xs shadow-lg transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-wand-magic-sparkles text-amber-300"></i>
                        <span>🚀 Selected Pages AI ko Bhejein & Excel Banayein</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let gridPageStates = {}; // pageNum -> { selected: bool, isLikelyNoise: bool, reason: string }
        let isBatchScanning = false;

        function isLikelyCompanyOrEmptyText(text) {
            const clean = (text || '').trim().toLowerCase();
            if (clean.length < 15) return { noise: true, reason: 'Khali / Image-Only Page' };
            const noisePatterns = [
                'about us', 'company profile', 'our vision', 'our mission',
                'chairman message', 'director message', 'all rights reserved',
                'terms and conditions', 'terms & conditions', 'registered office',
                'corporate office', 'dealer network', 'table of contents'
            ];
            let hits = 0;
            noisePatterns.forEach(p => { if (clean.includes(p)) hits++; });
            const hasPrice = /(?:rs\.?|inr|₹|mrp|rate|price|\b\d+\s*(?:mm|inch|"|ft|ltr|kg|ml)\b|\b\d{2,5}\s*\/-)/i.test(clean);
            if (hits >= 2 && !hasPrice) {
                return { noise: true, reason: 'Company Profile / About Us' };
            }
            return { noise: false, reason: '' };
        }

        async function openAllPagesGridModal() {
            if (!currentPdfDoc) {
                alert('Pehle koi PDF file open karein!');
                document.getElementById('pdfFileInput')?.click();
                return;
            }
            const modal = document.getElementById('allPagesGridModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

            const container = document.getElementById('allPagesGridContainer');
            container.innerHTML = '';
            gridPageStates = {};

            for (let p = 1; p <= totalPdfPages; p++) {
                const card = document.createElement('div');
                card.id = `grid_page_card_${p}`;
                card.className = 'relative bg-white rounded-2xl border-2 border-indigo-500 p-2 shadow-xs cursor-pointer transition hover:shadow-md flex flex-col gap-2';
                card.onclick = () => toggleGridPage(p);
                card.innerHTML = `
                    <div class="flex items-center justify-between text-xs font-black px-1">
                        <span class="text-gray-800">Page ${p}</span>
                        <input type="checkbox" id="grid_chk_${p}" checked class="w-4 h-4 accent-indigo-600 pointer-events-none">
                    </div>
                    <div class="w-full aspect-[3/4] bg-slate-50 rounded-xl overflow-hidden flex items-center justify-center border border-gray-100">
                        <canvas id="grid_canvas_${p}" class="max-w-full max-h-full object-contain"></canvas>
                    </div>
                    <div id="grid_badge_${p}" class="text-[10px] font-bold text-center px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 truncate">
                        ⏳ Loading...
                    </div>
                `;
                container.appendChild(card);
                gridPageStates[p] = { selected: true, isLikelyNoise: false, reason: '' };
            }
            updateGridSelectedCount();

            // Render thumbnails & analyze text asynchronously
            for (let p = 1; p <= totalPdfPages; p++) {
                try {
                    const page = await currentPdfDoc.getPage(p);
                    const viewport = page.getViewport({ scale: 0.35 });
                    const canvas = document.getElementById(`grid_canvas_${p}`);
                    if (canvas) {
                        canvas.width = viewport.width;
                        canvas.height = viewport.height;
                        await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
                    }
                    const textContent = await page.getTextContent();
                    const pageText = textContent.items.map(i => i.str).join(' ');
                    const check = isLikelyCompanyOrEmptyText(pageText);
                    const badge = document.getElementById(`grid_badge_${p}`);
                    if (check.noise) {
                        gridPageStates[p].isLikelyNoise = true;
                        gridPageStates[p].reason = check.reason;
                        if (badge) {
                            badge.className = 'text-[10px] font-bold text-center px-2 py-1 rounded-lg bg-amber-50 text-amber-800 truncate';
                            badge.textContent = `⚠️ ${check.reason}`;
                        }
                    } else {
                        if (badge) {
                            badge.className = 'text-[10px] font-bold text-center px-2 py-1 rounded-lg bg-emerald-50 text-emerald-700 truncate';
                            badge.textContent = '✅ Product Page';
                        }
                    }
                } catch (e) {}
            }
        }

        function closeAllPagesGridModal() {
            if (isBatchScanning && !confirm('AI scan abhi chal raha hai. Kya aap modal band karna chahte hain?')) return;
            const modal = document.getElementById('allPagesGridModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function toggleGridPage(p) {
            if (!gridPageStates[p]) return;
            gridPageStates[p].selected = !gridPageStates[p].selected;
            syncGridCardVisual(p);
            updateGridSelectedCount();
        }

        function syncGridCardVisual(p) {
            const selected = gridPageStates[p]?.selected;
            const card = document.getElementById(`grid_page_card_${p}`);
            const chk = document.getElementById(`grid_chk_${p}`);
            if (chk) chk.checked = selected;
            if (card) {
                if (selected) {
                    card.classList.add('border-indigo-500', 'opacity-100');
                    card.classList.remove('border-gray-200', 'opacity-50', 'grayscale');
                } else {
                    card.classList.remove('border-indigo-500', 'opacity-100');
                    card.classList.add('border-gray-200', 'opacity-50', 'grayscale');
                }
            }
        }

        function gridSelectAll(val) {
            for (let p = 1; p <= totalPdfPages; p++) {
                if (gridPageStates[p]) {
                    gridPageStates[p].selected = val;
                    syncGridCardVisual(p);
                }
            }
            updateGridSelectedCount();
        }

        function gridAutoFilterNoise() {
            let skipped = 0;
            for (let p = 1; p <= totalPdfPages; p++) {
                if (gridPageStates[p]?.isLikelyNoise && gridPageStates[p].reason === 'Company Profile / About Us') {
                    gridPageStates[p].selected = false;
                    skipped++;
                } else if (gridPageStates[p]) {
                    gridPageStates[p].selected = true;
                }
                syncGridCardVisual(p);
            }
            updateGridSelectedCount();
            showToast(`${skipped} Company Profile pages uncheck kar diye gaye!`, 'info');
        }

        function updateGridSelectedCount() {
            const count = Object.values(gridPageStates).filter(s => s.selected).length;
            const label = document.getElementById('gridSelectedCountLabel');
            if (label) label.textContent = `${count} / ${totalPdfPages} Pages Selected`;
        }

        async function extractSinglePageViaAi(pageNum) {
            const page = await currentPdfDoc.getPage(pageNum);
            const viewport = page.getViewport({ scale: 1.8 });
            const offCanvas = document.createElement('canvas');
            offCanvas.width = viewport.width;
            offCanvas.height = viewport.height;
            await page.render({ canvasContext: offCanvas.getContext('2d'), viewport }).promise;
            const pageImage = offCanvas.toDataURL('image/jpeg', 0.85);

            const textContent = await page.getTextContent();
            const pageText = textContent.items.map(i => i.str).join('\n');

            const customKey = localStorage.getItem('vyapar_ai_key') || '';
            const res = await fetch("{{ route('seller.catalog.pdf_studio.ai_extract_page_products') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    page: pageNum,
                    page_text: pageText,
                    page_image: pageImage,
                    api_key: customKey
                })
            });
            return await res.json();
        }

        function appendExtractedProductsToStaged(products, pageNum) {
            if (!Array.isArray(products) || products.length === 0) return 0;
            let staged = [];
            try { staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]'); } catch(e) { staged = []; }

            products.forEach(p => {
                staged.push({
                    name: p.product_name || p.name || 'Product',
                    sku: p.item_code || p.sku || '',
                    model_no: p.model_no || '',
                    category: p.category || 'Plumbing & Hardware',
                    size: p.size || 'Standard',
                    mrp: parseFloat(p.mrp) || 0,
                    price: parseFloat(p.price) || 0,
                    specifications: p.specifications || '',
                    image_url: p.image_url || '',
                    source_page: pageNum
                });
            });

            localStorage.setItem('vyapar_staged_excel_rows', JSON.stringify(staged));
            if (typeof updateStagedExcelHeaderBadge === 'function') updateStagedExcelHeaderBadge();
            if (typeof syncStagedSheetToBackend === 'function') syncStagedSheetToBackend();
            return products.length;
        }

        async function processPagesListWithAi(pageNumbers) {
            if (!pageNumbers || pageNumbers.length === 0) {
                alert('Kam se kam 1 page select karein!');
                return;
            }
            isBatchScanning = true;
            const panel = document.getElementById('batchAiProgressPanel');
            const bar = document.getElementById('batchAiProgressBar');
            const statusText = document.getElementById('batchAiStatusText');
            const pctText = document.getElementById('batchAiPercentText');
            const extCountEl = document.getElementById('batchExtractedCount');
            const skipCountEl = document.getElementById('batchSkippedCount');
            const btnRun = document.getElementById('btnRunBatchAiScan');

            if (panel) panel.classList.remove('hidden');
            if (btnRun) btnRun.disabled = true;

            let totalExtracted = 0;
            let totalSkipped = 0;

            for (let i = 0; i < pageNumbers.length; i++) {
                const pNum = pageNumbers[i];
                const pct = Math.round(((i) / pageNumbers.length) * 100);
                if (bar) bar.style.width = `${pct}%`;
                if (pctText) pctText.textContent = `${pct}%`;
                if (statusText) statusText.textContent = `🤖 AI Page ${pNum} padh raha hai (Photo + Text)... (${i + 1}/${pageNumbers.length})`;

                try {
                    const data = await extractSinglePageViaAi(pNum);
                    if (data && data.success && data.is_product_page !== false && Array.isArray(data.products) && data.products.length > 0) {
                        const added = appendExtractedProductsToStaged(data.products, pNum);
                        totalExtracted += added;
                        const badge = document.getElementById(`grid_badge_${pNum}`);
                        if (badge) {
                            badge.className = 'text-[10px] font-black text-center px-2 py-1 rounded-lg bg-emerald-600 text-white truncate';
                            badge.textContent = `✅ ${added} Items Extracted`;
                        }
                    } else {
                        totalSkipped++;
                        const badge = document.getElementById(`grid_badge_${pNum}`);
                        if (badge) {
                            badge.className = 'text-[10px] font-bold text-center px-2 py-1 rounded-lg bg-gray-200 text-gray-600 truncate';
                            badge.textContent = `⏭️ Skipped (${data?.skip_reason || 'No products'})`;
                        }
                    }
                } catch (err) {
                    totalSkipped++;
                }

                if (extCountEl) extCountEl.textContent = totalExtracted;
                if (skipCountEl) skipCountEl.textContent = totalSkipped;
            }

            if (bar) bar.style.width = '100%';
            if (pctText) pctText.textContent = '100%';
            if (statusText) statusText.textContent = `🎉 Scan Complete! ${totalExtracted} Products Excel Sheet me add ho gaye (${totalSkipped} non-product pages skipped).`;
            if (btnRun) btnRun.disabled = false;
            isBatchScanning = false;

            if (totalExtracted > 0) {
                downloadStagedExcelAsXlsx();
                showToast(`🎉 ${totalExtracted} products ki Excel (.xlsx) sheet taiyar ho gayi!`, 'success');
            } else {
                alert('Chune hue pages par koi product data nahi mila. Kripya AI Key check karein ya manual crop use karein.');
            }
        }

        async function runBatchAiScanFromGrid() {
            const selectedPages = [];
            for (let p = 1; p <= totalPdfPages; p++) {
                if (gridPageStates[p]?.selected) selectedPages.push(p);
            }
            await processPagesListWithAi(selectedPages);
        }

        async function startAutonomousAllPagesScan() {
            if (!currentPdfDoc) {
                alert('Pehle koi PDF file open karein!');
                document.getElementById('pdfFileInput')?.click();
                return;
            }
            await openAllPagesGridModal();
            gridAutoFilterNoise();
            const selectedPages = [];
            for (let p = 1; p <= totalPdfPages; p++) {
                if (gridPageStates[p]?.selected) selectedPages.push(p);
            }
            await processPagesListWithAi(selectedPages);
        }

        async function openAiAutonomousPageModal() {
            if (!currentPdfDoc) {
                alert('Pehle koi PDF file open karein!');
                document.getElementById('pdfFileInput')?.click();
                return;
            }
            const btn = document.getElementById('btnHeaderAutonomousExtract');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>AI Scanning Page...</span>';
            }
            try {
                const data = await extractSinglePageViaAi(currentPdfPage);
                if (data && data.success && data.is_product_page !== false && Array.isArray(data.products) && data.products.length > 0) {
                    const added = appendExtractedProductsToStaged(data.products, currentPdfPage);
                    showToast(`🎉 Page ${currentPdfPage} se ${added} products (Photos + Text) Staged Excel Sheet me jud gaye!`, 'success');
                    if (typeof openStagedExcelModal === 'function') openStagedExcelModal();
                } else {
                    alert(data?.message || `Page ${currentPdfPage} par koi product nahi mila (Company details / Blank page skipped).`);
                }
            } catch (e) {
                alert('AI Page Extract me error aaya. Kripya dubara try karein.');
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            }
        }

        function downloadStagedExcelAsXlsx() {
            let staged = [];
            try { staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]'); } catch(e) { staged = []; }
            if (staged.length === 0) {
                alert('Excel download karne ke liye Staged Sheet me koi items nahi hain.');
                return;
            }

            if (typeof XLSX === 'undefined') {
                if (typeof downloadStagedExcelAsCsv === 'function') downloadStagedExcelAsCsv();
                return;
            }

            const sheetRows = staged.map((r, idx) => ({
                'S.No': idx + 1,
                'ITAM CODE (SKU)': r.sku || r.item_code || '',
                'MODEL NO': r.model_no || '',
                'PRODUCT NAME': r.name || r.product_name || '',
                'CATEGORY': r.category || 'Plumbing & Hardware',
                'SIZE': r.size || 'Standard',
                'MRP': parseFloat(r.mrp) || 0,
                'SELLING PRICE': parseFloat(r.price) || 0,
                'SPECIFICATIONS': r.specifications || '',
                'IMAGE URL': r.image_url || '',
                'PDF PAGE': r.source_page || ''
            }));

            const ws = XLSX.utils.json_to_sheet(sheetRows);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'AI Extracted Catalog');
            XLSX.writeFile(wb, `VyaparIndia_AI_Catalog_${Date.now()}.xlsx`);
            showToast('📊 Real Excel (.xlsx) file download ho gayi!', 'success');
        }
    </script>

    <!-- ✅ STEP-BY-STEP PAGE-BY-PAGE MANUAL REVIEW & APPROVE MODAL (100% ACCURACY) -->
    <div id="stepByStepApproveModal" class="fixed inset-0 bg-slate-900/80 backdrop-blur-xs hidden items-center justify-center z-50 p-2 sm:p-5">
        <div class="bg-white rounded-3xl max-w-7xl w-full h-[94vh] flex flex-col shadow-2xl overflow-hidden border border-slate-200">
            <!-- Modal Header -->
            <div class="px-5 py-3.5 bg-gradient-to-r from-emerald-900 via-teal-900 to-slate-900 text-white flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-white/10 border border-white/20 flex items-center justify-center text-lg text-amber-300">
                        <i class="fa-solid fa-check-double"></i>
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-black text-sm sm:text-base">✅ Page-by-Page AI Review &amp; Approve</h3>
                            <span id="sbsPageBadge" class="px-2.5 py-0.5 rounded-full bg-amber-400 text-slate-950 font-black text-xs">Page 1 / 1</span>
                        </div>
                        <p class="text-[11px] text-emerald-100">Left me original page dekhein, Right me Excel table check/edit karein, Approve dabayein &rarr; Next Page khul jayega!</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <span id="sbsTotalApprovedBadge" class="px-3 py-1 rounded-xl bg-white/15 border border-white/20 text-xs font-black text-emerald-200">
                        📊 Excel me Saved: 0
                    </span>
                    <button type="button" onclick="closeStepByStepApproveModal()" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
            </div>

            <!-- Side-by-Side Body -->
            <div class="flex-1 grid grid-cols-1 lg:grid-cols-12 overflow-hidden bg-slate-100">
                <!-- Left: Original PDF Page Preview -->
                <div class="lg:col-span-5 bg-slate-800 p-3 flex flex-col items-center justify-center overflow-auto border-r border-slate-700 relative">
                    <div class="text-[11px] font-bold text-slate-300 mb-2 flex items-center justify-between w-full px-2">
                        <span>📄 Original PDF Page Preview</span>
                        <button type="button" onclick="loadStepByStepPage(sbsCurrentPage)" class="px-2.5 py-1 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[10px] font-bold transition">
                            <i class="fa-solid fa-rotate"></i> Re-Scan Page
                        </button>
                    </div>
                    <img id="sbsPagePreviewImg" src="" alt="PDF Page" class="max-w-full max-h-[72vh] rounded-xl shadow-lg border border-slate-600 object-contain bg-white">
                </div>

                <!-- Right: Editable Extracted Excel Table -->
                <div class="lg:col-span-7 bg-white flex flex-col overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-gray-200 flex items-center justify-between gap-2 shrink-0">
                        <div class="text-xs font-black text-gray-800" id="sbsExtractStatus">
                            ⏳ AI is page ko padh raha hai...
                        </div>
                        <button type="button" onclick="addBlankSbsRow()" class="px-3 py-1 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-black border border-indigo-200 transition">
                            + Add Row
                        </button>
                    </div>

                    <div id="sbsLoadingState" class="flex-1 flex flex-col items-center justify-center p-8 space-y-3">
                        <i class="fa-solid fa-circle-notch fa-spin text-3xl text-emerald-600"></i>
                        <p class="text-xs font-black text-gray-700" id="sbsLoadingText">AI Page ka Image + Text padh raha hai aur photos crop kar raha hai...</p>
                    </div>

                    <div id="sbsTableWrapper" class="hidden flex-1 overflow-auto p-3">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-100 text-slate-600 font-black uppercase text-[10px] border-y border-gray-200">
                                    <th class="py-2 px-2">Photo</th>
                                    <th class="py-2 px-2">Product Name</th>
                                    <th class="py-2 px-2">Code/SKU</th>
                                    <th class="py-2 px-2">Size</th>
                                    <th class="py-2 px-2 w-20">MRP</th>
                                    <th class="py-2 px-2 w-20">Rate</th>
                                    <th class="py-2 px-2 text-center">Del</th>
                                </tr>
                            </thead>
                            <tbody id="sbsTableBody" class="divide-y divide-gray-100"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Footer Controls -->
            <div class="px-5 py-3.5 bg-gray-50 border-t border-gray-200 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="flex items-center gap-2">
                    <button type="button" onclick="sbsPrevPage()" id="btnSbsPrev" class="px-3.5 py-2 rounded-xl bg-white border border-gray-300 hover:bg-gray-100 text-gray-700 text-xs font-bold transition">
                        &larr; Prev Page
                    </button>
                    <button type="button" onclick="sbsSkipAndNext()" class="px-4 py-2 rounded-xl bg-amber-50 border border-amber-300 hover:bg-amber-100 text-amber-900 text-xs font-black transition">
                        ⏭️ Skip Page &amp; Next &rarr;
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="downloadStagedExcelAsXlsx()" class="px-4 py-2 rounded-xl bg-white border border-emerald-300 hover:bg-emerald-50 text-emerald-800 text-xs font-black transition flex items-center gap-1.5">
                        <i class="fa-solid fa-file-excel text-emerald-600"></i>
                        <span>Finish &amp; Download Excel (.xlsx)</span>
                    </button>
                    <button type="button" id="btnSbsApproveNext" onclick="sbsApproveAndNext()" class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-700 hover:to-teal-700 text-white text-xs font-black shadow-lg transition flex items-center gap-2 cursor-pointer">
                        <i class="fa-solid fa-circle-check text-amber-300"></i>
                        <span>✅ Approve &amp; Save to Excel &rarr; Next Page</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let sbsCurrentPage = 1;
        let sbsCurrentRows = [];

        function updateSbsSavedCountBadge() {
            let staged = [];
            try { staged = JSON.parse(localStorage.getItem('vyapar_staged_excel_rows') || '[]'); } catch(e) { staged = []; }
            const el = document.getElementById('sbsTotalApprovedBadge');
            if (el) el.textContent = `📊 Excel me Saved: ${staged.length} Items`;
        }

        async function openStepByStepApproveModal() {
            if (!currentPdfDoc) {
                alert('Pehle koi PDF file open karein!');
                document.getElementById('pdfFileInput')?.click();
                return;
            }
            const modal = document.getElementById('stepByStepApproveModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            updateSbsSavedCountBadge();
            await loadStepByStepPage(currentPdfPage || 1);
        }

        function closeStepByStepApproveModal() {
            const modal = document.getElementById('stepByStepApproveModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        async function loadStepByStepPage(pageNum) {
            if (!currentPdfDoc || pageNum < 1 || pageNum > totalPdfPages) return;
            sbsCurrentPage = pageNum;
            sbsCurrentRows = [];

            document.getElementById('sbsPageBadge').textContent = `Page ${pageNum} / ${totalPdfPages}`;
            document.getElementById('btnSbsPrev').disabled = (pageNum <= 1);
            document.getElementById('sbsLoadingState').classList.remove('hidden');
            document.getElementById('sbsTableWrapper').classList.add('hidden');
            document.getElementById('sbsExtractStatus').textContent = `⏳ Page ${pageNum} scan ho raha hai...`;
            document.getElementById('sbsLoadingText').textContent = `AI Page ${pageNum} ka Image + Text padh raha hai...`;

            // Render left-side preview immediately
            try {
                const page = await currentPdfDoc.getPage(pageNum);
                const viewport = page.getViewport({ scale: 1.4 });
                const offCanvas = document.createElement('canvas');
                offCanvas.width = viewport.width;
                offCanvas.height = viewport.height;
                await page.render({ canvasContext: offCanvas.getContext('2d'), viewport }).promise;
                document.getElementById('sbsPagePreviewImg').src = offCanvas.toDataURL('image/jpeg', 0.85);
            } catch (e) {}

            // Call AI Extract for this single page
            try {
                const data = await extractSinglePageViaAi(pageNum);
                if (data && data.success && data.is_product_page !== false && Array.isArray(data.products) && data.products.length > 0) {
                    sbsCurrentRows = data.products.map(p => ({
                        name: p.product_name || p.name || '',
                        sku: p.item_code || p.sku || '',
                        model_no: p.model_no || '',
                        category: p.category || 'Plumbing & Hardware',
                        size: p.size || 'Standard',
                        mrp: parseFloat(p.mrp) || 0,
                        price: parseFloat(p.price) || 0,
                        specifications: p.specifications || '',
                        image_url: p.image_url || '',
                        source_page: pageNum
                    }));
                    document.getElementById('sbsExtractStatus').textContent = `✅ Page ${pageNum}: ${sbsCurrentRows.length} Products mile — Check/Edit karke Approve dabayein`;
                } else {
                    sbsCurrentRows = [];
                    document.getElementById('sbsExtractStatus').textContent = `⚠️ Page ${pageNum}: ${data?.skip_reason || 'Koi product nahi mila'} — "Skip Page & Next" dabayein`;
                }
            } catch (e) {
                sbsCurrentRows = [];
                document.getElementById('sbsExtractStatus').textContent = `❌ Page ${pageNum} scan error — "+ Add Row" ya Re-Scan karein`;
            }

            document.getElementById('sbsLoadingState').classList.add('hidden');
            document.getElementById('sbsTableWrapper').classList.remove('hidden');
            renderSbsTable();
        }

        function renderSbsTable() {
            const tbody = document.getElementById('sbsTableBody');
            tbody.innerHTML = '';
            if (sbsCurrentRows.length === 0) {
                tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-gray-400 font-bold">Is page par koi product nahi mila. Agar yeh Company/Blank page hai to "Skip Page &amp; Next" dabayein, ya "+ Add Row" se khud jodein.</td></tr>`;
                return;
            }
            sbsCurrentRows.forEach((r, idx) => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50';
                tr.innerHTML = `
                    <td class="py-2 px-2">
                        <div class="w-10 h-10 rounded-lg bg-gray-100 border border-gray-200 overflow-hidden flex items-center justify-center shrink-0">
                            ${r.image_url ? `<img src="${r.image_url}" class="w-full h-full object-contain">` : `<i class="fa-solid fa-image text-gray-300"></i>`}
                        </div>
                    </td>
                    <td class="py-2 px-2"><input type="text" value="${(r.name || '').replace(/"/g, '&quot;')}" onchange="sbsCurrentRows[${idx}].name = this.value" class="w-full px-2 py-1 rounded-lg border border-gray-200 font-bold text-gray-900"></td>
                    <td class="py-2 px-2"><input type="text" value="${(r.sku || '').replace(/"/g, '&quot;')}" onchange="sbsCurrentRows[${idx}].sku = this.value" class="w-24 px-2 py-1 rounded-lg border border-gray-200 font-mono"></td>
                    <td class="py-2 px-2"><input type="text" value="${(r.size || '').replace(/"/g, '&quot;')}" onchange="sbsCurrentRows[${idx}].size = this.value" class="w-24 px-2 py-1 rounded-lg border border-gray-200"></td>
                    <td class="py-2 px-2"><input type="number" step="0.01" value="${r.mrp || 0}" onchange="sbsCurrentRows[${idx}].mrp = parseFloat(this.value)||0" class="w-20 px-2 py-1 rounded-lg border border-gray-200 font-bold"></td>
                    <td class="py-2 px-2"><input type="number" step="0.01" value="${r.price || 0}" onchange="sbsCurrentRows[${idx}].price = parseFloat(this.value)||0" class="w-20 px-2 py-1 rounded-lg border border-gray-200 font-bold text-emerald-700"></td>
                    <td class="py-2 px-2 text-center">
                        <button type="button" onclick="sbsCurrentRows.splice(${idx}, 1); renderSbsTable();" class="text-rose-500 hover:text-rose-700 p-1" title="Remove row">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }

        function addBlankSbsRow() {
            sbsCurrentRows.push({
                name: 'New Product',
                sku: `P${sbsCurrentPage}-${sbsCurrentRows.length + 1}`,
                model_no: '',
                category: 'Plumbing & Hardware',
                size: 'Standard',
                mrp: 0,
                price: 0,
                specifications: '',
                image_url: '',
                source_page: sbsCurrentPage
            });
            renderSbsTable();
        }

        function sbsPrevPage() {
            if (sbsCurrentPage > 1) loadStepByStepPage(sbsCurrentPage - 1);
        }

        function sbsSkipAndNext() {
            if (sbsCurrentPage < totalPdfPages) {
                loadStepByStepPage(sbsCurrentPage + 1);
            } else {
                showToast('🎉 Sabhi pages complete ho gaye! Ab aap Excel (.xlsx) download kar sakte hain.', 'success');
            }
        }

        function sbsApproveAndNext() {
            if (sbsCurrentRows.length > 0) {
                const formatted = sbsCurrentRows.map(r => ({
                    product_name: r.name,
                    item_code: r.sku,
                    model_no: r.model_no,
                    category: r.category,
                    size: r.size,
                    mrp: r.mrp,
                    price: r.price,
                    specifications: r.specifications,
                    image_url: r.image_url
                }));
                const added = appendExtractedProductsToStaged(formatted, sbsCurrentPage);
                updateSbsSavedCountBadge();
                showToast(`✅ Page ${sbsCurrentPage} ke ${added} items Excel Sheet me Approve & Save ho gaye!`, 'success');
            }
            if (sbsCurrentPage < totalPdfPages) {
                loadStepByStepPage(sbsCurrentPage + 1);
            } else {
                showToast('🎉 Aakhri page bhi approve ho gaya! Excel (.xlsx) download karein.', 'success');
                downloadStagedExcelAsXlsx();
            }
        }
    </script>
    @include('components.ai-copilot-widget')
</body>
</html>
