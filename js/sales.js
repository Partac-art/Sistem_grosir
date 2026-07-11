/**
 * sales.js v5.0
 * ─ Auto-filter: tanggal berubah → langsung load dari server
 * ─ Auto-search: ketik invoice → filter lokal real-time
 * ─ Tombol Word → redirect ke export_word.php (PHP + ZipArchive, no CDN)
 * ─ Cetak Invoice → modal A4 invoice proper (bukan struk thermal)
 * ─ Cetak Struk   → modal struk thermal 58/80mm (tombol terpisah di tabel)
 * ─ Modal detail  → tampil data item dengan benar
 */

'use strict';

// ═══════════════════════════════════════════════════════
//  STATE
// ═══════════════════════════════════════════════════════
let currentSales      = [];
let currentSaleDetail = null;
let STRUK_WIDTH       = 80;
let _searchTimer      = null;
let _dateTimer        = null;
let _activePeriod     = 'this_week';

// Store config dibaca dari window.STORE_CONFIG (di-set di sales.php)
const STORE = () => window.STORE_CONFIG || {
    name    : 'TOKO KAMI',
    address : '',
    phone   : '',
    footer1 : 'Terima Kasih',
    footer2 : 'Atas Kunjungan Anda',
    footer3 : 'Barang yang sudah dibeli',
    footer4 : 'tidak dapat dikembalikan'
};

// ═══════════════════════════════════════════════════════
//  PERIOD SHORTCUTS
// ═══════════════════════════════════════════════════════
function toLocalDate(d) {
    return d.getFullYear() + '-' +
           String(d.getMonth() + 1).padStart(2, '0') + '-' +
           String(d.getDate()).padStart(2, '0');
}

function setPeriod(period) {
    _activePeriod = period;

    // Update chip active state
    document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
    const chipMap = {
        today: 0, yesterday: 1, this_week: 2, last_week: 3,
        this_month: 4, last_month: 5, this_year: 6, custom: 7
    };
    const chips = document.querySelectorAll('.chip');
    if (chips[chipMap[period]]) chips[chipMap[period]].classList.add('active');

    // Show/hide date inputs
    const dateGroup = document.getElementById('date-range-group');
    if (period === 'custom') {
        if (dateGroup) dateGroup.style.display = 'flex';
        return; // Don't auto-load — user sets dates manually
    }
    if (dateGroup) dateGroup.style.display = period === 'custom' ? 'flex' : 'none';

    const now   = new Date();
    const y     = now.getFullYear();
    const m     = now.getMonth();
    let start, end;

    const dow = now.getDay(); // 0=Sun
    const mondayOffset = dow === 0 ? -6 : 1 - dow;

    switch (period) {
        case 'today':
            start = end = toLocalDate(now);
            break;
        case 'yesterday': {
            const yest = new Date(now); yest.setDate(now.getDate() - 1);
            start = end = toLocalDate(yest);
            break;
        }
        case 'this_week': {
            const mon = new Date(now); mon.setDate(now.getDate() + mondayOffset);
            const sun = new Date(mon); sun.setDate(mon.getDate() + 6);
            start = toLocalDate(mon); end = toLocalDate(sun);
            break;
        }
        case 'last_week': {
            const lmon = new Date(now); lmon.setDate(now.getDate() + mondayOffset - 7);
            const lsun = new Date(lmon); lsun.setDate(lmon.getDate() + 6);
            start = toLocalDate(lmon); end = toLocalDate(lsun);
            break;
        }
        case 'this_month':
            start = toLocalDate(new Date(y, m, 1));
            end   = toLocalDate(new Date(y, m + 1, 0));
            break;
        case 'last_month':
            start = toLocalDate(new Date(y, m - 1, 1));
            end   = toLocalDate(new Date(y, m, 0));
            break;
        case 'this_year':
            start = `${y}-01-01`;
            end   = `${y}-12-31`;
            break;
        default:
            start = toLocalDate(new Date(y, m, 1));
            end   = toLocalDate(now);
    }

    const s = document.getElementById('start-date');
    const e = document.getElementById('end-date');
    if (s) s.value = start;
    if (e) e.value = end;

    loadSales();
}

