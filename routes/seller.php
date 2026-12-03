<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Seller\DashboardController;
use App\Http\Controllers\Seller\ProductController;
use App\Http\Controllers\Seller\OrderController;
use App\Http\Controllers\Seller\DispatchController;
use App\Http\Controllers\Seller\EnquiryController;
use App\Http\Controllers\Seller\SellerProfileController;
use App\Http\Controllers\Seller\MiniSiteController;
use App\Http\Controllers\Seller\DropshipController;
use App\Http\Controllers\Seller\WholesalerFulfillmentController;
use App\Http\Controllers\Seller\ChannelController;
use App\Http\Controllers\Seller\SmartShippingController;
use App\Http\Controllers\Seller\MarketingController;
use App\Http\Controllers\Seller\CustomDomainController;
use App\Http\Controllers\Seller\GstInvoiceController;
use App\Http\Controllers\Seller\PayoutController;
use App\Http\Controllers\Seller\CatalogIngestionController;
use App\Http\Controllers\Seller\DropshipPartnerController;
use App\Http\Controllers\Seller\PhotoStudioController;
use App\Http\Controllers\Seller\AnalyticsController;
use App\Http\Controllers\Seller\BrandMasterController;
use App\Http\Controllers\Seller\ProductSpreadsheetController;
use App\Http\Controllers\Seller\CatalogAuditController;
use App\Http\Controllers\Seller\TaxComplianceController;
use App\Http\Controllers\Seller\CommodityRateController;
use App\Http\Controllers\Seller\WhatsappListingController;


