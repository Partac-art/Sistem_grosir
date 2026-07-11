<?php
require_once 'session_check.php';
checkAccess(['admin', 'cashier']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point of Sale — Grosir Sembako</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f0f2f7;
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        /* ── PAGE LAYOUT ── */
        .pos-body {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 0;
            overflow: hidden;
        }

        /* ═══════════════════════════
           PANEL KIRI — KERANJANG
        ═══════════════════════════ */
        .panel-cart {
            display: flex;
            flex-direction: column;
            background: white;
            border-right: 1px solid #e2e8f0;
            overflow: hidden;
        }

        .panel-head {
            padding: 14px 18px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            background: white;
        }
        .panel-head h2 {
            font-size: 16px;
            font-weight: 700;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .panel-head h2 i { color: #667eea; }

        /* Cart table area — scrollable */
        .cart-table-wrap {
            flex: 1;
            overflow-y: auto;
        }
        .cart-table-wrap::-webkit-scrollbar { width: 5px; }
        .cart-table-wrap::-webkit-scrollbar-thumb { background: #cbd5e0; border-radius: 3px; }

        #cart-table {
            width: 100%;
            border-collapse: collapse;
        }
        #cart-table thead th {
            position: sticky;
            top: 0;
            background: #f8f9fa;
            padding: 9px 13px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #718096;
            border-bottom: 1px solid #e2e8f0;
            z-index: 5;
        }
        #cart-table td {
            padding: 10px 13px;
            border-bottom: 1px solid #f0f4f8;
            font-size: 13px;
            vertical-align: middle;
        }
        #cart-table tbody tr:hover { background: #f7fafc; }

        .empty-cart {
            text-align: center;
            padding: 50px 20px;
            color: #a0aec0;
        }
        .empty-cart i { font-size: 44px; display: block; margin-bottom: 10px; opacity: .4; }
        .empty-cart p { font-size: 14px; }

        /* Quantity control */
        .qty-control {
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .qty-btn {
            width: 26px; height: 26px;
            border: 1px solid #e2e8f0;
            background: white;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            display: flex; align-items: center; justify-content: center;
            transition: all .15s;
            color: #4a5568;
        }
        .qty-btn:hover { background: #edf2f7; border-color: #cbd5e0; }
        .qty-input {
            width: 40px;
            text-align: center;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 3px 4px;
            font-size: 13px;
            font-weight: 600;
        }

        /* Cart footer — total + checkout */
        .cart-footer {
            flex-shrink: 0;
            border-top: 2px solid #e2e8f0;
            background: white;
        }
        .cart-totals {
            padding: 12px 16px;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 5px 0;
            font-size: 13px;
        }
        .total-row.grand {
            border-top: 2px solid #667eea;
            margin-top: 8px;
            padding-top: 10px;
            font-size: 18px;
            font-weight: 800;
            color: #667eea;
        }
        .total-row span:last-child { font-weight: 600; }

        .cart-btns {
            display: flex;
            gap: 8px;
            padding: 10px 16px 14px;
        }
        .btn-clear {
            background: #fed7d7;
            color: #c53030;
            border: none;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: background .2s;
        }
        .btn-clear:hover { background: #fc8181; color: white; }
        .btn-checkout {
            flex: 1;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 8px;
            padding: 11px 16px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: opacity .2s, transform .15s;
            box-shadow: 0 4px 14px rgba(102,126,234,.35);
        }
        .btn-checkout:hover { opacity: .92; transform: translateY(-1px); }
        .btn-checkout:disabled { opacity: .5; cursor: not-allowed; transform: none; }

        /* ═══════════════════════════
           PANEL KANAN — SCANNER
        ═══════════════════════════ */
        .panel-scan {
            display: flex;
            flex-direction: column;
            background: #fafbfc;
            overflow: hidden;
        }

        .scan-head {
            padding: 14px 18px;
            border-bottom: 1px solid #e2e8f0;
            flex-shrink: 0;
            background: white;
        }
        .scan-head h2 {
            font-size: 15px;
            font-weight: 700;
            color: #2d3748;
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 11px;
        }
        .scan-head h2 i { color: #667eea; }

        /* Scanner status indicator */
        .scanner-status {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 13px;
            border-radius: 8px;
            background: #c6f6d5;
            border: 1px solid #9ae6b4;
            font-size: 12px;
            font-weight: 600;
            color: #276749;
        }
        .scanner-dot {
            width: 8px; height: 8px;
            background: #38a169;
            border-radius: 50%;
            animation: blink 1.2s infinite;
            flex-shrink: 0;
        }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

        /* ── INPUT TUNGGAL — Barcode + Autocomplete Nama ── */
        .barcode-wrap {
            padding: 14px 16px;
            flex-shrink: 0;
        }
        .barcode-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #718096;
            margin-bottom: 4px;
            display: flex;
            align-items: center;
            gap: 5px;
        }
        .barcode-label .hint {
            font-weight: 400;
            color: #a0aec0;
            font-size: 10px;
            text-transform: none;
            letter-spacing: 0;
        }
        .autocomplete-wrapper {
            position: relative;
        }
        #barcode-input {
            width: 100%;
            padding: 11px 74px 11px 14px;
            border: 2px solid #667eea;
            border-radius: 8px;
            font-size: 14px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 500;
            color: #2d3748;
            outline: none;
            background: white;
            transition: border-color .2s, box-shadow .2s;
        }
        #barcode-input:focus {
            border-color: #764ba2;
            box-shadow: 0 0 0 3px rgba(118,75,162,.12);
        }
        .search-spinner {
            position: absolute;
            right: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: #a0aec0;
            font-size: 14px;
            pointer-events: none;
            display: none;
        }
        .search-spinner.active { display: block; animation: spin .6s linear infinite; }
        @keyframes spin { to { transform: translateY(-50%) rotate(360deg); } }

        /* ── TOMBOL SCAN KAMERA (HP) ── */
        .btn-camera-scan {
            position: absolute;
            right: 38px;
            top: 50%;
            transform: translateY(-50%);
            width: 28px;
            height: 28px;
            border: none;
            background: #667eea;
            color: white;
            border-radius: 7px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            transition: background .15s, transform .1s;
        }
        .btn-camera-scan:hover  { background: #764ba2; }
        .btn-camera-scan:active { transform: translateY(-50%) scale(.9); }

        /* ── MODAL SCAN KAMERA ── */
        #modal-camera-scan .modal-box { max-width: 420px; }
        .camera-scan-body {
            position: relative;
            background: #000;
        }
        #camera-scan-video-wrap {
            position: relative;
            width: 100%;
            aspect-ratio: 1 / 1;
            background: #000;
            overflow: hidden;
        }
        #camera-scan-reader { width: 100%; height: 100%; }
        #camera-scan-reader video {
            width: 100% !important;
            height: 100% !important;
            object-fit: cover;
        }
        .scan-frame-overlay {
            position: absolute;
            inset: 22% 10%;
            border: 3px solid #48bb78;
            border-radius: 12px;
            box-shadow: 0 0 0 2000px rgba(0,0,0,.45);
            pointer-events: none;
        }
        .camera-scan-hint {
            position: absolute;
            bottom: 10px; left: 0; right: 0;
            text-align: center;
            color: white;
            font-size: 12px;
            font-weight: 600;
            text-shadow: 0 1px 3px rgba(0,0,0,.7);
            pointer-events: none;
        }
        .camera-scan-controls {
            display: flex;
            gap: 8px;
            padding: 12px 16px;
            background: white;
        }
        .btn-cam-control {
            flex: 1;
            padding: 10px;
            border: 1px solid #e2e8f0;
            background: #f7fafc;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #4a5568;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background .15s;
        }
        .btn-cam-control:hover { background: #edf2f7; }

        /* ── DROPDOWN AUTOCOMPLETE (tampilan tabel) ── */
        .autocomplete-dropdown {
            position: absolute;
            top: calc(100% + 5px);
            left: 0; right: 0;
            background: white;
            border: 1.5px solid #c3cfff;
            border-radius: 10px;
            box-shadow: 0 10px 28px rgba(102,126,234,.20);
            z-index: 99999;
            max-height: 320px;
            overflow-y: auto;
            display: none;
        }
        .autocomplete-dropdown.show { display: block; animation: popIn .15s ease; }
        .autocomplete-dropdown::-webkit-scrollbar { width: 4px; }
        .autocomplete-dropdown::-webkit-scrollbar-thumb { background: #cbd5e0; border-radius: 2px; }

        /* Header kolom */
        .ac-header {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 7px 12px;
            background: #667eea;
            color: white;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            border-radius: 8px 8px 0 0;
            position: sticky;
            top: 0;
            z-index: 1;
        }

        /* Baris produk */
        .ac-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 9px 12px;
            cursor: pointer;
            border-bottom: 1px solid #f0f4f8;
            transition: background .1s;
        }
        .ac-item:last-child { border-bottom: none; }
        .ac-item:hover, .ac-item.highlighted {
            background: #eef1ff;
            border-left: 3px solid #667eea;
            padding-left: 9px;
        }

        .ac-item-body { flex: 1; min-width: 0; }
        .ac-item-name {
            font-size: 13px;
            font-weight: 600;
            color: #1a202c;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .ac-item-name mark {
            background: #fef08a;
            color: #78350f;
            border-radius: 2px;
            padding: 0 2px;
            font-weight: 700;
        }
        .ac-item-sub {
            font-size: 10px;
            color: #a0aec0;
            margin-top: 1px;
            font-family: 'Courier New', monospace;
        }
        .ac-item-price {
            width: 90px;
            text-align: right;
            font-size: 12px;
            font-weight: 700;
            color: #276749;
            flex-shrink: 0;
        }
        .ac-item-stok {
            width: 70px;
            text-align: right;
            font-size: 12px;
            flex-shrink: 0;
        }
        .ac-item-stok small { font-size: 9px; color: #a0aec0; }

        .ac-no-result {
            padding: 24px 16px;
            text-align: center;
            color: #a0aec0;
            font-size: 13px;
        }
        .ac-no-result i { display: block; font-size: 32px; margin-bottom: 8px; opacity: .35; }

        /* Product result card */
        .scan-result {
            padding: 0 16px;
            flex-shrink: 0;
        }
        .product-card {
            background: white;
            border: 2px solid #667eea;
            border-radius: 10px;
            padding: 14px;
            animation: popIn .2s ease;
        }
        @keyframes popIn { from{opacity:0;transform:scale(.97)} to{opacity:1;transform:scale(1)} }
        .product-card-name {
            font-size: 15px;
            font-weight: 700;
            color: #1a1d2e;
            margin-bottom: 6px;
        }
        .product-card-meta {
            display: flex;
            gap: 14px;
            margin-bottom: 10px;
            flex-wrap: wrap;
        }
        .meta-chip {
            font-size: 11px;
            padding: 2px 9px;
            border-radius: 8px;
            background: #f0f4ff;
            color: #553c9a;
            font-weight: 600;
        }
        .meta-chip.price { background: #c6f6d5; color: #276749; font-size: 13px; }
        .meta-chip.stock { background: #fefcbf; color: #7b5e00; }
        .product-card-row {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-top: 10px;
        }
        .btn-add-cart {
            flex: 1;
            background: #48bb78;
            color: white;
            border: none;
            border-radius: 7px;
            padding: 10px 12px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            transition: background .2s;
        }
        .btn-add-cart:hover { background: #38a169; }

        /* Scroll area untuk produk info + recent */
        .scan-scroll {
            flex: 1;
            overflow-y: auto;
            padding-bottom: 12px;
        }
        .scan-scroll::-webkit-scrollbar { width: 4px; }
        .scan-scroll::-webkit-scrollbar-thumb { background: #cbd5e0; border-radius: 2px; }

        /* Recent scans */
        .recent-section {
            padding: 12px 16px 0;
        }
        .recent-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .05em;
            color: #a0aec0;
            margin-bottom: 8px;
        }
        .recent-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 7px;
            background: white;
            border: 1px solid #e2e8f0;
            margin-bottom: 6px;
            cursor: pointer;
            transition: background .15s;
            font-size: 12px;
        }
        .recent-item:hover { background: #f0f4ff; border-color: #c3cfff; }
        .recent-item i { color: #667eea; flex-shrink: 0; }
        .recent-name { font-weight: 600; flex: 1; }
        .recent-price { color: #276749; font-weight: 700; }

        /* ═══════════════════════════
           MODAL PEMBAYARAN
        ═══════════════════════════ */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,.55);
            z-index: 99999;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.show { display: flex; }

        .modal-box {
            background: white;
            border-radius: 16px;
            width: 92%;
            max-width: 460px;
            box-shadow: 0 20px 60px rgba(0,0,0,.25);
            overflow: hidden;
            animation: slideUp .25s ease;
        }
        @keyframes slideUp { from{opacity:0;transform:translateY(30px)} to{opacity:1;transform:translateY(0)} }

        .modal-header {
            padding: 16px 20px;
            background: linear-gradient(135deg,#2d3561,#667eea);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-header h3 { font-size: 16px; font-weight: 700; display: flex; align-items: center; gap: 8px; }
        .modal-close {
            background: none;
            border: none;
            color: rgba(255,255,255,.8);
            font-size: 22px;
            cursor: pointer;
            line-height: 1;
            padding: 0 4px;
        }
        .modal-body { padding: 18px 20px; }

        /* Summary di modal */
        .pay-summary {
            background: #f7fafc;
            border-radius: 10px;
            padding: 13px;
            margin-bottom: 16px;
            border: 1px solid #e2e8f0;
        }
        .pay-row {
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            padding: 4px 0;
            color: #4a5568;
        }
        .pay-row.total {
            font-size: 18px;
            font-weight: 800;
            color: #667eea;
            border-top: 2px solid #e2e8f0;
            margin-top: 8px;
            padding-top: 10px;
        }

        /* Input uang customer */
        .pay-field {
            margin-bottom: 14px;
        }
        .pay-field label {
            display: block;
            font-size: 12px;
            font-weight: 700;
            color: #4a5568;
            text-transform: uppercase;
            letter-spacing: .05em;
            margin-bottom: 6px;
        }
        .pay-field input, .pay-field select {
            width: 100%;
            padding: 11px 14px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 15px;
            font-weight: 600;
            outline: none;
            transition: border-color .2s;
        }
        .pay-field input:focus, .pay-field select:focus { border-color: #667eea; }

        /* Uang pas shortcuts */
        .uang-shortcuts {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
            margin-top: 7px;
        }
        .uang-chip {
            padding: 5px 11px;
            background: #f0f4ff;
            border: 1px solid #c3cfff;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            color: #553c9a;
            cursor: pointer;
            transition: all .15s;
        }
        .uang-chip:hover { background: #667eea; color: white; border-color: #667eea; }

        /* Kembalian display */
        .kembalian-box {
            padding: 13px 16px;
            border-radius: 10px;
            text-align: center;
            font-weight: 700;
            margin-bottom: 14px;
            font-size: 16px;
            transition: all .2s;
        }
        .kembalian-box.ok     { background: #c6f6d5; color: #276749; border: 2px solid #9ae6b4; }
        .kembalian-box.kurang { background: #fed7d7; color: #9b2c2c; border: 2px solid #fc8181; }
        .kembalian-box.pas    { background: #ebf8ff; color: #2b6cb0; border: 2px solid #bee3f8; }

        /* Modal actions */
        .modal-actions {
            display: flex;
            gap: 10px;
        }
        .btn-bayar {
            flex: 1;
            padding: 13px;
            background: linear-gradient(135deg,#48bb78,#38a169);
            color: white;
            border: none;
            border-radius: 9px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 4px 14px rgba(72,187,120,.35);
            transition: opacity .2s;
        }
        .btn-bayar:hover { opacity: .9; }
        .btn-bayar:disabled { opacity: .5; cursor: not-allowed; }
        .btn-cancel-pay {
            padding: 13px 18px;
            background: #edf2f7;
            color: #4a5568;
            border: none;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-cancel-pay:hover { background: #e2e8f0; }

        /* ═══════════════════════════
           MODAL STRUK
        ═══════════════════════════ */
        .struk-box {
            background: white;
            border-radius: 16px;
            width: 92%;
            max-width: 380px;
            max-height: 90vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 20px 60px rgba(0,0,0,.25);
            animation: slideUp .25s ease;
        }
        .struk-preview {
            flex: 1;
            overflow-y: auto;
            padding: 16px;
        }
        .struk-preview::-webkit-scrollbar { width: 4px; }
        .struk-preview::-webkit-scrollbar-thumb { background: #cbd5e0; border-radius: 2px; }
        #struk-content {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            line-height: 1.5;
            white-space: pre;
            background: white;
            padding: 14px;
            border: 1px dashed #cbd5e0;
            border-radius: 6px;
        }
        .struk-actions {
            padding: 12px 16px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            gap: 8px;
        }
        .btn-print {
            flex: 1;
            padding: 11px;
            background: #667eea;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .btn-print:hover { background: #5a67d8; }
        .btn-close-struk {
            padding: 11px 16px;
            background: #edf2f7;
            color: #4a5568;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-close-struk:hover { background: #e2e8f0; }

        /* ═══════════════════════════
           NOTIFICATIONS
        ═══════════════════════════ */
        .notif {
            position: fixed;
            top: 70px;
            right: 18px;
            padding: 11px 16px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 600;
            z-index: 99998;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 16px rgba(0,0,0,.15);
            animation: notifIn .3s ease;
            max-width: 300px;
        }
        @keyframes notifIn { from{opacity:0;transform:translateX(20px)} to{opacity:1;transform:none} }
        @keyframes notifOut { from{opacity:1} to{opacity:0;transform:translateX(20px)} }
        .notif.success { background: #c6f6d5; color: #276749; border: 1px solid #9ae6b4; }
        .notif.error   { background: #fed7d7; color: #9b2c2c; border: 1px solid #fc8181; }
        .notif.warning { background: #fefcbf; color: #744210; border: 1px solid #f6e05e; }
        .notif.info    { background: #ebf8ff; color: #2b6cb0; border: 1px solid #bee3f8; }

        /* ═══════════════════════════
           RESPONSIVE MOBILE
        ═══════════════════════════ */
        @media (max-width: 768px) {

            /* Body: scroll normal, bukan fixed height */
            body { height: auto; overflow: auto; }

            /* Layout: panel scanner di atas, keranjang di bawah */
            .pos-body {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto;
                gap: 0;
                overflow: visible;
                height: auto;
            }

            /* ── PANEL SCANNER (atas) ── */
            .panel-scan {
                order: -1;                      /* scanner selalu di atas */
                border-top: none;
                border-bottom: 1px solid #e2e8f0;
                max-height: none;
                overflow: visible;
            }
            .scan-head { padding: 10px 14px; }
            .scan-head h2 { font-size: 14px; margin-bottom: 8px; }
            .scanner-status { font-size: 11px; padding: 7px 10px; }

            /* Input barcode lebih besar agar mudah diketik */
            .barcode-wrap { padding: 10px 12px; }
            .barcode-label { font-size: 10px; }
            .barcode-label .hint { display: none; }   /* hemat ruang */
            #barcode-input { padding: 12px 36px 12px 12px; font-size: 16px; }

            /* Dropdown autocomplete: batasi tinggi di mobile */
            .autocomplete-dropdown { max-height: 220px; }
            .ac-item { padding: 8px 10px; gap: 6px; }
            .ac-item-name { font-size: 12px; }
            .ac-item-price { width: 75px; font-size: 11px; }
            .ac-item-stok  { width: 55px; font-size: 11px; }

            /* Product card: kompak */
            .product-card { padding: 10px 12px; }
            .product-card-name { font-size: 13px; }
            .meta-chip { font-size: 10px; padding: 2px 7px; }
            .meta-chip.price { font-size: 11px; }
            .btn-add-cart { padding: 9px 10px; font-size: 12px; }

            /* Scan scroll: tidak mengambil tinggi berlebih di mobile */
            .scan-scroll { overflow: visible; max-height: none; }
            .recent-section { padding: 8px 12px 0; }
            .recent-item { padding: 7px 9px; font-size: 11px; }

            /* ── PANEL KERANJANG (bawah) ── */
            .panel-cart {
                overflow: visible;
                min-height: 0;
            }
            .panel-head { padding: 10px 14px; }
            .panel-head h2 { font-size: 14px; }

            /* Tabel cart: font & padding kecil */
            .cart-table-wrap { overflow: visible; max-height: none; }
            #cart-table thead th { padding: 7px 9px; font-size: 10px; }
            #cart-table td { padding: 8px 9px; font-size: 12px; }

            /* Qty control lebih kecil */
            .qty-btn   { width: 24px; height: 24px; font-size: 11px; }
            .qty-input { width: 34px; font-size: 12px; padding: 2px 3px; }

            /* Footer keranjang */
            .cart-totals { padding: 10px 14px; }
            .total-row { font-size: 12px; padding: 4px 0; }
            .total-row.grand { font-size: 16px; }
            .cart-btns { padding: 8px 14px 12px; gap: 7px; }
            .btn-clear    { padding: 10px 13px; font-size: 12px; }
            .btn-checkout { padding: 10px 13px; font-size: 14px; }

            /* Empty cart */
            .empty-cart { padding: 28px 16px; }
            .empty-cart i { font-size: 32px; }
            .empty-cart p { font-size: 13px; }

            /* ── MODAL PEMBAYARAN ── */
            .modal-overlay { align-items: flex-end; padding: 0; }
            .modal-box {
                width: 100%;
                max-width: 100%;
                border-radius: 20px 20px 0 0;
                max-height: 94vh;
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
            }
            .modal-header { padding: 13px 16px; }
            .modal-header h3 { font-size: 14px; }
            .modal-body { padding: 14px 16px; }

            .pay-summary { padding: 10px 12px; margin-bottom: 12px; }
            .pay-row { font-size: 12px; }
            .pay-row.total { font-size: 16px; }

            .pay-field { margin-bottom: 10px; }
            .pay-field input, .pay-field select { padding: 10px 12px; font-size: 16px; }
            .uang-chip { padding: 5px 9px; font-size: 10px; }
            .kembalian-box { font-size: 14px; padding: 10px 12px; margin-bottom: 10px; }

            .modal-actions { gap: 8px; }
            .btn-bayar      { padding: 12px; font-size: 14px; }
            .btn-cancel-pay { padding: 12px 14px; font-size: 13px; }

            /* ── MODAL STRUK ── */
            .struk-box {
                width: 100%;
                max-width: 100%;
                border-radius: 20px 20px 0 0;
                max-height: 94vh;
            }
            .struk-preview { padding: 12px 14px; }
            #struk-content { font-size: 11px; padding: 10px; }
            .struk-actions { padding: 10px 14px; }
            .btn-print, .btn-close-struk { padding: 10px 12px; font-size: 13px; }

            /* Notifikasi: muncul di atas tengah di mobile */
            .notif {
                top: auto;
                bottom: 80px;
                right: 12px;
                left: 12px;
                max-width: none;
                text-align: center;
                justify-content: center;
            }
        }

        @media (max-width: 400px) {
            #cart-table thead th,
            #cart-table td { padding: 6px 7px; font-size: 11px; }
            .total-row.grand { font-size: 15px; }
            .btn-checkout { font-size: 13px; }
        }
    </style>
</head>
<body>
<?php include 'header.php'; ?>

<div class="pos-body">

    <!-- ══════════════════════════
         PANEL KIRI — KERANJANG
    ══════════════════════════ -->
    <div class="panel-cart">
        <div class="panel-head">
            <h2><i class="fas fa-shopping-cart"></i> Keranjang</h2>
            <span id="cart-count" style="background:#edf2f7;color:#718096;padding:3px 10px;border-radius:20px;font-size:12px;font-weight:700;">0 item</span>
        </div>

        <div class="cart-table-wrap">
            <table id="cart-table">
                <thead>
                    <tr>
                        <th style="width:35%;">Produk</th>
                        <th>Harga</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                        <th style="width:36px;"></th>
                    </tr>
                </thead>
                <tbody id="cart-tbody">
                    <tr>
                        <td colspan="5">
                            <div class="empty-cart">
                                <i class="fas fa-barcode"></i>
                                <p>Scan atau ketik barcode untuk mulai</p>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="cart-footer">
            <div class="cart-totals">
                <div class="total-row">
                    <span>Subtotal</span>
                    <span id="subtotal-display">Rp 0</span>
                </div>
                <div class="total-row">
                    <span>Jumlah item</span>
                    <span id="items-count-display">0 item</span>
                </div>
                <div class="total-row grand">
                    <span>TOTAL</span>
                    <span id="grand-total-display">Rp 0</span>
                </div>
            </div>
            <div class="cart-btns">
                <button class="btn-clear" onclick="clearCart()">
                    <i class="fas fa-trash"></i> Kosongkan
                </button>
                <button class="btn-checkout" id="btn-checkout" onclick="showPaymentModal()" disabled>
                    <i class="fas fa-cash-register"></i> Bayar
                </button>
            </div>
        </div>
    </div>

    <!-- ══════════════════════════
         PANEL KANAN — SCANNER
    ══════════════════════════ -->
    <div class="panel-scan">
        <div class="scan-head">
            <h2><i class="fas fa-barcode"></i> Scanner</h2>
            <div class="scanner-status">
                <div class="scanner-dot"></div>
                <span>Scanner USB/Bluetooth Aktif — arahkan ke barcode produk</span>
            </div>
        </div>

        <!-- Input tunggal: Barcode scanner ATAU ketik nama produk -->
        <div class="barcode-wrap">
            <div class="barcode-label">
                <i class="fas fa-barcode"></i> Barcode / Nama Produk
                <span class="hint">— scan, ketik barcode, atau nama produk</span>
            </div>
            <div class="autocomplete-wrapper">
                <input type="text"
                       id="barcode-input"
                       placeholder="Scan barcode atau ketik nama produk..."
                       autocomplete="off"
                       autofocus>
                <button type="button" class="btn-camera-scan" id="btn-camera-scan"
                        onclick="openCameraScanner()" title="Scan pakai kamera HP">
                    <i class="fas fa-camera"></i>
                </button>
                <i class="fas fa-circle-notch search-spinner" id="name-spinner"></i>
                <div class="autocomplete-dropdown" id="ac-dropdown"></div>
            </div>
        </div>

        <div class="scan-scroll">
            <!-- Product result -->
            <div class="scan-result" id="scan-result" style="display:none;padding:0 16px 12px;"></div>

            <!-- Recent scans -->
            <div class="recent-section">
                <div class="recent-label"><i class="fas fa-history"></i> Scan Terakhir</div>
                <div id="recent-list"></div>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════
     MODAL PEMBAYARAN
══════════════════════════════════════ -->
<div class="modal-overlay" id="modal-payment">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="fas fa-cash-register"></i> Proses Pembayaran</h3>
            <button class="modal-close" onclick="closePaymentModal()">&times;</button>
        </div>
        <div class="modal-body">
            <!-- Ringkasan -->
            <div class="pay-summary">
                <div class="pay-row">
                    <span>Jumlah item</span>
                    <span id="pay-item-count">—</span>
                </div>
                <div class="pay-row">
                    <span>Subtotal</span>
                    <span id="pay-subtotal">—</span>
                </div>
                <div class="pay-row total">
                    <span>TOTAL</span>
                    <span id="pay-total">—</span>
                </div>
            </div>

            <!-- Nama pelanggan -->
            <div class="pay-field">
                <label><i class="fas fa-user"></i> Nama Pelanggan</label>
                <input type="text" id="customer-name" placeholder="Umum / nama pelanggan" value="Umum">
            </div>

            <!-- Metode bayar -->
            <div class="pay-field">
                <label><i class="fas fa-wallet"></i> Metode Pembayaran</label>
                <select id="payment-method" onchange="onPaymentMethodChange()">
                    <option value="cash">💵 Tunai (Cash)</option>
                    <option value="transfer">🏦 Transfer Bank</option>
                    <option value="qris">📱 QRIS</option>
                    <option value="debit">💳 Kartu Debit</option>
                </select>
            </div>

            <!-- Uang diterima (hanya untuk cash) -->
            <div id="cash-section">
                <div class="pay-field">
                    <label><i class="fas fa-money-bill-wave"></i> Uang Diterima</label>
                    <input type="number" id="uang-diterima" placeholder="0"
                           oninput="hitungKembalian()" min="0" step="1000">
                    <div class="uang-shortcuts" id="uang-shortcuts">
                        <!-- diisi JS -->
                    </div>
                </div>

                <!-- Kembalian -->
                <div class="kembalian-box" id="kembalian-box" style="display:none;"></div>
            </div>

            <!-- Actions -->
            <div class="modal-actions">
                <button class="btn-cancel-pay" onclick="closePaymentModal()">
                    <i class="fas fa-times"></i> Batal
                </button>
                <button class="btn-bayar" id="btn-bayar" onclick="processPayment()">
                    <i class="fas fa-check"></i> Proses Pembayaran
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════
     MODAL STRUK
══════════════════════════════════════ -->
<div class="modal-overlay" id="modal-struk">
    <div class="struk-box">
        <div class="modal-header">
            <h3><i class="fas fa-receipt"></i> Struk Transaksi</h3>
            <button class="modal-close" onclick="closeStrukModal()">&times;</button>
        </div>
        <div class="struk-preview">
            <!-- Pilih ukuran kertas -->
            <div style="display:flex;gap:8px;margin-bottom:12px;">
                <button onclick="setStrukWidth(58)" id="btn-58" class="uang-chip" style="flex:1;text-align:center;padding:7px;">📄 58mm</button>
                <button onclick="setStrukWidth(80)" id="btn-80" class="uang-chip" style="flex:1;text-align:center;padding:7px;background:#667eea;color:white;border-color:#667eea;">📄 80mm</button>
            </div>
            <div id="struk-content"></div>
        </div>
        <div class="struk-actions">
            <button class="btn-print" onclick="printStruk()">
                <i class="fas fa-print"></i> Cetak Struk
            </button>
            <button class="btn-close-struk" onclick="closeStrukModal()">
                <i class="fas fa-times"></i> Tutup
            </button>
        </div>
    </div>
</div>

<!-- ══════════════════════════════════════
     MODAL SCAN KAMERA (HP)
══════════════════════════════════════ -->
<div class="modal-overlay" id="modal-camera-scan">
    <div class="modal-box">
        <div class="modal-header">
            <h3><i class="fas fa-camera"></i> Scan via Kamera HP</h3>
            <button class="modal-close" onclick="closeCameraScanner()">&times;</button>
        </div>
        <div class="camera-scan-body">
            <div id="camera-scan-video-wrap">
                <div id="camera-scan-reader"></div>
                <div class="scan-frame-overlay"></div>
                <div class="camera-scan-hint">Arahkan kamera ke barcode produk</div>
            </div>
        </div>
        <div class="camera-scan-controls">
            <button type="button" class="btn-cam-control" onclick="switchCameraScanner()">
                <i class="fas fa-sync-alt"></i> Ganti Kamera
            </button>
            <button type="button" class="btn-cam-control" id="btn-torch"
                    onclick="toggleTorchScanner()" style="display:none;">
                <i class="fas fa-bolt"></i> Lampu
            </button>
        </div>
    </div>
</div>

<script>
window.currentUser = "<?php echo htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Kasir'); ?>";
</script>
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script src="js/scanner.js?v=<?php echo time(); ?>"></script>

<script>
/* ═══════════════════════════════════════════════════════════
   AUTOCOMPLETE TERPADU — scan.php
   • Barcode scanner (USB/BT) → karakter cepat → searchBarcode()
   • Ketik manual 1+ huruf    → dropdown daftar produk langsung
═══════════════════════════════════════════════════════════ */
(function () {
    const input    = document.getElementById('barcode-input');
    const dropdown = document.getElementById('ac-dropdown');
    const spinner  = document.getElementById('name-spinner');

    let debounceTimer = null;
    let lastTime      = 0;          // waktu keystroke terakhir
    let fastCount     = 0;          // hitung karakter cepat berturut-turut
    let currentQuery  = '';
    let highlightIdx  = -1;
    let lastResults   = [];

    // ── Override keydown dari scanner.js setupBarcodeInput ──
    // scanner.js sudah handle Enter → searchBarcode(). Kita hanya perlu
    // intercept navigasi dropdown dan menonaktifkan autocomplete saat scanner.
    input.addEventListener('keydown', function (e) {
        const items = dropdown.querySelectorAll('.ac-item');
        const open  = dropdown.classList.contains('show');

        if (open && items.length) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                highlightIdx = Math.min(highlightIdx + 1, items.length - 1);
                applyHighlight(items); return;
            }
            if (e.key === 'ArrowUp') {
                e.preventDefault();
                highlightIdx = Math.max(highlightIdx - 1, 0);
                applyHighlight(items); return;
            }
            if (e.key === 'Enter') {
                if (highlightIdx >= 0) {
                    e.preventDefault();
                    e.stopImmediatePropagation(); // jangan trigger searchBarcode()
                    items[highlightIdx].click();
                } else {
                    // Tidak ada yang dipilih → tutup dropdown, biarkan searchBarcode() jalan
                    closeDropdown();
                }
                return;
            }
            if (e.key === 'Escape') { e.preventDefault(); closeDropdown(); return; }
        }
    }, true); // capture phase agar jalan sebelum handler scanner.js

    // ── Deteksi scanner vs ketik manual via kecepatan input ──
    input.addEventListener('input', function () {
        const now  = Date.now();
        const gap  = now - lastTime;
        lastTime   = now;

        // Karakter masuk < 30ms berturut-turut = scanner
        fastCount = gap < 30 ? fastCount + 1 : 0;
        const isScanner = fastCount >= 3;

        clearTimeout(debounceTimer);

        if (isScanner) {
            // Scanner sedang mengirim → tutup dropdown, jangan autocomplete
            closeDropdown();
            setSpinner(false);
            return;
        }

        const q = input.value.trim();

        if (q.length === 0) {
            closeDropdown();
            setSpinner(false);
            return;
        }

        // Mulai dari 1 karakter — langsung tampilkan daftar
        setSpinner(true);
        debounceTimer = setTimeout(() => fetchSuggestions(q), 220);
    });

    function applyHighlight(items) {
        items.forEach((el, i) => el.classList.toggle('highlighted', i === highlightIdx));
        if (highlightIdx >= 0) items[highlightIdx].scrollIntoView({ block: 'nearest' });
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('.autocomplete-wrapper')) closeDropdown();
    });

    // ── Fetch produk dari search_product.php ──
    async function fetchSuggestions(query) {
        currentQuery = query;
        try {
            // Path sama dengan scanner.js: relatif dari folder frontend/
            const res  = await fetch(
                `backend/api/search_product.php?q=${encodeURIComponent(query)}&limit=10`
            );
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const data = await res.json();
            setSpinner(false);
            if (query !== currentQuery) return;

            if (data.success && data.products && data.products.length) {
                lastResults = data.products;
                renderDropdown(data.products, query);
            } else {
                renderEmpty(query);
            }
        } catch (err) {
            setSpinner(false);
            closeDropdown();
        }
    }

    // ── Render daftar produk (seperti tabel) ──
    function renderDropdown(products, query) {
        highlightIdx = -1;
        dropdown.innerHTML =
            // Header kolom
            `<div class="ac-header">
                <span style="flex:1">Nama Produk</span>
                <span style="width:90px;text-align:right">Harga</span>
                <span style="width:70px;text-align:right">Stok</span>
            </div>` +
            products.map((p, idx) => {
                const nameHL   = highlight(p.name, query);
                const price    = 'Rp ' + Number(p.selling_price).toLocaleString('id-ID');
                const lowStock = p.stock <= p.min_stock;
                const stockStyle = lowStock ? 'color:#e53e3e;font-weight:700' : 'color:#276749;font-weight:600';
                const rowStyle   = lowStock ? 'background:#fff5f5' : '';
                return `<div class="ac-item" data-idx="${idx}" onclick="selectProduct(${idx})" style="${rowStyle}">
                    <div class="ac-item-body">
                        <div class="ac-item-name">${nameHL}</div>
                        <div class="ac-item-sub">${esc(p.barcode || '')} · ${esc(p.category || 'Umum')}</div>
                    </div>
                    <span class="ac-item-price">${price}</span>
                    <span class="ac-item-stok" style="${stockStyle}">${p.stock} <small>${p.unit||'pcs'}</small></span>
                </div>`;
            }).join('');
        dropdown.classList.add('show');
    }

    function renderEmpty(query) {
        lastResults = [];
        dropdown.innerHTML = `<div class="ac-no-result">
            <i class="fas fa-search-minus"></i>
            Produk "<strong>${escHtml(query)}</strong>" tidak ditemukan
        </div>`;
        dropdown.classList.add('show');
    }

    // ── Pilih produk: tampilkan product card (pakai sistem scanner.js) ──
    window.selectProduct = function (idx) {
        const p = lastResults[idx];
        if (!p) return;

        closeDropdown();
        input.value = '';

        // Gunakan showProductCard dari scanner.js — ini yang benar
        // karena addToCart() membaca dari hidden input di product card
        if (typeof showProductCard === 'function') {
            showProductCard(p);
            addRecentScan(p);
        }
        input.focus();
    };

    // ── Helpers ──
    function closeDropdown() {
        dropdown.classList.remove('show');
        dropdown.innerHTML = '';
        highlightIdx = -1;
    }
    window.closeDropdown = closeDropdown;

    function setSpinner(on) { spinner.classList.toggle('active', on); }

    function highlight(text, query) {
        const safe = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        return escHtml(text).replace(new RegExp('(' + safe + ')', 'gi'), '<mark>$1</mark>');
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    // esc sudah ada di scanner.js tapi buat jaga-jaga
    function esc(s) {
        const d = document.createElement('div');
        d.textContent = s || '';
        return d.innerHTML;
    }
})();
</script>
</body>
</html>