function updatePeriodStats(sales) {
    const count = sales.length;
    const total = sales.reduce((sum, s) => sum + parseFloat(s.total_amount || 0), 0);
    const avg   = count > 0 ? total / count : 0;
    const max   = count > 0 ? sales.reduce((best, s) => parseFloat(s.total_amount) > parseFloat(best.total_amount) ? s : best, sales[0]) : null;

    // Active days
    const days = new Set(sales.map(s => (s.sale_date || '').split('T')[0])).size;
    const dailyAvg = days > 0 ? total / days : 0;

    // Period label
    const start = document.getElementById('start-date')?.value || '';
    const end   = document.getElementById('end-date')?.value   || '';
    const periodLabel = start === end
        ? fmtDateShort(start)
        : fmtDateShort(start) + ' – ' + fmtDateShort(end);

    setText('ps-count',   count);
    setText('ps-period',  periodLabel);
    setText('ps-revenue', fmtRp(total));
    setText('ps-avg',     'rata-rata ' + fmtRp(avg) + ' / trx');
    setText('ps-daily',   fmtRp(dailyAvg));
    setText('ps-days',    days + ' hari aktif');
    setText('ps-max',     max ? fmtRp(max.total_amount) : '—');
    setText('ps-max-date', max ? fmtDateShort(max.sale_date) + ' · ' + esc(max.invoice_number || '') : '—');
}

function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
}

function fmtDateShort(str) {
    try {
        const [dp] = String(str).split('T');
        const [y, m, d] = dp.split('-');
        return new Date(parseInt(y), parseInt(m) - 1, parseInt(d))
            .toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' });
    } catch { return str; }
}

// ═══════════════════════════════════════════════════════
//  INIT
// ═══════════════════════════════════════════════════════
document.addEventListener('DOMContentLoaded', function () {
    // Hide date inputs by default (shown only for Custom)
    const dg = document.getElementById('date-range-group');
    if (dg) dg.style.display = 'none';

    setupListeners();
    setupModalClose();
    setPeriod('this_week'); // Default: minggu ini
});

// ═══════════════════════════════════════════════════════
//  AUTO LISTENERS
// ═══════════════════════════════════════════════════════
function setupListeners() {
    // Tanggal berubah → fetch ulang (debounce 400ms) — hanya saat mode Custom
    ['start-date', 'end-date'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        el.addEventListener('change', () => {
            _activePeriod = 'custom';
            document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
            const customChip = document.getElementById('chip-custom');
            if (customChip) customChip.classList.add('active');
            clearTimeout(_dateTimer);
            _dateTimer = setTimeout(loadSales, 400);
        });
    });

    // Ketik di search → filter lokal (debounce 300ms)
    const srch = document.getElementById('search-invoice');
    if (srch) {
        srch.addEventListener('input', () => {
            clearTimeout(_searchTimer);
            _searchTimer = setTimeout(applySearch, 300);
        });
    }
}

function setupModalClose() {
    window.addEventListener('click', e => {
        const m1 = document.getElementById('sale-detail-modal');
        if (m1 && e.target === m1) closeDetailModal();

        const m2 = document.getElementById('sales-struk-modal');
        if (m2 && e.target === m2) closeSalesStrukModal();

        const m3 = document.getElementById('invoice-print-modal');
        if (m3 && e.target === m3) closeInvoiceModal();
    });
}

// ═══════════════════════════════════════════════════════
//  LOAD DATA
// ═══════════════════════════════════════════════════════
async function loadSales() {
    const now      = new Date();
    const startVal = document.getElementById('start-date')?.value
                     || toLocalDate(new Date(now.getFullYear(), now.getMonth(), 1));
    const endVal   = document.getElementById('end-date')?.value || toLocalDate(now);

    showTblLoading();

    try {
        const url = `backend/api/sales.php?start_date=${encodeURIComponent(startVal)}&end_date=${encodeURIComponent(endVal)}&_=${Date.now()}`;
        const res = await fetch(url, { cache: 'no-cache', headers: { 'Cache-Control': 'no-cache' } });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);

        const text = await res.text();
        let data;
        try { data = JSON.parse(text); }
        catch {
            console.error('Bad JSON:', text.substring(0, 300));
            throw new Error('Respons server bukan JSON');
        }

        currentSales = Array.isArray(data) ? data : [];
        applySearch();

    } catch (err) {
        console.error('loadSales:', err);
        showTblError('Gagal memuat data: ' + err.message);
    }
}

function applySearch() {
    const q = (document.getElementById('search-invoice')?.value || '').trim().toLowerCase();
    const list = q
        ? currentSales.filter(s => (s.invoice_number || '').toLowerCase().includes(q))
        : currentSales;
    updatePeriodStats(list);
    renderTable(list);
}