Route::middleware(['auth', 'is_seller'])->name('seller.')->prefix('seller')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');

    // 🟢 WhatsApp-Style 1-Click AI Product Listing (Multi-Photo + Voice + Instant Live)
    Route::get('/whatsapp-listing', [WhatsappListingController::class, 'index'])->name('whatsapp_listing');
    Route::post('/whatsapp-listing/chat', [WhatsappListingController::class, 'chat'])->name('whatsapp_listing.chat');
    Route::post('/whatsapp-listing/publish', [WhatsappListingController::class, 'publish'])->name('whatsapp_listing.publish');
    
    // 📊 Excel / CSV Round-Trip Sync & Daily Rate Revision Sheet
    Route::get('products/export-sheet', [ProductSpreadsheetController::class, 'export'])->name('products.export_sheet');
    Route::post('products/import-sheet', [ProductSpreadsheetController::class, 'import'])->name('products.import_sheet');
    Route::post('products/assign-folder', [ProductSpreadsheetController::class, 'assignFolder'])->name('products.assign_folder');
    Route::post('products/clear-all', [ProductController::class, 'clearAll'])->name('products.clear_all');

    Route::match(['GET', 'POST', 'DELETE'], 'products/{id}/delete', [ProductController::class, 'destroy'])->name('products.post_delete');
    Route::match(['GET', 'POST', 'DELETE'], 'products/{id}', [ProductController::class, 'destroy'])->name('products.post_destroy');
    Route::resource('products', ProductController::class);
    Route::post('products/{product}/quick-image-update', [ProductController::class, 'quickImageUpdate'])->name('products.quick_image_update');
    Route::post('products/{product}/quick-cost-update', [ProductController::class, 'quickCostUpdate'])->name('products.quick_cost_update');
    Route::delete('products/{product}/images/{image}', [ProductController::class, 'deleteImage'])->name('products.images.destroy');
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::get('orders/{order}/shipping-label', [OrderController::class, 'shippingLabel'])->name('orders.shippingLabel');
    Route::put('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
    Route::get('orders/{order}/dispatch/create', [DispatchController::class, 'create'])->name('orders.dispatch.create');
    Route::post('orders/{order}/dispatch', [DispatchController::class, 'store'])->name('orders.dispatch.store');
    Route::get('enquiries', [EnquiryController::class, 'index'])->name('enquiries.index');
    Route::post('enquiries/{enquiry}/reply', [EnquiryController::class, 'reply'])->name('enquiries.reply');

    // 📄 Quotations Management & Owner Approval
    Route::get('quotations', [\App\Http\Controllers\Seller\SellerQuotationController::class, 'index'])->name('quotations.index');
    Route::get('quotations/{quotationNumber}', [\App\Http\Controllers\Seller\SellerQuotationController::class, 'show'])->name('quotations.show');
    Route::post('quotations/{quotationNumber}/approve', [\App\Http\Controllers\Seller\SellerQuotationController::class, 'approve'])->name('quotations.approve');
    Route::post('quotations/{quotationNumber}/reject', [\App\Http\Controllers\Seller\SellerQuotationController::class, 'reject'])->name('quotations.reject');

    Route::get('profile/create', [SellerProfileController::class, 'create'])->name('profile.create');
    Route::post('profile', [SellerProfileController::class, 'store'])->name('profile.store');
    Route::get('profile/edit', [SellerProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [SellerProfileController::class, 'update'])->name('profile.update');

    Route::get('minisite/create', [MiniSiteController::class, 'create'])->name('minisite.create');
    Route::post('minisite', [MiniSiteController::class, 'store'])->name('minisite.store');
    Route::get('minisite/edit', [MiniSiteController::class, 'edit'])->name('minisite.edit');
    Route::put('minisite', [MiniSiteController::class, 'update'])->name('minisite.update');
    Route::post('minisite/quick-banner-update', [MiniSiteController::class, 'quickBannerUpdate'])->name('minisite.quick_banner_update');
    Route::post('minisite/quick-shop-photo-upload', [MiniSiteController::class, 'quickShopPhotoUpload'])->name('minisite.quick_shop_photo_upload');
    Route::post('minisite/quick-project-photo-upload', [MiniSiteController::class, 'quickProjectPhotoUpload'])->name('minisite.quick_project_photo_upload');

    // 🍽️ Food & Dining: Table QR Standee & AI Menu Scanner Routes
    Route::get('minisite/table-qr', [MiniSiteController::class, 'tableQrStandee'])->name('minisite.table_qr');
    Route::post('minisite/ai-menu-scan', [MiniSiteController::class, 'scanMenuAi'])->name('minisite.ai_menu_scan');
    Route::post('minisite/bulk-save-menu', [MiniSiteController::class, 'bulkSaveMenuItems'])->name('minisite.bulk_save_menu');

    // 🌐 Custom Domain Linking Routes
    Route::prefix('minisite/custom-domain')->name('minisite.custom_domain.')->group(function () {
        Route::get('/', [CustomDomainController::class, 'index'])->name('index');
        Route::post('/', [CustomDomainController::class, 'store'])->name('store');
        Route::post('/{customDomain}/verify', [CustomDomainController::class, 'verify'])->name('verify');
    });

    // 🏛️ GST & Tax Compliance Center
    Route::prefix('tax-compliance')->name('tax_compliance.')->group(function () {
        Route::get('/', [TaxComplianceController::class, 'index'])->name('index');
        Route::get('/export-ca-package', [TaxComplianceController::class, 'exportCaPackage'])->name('export_ca_package');
        Route::get('/export-gstr1', [TaxComplianceController::class, 'exportGstr1'])->name('export_gstr1');
        Route::get('/export-itc', [TaxComplianceController::class, 'exportItc'])->name('export_itc');
    });

    // 📦 Dropshipper Routes & UPI Payouts
    Route::prefix('dropship')->name('dropship.')->group(function () {
        Route::get('/hub', [DropshipController::class, 'hub'])->name('hub');
        Route::post('/import-single', [DropshipController::class, 'importSingle'])->name('importSingle');
        Route::post('/import-bulk', [DropshipController::class, 'importBulk'])->name('importBulk');
        Route::get('/my-products', [DropshipController::class, 'myProducts'])->name('myProducts');
        Route::get('/orders', [DropshipController::class, 'orders'])->name('orders');
        Route::post('/orders/{dsOrder}/approve', [DropshipController::class, 'approvePriceAdjustment'])->name('approvePrice');
        Route::post('/orders/{dsOrder}/reject', [DropshipController::class, 'rejectPriceAdjustment'])->name('rejectPrice');
        Route::get('/wallet', [DropshipController::class, 'wallet'])->name('wallet');
        
        // Instant UPI Payouts
        Route::get('/payout-settings', [PayoutController::class, 'settings'])->name('payouts.settings');
        Route::post('/payout-account', [PayoutController::class, 'storeAccount'])->name('payouts.storeAccount');
        Route::post('/payout-request', [PayoutController::class, 'requestPayout'])->name('payouts.request');
        
        // Partner Request
        Route::post('/request-partner', [DropshipPartnerController::class, 'requestPartnership'])->name('requestPartner');
    });

    // 🏢 Wholesaler Supplier Fulfillment Routes
    Route::prefix('wholesaler')->name('wholesaler.')->group(function () {
        Route::get('/orders', [WholesalerFulfillmentController::class, 'orders'])->name('orders');
        Route::post('/orders/{dsOrder}/adjust', [WholesalerFulfillmentController::class, 'adjustPricing'])->name('adjustPricing');
        Route::post('/orders/{dsOrder}/accept', [WholesalerFulfillmentController::class, 'acceptOrder'])->name('acceptOrder');
        Route::post('/orders/{dsOrder}/dispatch', [WholesalerFulfillmentController::class, 'markDispatched'])->name('markDispatched');
        Route::post('/orders/{dsOrder}/deliver', [WholesalerFulfillmentController::class, 'markDelivered'])->name('markDelivered');
        Route::post('/orders/{dsOrder}/cod-status', [WholesalerFulfillmentController::class, 'updateCodStatus'])->name('updateCodStatus');
        Route::get('/orders/{dsOrder}/invoice', [WholesalerFulfillmentController::class, 'invoice'])->name('invoice');

        // Wholesaler Dropship Partner Management
        Route::get('/partners', [DropshipPartnerController::class, 'wholesalerPartners'])->name('partners');
        Route::post('/partners/{partnership}/status', [DropshipPartnerController::class, 'updatePartnershipStatus'])->name('updatePartnership');
    });


    // 🤖 Multi-Channel E-Commerce & AI Listing Routes
    Route::get('/pricing-calculator', [ChannelController::class, 'pricingCalculator'])->name('pricing_calculator');
    Route::prefix('channels')->name('channels.')->group(function () {
        Route::get('/', [ChannelController::class, 'index'])->name('index');
        Route::post('/store', [ChannelController::class, 'storeChannel'])->name('store');
        Route::post('/test-connection', [ChannelController::class, 'testConnection'])->name('testConnection');
        Route::post('/{channel}/toggle', [ChannelController::class, 'toggleChannel'])->name('toggle');
        Route::post('/ai-generate', [ChannelController::class, 'aiGenerate'])->name('aiGenerate');
        Route::post('/ai-market-intelligence', [ChannelController::class, 'aiMarketIntelligence'])->name('aiMarketIntelligence');
        Route::post('/ai-scan-shop', [ChannelController::class, 'aiScanShop'])->name('aiScanShop');
        Route::post('/ai-apply-optimized-listings', [ChannelController::class, 'aiApplyOptimizedListings'])->name('aiApplyOptimizedListings');
        Route::get('/publisher', [ChannelController::class, 'publisher'])->name('publisher');
        Route::post('/publish', [ChannelController::class, 'publishProduct'])->name('publish');
        Route::post('/bulk-publish', [ChannelController::class, 'bulkPublishToChannel'])->name('bulkPublish');
        Route::get('/inventory', [ChannelController::class, 'inventory'])->name('inventory');
        Route::post('/products/{product}/sync-stock', [ChannelController::class, 'syncStock'])->name('syncStock');
        Route::post('/products/{product}/save-costing', [ChannelController::class, 'saveProductCosting'])->name('saveProductCosting');
        Route::post('/save-all-costing', [ChannelController::class, 'saveAllProductCosting'])->name('saveAllCosting');
        Route::post('/stage-products', [ChannelController::class, 'stageProducts'])->name('stageProducts');
        Route::post('/products/{product}/toggle-stage', [ChannelController::class, 'toggleStage'])->name('toggleStage');
        Route::post('/products/{product}/unstage', [ChannelController::class, 'unstageProduct'])->name('unstageProduct');
        Route::post('/unstage-bulk', [ChannelController::class, 'unstageBulk'])->name('unstageBulk');
        Route::post('/simulate-order', [\App\Http\Controllers\Seller\ChannelWebhookController::class, 'simulateOrder'])->name('simulateOrder');
        Route::get('/export-sheet', [ChannelController::class, 'exportSheet'])->name('export_sheet');
        Route::post('/import-sheet', [ChannelController::class, 'importSheet'])->name('import_sheet');
        Route::get('/pricing-calculator', [ChannelController::class, 'pricingCalculator'])->name('pricing_calculator');
        Route::get('/shipping-rates', [ChannelController::class, 'getShippingRates'])->name('getShippingRates');
        Route::post('/shipping-rates/save', [ChannelController::class, 'saveShippingRates'])->name('saveShippingRates');
        Route::get('/pnl-budget', [ChannelController::class, 'pnlBudgetReport'])->name('pnl_budget');
        Route::post('/pnl-budget/save-settings', [ChannelController::class, 'savePnlBudgetSettings'])->name('save_pnl_budget_settings');
        Route::post('/pnl-budget/expenses', [ChannelController::class, 'storeExpense'])->name('pnl_budget.expense.store');
        Route::delete('/pnl-budget/expenses/{id}', [ChannelController::class, 'deleteExpense'])->name('pnl_budget.expense.delete');
        Route::post('/pnl-budget/incomes', [ChannelController::class, 'storeOtherIncome'])->name('pnl_budget.income.store');
        Route::delete('/pnl-budget/incomes/{id}', [ChannelController::class, 'deleteOtherIncome'])->name('pnl_budget.income.delete');
        Route::get('/listing-content/{productId}', [ChannelController::class, 'getListingContent'])->name('get_listing_content');
        Route::post('/listing-content/{productId}/save', [ChannelController::class, 'saveListingContent'])->name('save_listing_content');
        Route::post('/listing-content/{productId}/ai-generate', [ChannelController::class, 'aiGenerateListingContent'])->name('ai_generate_listing_content');
        Route::post('/listing-content/bulk-generate', [ChannelController::class, 'bulkAiGenerateListingContent'])->name('bulk_ai_generate_listing_content');
        Route::post('/listing-content/bulk-apply', [ChannelController::class, 'bulkApplyListingContent'])->name('bulk_apply_listing_content');
        Route::post('/amazon-attributes/auto-fill', [ChannelController::class, 'autoFillAmazonAttributes'])->name('auto_fill_amazon_attributes');

        // 💰 Dynamic Fee Engine & Multi-Channel Price Solver (Amazon SP-API, Meesho, Flipkart, Myntra, Blinkit)
        Route::post('/fee-service/fetch-estimate', [ChannelController::class, 'fetchFeeEstimate'])->name('fetch_fee_estimate');
        Route::post('/fee-service/solve-price', [ChannelController::class, 'solvePrice'])->name('solve_price');
        Route::post('/fee-service/bulk-sync-amazon-fees', [ChannelController::class, 'bulkSyncAmazonFees'])->name('bulk_sync_amazon_fees');
        Route::post('/fee-service/apply-amazon-price', [ChannelController::class, 'applyAmazonPrice'])->name('apply_amazon_price');
        Route::post('/fee-service/multichannel-compare', [ChannelController::class, 'multichannelCompare'])->name('multichannel_compare');
        
        // 🔍 Smart Keyword Harvester & Semantic Stemmer Engine
        Route::post('/keywords/auto-harvest-single', [ChannelController::class, 'autoHarvestProductKeywords'])->name('auto_harvest_single_keywords');
        Route::post('/keywords/auto-harvest-bulk', [ChannelController::class, 'bulkAutoHarvestKeywords'])->name('bulk_auto_harvest_keywords');
    });

    // 🚚 Smart Shipping & Anti-RTO Routes
    Route::prefix('shipping')->name('shipping.')->group(function () {
        Route::get('/', [SmartShippingController::class, 'index'])->name('index');
        Route::post('/estimate-rates', [SmartShippingController::class, 'estimateRates'])->name('estimateRates');
        Route::get('/thermal-labels', [SmartShippingController::class, 'bulkThermalLabels'])->name('thermalLabels');
        Route::get('/manifest', [SmartShippingController::class, 'bulkManifest'])->name('manifest');
        Route::get('/orders/{order}/send-verification', [SmartShippingController::class, 'sendVerification'])->name('sendVerification');
        Route::post('/ndr/{dsOrder}', [SmartShippingController::class, 'handleNdr'])->name('handleNdr');
    });

    // 📢 WhatsApp Marketing & Abandoned Cart Recovery Routes
    Route::prefix('marketing')->name('marketing.')->group(function () {
        Route::get('/abandoned-carts', [MarketingController::class, 'abandonedCarts'])->name('abandonedCarts');
        Route::get('/abandoned-carts/{cart}/send-recovery', [MarketingController::class, 'sendRecovery'])->name('sendRecovery');
        Route::get('/broadcasts', [MarketingController::class, 'broadcasts'])->name('broadcasts');
        Route::post('/broadcasts', [MarketingController::class, 'storeBroadcast'])->name('storeBroadcast');
    });

    // 🧾 GST Tax Invoices & B2B Tiered Slab Pricing
    Route::get('/orders/{order}/tax-invoice', [GstInvoiceController::class, 'show'])->name('orders.taxInvoice');
    Route::get('/products/{product}/pricing-tiers', [GstInvoiceController::class, 'pricingTiers'])->name('products.pricing_tiers');
    Route::post('/products/{product}/pricing-tiers', [GstInvoiceController::class, 'storeTier'])->name('products.store_tier');

    // 📑 PDF & Excel Catalog AI Ingestion Routes
    Route::prefix('catalog')->name('catalog.')->group(function () {
        Route::get('/upload', [CatalogIngestionController::class, 'uploadForm'])->name('upload');
        Route::post('/upload', [CatalogIngestionController::class, 'upload'])->name('store');
        Route::post('/load-plasto-master', [CatalogIngestionController::class, 'loadPlastoMaster'])->name('load_plasto');
        Route::get('/review/{job}', [CatalogIngestionController::class, 'review'])->name('review');
        Route::post('/publish/{job}', [CatalogIngestionController::class, 'publish'])->name('publish');
        Route::get('/export-excel/{job}', [CatalogIngestionController::class, 'exportExcel'])->name('export_excel');
        Route::post('/crop-image', [CatalogIngestionController::class, 'cropImage'])->name('crop_image');

        // 📸 Page 1: Bulk Media Vault & Gallery (Store, Preview, Upload & Delete Images)
        Route::get('/gallery', [CatalogIngestionController::class, 'gallery'])->name('gallery');
        Route::get('/gallery-json', [CatalogIngestionController::class, 'galleryJson'])->name('gallery_json');
        Route::post('/gallery/upload', [CatalogIngestionController::class, 'uploadToGallery'])->name('gallery.upload');
        Route::post('/gallery/create-folder', [CatalogIngestionController::class, 'createFolder'])->name('gallery.create_folder');
        Route::post('/gallery/assign-folder', [CatalogIngestionController::class, 'assignFolder'])->name('gallery.assign_folder');
        Route::post('/gallery/delete-folder', [CatalogIngestionController::class, 'deleteFolder'])->name('gallery.delete_folder');
        Route::post('/gallery/update-details', [CatalogIngestionController::class, 'updateMediaDetails'])->name('gallery.update_details');
        Route::post('/gallery/delete', [CatalogIngestionController::class, 'deleteFromGallery'])->name('gallery.delete');
        Route::post('/gallery/bulk-delete', [CatalogIngestionController::class, 'bulkDeleteFromGallery'])->name('gallery.bulk_delete');
        Route::post('/gallery/ai-enhance-folder', [CatalogIngestionController::class, 'aiEnhanceFolder'])->name('gallery.ai_enhance_folder');
        Route::post('/gallery/ai-enhance-single', [CatalogIngestionController::class, 'aiEnhanceSingle'])->name('gallery.ai_enhance_single');
        Route::post('/gallery/revert-image', [CatalogIngestionController::class, 'revertImageEnhancement'])->name('gallery.revert');

        // 📄 Page 2: Interactive PDF Studio (Side-by-Side Editable Canvas + Live Gallery)
        Route::get('/pdf-studio', [CatalogIngestionController::class, 'pdfStudio'])->name('pdf_studio');
        Route::post('/pdf-studio/crop-to-gallery', [CatalogIngestionController::class, 'savePdfCropToGallery'])->name('pdf_studio.crop');
        Route::post('/ai-copilot', [CatalogIngestionController::class, 'aiCopilotChat'])->name('ai_copilot');
        Route::post('/ai-parse-raw-text', [CatalogIngestionController::class, 'aiParseRawPriceText'])->name('ai_parse_raw_text');
        Route::post('/pdf-studio/ai-extract-table', [CatalogIngestionController::class, 'aiExtractTableFromPage'])->name('pdf_studio.ai_extract_table');
        Route::post('/pdf-studio/ai-extract-page-products', [CatalogIngestionController::class, 'aiExtractPageProductsWithImages'])->name('pdf_studio.ai_extract_page_products');
        Route::post('/pdf-studio/save-staged-draft', [CatalogIngestionController::class, 'saveStagedSheetDraft'])->name('pdf_studio.save_staged_draft');
        Route::get('/pdf-studio/get-staged-draft', [CatalogIngestionController::class, 'getStagedSheetDraft'])->name('pdf_studio.get_staged_draft');

        // 📊 Page 3: Excel Multi-Row Mapper (6-8 Line Batch Image Assigner & Publisher)
        Route::get('/excel-mapper/{job?}', [CatalogIngestionController::class, 'excelMapper'])->name('excel_mapper');
        Route::post('/excel-mapper/load-live-cards', [CatalogIngestionController::class, 'loadLiveCardsToSheet'])->name('excel_mapper.load_live_cards');
        Route::post('/excel-mapper/assign-batch', [CatalogIngestionController::class, 'assignBatchImage'])->name('excel_mapper.assign_batch');
        Route::post('/excel-mapper/create-sheet', [CatalogIngestionController::class, 'createSheetFromRows'])->name('excel_mapper.create_sheet');
        Route::post('/excel-mapper/publish-direct', [CatalogIngestionController::class, 'publishDirectFromMapper'])->name('excel_mapper.publish_direct');
        Route::post('/excel-mapper/heal-existing-products', [CatalogIngestionController::class, 'autoHealExistingProducts'])->name('excel_mapper.heal_existing_products');
        Route::delete('/jobs/{job}', [CatalogIngestionController::class, 'deleteJob'])->name('job.delete');

        // 🤖 Page 4: AI Master Catalog Auditor & Rate Verification Hub
        Route::get('/auditor', [CatalogAuditController::class, 'index'])->name('auditor');
        Route::post('/auditor/upload', [CatalogAuditController::class, 'uploadMasterSheet'])->name('auditor.upload');
        Route::post('/auditor/sync-mismatches', [CatalogAuditController::class, 'syncMismatches'])->name('auditor.sync_mismatches');

        // 🧠 AI Catalog Health & Quality Score Engine (100-Point Audit & Roadmap)
        Route::get('/health-auditor', [CatalogAuditController::class, 'healthAudit'])->name('health_auditor');
        Route::post('/health-auditor/run', [CatalogAuditController::class, 'runHealthAudit'])->name('run_health_audit');
    });

    // 📦 Inventory & 1-Click Restock Manager
    Route::prefix('inventory')->name('inventory.')->group(function () {
        Route::get('/', [CatalogIngestionController::class, 'inventory'])->name('index');
        Route::post('/restock', [CatalogIngestionController::class, 'restock'])->name('restock');
        Route::post('/bulk-stock-action', [CatalogIngestionController::class, 'bulkStockAction'])->name('bulk_stock_action');
        Route::post('/quick-update-rates', [CatalogIngestionController::class, 'quickUpdateRates'])->name('quick_update_rates');
        Route::post('/bulk-rate-update', [CatalogIngestionController::class, 'bulkRateUpdate'])->name('bulk_rate_update');
        Route::post('/category-bulk-margin', [CatalogIngestionController::class, 'categoryBulkMargin'])->name('category_bulk_margin');
        Route::get('/export-price-template', [CatalogIngestionController::class, 'exportPriceTemplate'])->name('export_price_template');
    });

    // 📸 Bulk Photo Studio & Quick Listing Canvas Routes
    Route::prefix('studio')->name('studio.')->group(function () {
        Route::get('/', [PhotoStudioController::class, 'index'])->name('index');
        Route::post('/upload', [PhotoStudioController::class, 'uploadMedia'])->name('upload');
        Route::post('/publish', [PhotoStudioController::class, 'publishProduct'])->name('publish');
        Route::post('/ai-assist', [PhotoStudioController::class, 'aiAssist'])->name('aiAssist');
    });

    // 🏷️ Central Brand Master Catalog & Less Calculator Routes
    Route::prefix('brand-master')->name('brand-master.')->group(function () {
        Route::get('/', [BrandMasterController::class, 'index'])->name('index');
        Route::post('/import', [BrandMasterController::class, 'import'])->name('import');
    });

    // ⚡ Master Daily Base-Rate Auto-Engine & AI Voice Rate Updater (Jewellery, TMT Iron, Cement, Anaj Mandi)
    Route::prefix('daily-rates')->name('daily_rates.')->group(function () {
        Route::get('/', [CommodityRateController::class, 'index'])->name('index');
        Route::post('/apply', [CommodityRateController::class, 'applyRates'])->name('apply');
        Route::post('/parse-voice', [CommodityRateController::class, 'parseVoice'])->name('parse_voice');
        Route::post('/link-product', [CommodityRateController::class, 'linkProductFormula'])->name('link_product');
        Route::post('/add-custom', [CommodityRateController::class, 'addCustomCommodity'])->name('add_custom');
        Route::post('/load-demo', [CommodityRateController::class, 'loadDemoSamples'])->name('load_demo');
    });

    // 🔥 Hyperlocal Smart Orders & Live Reverse-Bidding Inbox
    Route::prefix('smart-orders')->name('smart_orders.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Seller\SellerBiddingController::class, 'index'])->name('index');
        Route::post('/{rfq}/bid', [\App\Http\Controllers\Seller\SellerBiddingController::class, 'submitBid'])->name('bid');
        Route::post('/{rfq}/status', [\App\Http\Controllers\Seller\SellerBiddingController::class, 'updateExpressStatus'])->name('status');
    });
});