// ═══════════════════════════════════════════════════════
//  RENDER TABEL
// ═══════════════════════════════════════════════════════
function renderTable(sales) {
    const tbody = document.querySelector('#sales-table tbody');
    if (!tbody) return;
    tbody.innerHTML = '';

    if (!sales || sales.length === 0) {
        tbody.innerHTML = `<tr>
            <td colspan="7" style="text-align:center;padding:40px;color:#a0aec0;">
                <i class="fas fa-inbox" style="font-size:32px;display:block;margin-bottom:10px;opacity:.35;"></i>
                Tidak ada data penjualan pada periode ini
            </td></tr>`;
        return;
    }

    sales.forEach(sale => {
        const pm  = sale.payment_method || 'cash';
        const tr  = document.createElement('tr');
        tr.innerHTML = `
            <td><strong>${esc(sale.invoice_number)}</strong></td>
            <td>${fmtDate(sale.sale_date)}</td>
            <td>${esc(sale.customer_name || '-')}</td>
            <td><span class="payment-badge ${pm}">${cap(pm)}</span></td>
            <td><strong>${fmtRp(sale.total_amount)}</strong></td>
            <td style="text-align:center;">
                <span class="badge-user"><i class="fas fa-user"></i> ${esc(sale.cashier_name || 'System')}</span>
            </td>
            <td style="text-align:center;">
                <div class="action-buttons">
                    <button onclick="viewSaleDetail(${sale.id})" class="btn btn-sm" title="Lihat detail">
                        <i class="fas fa-eye"></i> Detail
                    </button>
                    <button onclick="cetakStrukUlang(${sale.id})"
                        style="background:#38a169;color:white;border:none;"
                        class="btn btn-sm" title="Cetak struk thermal">
                        <i class="fas fa-receipt"></i> Struk
                    </button>
                </div>
            </td>`;
        tbody.appendChild(tr);
    });
}

// ═══════════════════════════════════════════════════════
//  MODAL DETAIL TRANSAKSI
// ═══════════════════════════════════════════════════════
async function viewSaleDetail(saleId) {
    let sale = currentSales.find(s => parseInt(s.id) === parseInt(saleId));

    // Jika tidak punya details, fetch ulang dengan range luas
    if (!sale || !Array.isArray(sale.details)) {
        try {
            const r   = await fetch(`backend/api/sales.php?start_date=2020-01-01&end_date=2099-12-31&_=${Date.now()}`, { cache: 'no-cache' });
            const all = await r.json();
            const found = Array.isArray(all) ? all.find(s => parseInt(s.id) === parseInt(saleId)) : null;
            if (found) {
                sale = found;
                const idx = currentSales.findIndex(s => parseInt(s.id) === parseInt(saleId));
                if (idx !== -1) currentSales[idx] = found;
            }
        } catch (e) { console.warn('Fetch detail gagal:', e.message); }
    }

    if (!sale) { alert('❌ Data penjualan tidak ditemukan'); return; }

    currentSaleDetail = sale;

    // Header modal
    const titleEl = document.getElementById('detail-title');
    if (titleEl) titleEl.innerHTML = `<i class="fas fa-receipt"></i>&nbsp; Invoice: ${esc(sale.invoice_number)}`;

    // Info ringkas
    const infoEl = document.getElementById('sale-info');
    if (infoEl) {
        infoEl.innerHTML = `
        <div class="sale-header-info">
            <div><strong>Tanggal:</strong> ${fmtDateTime(sale.sale_date)}</div>
            <div><strong>Pelanggan:</strong> ${esc(sale.customer_name || '-')}</div>
            <div><strong>Metode Bayar:</strong> ${cap(sale.payment_method || 'cash')}</div>
            <div><strong>Kasir:</strong> ${esc(sale.cashier_name || 'System')}</div>
            <div style="grid-column:1/-1;">
                <strong>Total:</strong>
                <span style="color:#276749;font-weight:700;font-size:15px;margin-left:6px;">${fmtRp(sale.total_amount)}</span>
            </div>
        </div>`;
    }

    // Tabel detail item
    const detailTbody = document.getElementById('detail-items');
    if (detailTbody) {
        detailTbody.innerHTML = '';
        const details = Array.isArray(sale.details) ? sale.details : [];

        if (details.length > 0) {
            renderDetailItems(detailTbody, details, sale.total_amount);
        } else {
            detailTbody.innerHTML = `<tr>
                <td colspan="4" style="text-align:center;padding:24px;color:#a0aec0;">
                    <i class="fas fa-box-open" style="font-size:22px;display:block;margin-bottom:8px;opacity:.4;"></i>
                    Detail item tidak tersedia untuk transaksi ini
                </td></tr>`;
        }
    }

    // Tampilkan modal
    const modal = document.getElementById('sale-detail-modal');
    if (modal) modal.style.display = 'block';
}

function renderDetailItems(tbody, details, totalAmount) {
    details.forEach(d => {
        const sub = parseFloat(d.subtotal) || (parseFloat(d.price) * parseInt(d.quantity));
        const tr  = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <strong>${esc(d.name)}</strong>
                <small style="color:#718096;display:block;">${esc(d.barcode || '')}</small>
            </td>
            <td>${fmtRp(d.price)}</td>
            <td style="text-align:center;">${parseInt(d.quantity)}</td>
            <td style="text-align:right;font-weight:600;">${fmtRp(sub)}</td>`;
        tbody.appendChild(tr);
    });

    const tr = document.createElement('tr');
    tr.style.cssText = 'font-weight:700;background:#f0fff4;';
    tr.innerHTML = `
        <td colspan="3" style="text-align:right;color:#276749;">TOTAL</td>
        <td style="text-align:right;color:#276749;">${fmtRp(totalAmount)}</td>`;
    tbody.appendChild(tr);
}

function closeDetailModal() {
    const modal = document.getElementById('sale-detail-modal');
    if (modal) modal.style.display = 'none';
    currentSaleDetail = null;
}

// ═══════════════════════════════════════════════════════
//  CETAK INVOICE — Modal A4 invoice (bukan struk thermal)
// ═══════════════════════════════════════════════════════
function printInvoice() {
    if (!currentSaleDetail) { alert('Tidak ada data untuk dicetak'); return; }
    openInvoiceModal(currentSaleDetail);
}

function openInvoiceModal(sale) {
    let modal = document.getElementById('invoice-print-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'invoice-print-modal';
        modal.style.cssText = `
            display:none;position:fixed;z-index:10001;inset:0;
            background:rgba(0,0,0,.65);align-items:center;justify-content:center;
            padding:16px;box-sizing:border-box;`;
        modal.innerHTML = `
            <div style="background:#fff;border-radius:12px;width:100%;max-width:760px;
                        box-shadow:0 12px 48px rgba(0,0,0,.32);display:flex;
                        flex-direction:column;max-height:95vh;">
                <div style="padding:12px 20px;display:flex;justify-content:space-between;
                            align-items:center;border-bottom:1px solid #e2e8f0;flex-shrink:0;
                            background:#f8fafc;border-radius:12px 12px 0 0;">
                    <span style="font-weight:700;font-size:15px;color:#2d3748;">
                        <i class="fas fa-file-invoice" style="color:#667eea;margin-right:6px;"></i>
                        Preview Invoice
                    </span>
                    <div style="display:flex;gap:8px;">
                        <button onclick="doPrintInvoice()"
                            style="padding:8px 20px;background:#667eea;color:white;border:none;
                                   border-radius:7px;font-size:13px;font-weight:700;cursor:pointer;
                                   display:inline-flex;align-items:center;gap:6px;">
                            <i class="fas fa-print"></i> Cetak Invoice
                        </button>
                        <button onclick="closeInvoiceModal()"
                            style="padding:8px 14px;background:#e2e8f0;color:#4a5568;border:none;
                                   border-radius:7px;font-size:14px;font-weight:700;cursor:pointer;">
                            &times;
                        </button>
                    </div>
                </div>
                <div style="overflow-y:auto;flex:1;padding:20px;background:#e2e8f0;">
                    <div id="invoice-body"
                         style="background:#fff;max-width:680px;margin:0 auto;
                                padding:36px 40px;
                                box-shadow:0 2px 16px rgba(0,0,0,.14);
                                border-radius:4px;
                                font-family:Arial,sans-serif;font-size:13px;
                                line-height:1.5;color:#2d3748;">
                    </div>
                </div>
            </div>`;
        document.body.appendChild(modal);
    }

    modal._sale = sale;
    renderInvoiceBody(sale);
    modal.style.display = 'flex';
}

function renderInvoiceBody(sale) {
    const cfg     = STORE();
    const details = Array.isArray(sale.details) ? sale.details : [];
    const d       = new Date(sale.sale_date);
    const tglStr  = d.toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' });
    const waktu   = d.toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit' });
    const pmLabel = { cash:'Tunai', transfer:'Transfer Bank', credit:'Kredit', qris:'QRIS', debit:'Kartu Debit' };
    const pm      = pmLabel[sale.payment_method] || cap(sale.payment_method || 'Tunai');

    let itemsHtml = '';
    if (details.length > 0) {
        details.forEach((d, i) => {
            const sub = parseFloat(d.subtotal) || (parseFloat(d.price) * parseInt(d.quantity));
            const bg  = i % 2 === 1 ? '#f8f9fa' : '#ffffff';
            itemsHtml += `
            <tr style="background:${bg};">
                <td style="padding:9px 12px;border-bottom:1px solid #edf2f7;">${esc(d.name)}</td>
                <td style="padding:9px 12px;border-bottom:1px solid #edf2f7;text-align:center;color:#718096;font-size:12px;">${esc(d.barcode || '-')}</td>
                <td style="padding:9px 12px;border-bottom:1px solid #edf2f7;text-align:center;">${parseInt(d.quantity)}</td>
                <td style="padding:9px 12px;border-bottom:1px solid #edf2f7;text-align:right;">${fmtRp(d.price)}</td>
                <td style="padding:9px 12px;border-bottom:1px solid #edf2f7;text-align:right;font-weight:600;">${fmtRp(sub)}</td>
            </tr>`;
        });
    } else {
        itemsHtml = `<tr><td colspan="5" style="padding:24px;text-align:center;color:#a0aec0;">
            Detail item tidak tersedia</td></tr>`;
    }

    const grandTotal = parseInt(sale.total_amount || 0);
    const nowStr     = new Date().toLocaleDateString('id-ID', { day:'2-digit', month:'long', year:'numeric' });

    document.getElementById('invoice-body').innerHTML = `
    <!-- Kop toko -->
    <div style="display:flex;justify-content:space-between;align-items:flex-start;
                margin-bottom:28px;padding-bottom:20px;border-bottom:3px solid #1A365D;">
        <div>
            <div style="font-size:22px;font-weight:800;color:#1A365D;letter-spacing:-.5px;">${esc(cfg.name)}</div>
            <div style="color:#718096;margin-top:5px;font-size:12px;">${esc(cfg.address)}</div>
            <div style="color:#718096;font-size:12px;">${esc(cfg.phone)}</div>
        </div>
        <div style="text-align:right;">
            <div style="font-size:11px;font-weight:700;color:#667eea;letter-spacing:.08em;text-transform:uppercase;">INVOICE</div>
            <div style="font-size:19px;font-weight:800;color:#2d3748;margin-top:3px;">${esc(sale.invoice_number)}</div>
            <div style="font-size:11px;color:#a0aec0;margin-top:4px;">Tanggal cetak: ${nowStr}</div>
        </div>
    </div>

    <!-- Info transaksi -->
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:26px;">
        <div style="background:#f8fafc;padding:14px 16px;border-radius:8px;border-left:4px solid #667eea;">
            <div style="font-size:10px;font-weight:700;color:#a0aec0;text-transform:uppercase;
                        letter-spacing:.06em;margin-bottom:7px;">PELANGGAN</div>
            <div style="font-weight:700;color:#2d3748;font-size:14px;">${esc(sale.customer_name || 'Umum / Retail')}</div>
        </div>
        <div style="background:#f8fafc;padding:14px 16px;border-radius:8px;border-left:4px solid #48bb78;">
            <div style="font-size:10px;font-weight:700;color:#a0aec0;text-transform:uppercase;
                        letter-spacing:.06em;margin-bottom:7px;">DETAIL TRANSAKSI</div>
            <table style="width:100%;font-size:12px;border:none;">
                <tr>
                    <td style="color:#718096;padding:2px 0;width:80px;">Tanggal</td>
                    <td style="color:#2d3748;font-weight:600;padding:2px 0;">: ${tglStr}, ${waktu}</td>
                </tr>
                <tr>
                    <td style="color:#718096;padding:2px 0;">Kasir</td>
                    <td style="color:#2d3748;font-weight:600;padding:2px 0;">: ${esc(sale.cashier_name || 'System')}</td>
                </tr>
                <tr>
                    <td style="color:#718096;padding:2px 0;">Pembayaran</td>
                    <td style="color:#2d3748;font-weight:600;padding:2px 0;">: ${esc(pm)}</td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Tabel item -->
    <table style="width:100%;border-collapse:collapse;margin-bottom:18px;font-size:13px;">
        <thead>
            <tr style="background:#1A365D;color:white;">
                <th style="padding:10px 12px;text-align:left;font-weight:700;font-size:12px;">Nama Produk</th>
                <th style="padding:10px 12px;text-align:center;font-weight:700;font-size:12px;">Barcode</th>
                <th style="padding:10px 12px;text-align:center;font-weight:700;font-size:12px;">Qty</th>
                <th style="padding:10px 12px;text-align:right;font-weight:700;font-size:12px;">Harga Satuan</th>
                <th style="padding:10px 12px;text-align:right;font-weight:700;font-size:12px;">Subtotal</th>
            </tr>
        </thead>
        <tbody>${itemsHtml}</tbody>
    </table>

    <!-- Grand total -->
    <div style="display:flex;justify-content:flex-end;margin-bottom:28px;">
        <div style="min-width:280px;">
            <div style="display:flex;justify-content:space-between;padding:12px 16px;
                        background:#1A365D;border-radius:8px;color:white;align-items:center;">
                <span style="font-weight:700;font-size:14px;">TOTAL PEMBAYARAN</span>
                <span style="font-weight:800;font-size:18px;">${fmtRp(grandTotal)}</span>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <div style="border-top:1px solid #e2e8f0;padding-top:14px;text-align:center;
                color:#a0aec0;font-size:11px;line-height:1.7;">
        <div>${esc(cfg.footer1)} &mdash; ${esc(cfg.footer2)}</div>
        <div>${esc(cfg.footer3)}, ${esc(cfg.footer4)}</div>
    </div>`;
}

function closeInvoiceModal() {
    const m = document.getElementById('invoice-print-modal');
    if (m) m.style.display = 'none';
}

function doPrintInvoice() {
    const body = document.getElementById('invoice-body');
    if (!body) return;
    const sale    = document.getElementById('invoice-print-modal')?._sale;
    const content = body.outerHTML;

    const old = document.getElementById('_inv_frame');
    if (old) old.remove();

    const iframe = document.createElement('iframe');
    iframe.id = '_inv_frame';
    iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;';
    document.body.appendChild(iframe);

    const doc = iframe.contentDocument || iframe.contentWindow.document;
    doc.open();
    doc.write(`<!DOCTYPE html><html><head><meta charset="UTF-8">
<title>Invoice</title>
<style>
  @page { size: A4; margin: 15mm; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: Arial, sans-serif; font-size: 13px; color: #2d3748; background: white; }
  @media print { body { -webkit-print-color-adjust: exact; print-color-adjust: exact; } }
</style>
</head><body>${content}</body></html>`);
    doc.close();

    iframe.onload = function () {
        try { iframe.contentWindow.focus(); iframe.contentWindow.print(); }
        catch (e) { window.print(); }
        setTimeout(() => { if (iframe.parentNode) iframe.remove(); }, 2500);
    };
}

// ═══════════════════════════════════════════════════════
//  CETAK STRUK THERMAL (tombol "Struk" di tabel)
// ═══════════════════════════════════════════════════════
function cetakStrukUlang(saleId) {
    const sale = currentSales.find(s => parseInt(s.id) === parseInt(saleId));
    if (!sale) { alert('❌ Data tidak ditemukan'); return; }
    openStrukModal(sale);
}

function openStrukModal(sale) {
    let modal = document.getElementById('sales-struk-modal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'sales-struk-modal';
        modal.style.cssText = `
            display:none;position:fixed;z-index:10000;inset:0;
            background:rgba(0,0,0,.55);align-items:center;justify-content:center;
            padding:16px;box-sizing:border-box;`;
        modal.innerHTML = `
            <div style="background:#fff;border-radius:12px;width:100%;max-width:480px;
                        box-shadow:0 8px 40px rgba(0,0,0,.28);display:flex;
                        flex-direction:column;max-height:94vh;">
                <div style="padding:14px 20px;border-bottom:1px solid #e2e8f0;
                            background:linear-gradient(135deg,#2d3748,#4a5568);
                            border-radius:12px 12px 0 0;color:white;
                            display:flex;justify-content:space-between;align-items:center;">
                    <h3 style="margin:0;font-size:15px;font-weight:700;">
                        <i class="fas fa-receipt"></i> Cetak Struk Thermal
                    </h3>
                    <button onclick="closeSalesStrukModal()"
                        style="background:none;border:none;color:rgba(255,255,255,.8);
                               font-size:24px;cursor:pointer;line-height:1;padding:0;">&times;</button>
                </div>
                <div style="padding:16px 20px;overflow-y:auto;flex:1;">
                    <div style="display:flex;gap:8px;margin-bottom:14px;">
                        <button id="ss-btn-58" onclick="setStrukW(58)"
                            style="flex:1;padding:9px;border-radius:7px;border:1.5px solid #e2e8f0;
                                   cursor:pointer;font-size:13px;font-weight:600;background:#fff;color:#2d3748;">
                            📄 58 mm
                        </button>
                        <button id="ss-btn-80" onclick="setStrukW(80)"
                            style="flex:1;padding:9px;border-radius:7px;border:1.5px solid #667eea;
                                   cursor:pointer;font-size:13px;font-weight:600;
                                   background:#667eea;color:white;">
                            📄 80 mm
                        </button>
                    </div>
                    <pre id="sales-struk-content"
                         style="font-family:'Courier New',Courier,monospace;font-size:11.5px;
                                line-height:1.55;margin:0;padding:14px;background:#f8f9fa;
                                border-radius:8px;overflow-x:auto;white-space:pre;
                                border:1px solid #e2e8f0;"></pre>
                </div>
                <div style="padding:12px 20px;border-top:1px solid #e2e8f0;display:flex;gap:8px;">
                    <button onclick="printStrukNow()"
                        style="flex:1;padding:11px;background:#667eea;color:white;border:none;
                               border-radius:8px;font-size:14px;font-weight:700;cursor:pointer;">
                        <i class="fas fa-print"></i> Cetak Struk
                    </button>
                    <button onclick="closeSalesStrukModal()"
                        style="flex:1;padding:11px;background:#edf2f7;color:#4a5568;border:none;
                               border-radius:8px;font-size:14px;font-weight:600;cursor:pointer;">
                        <i class="fas fa-times"></i> Tutup
                    </button>
                </div>
            </div>`;
        document.body.appendChild(modal);
    }

    modal._sale = sale;
    STRUK_WIDTH = 80;
    syncStrukBtn(80);
    renderStruk(sale, 80);
    modal.style.display = 'flex';
}

function closeSalesStrukModal() {
    const m = document.getElementById('sales-struk-modal');
    if (m) m.style.display = 'none';
}

function setStrukW(w) {
    STRUK_WIDTH = w;
    syncStrukBtn(w);
    const m = document.getElementById('sales-struk-modal');
    if (m?._sale) renderStruk(m._sale, w);
}

function syncStrukBtn(w) {
    ['58','80'].forEach(v => {
        const b = document.getElementById('ss-btn-' + v);
        if (!b) return;
        const on = parseInt(v) === w;
        b.style.background  = on ? '#667eea' : '#fff';
        b.style.color       = on ? 'white'   : '#2d3748';
        b.style.borderColor = on ? '#667eea' : '#e2e8f0';
    });
}

function renderStruk(sale, w) {
    const chars  = w === 58 ? 32 : 46;
    const center = t => ' '.repeat(Math.max(0, Math.floor((chars - t.length) / 2))) + t;
    const line   = c => (c || '-').repeat(chars);
    const lr     = (l, r) => l + ' '.repeat(Math.max(1, chars - l.length - r.length)) + r;
    const num    = n => parseInt(n || 0).toLocaleString('id-ID');
    const cfg    = STORE();

    const d0     = new Date(sale.sale_date);
    const tgl    = d0.toLocaleDateString('id-ID', { day:'2-digit', month:'2-digit', year:'numeric' });
    const waktu  = d0.toLocaleTimeString('id-ID', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
    const mlabel = { cash:'TUNAI', transfer:'TRANSFER', qris:'QRIS', debit:'DEBIT', credit:'KREDIT' };
    const pm     = mlabel[sale.payment_method] || (sale.payment_method || 'TUNAI').toUpperCase();

    let s = '';
    s += center(cfg.name    || 'TOKO') + '\n';
    s += center(cfg.address || '')     + '\n';
    s += center(cfg.phone   || '')     + '\n';
    s += line('=')                     + '\n';
    s += 'No    : ' + (sale.invoice_number || '-') + '\n';
    s += 'Tgl   : ' + tgl + ' ' + waktu            + '\n';
    s += 'Kasir : ' + (sale.cashier_name  || 'System') + '\n';
    s += 'Cust  : ' + (sale.customer_name || 'Umum')   + '\n';
    s += 'Bayar : ' + pm                               + '\n';
    s += line('=') + '\n';

    const details = Array.isArray(sale.details) ? sale.details : [];
    if (details.length > 0) {
        details.forEach(d => {
            const sub = parseFloat(d.subtotal) || (parseFloat(d.price) * parseInt(d.quantity));
            const nm  = d.name.length > chars - 2 ? d.name.substring(0, chars - 5) + '...' : d.name;
            s += nm + '\n';
            s += lr(`  ${d.quantity} x Rp ${num(d.price)}`, `Rp ${num(sub)}`) + '\n';
        });
    } else {
        s += '  (Detail item tidak tersedia)\n';
    }

    s += line('-')                                     + '\n';
    s += lr('TOTAL', 'Rp ' + num(sale.total_amount))  + '\n';
    s += line('=')                                     + '\n\n';
    s += center(cfg.footer1 || 'Terima Kasih')         + '\n';
    s += center(cfg.footer2 || 'Atas Kunjungan Anda') + '\n\n';
    s += center(cfg.footer3 || 'Barang sudah dibeli')  + '\n';
    s += center(cfg.footer4 || 'tidak dapat dikembalikan') + '\n\n';
    s += line('-')                                     + '\n';
    s += center('** CETAK ULANG **')                   + '\n';

    document.getElementById('sales-struk-content').textContent = s;
}

function printStrukNow() {
    const content = document.getElementById('sales-struk-content')?.textContent;
    if (!content) return;

    const w  = STRUK_WIDTH;
    const fs = w === 58 ? '10' : '12';
    const mg = w === 58 ? '1mm' : '2mm';

    const old = document.getElementById('_struk_frame');
    if (old) old.remove();

    const iframe = document.createElement('iframe');
    iframe.id = '_struk_frame';
    iframe.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:1px;height:1px;border:none;';
    document.body.appendChild(iframe);

    const doc = iframe.contentDocument || iframe.contentWindow.document;
    doc.open();
    doc.write(
        '<!DOCTYPE html><html><head><meta charset="UTF-8">' +
        '<style>@page{size:' + w + 'mm auto;margin:' + mg + '}' +
        'html,body{margin:0;padding:0;width:' + w + 'mm;' +
            'font-family:"Courier New",Courier,monospace;font-size:' + fs + 'px;line-height:1.4}' +
        'pre{margin:0;padding:0;white-space:pre;font-family:inherit;font-size:inherit}' +
        '</style></head><body>' +
        '<pre>' + content.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;') + '</pre>' +
        '</body></html>'
    );
    doc.close();
    iframe.onload = function () {
        try { iframe.contentWindow.focus(); iframe.contentWindow.print(); }
        catch (e) { window.print(); }
        setTimeout(() => { if (iframe.parentNode) iframe.remove(); }, 2200);
    };
}

// EXPORT WORD — backend/api/sales.php?export=word (tidak ada file baru)
function exportWord() {
    if (!currentSales || currentSales.length === 0) {
        alert('\u274C Tidak ada data untuk di-export.\nSilakan atur filter tanggal terlebih dahulu.');
        return;
    }
    const startVal = document.getElementById('start-date')?.value || '';
    const endVal   = document.getElementById('end-date')?.value   || '';
    const btn      = document.getElementById('btn-export-word');
    const origHTML = btn ? btn.innerHTML : '';
    if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membuat...'; }

    // Klik link download -> browser auto-unduh .docx tanpa pindah halaman
    const url = `backend/api/sales.php?export=word&start_date=${encodeURIComponent(startVal)}&end_date=${encodeURIComponent(endVal)}`;
    const a   = Object.assign(document.createElement('a'), { href: url, download: '', style: 'display:none' });
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);

    setTimeout(() => { if (btn) { btn.disabled = false; btn.innerHTML = origHTML; } }, 3000);
}


// ═══════════════════════════════════════════════════════
//  EXPORT CSV
// ═══════════════════════════════════════════════════════
function exportSales() {
    if (!currentSales || currentSales.length === 0) { alert('❌ Tidak ada data'); return; }
    let csv = 'Invoice,Tanggal,Pelanggan,Metode Bayar,Total,Kasir\n';
    currentSales.forEach(s => {
        csv += [
            s.invoice_number,
            fmtDate(s.sale_date),
            (s.customer_name  || '-').replace(/,/g, ';'),
            s.payment_method  || 'cash',
            parseInt(s.total_amount || 0),
            (s.cashier_name   || 'System').replace(/,/g, ';')
        ].join(',') + '\n';
    });
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url  = URL.createObjectURL(blob);
    const a    = Object.assign(document.createElement('a'), {
        href: url, download: `penjualan_${Date.now()}.csv`, style: 'display:none'
    });
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(() => URL.revokeObjectURL(url), 1000);
}

// ═══════════════════════════════════════════════════════
//  UTILS
// ═══════════════════════════════════════════════════════
function fmtDate(str) {
    try {
        const [dp] = String(str).split('T');
        const [y, m, d] = dp.split('-');
        return new Date(parseInt(y), parseInt(m) - 1, parseInt(d))
            .toLocaleDateString('id-ID', { year:'numeric', month:'long', day:'numeric' });
    } catch { return str; }
}
function fmtDateTime(str) {
    try {
        return new Date(str).toLocaleString('id-ID', {
            year:'numeric', month:'long', day:'numeric', hour:'2-digit', minute:'2-digit'
        });
    } catch { return str; }
}
function fmtRp(n)  { return 'Rp ' + parseInt(n || 0).toLocaleString('id-ID'); }
function cap(s)    { if (!s) return ''; return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase(); }
function esc(t)    { if (!t) return ''; const d = document.createElement('div'); d.textContent = String(t); return d.innerHTML; }

function showTblLoading() {
    const tb = document.querySelector('#sales-table tbody');
    if (tb) tb.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:36px;color:#718096;">
        <i class="fas fa-spinner fa-spin" style="font-size:20px;"></i><br><br>Memuat data...
    </td></tr>`;
}
function showTblError(msg) {
    const tb = document.querySelector('#sales-table tbody');
    if (tb) tb.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:36px;color:#c53030;">
        <i class="fas fa-exclamation-circle"></i> ${esc(msg)}
    </td></tr>`;
}