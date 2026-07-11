let allProducts = [];
let currentHistory = null; // { product, history, batches }
let historyFull = []; // semua record tanpa filter

// MODAL OPEN / CLOSE
function openModal(id) {
 const m = document.getElementById(id);
 if (m) m.classList.add('is-open');
}
function closeModal(id) {
 const m = document.getElementById(id);
 if (m) m.classList.remove('is-open');
}


// INIT — load data stok dari produk
document.addEventListener('DOMContentLoaded', function () {
 loadStockData();
 injectExportButtons();
});

// Suntikkan tombol Excel & Word, gantikan tombol CSV lama 
function injectExportButtons() {
 // Cari tombol yang memanggil exportStockReport (tombol CSV lama)
 const allBtns = document.querySelectorAll('button, a');
 let target = null;
 allBtns.forEach(b => {
 const onclick = b.getAttribute('onclick') || '';
 if (onclick.includes('exportStockReport')) target = b;
 });

 const wrapper = document.createElement('div');
 wrapper.style.cssText = 'display:inline-flex;gap:8px;align-items:center;';
 wrapper.innerHTML = `
 <button id="btn-export-excel"
 onclick="exportExcel()"
 style="display:inline-flex;align-items:center;gap:7px;padding:9px 16px;
 background:linear-gradient(135deg,#1e7e34,#276749);color:white;
 border:none;border-radius:8px;font-size:13px;font-weight:700;
 font-family:inherit;cursor:pointer;box-shadow:0 3px 10px rgba(39,103,73,.35);
 transition:opacity .15s,transform .12s;">
 <i class="fas fa-file-excel"></i> Export Excel
 </button>
 <button id="btn-export-word"
 onclick="exportWord()"
 style="display:inline-flex;align-items:center;gap:7px;padding:9px 16px;
 background:linear-gradient(135deg,#2b5fcc,#1a3a8f);color:white;
 border:none;border-radius:8px;font-size:13px;font-weight:700;
 font-family:inherit;cursor:pointer;box-shadow:0 3px 10px rgba(43,95,204,.35);
 transition:opacity .15s,transform .12s;">
 <i class="fas fa-file-word"></i> Export Word
 </button>`;

 // Hover effect
 wrapper.querySelectorAll('button').forEach(b => {
 b.addEventListener('mouseover', () => { b.style.opacity = '.85'; b.style.transform = 'translateY(-1px)'; });
 b.addEventListener('mouseout', () => { b.style.opacity = '1'; b.style.transform = 'none'; });
 });

 if (target) {
 // Gantikan tombol CSV lama
 target.replaceWith(wrapper);
 } else {
 // Fallback: cari area header/toolbar dan append di sana
 const toolbar = document.querySelector('.page-actions, .toolbar, .header-actions, .top-actions, [class*="action"]');
 if (toolbar) toolbar.appendChild(wrapper);
 }
}

async function loadStockData() {
 try {
 const res = await fetch(`backend/api/stock.php?_=${Date.now()}`);
 const data = await res.json();
 if (!data.success) throw new Error(data.message || 'API error');

 allProducts = data.products || [];
 window._stockProductsCache = allProducts; // cache untuk openStockFifoDetail
 renderStats(allProducts);
 renderFifoAlertBanner(allProducts);
 fillProductDropdown(allProducts);
 applyFiltersAndRender();

 } catch (err) {
 document.getElementById('stock-tbody').innerHTML =
 `<tr><td colspan="12" style="text-align:center;color:#e53e3e;padding:40px;">
 <i class="fas fa-exclamation-triangle"></i> Gagal memuat: ${err.message}
 </td></tr>`;
 }
}


// STATS
function renderStats(products) {
 const totalVal = products.reduce((s, p) => s + parseFloat(p.stock_value || 0), 0);
 document.getElementById('total-products-stock').textContent = products.length;
 document.getElementById('stock-value').textContent = 'Rp ' + Math.round(totalVal).toLocaleString('id-ID');
 document.getElementById('low-stock-count').textContent = products.filter(p => p.stock_status?.status === 'low_stock').length;
 document.getElementById('out-of-stock').textContent = products.filter(p => p.stock_status?.status === 'out_of_stock').length;
}


// FIFO ALERT BANNER — dinonaktifkan (banner dihapus dari tampilan manajemen stok)
function renderFifoAlertBanner(products) {
 const area = document.getElementById('fifo-alert-area');
 if (area) area.innerHTML = '';
 return;
 // kode asli di bawah tidak dieksekusi
 if (!area) return;

 function getTipeAndThr(p) {
 const shelf = parseInt(p.shelf_life_days) || 0;
 const cat = (p.category || '').toLowerCase();
 let tipe = 'longlife';
 if (cat.includes('fresh'))    tipe = 'fresh';
 else if (cat.includes('active')) tipe = 'active';
 const base = shelf > 0 ? shelf : { fresh:14, active:365, longlife:730 }[tipe];
 const thr = { fresh: Math.max(3,Math.round(base*0.50)), active: Math.max(30,Math.round(base*0.20)), longlife: Math.max(14,Math.round(base*0.15)) }[tipe];
 return { tipe, thr };
 }

 const expiredFresh = [], expiredActive = [], expiredLonglife = [];
 const warnFresh   = [], warnActive   = [], warnLonglife   = [];

 products.forEach(p => {
 const days = p.nearest_expiry_days !== undefined && p.nearest_expiry_days !== null
 ? parseInt(p.nearest_expiry_days) : null;
 if (days === null) return;
 const { tipe, thr } = getTipeAndThr(p);
 if (days < 0) {
 if (tipe === 'fresh')    expiredFresh.push(p);
 else if (tipe === 'active') expiredActive.push(p);
 else expiredLonglife.push(p);
 } else if (days <= thr) {
 if (tipe === 'fresh')    warnFresh.push(p);
 else if (tipe === 'active') warnActive.push(p);
 else warnLonglife.push(p);
 }
 });

 const total = expiredFresh.length + expiredActive.length + expiredLonglife.length
 + warnFresh.length + warnActive.length + warnLonglife.length;
 if (!total) { area.innerHTML = ''; return; }

 const parts = [];
 if (expiredFresh.length)    parts.push(`<strong style="color:#c53030;">${expiredFresh.length} Fresh Stock tidak layak</strong> — segera buang dari rak`);
 if (expiredActive.length)   parts.push(`<strong style="color:#c53030;">${expiredActive.length} Active Stock expired</strong> — ajukan retur ke supplier`);
 if (expiredLonglife.length) parts.push(`<strong style="color:#c53030;">${expiredLonglife.length} Longlife Stock habis masa</strong> — cek kondisi fisik, mungkin masih bisa dijual`);
 if (warnFresh.length)       parts.push(`<strong style="color:#975a16;">${warnFresh.length} Fresh Stock kualitas menurun</strong> — prioritas jual segera`);
 if (warnActive.length)      parts.push(`<strong style="color:#975a16;">${warnActive.length} Active Stock mendekati expired</strong> — siapkan proses retur ke supplier`);
 if (warnLonglife.length)    parts.push(`<strong style="color:#276749;">${warnLonglife.length} Longlife Stock perlu dipantau</strong> — cek kondisi fisik masih layak`);

 area.innerHTML = `
 <div class="alert-banner" style="background:#fff5f5;border:1.5px solid #fc8181;border-radius:10px;padding:12px 16px;">
 <div>
 <div style="font-weight:700;font-size:13px;color:#9b2c2c;margin-bottom:5px;">
 Peringatan Masa Simpan Produk
 </div>
 <ul style="margin:0;padding-left:18px;font-size:12.5px;line-height:1.9;">
 ${parts.map(pt => `<li>${pt}</li>`).join('')}
 </ul>
 <div style="margin-top:6px;font-size:11px;color:#718096;">
 Cek kolom FIFO dan prioritaskan batch lama. Produk kemasan expired dapat diklaim ke supplier.
 </div>
 </div>
 </div>`;
}


// ============================================================
// STOCK FIFO DETAIL MODAL — popup kecil saat card diklik
// ============================================================
(function setupStockFifoDetailModal() {
 if (document.getElementById('stock-fifo-detail-overlay')) return;
 const overlay = document.createElement('div');
 overlay.id = 'stock-fifo-detail-overlay';
 overlay.style.cssText = `
 display:none;position:fixed;inset:0;z-index:9999;
 background:rgba(0,0,0,0.35);
 align-items:center;justify-content:center;`;
 overlay.innerHTML = `<div id="stock-fifo-detail-box" style="
 background:#fff;border-radius:14px;padding:20px 22px;
 min-width:300px;max-width:360px;width:95%;
 max-height:85vh;overflow-y:auto;
 box-shadow:0 8px 32px rgba(0,0,0,0.18);
 font-family:inherit;">
 <div id="stock-fifo-detail-content"></div>
 </div>`;
 overlay.addEventListener('click', e => { if (e.target === overlay) closeStockFifoDetail(); });
 document.body.appendChild(overlay);
})();

function openStockFifoDetail(productId) {
 const p = (window._stockProductsCache || []).find(x => x.id == productId);
 if (!p) return;
 window._fifoDetailProduct = p;
 // Default: tampilkan Batch 1 (data batch lebih lengkap daripada agregat produk)
 const allBatches = Array.isArray(p.active_batches) ? p.active_batches : [];
 window._fifoDetailSelectedBatch = allBatches.length > 0 ? 0 : null;
 renderStockFifoDetailBody();
 const overlay = document.getElementById('stock-fifo-detail-overlay');
 overlay.style.display = 'flex';
}

// Klik salah satu batch di "Daftar Batch Aktif" -> data di 6 kotak & progress bar berubah
// mengikuti batch itu. Tampilan tetap sama, cuma isinya yang berganti.
function selectStockFifoBatch(idx) {
 window._fifoDetailSelectedBatch = idx;
 renderStockFifoDetailBody();
}

function renderStockFifoDetailBody() {
 const p = window._fifoDetailProduct;
 if (!p) return;

 const PAL = {
 expired : { bg:'#fff5f5', border:'#fc8181', text:'#c53030', chip:'#fed7d7', chipText:'#9b2c2c', dot:'#e53e3e' },
 merah   : { bg:'#fff5f5', border:'#fc8181', text:'#c53030', chip:'#fed7d7', chipText:'#9b2c2c', dot:'#e53e3e' },
 kuning  : { bg:'#fffbeb', border:'#f6ad55', text:'#975a16', chip:'#feebc8', chipText:'#7b341e', dot:'#ed8936' },
 hijau   : { bg:'#f0fff4', border:'#68d391', text:'#276749', chip:'#c6f6d5', chipText:'#22543d', dot:'#48bb78' },
 };

 const allBatches = Array.isArray(p.active_batches) ? p.active_batches : [];
 const selIdx = window._fifoDetailSelectedBatch;
 const selBatch = (selIdx !== null && allBatches[selIdx]) ? allBatches[selIdx] : null;
 // Fallback batch pertama, dipakai kalau data agregat produk kosong
 const fallbackBatch = allBatches[0] || null;

 // Hitung status — pakai data batch yang dipilih, kalau tidak ada pakai data agregat produk
 const days = selBatch
 ? (selBatch.days_until_expired !== null && selBatch.days_until_expired !== undefined ? parseInt(selBatch.days_until_expired) : null)
 : (p.nearest_expiry_days !== null && p.nearest_expiry_days !== undefined ? parseInt(p.nearest_expiry_days) : null);
 const cat = (p.category || '').toLowerCase();
 let tipe = 'longlife';
 if (cat.includes('fresh')) tipe = 'fresh';
 else if (cat.includes('active')) tipe = 'active';

 const shelf = parseInt(p.shelf_life_days) || 0;
 const base = shelf > 0 ? shelf : { fresh:14, active:365, longlife:730 }[tipe];
 const thr = {
 fresh   : { merah: Math.max(1,Math.round(base*.25)),  kuning: Math.max(3,Math.round(base*.50)) },
 active  : { merah: Math.max(14,Math.round(base*.10)), kuning: Math.max(30,Math.round(base*.20)) },
 longlife: { merah: Math.max(7,Math.round(base*.05)),  kuning: Math.max(14,Math.round(base*.15)) },
 }[tipe];

 let zona = 'hijau';
 if (days === null) zona = 'none';
 else if (days < 0)            zona = 'expired';
 else if (days <= thr.merah)   zona = 'merah';
 else if (days <= thr.kuning)  zona = 'kuning';

 const pal = PAL[zona] || PAL.hijau;

 const LABELS = {
 fresh   : { expired:'Tidak Layak — Segera Buang', merah:'Segera Buang / Jual',   kuning:'Kualitas Menurun',   hijau:'Kualitas Terjaga'  },
 active  : { expired:'Expired — Proses Retur',     merah:'Segera Ajukan Retur',   kuning:'Mendekati Expired',  hijau:'Stok Aktif Aman'   },
 longlife: { expired:'Habis Masa — Cek Fisik',     merah:'Periksa Kondisi Fisik', kuning:'Pantau Stok Lama',   hijau:'Stok Aman'         },
 }[tipe];

 const tipeLabel = { fresh:'Fresh Stock', active:'Active Stock', longlife:'Longlife Stock' };
 const tipeDesc  = {
 fresh   : 'Barang sensitif — buang saat tidak layak',
 active  : 'Kemasan pabrik — retur ke supplier saat expired',
 longlife: 'Barang tahan lama — cek kondisi fisik',
 };

 const statusText = zona === 'expired' ? LABELS.expired
 : days === 0 ? LABELS.merah
 : LABELS[zona];

 const countdownText = days === null ? '—'
 : days < 0  ? `${Math.abs(days)} hari lalu`
 : days === 0 ? 'Hari ini!'
 : `${days} hari lagi`;

 const fmtTgl = d => d ? new Date(d).toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' }) : '—';

 // Tanggal masuk & expired — pakai data batch terpilih, fallback ke agregat/batch pertama kalau kosong
 const expiredDateRaw = selBatch ? selBatch.expired_date
 : (p.expired_date || (fallbackBatch ? fallbackBatch.expired_date : null));

 let entryDateRaw = selBatch ? (selBatch.entry_date || selBatch.created_at) : null;
 if (!entryDateRaw) entryDateRaw = p.entry_date;
 if (!entryDateRaw && fallbackBatch) entryDateRaw = fallbackBatch.entry_date || fallbackBatch.created_at;
 // Kalau tetap tidak ada tanggal masuk sama sekali (batch tidak menyimpan entry_date),
 // hitung mundur dari Tanggal Expired dikurangi Lama Simpan (shelf_life_days) produk.
 if (!entryDateRaw && expiredDateRaw && shelf > 0) {
 const d = new Date(expiredDateRaw);
 d.setDate(d.getDate() - shelf);
 entryDateRaw = d.toISOString();
 }

 const expDateStr   = fmtTgl(expiredDateRaw);
 const entryDateStr = fmtTgl(entryDateRaw);

 // Progress bar "Masa simpan terpakai" — mengikuti batch yang dipilih
 let progressHTML = '';
 if (entryDateRaw && expiredDateRaw) {
 const entry   = new Date(entryDateRaw);
 const expired = new Date(expiredDateRaw);
 const today   = new Date();
 const total   = Math.max(1, Math.ceil((expired - entry) / 86400000));
 const used    = Math.ceil((today - entry) / 86400000);
 const pct     = Math.min(100, Math.max(0, Math.round((used / total) * 100)));
 progressHTML = `
 <div style="margin-top:14px;">
 <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
 <span style="font-size:11px;color:#718096;">Masa simpan terpakai</span>
 <span style="font-size:11px;font-weight:700;color:${pal.text};">${pct}%</span>
 </div>
 <div style="height:7px;border-radius:99px;background:${pal.chip};overflow:hidden;">
 <div style="height:100%;width:${pct}%;background:${pal.dot};border-radius:99px;"></div>
 </div>
 <div style="display:flex;justify-content:space-between;margin-top:3px;">
 <span style="font-size:10px;color:#a0aec0;">Masuk: ${entryDateStr}</span>
 <span style="font-size:10px;color:#a0aec0;">Expired: ${expDateStr}</span>
 </div>
 </div>`;
 }

 // Batch info
 const totalBatch = parseInt(p.total_active_batches || 0);
 const unit = p.unit || 'pcs';
 const stock = parseInt(p.stock || 0);

 const TIPE_ACTION = {
 expired : { fresh:'Keluarkan dari rak & buang segera',        active:'Hubungi supplier, proses retur',       longlife:'Cek fisik, putuskan jual/buang' },
 merah   : { fresh:'Jual hari ini atau buang',                 active:'Siapkan dokumen retur ke supplier',    longlife:'Periksa fisik, beri diskon jual' },
 kuning  : { fresh:'Prioritaskan penjualan segera',            active:'Pantau & siapkan proses retur',        longlife:'Monitor aktif, tingkatkan promosi' },
 hijau   : { fresh:'Kondisi baik, jaga rotasi FIFO',          active:'Stok normal, jalankan FIFO',           longlife:'Aman, pantau secara rutin' },
 };
 const action = (TIPE_ACTION[zona] || TIPE_ACTION.hijau)[tipe] || '';

 let batchHTML = '';
 if (allBatches.length > 0) {
 const fmtShort = d => d ? new Date(d).toLocaleDateString('id-ID',{day:'2-digit',month:'short',year:'numeric'}) : '—';
 const bRows = allBatches.slice(0,5).map((b,i) => {
 const bd = b.days_until_expired !== null && b.days_until_expired !== undefined ? parseInt(b.days_until_expired) : null;
 const bs = bd===null?'none': bd<0?'expired': bd<=7?'merah': bd<=30?'kuning':'hijau';
 const BC = {expired:'#fed7d7',merah:'#fed7d7',kuning:'#feebc8',hijau:'#c6f6d5',none:'#edf2f7'};
 const BT = {expired:'#9b2c2c',merah:'#9b2c2c',kuning:'#7b341e',hijau:'#22543d',none:'#718096'};
 const bdStr = bd===null?'—': bd<0?`${Math.abs(bd)}h lalu`: bd===0?'Hari ini':`${bd}h lagi`;
 const isSelected = selIdx === i;
 return `<div onclick="selectStockFifoBatch(${i})"
 style="display:flex;align-items:center;gap:8px;cursor:pointer;
 padding:7px 9px;border-radius:8px;
 background:${isSelected ? pal.bg : '#f7fafc'};
 border:1px solid ${isSelected ? pal.border : '#e2e8f0'};">
 <div style="font-size:10px;font-weight:700;color:#a0aec0;min-width:18px;text-align:center;">
 ${String(i+1).padStart(2,'0')}
 </div>
 <div style="flex:1;min-width:0;">
 <div style="font-size:11px;font-weight:600;color:#2d3748;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
 ${b.batch_code || 'Batch '+(i+1)}
 </div>
 <div style="font-size:10px;color:#718096;">Exp: ${fmtShort(b.expired_date)}</div>
 </div>
 <div style="text-align:right;flex-shrink:0;">
 <div style="font-size:11px;font-weight:700;color:#2d3748;">${parseInt(b.quantity_remaining||0)} ${unit}</div>
 <div style="font-size:10px;padding:1px 6px;border-radius:10px;margin-top:1px;
 background:${BC[bs]};color:${BT[bs]};font-weight:600;">${bdStr}</div>
 </div>
 </div>`;
 }).join('');
 const moreNote = allBatches.length > 5
 ? `<div style="font-size:10px;color:#a0aec0;text-align:center;padding-top:4px;">+${allBatches.length-5} batch lainnya</div>` : '';
 batchHTML = `
 <div style="margin-top:12px;">
 <div style="font-size:11px;font-weight:700;color:#4a5568;margin-bottom:6px;
 display:flex;align-items:center;gap:6px;">
 Daftar Batch Aktif
 <span style="background:#e2e8f0;color:#718096;font-size:10px;
 padding:1px 7px;border-radius:10px;font-weight:600;">${totalBatch} batch</span>
 </div>
 <div style="display:flex;flex-direction:column;gap:4px;">${bRows}</div>
 ${moreNote}
 </div>`;
 } else if (totalBatch === 0 && p.expired_date) {
 batchHTML = `<div style="margin-top:10px;font-size:11px;color:#a0aec0;text-align:center;
 padding:10px;background:#f7fafc;border-radius:8px;">Belum ada batch tercatat</div>`;
 }

 document.getElementById('stock-fifo-detail-content').innerHTML = `
 <!-- Status header -->
 <div style="background:${pal.bg};border:1.5px solid ${pal.border};
 border-radius:10px;padding:12px 14px;margin-bottom:12px;">
 <div style="display:flex;align-items:center;gap:8px;">
 <span style="width:10px;height:10px;border-radius:50%;flex-shrink:0;
 background:${pal.dot};box-shadow:0 0 0 4px ${pal.chip};"></span>
 <span style="font-size:13px;font-weight:700;color:${pal.text};flex:1;">${statusText}</span>
 <span style="font-size:11px;font-weight:700;
 background:${pal.chip};color:${pal.chipText};
 padding:3px 10px;border-radius:20px;white-space:nowrap;">${countdownText}</span>
 </div>
 <div style="margin-top:8px;font-size:11px;color:${pal.text};
 background:${pal.chip};border-radius:6px;padding:5px 8px;">
 Tindakan: ${action}
 </div>
 </div>

 <!-- Nama & kategori -->
 <div style="margin-bottom:10px;">
 <div style="font-size:14px;font-weight:700;color:#1a202c;">${p.name || '—'}</div>
 <div style="display:flex;align-items:center;gap:6px;margin-top:3px;">
 <span style="font-size:10px;font-weight:600;background:${pal.chip};color:${pal.chipText};
 padding:2px 8px;border-radius:10px;">${tipeLabel[tipe]}</span>
 <span style="font-size:10px;color:#718096;">${tipeDesc[tipe]}</span>
 </div>
 </div>

 <!-- Grid info -->
 <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-bottom:4px;">
 <div style="background:#f7fafc;border-radius:8px;padding:8px 10px;">
 <div style="font-size:9px;color:#a0aec0;font-weight:600;text-transform:uppercase;
 letter-spacing:.5px;margin-bottom:3px;">Tanggal Masuk</div>
 <div style="font-size:12px;font-weight:700;color:#2d3748;">${entryDateStr}</div>
 </div>
 <div style="background:#f7fafc;border-radius:8px;padding:8px 10px;">
 <div style="font-size:9px;color:#a0aec0;font-weight:600;text-transform:uppercase;
 letter-spacing:.5px;margin-bottom:3px;">Tanggal Expired</div>
 <div style="font-size:12px;font-weight:700;color:${pal.text};">${expDateStr}</div>
 </div>
 <div style="background:#f7fafc;border-radius:8px;padding:8px 10px;">
 <div style="font-size:9px;color:#a0aec0;font-weight:600;text-transform:uppercase;
 letter-spacing:.5px;margin-bottom:3px;">Lama Simpan</div>
 <div style="font-size:12px;font-weight:700;color:#2d3748;">${selBatch && entryDateRaw && expiredDateRaw
 ? Math.max(1, Math.ceil((new Date(expiredDateRaw) - new Date(entryDateRaw)) / 86400000)) + ' hari'
 : (p.shelf_life_days ? p.shelf_life_days+' hari' : '—')}</div>
 </div>
 <div style="background:${pal.bg};border:1px solid ${pal.border};border-radius:8px;padding:8px 10px;">
 <div style="font-size:9px;color:${pal.text};font-weight:600;text-transform:uppercase;
 letter-spacing:.5px;margin-bottom:3px;">Sisa Masa</div>
 <div style="font-size:12px;font-weight:700;color:${pal.text};">${countdownText}</div>
 </div>
 <div style="background:#f7fafc;border-radius:8px;padding:8px 10px;">
 <div style="font-size:9px;color:#a0aec0;font-weight:600;text-transform:uppercase;
 letter-spacing:.5px;margin-bottom:3px;">Total Stok</div>
 <div style="font-size:12px;font-weight:700;color:#2d3748;">${selBatch ? parseInt(selBatch.quantity_remaining||0) : stock} ${unit}</div>
 </div>
 <div style="background:#f7fafc;border-radius:8px;padding:8px 10px;">
 <div style="font-size:9px;color:#a0aec0;font-weight:600;text-transform:uppercase;
 letter-spacing:.5px;margin-bottom:3px;">Jumlah Batch</div>
 <div style="font-size:12px;font-weight:700;color:#2d3748;">${totalBatch > 0 ? totalBatch+' batch aktif' : '—'}</div>
 </div>
 </div>

 ${progressHTML}
 ${batchHTML}

 <button onclick="closeStockFifoDetail()"
 style="margin-top:14px;width:100%;padding:9px;border:none;border-radius:8px;
 background:${pal.chip};color:${pal.text};font-weight:700;font-size:13px;
 cursor:pointer;letter-spacing:.3px;">
 Tutup
 </button>`;
}

function closeStockFifoDetail() {
 const overlay = document.getElementById('stock-fifo-detail-overlay');
 if (overlay) overlay.style.display = 'none';
 window._fifoDetailProduct = null;
 window._fifoDetailSelectedBatch = null;
}


// FILL DROPDOWN


// FILL DROPDOWN PRODUK (untuk modal penyesuaian)
function fillProductDropdown(products) {
 const sel = document.getElementById('sesuai-product');
 if (!sel) return;
 const cur = sel.value;
 sel.innerHTML = '<option value="">-- Pilih Produk --</option>';
 products.forEach(p => {
 const opt = document.createElement('option');
 opt.value = p.id;
 opt.textContent = `${p.name} (${p.barcode || '-'}) — Stok: ${p.stock} ${p.unit || 'pcs'}`;
 opt.dataset.stock = p.stock || 0;
 opt.dataset.unit = p.unit || 'pcs';
 opt.dataset.batchCount = p.expiring_batches_count || 0;
 opt.dataset.nearDays = p.nearest_expiry_days ?? '';
 opt.dataset.nearDate = p.nearest_expiry_date || '';
 opt.dataset.nearBatchQty = p.nearest_batch_qty || 0;
 opt.dataset.totalBatches = p.total_active_batches || 0;
 sel.appendChild(opt);
 });
 if (cur) sel.value = cur; // pertahankan pilihan kalau refresh
}


// FILTER + RENDER TABLE
function applyFiltersAndRender() {
 const search = (document.getElementById('search-stock')?.value || '').toLowerCase();
 const filter = document.getElementById('stock-filter')?.value || 'all';

 let list = [...allProducts];
 if (search) {
 list = list.filter(p =>
 (p.name || '').toLowerCase().includes(search) ||
 (p.barcode || '').toLowerCase().includes(search) ||
 (p.category || '').toLowerCase().includes(search)
 );
 }
 if (filter === 'low') list = list.filter(p => p.stock_status?.status === 'low_stock');
 if (filter === 'out') list = list.filter(p => p.stock_status?.status === 'out_of_stock');
 if (filter === 'normal') list = list.filter(p => p.stock_status?.status === 'normal');
 if (filter === 'expiring') list = list.filter(p => {
     const d = p.nearest_expiry_days !== null && p.nearest_expiry_days !== undefined
         ? parseInt(p.nearest_expiry_days) : null;
     return d !== null && d >= 0 && parseInt(p.expiring_batches_count) > 0;
 });
 if (filter === 'expired') list = list.filter(p => {
     const d = p.nearest_expiry_days !== null && p.nearest_expiry_days !== undefined
         ? parseInt(p.nearest_expiry_days) : null;
     return d !== null && d < 0;
 });

 // ── Sorting prioritas: Expired → Kritis (merah) → Peringatan (kuning) → Aman (hijau) → Belum diset ──
 function getBatchZonaPriority(p) {
     const d = p.nearest_expiry_days !== null && p.nearest_expiry_days !== undefined
         ? parseInt(p.nearest_expiry_days) : null;
     if (d === null || isNaN(d)) return 4; // belum diset
     if (d < 0) return 0;                  // expired
     // Hitung threshold sesuai tipe produk (sama dengan resolveStatus di buildFifoBadge)
     const cat = (p.category || '').toLowerCase();
     let tipe = 'longlife';
     if (cat.includes('fresh'))       tipe = 'fresh';
     else if (cat.includes('active')) tipe = 'active';
     const shelf = parseInt(p.shelf_life_days) || 0;
     const base  = shelf > 0 ? shelf : { fresh:14, active:365, longlife:730 }[tipe];
     const thr = {
         fresh   : { merah: Math.max(1,  Math.round(base*0.25)), kuning: Math.max(3,  Math.round(base*0.50)) },
         active  : { merah: Math.max(14, Math.round(base*0.10)), kuning: Math.max(30, Math.round(base*0.20)) },
         longlife: { merah: Math.max(7,  Math.round(base*0.05)), kuning: Math.max(14, Math.round(base*0.15)) },
     }[tipe];
     if (d <= thr.merah)  return 1; // kritis
     if (d <= thr.kuning) return 2; // peringatan
     return 3;                       // aman
 }

 list.sort((a, b) => {
     const pa = getBatchZonaPriority(a);
     const pb = getBatchZonaPriority(b);
     if (pa !== pb) return pa - pb;
     // Dalam zona sama: yang hari-nya paling sedikit duluan
     const da = a.nearest_expiry_days !== null ? parseInt(a.nearest_expiry_days) : 9999;
     const db = b.nearest_expiry_days !== null ? parseInt(b.nearest_expiry_days) : 9999;
     return da - db;
 });

 renderTable(list);
}

function renderTable(products) {
 const tbody = document.getElementById('stock-tbody');
 tbody.innerHTML = '';

 if (!products.length) {
 tbody.innerHTML = `<tr><td colspan="12" style="text-align:center;padding:40px;color:#718096;">
 <i class="fas fa-box-open" style="font-size:26px;display:block;margin-bottom:8px;"></i>Tidak ada produk ditemukan.
 </td></tr>`;
 return;
 }

 products.forEach(p => {
 const tr = document.createElement('tr');
 const sv = parseFloat(p.purchase_price || 0) * parseInt(p.stock || 0);
 const st = p.stock_status || { class:'normal-stock', label:'Normal', color:'#48bb78' };
 const fifoBadgeHtml = buildFifoBadge(p);

 tr.innerHTML = `
 <td style="text-align:center;padding:6px;">${buildStockFotoCell(p)}</td>
 <td><strong>${esc(p.barcode || '-')}</strong></td>
 <td>${esc(p.name || '-')}</td>
 <td>${esc(p.category || '-')}</td>
 <td>${buildStockTipeBadge(p.product_type)}</td>
 <td class="${st.class}" style="font-weight:700;">${p.stock || 0} ${esc(p.unit || 'pcs')}</td>
 <td>${p.min_stock || 0}</td>
 <td><span class="status-badge" style="background:${st.color};">${st.label}</span></td>
 <td>Rp ${parseInt(p.purchase_price||0).toLocaleString('id-ID')}</td>
 <td>Rp ${Math.round(sv).toLocaleString('id-ID')}</td>
 <td>${fifoBadgeHtml}</td>
 <td class="col-action">
 <div class="act-btns">
 <button class="btn-sesuai" data-action="sesuai" data-id="${p.id}">
 <i class="fas fa-sliders-h"></i> Sesuai
 </button>
 <button class="btn-riwayat" data-action="riwayat" data-id="${p.id}">
 <i class="fas fa-history"></i> Riwayat
 </button>
 </div>
 </td>`;
 tbody.appendChild(tr);
 });

 tbody.removeEventListener('click', handleTableClick);
 tbody.addEventListener('click', handleTableClick);
}

function handleTableClick(e) {
 const btn = e.target.closest('button[data-action]');
 if (!btn) return;
 const id = parseInt(btn.dataset.id);
 const action = btn.dataset.action;
 if (action === 'sesuai') openSesuaiForProduct(id);
 if (action === 'riwayat') viewRiwayat(id);
}

// Badge tipe produk di tabel stok
function buildStockTipeBadge(tipe) {
    if (!tipe) return `<span style="font-size:11px;color:#a0aec0;">—</span>`;
    const t = String(tipe).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    return `<span style="display:inline-block;padding:2px 8px;border-radius:10px;font-size:11px;
                font-weight:600;background:#e9f5ff;color:#2b6cb0;border:1px solid #bee3f8;
                white-space:nowrap;">${t}</span>`;
}

// Foto thumbnail di tabel stok 
function buildStockFotoCell(p) {
 if (!p.photo_url) {
 return `<div style="width:44px;height:44px;border-radius:8px;background:#f0f4f8;
 display:flex;align-items:center;justify-content:center;
 margin:auto;color:#cbd5e0;font-size:18px;">
 <i class='fas fa-image'></i>
 </div>`;
 }
 const url = p.photo_url.replace(/'/g, "\\'");
 const name = (p.name || '').replace(/'/g, "\\'");
 return `<img src="${p.photo_url.replace(/"/g,'&quot;')}" alt=""
 style="width:44px;height:44px;object-fit:cover;border-radius:8px;
 cursor:pointer;border:2px solid #e2e8f0;display:block;margin:auto;"
 title="Lihat foto: ${p.name || ''}"
 onclick="stockPreviewPhoto('${url}','${name}')"
 onerror="this.outerHTML='<div style=\'width:44px;height:44px;border-radius:8px;background:#fff5f5;display:flex;align-items:center;justify-content:center;margin:auto;color:#fc8181;font-size:16px;\'><i class=\'fas fa-image\'></i></div>'"
 >`;
}

function stockPreviewPhoto(url, name) {
 let ov = document.getElementById('_stock_photo_ov');
 if (!ov) {
 ov = document.createElement('div');
 ov.id = '_stock_photo_ov';
 ov.style.cssText = 'position:fixed;inset:0;background:rgba(0,0,0,.82);z-index:99999;display:flex;align-items:center;justify-content:center;cursor:zoom-out;';
 ov.innerHTML = `<div style="text-align:center;pointer-events:none;">
 <img id="_stock_photo_img" style="max-width:88vw;max-height:78vh;border-radius:14px;box-shadow:0 8px 40px rgba(0,0,0,.6);">
 <div id="_stock_photo_name" style="color:#fff;margin-top:12px;font-size:16px;font-weight:700;"></div>
 <div style="color:#a0aec0;margin-top:4px;font-size:12px;">Klik di mana saja untuk tutup</div>
 </div>`;
 ov.addEventListener('click', () => ov.remove());
 document.body.appendChild(ov);
 }
 document.getElementById('_stock_photo_img').src = url;
 document.getElementById('_stock_photo_name').textContent = name;
 ov.style.display = 'flex';
}


// FIFO 
function buildFifoBadge(p) {
 const days = p.nearest_expiry_days !== undefined && p.nearest_expiry_days !== null
 ? parseInt(p.nearest_expiry_days) : null;
 const expDate = p.nearest_expiry_date || null;
 const batchCode = p.nearest_batch_code || null;
 const batchQty = parseInt(p.nearest_batch_qty || 0);
 const totalBatch = parseInt(p.total_active_batches || 0);
 const allBatches = Array.isArray(p.active_batches) ? p.active_batches : [];
 const unit = p.unit || 'pcs';

 // Helpers 
 // Profil tipe produk — 3 kelompok grosir sembako (sinkron dengan product.js)
 function getStockExpiryProfile(prod) {
 const shelf = parseInt(prod.shelf_life_days) || 0;
 const cat = (prod.category || '').toLowerCase();

 // Deteksi dari nilai kategori langsung (Fresh Stock / Active Stock / Longlife Stock)
 let tipe = 'longlife';
 if (cat.includes('fresh'))    tipe = 'fresh';
 else if (cat.includes('active')) tipe = 'active';

 const defaultShelf = { fresh: 14, active: 365, longlife: 730 }[tipe];
 const base = shelf > 0 ? shelf : defaultShelf;

 return {
 tipe,
 thresholds: {
 fresh   : { merah: Math.max(1,  Math.round(base * 0.25)), kuning: Math.max(3,  Math.round(base * 0.50)) },
 active  : { merah: Math.max(14, Math.round(base * 0.10)), kuning: Math.max(30, Math.round(base * 0.20)) },
 longlife: { merah: Math.max(7,  Math.round(base * 0.05)), kuning: Math.max(14, Math.round(base * 0.15)) },
 }[tipe]
 };
 }

 function resolveStatus(d, prod) {
 if (d === null || isNaN(d)) return 'none';
 if (d < 0) return 'expired';
 const { thresholds } = getStockExpiryProfile(prod || p);
 if (d <= thresholds.merah) return 'merah';
 if (d <= thresholds.kuning) return 'kuning';
 return 'hijau';
 }

 // Label per tipe
 const _tipe = getStockExpiryProfile(p).tipe; // 'fresh' | 'active' | 'longlife'
 const LABEL_MAP = {
 fresh   : { expired:'Tidak Layak — Segera Buang', merah:'Segera Buang / Jual',  kuning:'Kualitas Menurun',   hijau:'Kualitas Terjaga',      none:'Belum diset' },
 active  : { expired:'Expired — Proses Retur',     merah:'Segera Ajukan Retur',  kuning:'Mendekati Expired',  hijau:'Stok Aktif Aman',       none:'Belum diset' },
 longlife: { expired:'Habis Masa — Cek Fisik',     merah:'Periksa Kondisi Fisik',kuning:'Pantau Stok Lama',   hijau:'Stok Aman',             none:'Belum diset' },
 };
 const LABELS = LABEL_MAP[_tipe] || LABEL_MAP.longlife;
 const PAL = {
 expired : { bg:'#fff5f5', border:'#fc8181', text:'#c53030', chip:'#fed7d7', chipText:'#9b2c2c', dot:'#e53e3e' },
 merah   : { bg:'#fff5f5', border:'#fc8181', text:'#c53030', chip:'#fed7d7', chipText:'#9b2c2c', dot:'#e53e3e' },
 kuning  : { bg:'#fffff0', border:'#f6ad55', text:'#975a16', chip:'#feebc8', chipText:'#7b341e', dot:'#ed8936' },
 hijau   : { bg:'#f0fff4', border:'#68d391', text:'#276749', chip:'#c6f6d5', chipText:'#22543d', dot:'#48bb78' },
 none    : { bg:'#f7fafc', border:'#cbd5e0', text:'#a0aec0', chip:'#edf2f7', chipText:'#718096', dot:'#cbd5e0' },
 };

 function countdown(d) {
 if (d === null || isNaN(d)) return 'Belum diset';
 if (d < 0) return `${Math.abs(d)} hari lalu`;
 if (d === 0) return 'Hari ini!';
 return `${d} hari lagi`;
 }
 function fmtD(dateStr) {
 if (!dateStr) return '—';
 return new Date(dateStr).toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' });
 }

 // Tidak ada data sama sekali 
 const effectiveDate = expDate || p.expired_date || null;
 if (totalBatch === 0 && !effectiveDate) {
 return `<div style="display:inline-flex;align-items:center;gap:6px;
 padding:5px 10px;border-radius:20px;
 background:#f7fafc;border:1px dashed #cbd5e0;">
 <span style="width:7px;height:7px;border-radius:50%;background:#cbd5e0;flex-shrink:0;"></span>
 <span style="font-size:11px;color:#a0aec0;font-weight:500;">Belum diset</span>
 </div>`;
 }

 const status = resolveStatus(days, p);
 const pal = PAL[status];

 // Badge compact — diklik buka modal detail
 const pillDays = days === null || isNaN(days) ? '—'
 : days < 0  ? `${Math.abs(days)}h lalu`
 : days === 0 ? 'Hari ini!'
 : `${days} hr`;

 const expiredExtraStyle = status === 'expired'
     ? 'background:#1a202c;border-color:#e53e3e;'
     : '';
 const textColor = status === 'expired' ? '#fc8181' : pal.text;

 return `<div onclick="openStockFifoDetail(${p.id})"
 title="Klik untuk detail lengkap"
 style="display:inline-flex;align-items:center;gap:6px;
 padding:5px 10px 5px 7px;border-radius:8px;
 background:${pal.bg};border:1.5px solid ${pal.border};
 cursor:pointer;user-select:none;
 box-shadow:0 1px 3px rgba(0,0,0,.06);
 transition:box-shadow .15s,opacity .15s;${expiredExtraStyle}"
 onmouseenter="this.style.boxShadow='0 3px 8px rgba(0,0,0,.12)'"
 onmouseleave="this.style.boxShadow='0 1px 3px rgba(0,0,0,.06)'">
 <span style="width:8px;height:8px;border-radius:50%;flex-shrink:0;
 background:${pal.dot};box-shadow:0 0 0 2px ${pal.chip};"></span>
 <div style="line-height:1.2;">
 <div style="font-size:10px;font-weight:700;color:${textColor};white-space:nowrap;">
 ${status === 'expired' ? '⚫ ' : ''}${LABELS[status]}
 </div>
 <div style="font-size:10px;color:${textColor};opacity:.85;white-space:nowrap;">
 ${pillDays}
 </div>
 </div>
 </div>`;
}


// PENYESUAIAN 
function openSesuaiForProduct(productId) {
 // Reset form dulu
 document.getElementById('form-penyesuaian').reset();
 document.getElementById('cs-box').style.display = 'none';
 document.getElementById('fifo-batch-section').style.display = 'none';
 document.getElementById('fifo-note-out').style.display = 'none';
 document.getElementById('cs-batch-info').innerHTML = '';

 // Set produk terpilih
 const sel = document.getElementById('sesuai-product');
 sel.value = productId;

 // Trigger onProductChange
 const opt = sel.options[sel.selectedIndex];
 if (opt?.value) {
 document.getElementById('cs-val').textContent = opt.dataset.stock || 0;
 document.getElementById('cs-unit').textContent = opt.dataset.unit || 'pcs';
 document.getElementById('cs-box').style.display = 'block';

 const batchCount = parseInt(opt.dataset.batchCount || 0);
 const totalBatches = parseInt(opt.dataset.totalBatches || 0);
 const nearDays = opt.dataset.nearDays;
 const nearDate = opt.dataset.nearDate;
 const nearBatchQty = parseInt(opt.dataset.nearBatchQty || 0);
 const unit = opt.dataset.unit || 'pcs';

 if (totalBatches > 0) {
 const days = nearDays !== '' ? parseInt(nearDays) : null;
 let color = '#718096';
 let icon = 'ℹ';
 let urgency = '';

 if (days !== null) {
 if (days < 0) { color = '#c53030'; icon = ''; urgency = 'EXPIRED!'; }
 else if (days === 0) { color = '#c53030'; icon = ''; urgency = 'Expired hari ini!'; }
 else if (days <= 7) { color = '#c05621'; icon = ''; urgency = `${days} hari lagi`; }
 else if (days <= 30) { color = '#b7791f'; icon = ''; urgency = `${days} hari lagi`; }
 else { color = '#276749'; icon = ''; urgency = `${days} hari lagi`; }
 }

 const dateStr = nearDate
 ? ' · ' + new Date(nearDate).toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' })
 : '';

 let batchInfo = `| <span style="color:${color};font-weight:600;">
 ${icon} Batch terlama: ${urgency}${dateStr}
 — Sisa <strong>${nearBatchQty} ${unit}</strong>
 </span>`;

 if (totalBatches > 1) {
 batchInfo += ` <span style="color:#805ad5;font-size:11px;">(total ${totalBatches} batch aktif)</span>`;
 }
 if (batchCount > 0) {
 batchInfo += ` <span style="color:#c53030;font-size:11px;font-weight:700;"> ${batchCount} batch perlu perhatian!</span>`;
 }

 document.getElementById('cs-batch-info').innerHTML = batchInfo;
 } else {
 document.getElementById('cs-batch-info').innerHTML = '';
 }
 }

 openModal('modal-penyesuaian');
 setTimeout(() => document.getElementById('sesuai-type').focus(), 120);
}


// SAVE PENYESUAIAN
async function savePenyesuaian() {
 const productId = document.getElementById('sesuai-product').value;
 const type = document.getElementById('sesuai-type').value;
 const quantity = parseInt(document.getElementById('sesuai-quantity').value);
 const desc = document.getElementById('sesuai-description').value.trim();

 // FIFO batch data (hanya kalau IN)
 const entryDate = document.getElementById('batch-entry-date').value || null;
 const expDate = document.getElementById('batch-expired-date').value || null;
 const shelfLife = parseInt(document.getElementById('batch-shelf-life').value) || null;

 if (!productId) { alert('Pilih produk terlebih dahulu!'); return; }
 if (!type) { alert('Pilih tipe penyesuaian!'); return; }
 if (!quantity || quantity < 1) { alert('Jumlah harus lebih dari 0!'); return; }

 const btn = document.getElementById('btn-simpan-sesuai');
 btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

 try {
 const payload = {
 product_id : parseInt(productId),
 type,
 quantity,
 description : desc || (type === 'in' ? 'Stok masuk' : type === 'out' ? 'Stok keluar' : 'Koreksi stok opname')
 };

 // Tambahkan FIFO info hanya untuk stok masuk
 if (type === 'in') {
 payload.entry_date = entryDate || new Date().toISOString().split('T')[0];
 payload.expired_date = expDate;
 payload.shelf_life_days = shelfLife;
 }

 const res = await fetch('backend/api/stock_mutation.php', {
 method : 'POST',
 headers: { 'Content-Type': 'application/json' },
 body : JSON.stringify(payload)
 });
 const result = await res.json();

 if (result.success) {
 const typeLabel = type === 'in' ? 'ditambahkan' : type === 'out' ? 'dikurangi' : 'dikoreksi';
 let msg = ` Stok berhasil ${typeLabel}!\nStok lama: ${result.old_stock} → Stok baru: ${result.new_stock}`;
 if (type === 'in' && expDate) {
 msg += `\n\nBatch baru dibuat dengan expired: ${fmtDate(expDate)}`;
 if (result.fifo_note) msg += `\n${result.fifo_note}`;
 }
 alert(msg);
 closeModal('modal-penyesuaian');
 await loadStockData();
 } else {
 alert(' ' + (result.message || 'Gagal menyimpan'));
 }
 } catch (err) {
 alert(' Error: ' + err.message);
 } finally {
 btn.disabled = false; btn.innerHTML = '<i class="fas fa-save"></i> Simpan Penyesuaian';
 }
}


// RIWAYAT STOK
async function viewRiwayat(productId) {
 openModal('modal-riwayat');
 document.getElementById('history-items').innerHTML =
 `<tr><td colspan="8" style="text-align:center;padding:40px;color:#718096;"><i class="fas fa-spinner fa-spin"></i> Memuat...</td></tr>`;
 document.getElementById('riwayat-filter-box').style.display = 'none';
 document.getElementById('riwayat-fifo-area').style.display = 'none';

 try {
 const res = await fetch(`backend/api/stock.php?product_id=${productId}&_=${Date.now()}`);
 const data = await res.json();
 if (!data.success) throw new Error(data.message);

 const { product, history = [], batches = [] } = data;
 currentHistory = { product, history, batches };
 historyFull = [...history];

 document.getElementById('riwayat-title').textContent = `Riwayat Stok: ${product.name}`;

 // Hitung total sisa stok dari semua batch aktif
 const totalBatchRemaining = batches.reduce((s, b) => s + parseInt(b.quantity_remaining || 0), 0);
 const productStock = parseInt(product.stock || 0);
 const stockMismatch = totalBatchRemaining !== productStock;

 // Info produk header
 let mismatchBanner = '';
 if (stockMismatch && batches.length > 0) {
 mismatchBanner = `
 <div style="background:#fff5f5;border:1px solid #fc8181;border-radius:7px;padding:8px 12px;margin-bottom:10px;font-size:12px;color:#9b2c2c;display:flex;align-items:center;gap:8px;">
 <i class="fas fa-sync-alt"></i>
 <span>
 <strong>Sinkronisasi otomatis:</strong>
 Stok produk (${productStock} ${product.unit||'pcs'}) tidak sinkron dengan total batch (${totalBatchRemaining} ${product.unit||'pcs'}).
 Sistem telah menyesuaikan batch mengikuti stok aktual.
 </span>
 </div>`;
 }

 document.getElementById('riwayat-prod-info').innerHTML = mismatchBanner + `
 <div class="prod-info-grid">
 ${product.photo_url ? `<div style="grid-column:1/-1;margin-bottom:6px;">
 <img src="${product.photo_url.replace(/"/g,'&quot;')}" alt="${esc(product.name)}"
 style="width:64px;height:64px;object-fit:cover;border-radius:10px;
 border:2px solid #e2e8f0;cursor:pointer;"
 onclick="stockPreviewPhoto('${(product.photo_url||'').replace(/'/g,"\\'")}','${esc(product.name).replace(/'/g,"\\'")}')">
 </div>` : ''}
 <div><strong>Barcode</strong>${esc(product.barcode || '-')}</div>
 <div><strong>Kategori</strong>${esc(product.category || '-')}</div>
 <div><strong>Stok Saat Ini</strong><span style="color:${productStock<=0?'#f56565':productStock<=product.min_stock?'#ed8936':'#48bb78'};font-weight:700;">${productStock} ${product.unit || 'pcs'}</span></div>
 <div><strong>Stok Minimum</strong>${product.min_stock || 0} ${product.unit || 'pcs'}</div>
 <div><strong>Total Masuk (all)</strong><span style="color:#48bb78;font-weight:700;">${data.total_in || 0} ${product.unit || 'pcs'}</span></div>
 <div><strong>Total Keluar (all)</strong><span style="color:#f56565;font-weight:700;">${data.total_out || 0} ${product.unit || 'pcs'}</span></div>
 </div>`;

 // Tabel batch FIFO — tampilkan jika ada batch (aktif atau depleted)
 if (batches.length > 0) {
 document.getElementById('riwayat-fifo-area').style.display = 'block';
 renderBatchTable(batches, product.unit || 'pcs', productStock);
 } else if (productStock === 0) {
 // Stok habis, tidak ada batch → tampilkan info
 document.getElementById('riwayat-fifo-area').style.display = 'block';
 document.getElementById('batch-table-wrap').innerHTML = `
 <div style="padding:14px 16px;background:#f0fff4;border-radius:7px;font-size:13px;color:#276749;text-align:center;">
 <i class="fas fa-check-circle"></i> Semua batch telah habis terjual. Tambah stok baru via Penyesuaian → Stok Masuk.
 </div>`;
 }

 // Filter bulan
 buildMonthFilter(history);

 // Default: tampilkan bulan ini
 const now = new Date();
 const cur = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}`;
 const sel = document.getElementById('riwayat-month');
 if (sel) {
 // Kalau bulan ini ada di option
 const hasCurrentMonth = [...sel.options].some(o => o.value === cur);
 sel.value = hasCurrentMonth ? cur : 'all';
 }
 filterRiwayat();

 } catch (err) {
 document.getElementById('history-items').innerHTML =
 `<tr><td colspan="8" style="text-align:center;color:#e53e3e;padding:30px;">${esc(err.message)}</td></tr>`;
 }
}

/* Render tabel antrian batch FIFO */
function renderBatchTable(batches, unit, productStock) {
 const wrap = document.getElementById('batch-table-wrap');

 // Pisahkan batch aktif dan depleted
 const activeBatches = batches.filter(b => b.status === 'active' && parseInt(b.quantity_remaining) > 0);
 const depletedBatches = batches.filter(b => b.status === 'depleted' || parseInt(b.quantity_remaining) === 0);

 const renderRow = (b, i, isActive) => {
 const fifoClass = !isActive ? 'fb-none' : ({
 expired : 'fb-expired',
 expires_today : 'fb-critical',
 expiring_soon : 'fb-warning',
 ok : 'fb-good'
 }[b.expiry_status] || 'fb-none');

 const fifoIcon = !isActive ? '' : ({
 expired:'', expires_today:'', expiring_soon:'', ok:''
 }[b.expiry_status] || '—');

 const days = parseInt(b.days_until_expired);
 const daysLabel = !isActive ? 'Habis'
 : isNaN(days) || b.days_until_expired === null ? '—'
 : days < 0 ? `EXPIRED (${Math.abs(days)}h lalu)`
 : days === 0 ? 'Hari ini!'
 : `${days} hari lagi`;

 const priColor = !isActive ? '#a0aec0' : i === 0 ? '#e53e3e' : i === 1 ? '#ed8936' : '#667eea';
 const rowStyle = !isActive ? 'opacity:0.55;' : '';
 const qtyColor = !isActive ? '#a0aec0' : parseInt(b.quantity_remaining) > 0 ? '#276749' : '#e53e3e';

 // Progress bar sisa stok
 const qtyIn = parseInt(b.quantity_in || 0);
 const qtyRem = parseInt(b.quantity_remaining || 0);
 const pct = qtyIn > 0 ? Math.round((qtyRem / qtyIn) * 100) : 0;
 const barColor = pct === 0 ? '#e2e8f0' : pct < 30 ? '#e53e3e' : pct < 60 ? '#ed8936' : '#48bb78';
 const progressBar = `<div style="width:50px;height:4px;background:#e2e8f0;border-radius:2px;display:inline-block;vertical-align:middle;margin-left:5px;overflow:hidden;">
 <div style="width:${pct}%;height:100%;background:${barColor};border-radius:2px;"></div></div>`;

 const urutan = !isActive
 ? '<span style="color:#a0aec0;font-size:11px;">Habis terjual</span>'
 : i === 0 ? '<strong style="color:#e53e3e;font-size:11px;">← Dijual duluan</strong>' : '';

 return `<tr style="${rowStyle}">
 <td><span class="batch-priority" style="background:${priColor};">${isActive ? '#'+(i+1) : ''}</span></td>
 <td style="font-weight:600;font-size:11px;">${esc(b.batch_code || '-')}</td>
 <td style="font-weight:700;color:${qtyColor};">${qtyRem} / ${qtyIn} ${unit} ${progressBar}</td>
 <td style="font-size:11px;">${b.expired_date || '—'}</td>
 <td><span class="fifo-badge ${fifoClass}" style="font-size:10px;">${fifoIcon} ${daysLabel}</span></td>
 <td style="font-size:11px;color:#718096;">${fmtDate(b.entry_date || b.created_at)}</td>
 <td>${urutan}</td>
 </tr>`;
 };

 let tbody = '';

 if (activeBatches.length > 0) {
 tbody += activeBatches.map((b, i) => renderRow(b, i, true)).join('');
 } else {
 tbody += `<tr><td colspan="7" style="text-align:center;padding:10px;color:#a0aec0;font-size:12px;font-style:italic;">
 Tidak ada batch aktif — stok habis
 </td></tr>`;
 }

 if (depletedBatches.length > 0) {
 tbody += `<tr><td colspan="7" style="padding:6px 11px;background:#f7fafc;font-size:10px;font-weight:700;color:#718096;text-transform:uppercase;letter-spacing:.04em;">
 Batch sudah habis terjual (${depletedBatches.length})
 </td></tr>`;
 tbody += depletedBatches.map((b, i) => renderRow(b, i, false)).join('');
 }

 wrap.innerHTML = `
 <table style="width:100%;border-collapse:collapse;font-size:12px;">
 <thead>
 <tr style="background:#f8f9fa;">
 <th style="padding:8px 11px;text-align:left;font-weight:600;">FIFO</th>
 <th style="padding:8px 11px;text-align:left;font-weight:600;">Kode Batch</th>
 <th style="padding:8px 11px;text-align:left;font-weight:600;">Sisa / Total</th>
 <th style="padding:8px 11px;text-align:left;font-weight:600;">Expired</th>
 <th style="padding:8px 11px;text-align:left;font-weight:600;">Status</th>
 <th style="padding:8px 11px;text-align:left;font-weight:600;">Tgl Masuk</th>
 <th style="padding:8px 11px;text-align:left;font-weight:600;">Urutan Jual</th>
 </tr>
 </thead>
 <tbody>${tbody}</tbody>
 </table>`;
}

/* Build filter bulan */
function buildMonthFilter(history) {
 const sel = document.getElementById('riwayat-month');
 if (!sel) return;
 const months = new Set();
 history.forEach(r => {
 if (r.created_at) {
 const d = new Date(r.created_at);
 months.add(`${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}`);
 }
 });
 sel.innerHTML = '<option value="all">Semua Periode</option>';
 [...months].sort().reverse().forEach(m => {
 const [y, mo] = m.split('-');
 const label = new Date(y, mo-1, 1).toLocaleDateString('id-ID', { year:'numeric', month:'long' });
 sel.innerHTML += `<option value="${m}">${label}</option>`;
 });
 document.getElementById('riwayat-filter-box').style.display = history.length ? 'block' : 'none';
}

/* Apply filter & render tabel riwayat */
function filterRiwayat() {
 if (!currentHistory) return;
 const monthVal = document.getElementById('riwayat-month')?.value || 'all';
 const dateStart = document.getElementById('riwayat-date-start')?.value;
 const dateEnd = document.getElementById('riwayat-date-end')?.value;

 let list = [...historyFull];
 let summaryText = 'Semua Periode';

 if (monthVal !== 'all') {
 const [y, m] = monthVal.split('-');
 list = list.filter(r => {
 if (!r.created_at) return false;
 const d = new Date(r.created_at);
 return d.getFullYear() === parseInt(y) && (d.getMonth()+1) === parseInt(m);
 });
 summaryText = new Date(y, m-1, 1).toLocaleDateString('id-ID', { year:'numeric', month:'long' });
 }
 if (dateStart && dateEnd) {
 const s = new Date(dateStart);
 const e = new Date(dateEnd); e.setHours(23,59,59,999);
 list = list.filter(r => r.created_at && new Date(r.created_at) >= s && new Date(r.created_at) <= e);
 summaryText = `${fmtDateShort(dateStart)} – ${fmtDateShort(dateEnd)}`;
 }

 document.getElementById('riwayat-summary').innerHTML =
 `Menampilkan: <strong>${summaryText}</strong> (${list.length} transaksi)`;
 renderHistoryTable(list);
}

function resetRiwayatFilter() {
 const now = new Date();
 const cur = `${now.getFullYear()}-${String(now.getMonth()+1).padStart(2,'0')}`;
 const sel = document.getElementById('riwayat-month');
 if (sel) {
 const hasIt = [...sel.options].some(o => o.value === cur);
 sel.value = hasIt ? cur : 'all';
 }
 const ds = document.getElementById('riwayat-date-start');
 const de = document.getElementById('riwayat-date-end');
 if (ds) ds.value = '';
 if (de) de.value = '';
 filterRiwayat();
}

function renderHistoryTable(history) {
 const tbody = document.getElementById('history-items');
 tbody.innerHTML = '';

 if (!history.length) {
 tbody.innerHTML = `<tr><td colspan="8" style="text-align:center;padding:30px;color:#718096;">
 <i class="fas fa-inbox" style="font-size:28px;display:block;margin-bottom:6px;"></i>Tidak ada riwayat.
 </td></tr>`;
 return;
 }

 history.forEach(r => {
 const tr = document.createElement('tr');
 let tgl = '-', waktu = '-';
 if (r.created_at) {
 const d = new Date(r.created_at);
 if (!isNaN(d)) {
 tgl = `${String(d.getDate()).padStart(2,'0')}/${String(d.getMonth()+1).padStart(2,'0')}/${d.getFullYear()}`;
 waktu = `${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}`;
 }
 }

 const type = (r.type || '').toLowerCase();
 const typeEl = type === 'in'
 ? '<span class="type-in"> Masuk</span>'
 : type === 'out'
 ? '<span class="type-out">Keluar</span>'
 : '<span class="type-adj"> Koreksi</span>';

 const qty = parseInt(r.quantity) || 0;
 const before = parseInt(r.stock_before) || 0;
 const after = parseInt(r.stock_after) || 0;
 const desc = r.description || '-';
 const user = r.user_name || 'System';

 tr.innerHTML = `
 <td>${tgl}</td>
 <td style="color:#718096;">${waktu}</td>
 <td>${typeEl}</td>
 <td><strong style="color:${type==='in'?'#276749':type==='out'?'#c53030':'#9c4221'};">${type==='in'?'+':'−'}${qty}</strong></td>
 <td>${before}</td>
 <td><strong>${after}</strong></td>
 <td style="max-width:160px;white-space:normal;font-size:11px;">${esc(desc)}</td>
 <td><span class="badge-user"><i class="fas fa-user"></i> ${esc(user)}</span></td>`;
 tbody.appendChild(tr);
 });
}


// EXPORT — Excel (.xlsx) & Word (.docx)
// fetch semua data yang dibutuhkan 
async function fetchExportData() {
 const now = new Date();
 const year = now.getFullYear();
 const month = now.getMonth() + 1;

 // Data produk/stok
 const stockRes = await fetch(`backend/api/stock.php?_=${Date.now()}`);
 const stockData = await stockRes.json();
 if (!stockData.success) throw new Error(stockData.message);

 // Riwayat mutasi global 1 bulan — ambil per produk lalu gabung
 // Kita pakai stock.php?history=1&year=YYYY&month=MM kalau ada,
 // fallback: ambil riwayat tiap produk (max 200 record)
 let allHistory = [];
 try {
 const hRes = await fetch(`backend/api/stock.php?all_history=1&year=${year}&month=${String(month).padStart(2,'0')}&_=${Date.now()}`);
 const hData = await hRes.json();
 if (hData.success && hData.history) {
 allHistory = hData.history;
 }
 } catch(e) { /* fallback silent */ }

 return { products: stockData.products || [], history: allHistory, now, year, month };
}

// Format rupiah 
function fmtRp(n) { return 'Rp ' + Number(n||0).toLocaleString('id-ID'); }

// Nama bulan Indonesia 
function bulanId(m) {
 return ['','Januari','Februari','Maret','April','Mei','Juni',
 'Juli','Agustus','September','Oktober','November','Desember'][m] || '';
}

// EXPORT EXCEL
async function exportExcel() {
 const btn = document.getElementById('btn-export-excel');
 if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membuat Excel...'; }

 try {
 // Load SheetJS
 if (!window.XLSX) {
 await loadScript('https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js');
 }

 const { products, history, now, year, month } = await fetchExportData();
 const wb = XLSX.utils.book_new();
 const tglCetak = `${String(now.getDate()).padStart(2,'0')} ${bulanId(month)} ${year} ${String(now.getHours()).padStart(2,'0')}:${String(now.getMinutes()).padStart(2,'0')}`;

 
 // SHEET 1 — RINGKASAN STOK
 const s1 = [];

 // Judul
 s1.push(['LAPORAN STOK BARANG']);
 s1.push(['Toko Grosir Sembako']);
 s1.push([`Periode: ${bulanId(month)} ${year}`]);
 s1.push([`Dicetak: ${tglCetak}`]);
 s1.push([]);
 s1.push(['RINGKASAN']);

 // Hitung summary
 const totalProduk = products.length;
 const totalNilai = products.reduce((s,p) => s + (parseFloat(p.purchase_price||0)*parseInt(p.stock||0)), 0);
 const stokKritis = products.filter(p => parseInt(p.stock||0) <= parseInt(p.min_stock||0)).length;
 const stokHabis = products.filter(p => parseInt(p.stock||0) === 0).length;
 const akanExpired = products.filter(p => p.nearest_expiry_days !== null && p.nearest_expiry_days <= 30).length;

 s1.push(['Total Produk', totalProduk + ' item']);
 s1.push(['Total Nilai Stok', fmtRp(totalNilai)]);
 s1.push(['Stok Kritis', stokKritis + ' produk']);
 s1.push(['Stok Habis', stokHabis + ' produk']);
 s1.push(['Akan Expired ≤30 hari', akanExpired + ' produk']);
 s1.push([]);

 // Header tabel stok
 s1.push(['No','Barcode','Nama Produk','Kategori','Stok','Min Stok','Satuan','Status','Harga Beli','Nilai Stok','Batch Aktif','Expired Terdekat']);

 // Data
 products.forEach((p, i) => {
 const sv = parseFloat(p.purchase_price||0) * parseInt(p.stock||0);
 const days = p.nearest_expiry_days !== null ? `${p.nearest_expiry_days} hari` : '-';
 const stat = p.stock_status?.label || '-';
 s1.push([
 i+1,
 p.barcode || '-',
 p.name,
 p.category || 'Umum',
 parseInt(p.stock||0),
 parseInt(p.min_stock||0),
 p.unit || 'pcs',
 stat,
 parseFloat(p.purchase_price||0),
 Math.round(sv),
 parseInt(p.expiring_batches_count||0),
 days
 ]);
 });

 const ws1 = XLSX.utils.aoa_to_sheet(s1);

 // Lebar kolom
 ws1['!cols'] = [
 {wch:4},{wch:14},{wch:30},{wch:14},{wch:8},{wch:10},
 {wch:8},{wch:14},{wch:14},{wch:16},{wch:12},{wch:18}
 ];

 // Merge sel judul
 ws1['!merges'] = [
 {s:{r:0,c:0},e:{r:0,c:11}},
 {s:{r:1,c:0},e:{r:1,c:11}},
 {s:{r:2,c:0},e:{r:2,c:11}},
 {s:{r:3,c:0},e:{r:3,c:11}},
 ];

 XLSX.utils.book_append_sheet(wb, ws1, 'Stok Barang');

 
 // SHEET 2 — RIWAYAT MUTASI 1 BULAN
 const s2 = [];
 s2.push(['RIWAYAT MUTASI STOK']);
 s2.push(['Toko Grosir Sembako']);
 s2.push([`Periode: ${bulanId(month)} ${year}`]);
 s2.push([`Dicetak: ${tglCetak}`]);
 s2.push([]);

 if (history.length > 0) {
 s2.push(['No','Tanggal','Waktu','Nama Produk','Tipe','Jumlah','Stok Sebelum','Stok Sesudah','Keterangan','Petugas']);
 history.forEach((r, i) => {
 let tgl = '-', waktu = '-';
 if (r.created_at) {
 const d = new Date(r.created_at);
 tgl = `${String(d.getDate()).padStart(2,'0')}/${String(d.getMonth()+1).padStart(2,'0')}/${d.getFullYear()}`;
 waktu = `${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}`;
 }
 const tipe = r.type === 'in' ? 'Masuk' : r.type === 'out' ? 'Keluar' : 'Koreksi';
 s2.push([
 i+1, tgl, waktu,
 r.product_name || r.name || '-',
 tipe,
 (r.type === 'in' ? '+' : '−') + (r.quantity||0),
 r.stock_before || 0,
 r.stock_after || 0,
 r.description || '-',
 r.user_name || 'System'
 ]);
 });
 } else {
 s2.push(['Tidak ada riwayat mutasi pada periode ini.']);
 }

 const ws2 = XLSX.utils.aoa_to_sheet(s2);
 ws2['!cols'] = [{wch:4},{wch:12},{wch:8},{wch:28},{wch:10},{wch:10},{wch:14},{wch:14},{wch:30},{wch:14}];
 ws2['!merges'] = [
 {s:{r:0,c:0},e:{r:0,c:9}},
 {s:{r:1,c:0},e:{r:1,c:9}},
 {s:{r:2,c:0},e:{r:2,c:9}},
 {s:{r:3,c:0},e:{r:3,c:9}},
 ];

 XLSX.utils.book_append_sheet(wb, ws2, 'Riwayat Mutasi');

 // Simpan file
 const filename = `Laporan_Stok_${bulanId(month)}_${year}.xlsx`;
 XLSX.writeFile(wb, filename);

 } catch (err) {
 alert(' Export Excel gagal: ' + err.message);
 } finally {
 if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-file-excel"></i> Export Excel'; }
 }
}


// EXPORT WORD
async function exportWord() {
 const btn = document.getElementById('btn-export-word');
 if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Membuat Word...'; }

 try {
 const { products, history, now, year, month } = await fetchExportData();
 const tglCetak = `${String(now.getDate()).padStart(2,'0')} ${bulanId(month)} ${year}`;

 // Hitung summary
 const totalNilai = products.reduce((s,p) => s + (parseFloat(p.purchase_price||0)*parseInt(p.stock||0)), 0);
 const stokKritis = products.filter(p => parseInt(p.stock||0) <= parseInt(p.min_stock||0) && parseInt(p.stock||0) > 0).length;
 const stokHabis = products.filter(p => parseInt(p.stock||0) === 0).length;
 const akanExpired = products.filter(p => p.nearest_expiry_days !== null && p.nearest_expiry_days <= 30).length;

 // Bangun HTML untuk dokumen Word 
 // Word bisa membaca file HTML dengan ekstensi .doc
 const thStyle = 'border:1px solid #4a5568;background:#667eea;color:white;padding:7px 10px;font-size:11px;text-align:left;';
 const tdStyle = 'border:1px solid #cbd5e0;padding:6px 9px;font-size:11px;';
 const tblStyle = 'border-collapse:collapse;width:100%;margin-bottom:24px;';

 // Header dokumen
 let html = `
<html xmlns:o="urn:schemas-microsoft-com:office:office"
 xmlns:w="urn:schemas-microsoft-com:office:word"
 xmlns="http://www.w3.org/TR/REC-html40">
<head>
<meta charset="UTF-8">
<style>
 body { font-family: Calibri, Arial, sans-serif; margin: 2cm; color: #1a1d2e; }
 h1 { font-size: 20px; color: #2d3561; margin: 0 0 4px; }
 h2 { font-size: 14px; color: #553c9a; margin: 24px 0 8px; border-bottom: 2px solid #667eea; padding-bottom: 4px; }
 h3 { font-size: 13px; color: #2d3561; margin: 18px 0 6px; }
 p { font-size: 12px; margin: 2px 0; color: #4a5568; }
 .title-box { border-left: 5px solid #667eea; padding: 10px 16px; margin-bottom: 18px; background: #f0f4ff; }
 .summary-box { display: inline-block; margin: 4px 8px 4px 0; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 14px; font-size: 12px; }
 .summary-val { font-size: 15px; font-weight: bold; color: #553c9a; display: block; }
 .footer-note { font-size: 10px; color: #a0aec0; margin-top: 30px; border-top: 1px solid #e2e8f0; padding-top: 10px; }
 @page { margin: 2cm; }
</style>
</head>
<body>

<!-- JUDUL -->
<div class="title-box">
 <h1> LAPORAN STOK BARANG</h1>
 <h1 style="font-size:15px;color:#667eea;margin:4px 0 0;">Toko Grosir Sembako</h1>
 <p>Periode: <strong>${bulanId(month)} ${year}</strong> &nbsp;|&nbsp; Dicetak: <strong>${tglCetak}</strong></p>
</div>

<!-- RINGKASAN -->
<h2> Ringkasan Stok</h2>
<table style="${tblStyle}">
<thead><tr>
 <th style="${thStyle}">Total Produk</th>
 <th style="${thStyle}">Total Nilai Stok</th>
 <th style="${thStyle}">Stok Kritis</th>
 <th style="${thStyle}">Stok Habis</th>
 <th style="${thStyle}">Akan Expired ≤30 Hari</th>
</tr></thead>
<tbody><tr>
 <td style="${tdStyle}text-align:center;font-size:15px;font-weight:bold;color:#2d3561;">${products.length} item</td>
 <td style="${tdStyle}font-weight:bold;color:#276749;">${fmtRp(totalNilai)}</td>
 <td style="${tdStyle}text-align:center;color:#c05621;font-weight:bold;">${stokKritis}</td>
 <td style="${tdStyle}text-align:center;color:#c53030;font-weight:bold;">${stokHabis}</td>
 <td style="${tdStyle}text-align:center;color:#b7791f;font-weight:bold;">${akanExpired}</td>
</tr></tbody>
</table>

<!-- DAFTAR STOK -->
<h2> Daftar Stok Barang</h2>
<table style="${tblStyle}">
<thead><tr>
 <th style="${thStyle}">No</th>
 <th style="${thStyle}">Barcode</th>
 <th style="${thStyle}">Nama Produk</th>
 <th style="${thStyle}">Kategori</th>
 <th style="${thStyle}">Stok</th>
 <th style="${thStyle}">Min Stok</th>
 <th style="${thStyle}">Satuan</th>
 <th style="${thStyle}">Status</th>
 <th style="${thStyle}">Harga Beli</th>
 <th style="${thStyle}">Nilai Stok</th>
 <th style="${thStyle}">Expired Terdekat</th>
</tr></thead>
<tbody>`;

 products.forEach((p, i) => {
 const sv = parseFloat(p.purchase_price||0) * parseInt(p.stock||0);
 const days = p.nearest_expiry_days !== null ? `${p.nearest_expiry_days} hari` : '-';
 const stok = parseInt(p.stock||0);
 const minStok = parseInt(p.min_stock||0);
 const rowBg = stok === 0 ? 'background:#fff5f5;' : stok <= minStok ? 'background:#fffaf0;' : '';
 const stokColor = stok === 0 ? 'color:#c53030;font-weight:bold;' : stok <= minStok ? 'color:#c05621;font-weight:bold;' : 'color:#276749;font-weight:bold;';
 const status = p.stock_status?.label || (stok === 0 ? 'Habis' : stok <= minStok ? 'Kritis' : 'Normal');
 html += `
 <tr style="${rowBg}">
 <td style="${tdStyle}text-align:center;">${i+1}</td>
 <td style="${tdStyle}font-family:Courier New;font-size:10px;">${p.barcode||'-'}</td>
 <td style="${tdStyle}font-weight:600;">${p.name||''}</td>
 <td style="${tdStyle}">${p.category||'Umum'}</td>
 <td style="${tdStyle}text-align:center;${stokColor}">${stok}</td>
 <td style="${tdStyle}text-align:center;">${minStok}</td>
 <td style="${tdStyle}text-align:center;">${p.unit||'pcs'}</td>
 <td style="${tdStyle}">${status}</td>
 <td style="${tdStyle}text-align:right;">${fmtRp(p.purchase_price||0)}</td>
 <td style="${tdStyle}text-align:right;font-weight:600;color:#276749;">${fmtRp(Math.round(sv))}</td>
 <td style="${tdStyle}text-align:center;${p.nearest_expiry_days!==null&&p.nearest_expiry_days<=7?'color:#c53030;font-weight:bold;':''}">${days}</td>
 </tr>`;
 });

 html += `</tbody></table>`;

 // RIWAYAT MUTASI 
 html += `<h2> Riwayat Mutasi Stok — ${bulanId(month)} ${year}</h2>`;

 if (history.length > 0) {
 html += `<table style="${tblStyle}">
<thead><tr>
 <th style="${thStyle}">No</th>
 <th style="${thStyle}">Tanggal</th>
 <th style="${thStyle}">Waktu</th>
 <th style="${thStyle}">Nama Produk</th>
 <th style="${thStyle}">Tipe</th>
 <th style="${thStyle}">Jumlah</th>
 <th style="${thStyle}">Stok Sebelum</th>
 <th style="${thStyle}">Stok Sesudah</th>
 <th style="${thStyle}">Keterangan</th>
 <th style="${thStyle}">Petugas</th>
</tr></thead><tbody>`;

 history.forEach((r, i) => {
 let tgl = '-', waktu = '-';
 if (r.created_at) {
 const d = new Date(r.created_at);
 tgl = `${String(d.getDate()).padStart(2,'0')}/${String(d.getMonth()+1).padStart(2,'0')}/${d.getFullYear()}`;
 waktu = `${String(d.getHours()).padStart(2,'0')}:${String(d.getMinutes()).padStart(2,'0')}`;
 }
 const tipe = r.type === 'in' ? ' Masuk' : r.type === 'out' ? ' Keluar' : ' Koreksi';
 const tipeColor = r.type === 'in' ? 'color:#276749;' : r.type === 'out' ? 'color:#c53030;' : 'color:#9c4221;';
 const qtySign = r.type === 'in' ? '+' : '−';
 html += `
 <tr style="${i%2===1?'background:#f8fafc;':''}">
 <td style="${tdStyle}text-align:center;">${i+1}</td>
 <td style="${tdStyle}">${tgl}</td>
 <td style="${tdStyle}color:#718096;">${waktu}</td>
 <td style="${tdStyle}font-weight:600;">${r.product_name||r.name||'-'}</td>
 <td style="${tdStyle}${tipeColor}font-weight:bold;">${tipe}</td>
 <td style="${tdStyle}text-align:center;${tipeColor}font-weight:bold;">${qtySign}${r.quantity||0}</td>
 <td style="${tdStyle}text-align:center;">${r.stock_before||0}</td>
 <td style="${tdStyle}text-align:center;font-weight:bold;">${r.stock_after||0}</td>
 <td style="${tdStyle}font-size:10px;color:#4a5568;">${r.description||'-'}</td>
 <td style="${tdStyle}font-size:10px;">${r.user_name||'System'}</td>
 </tr>`;
 });
 html += `</tbody></table>`;
 } else {
 html += `<p style="color:#a0aec0;font-style:italic;">Tidak ada riwayat mutasi pada periode ini.</p>`;
 }

 html += `
<div class="footer-note">
 Laporan ini dicetak secara otomatis oleh Sistem Manajemen Toko Grosir Sembako.<br>
 Dicetak pada: ${tglCetak} &nbsp;|&nbsp; Total ${products.length} produk terdaftar.
</div>
</body></html>`;

 // Download sebagai .doc (Word bisa buka HTML)
 const blob = new Blob([html], { type: 'application/msword;charset=utf-8;' });
 const a = document.createElement('a');
 a.href = URL.createObjectURL(blob);
 a.download = `Laporan_Stok_${bulanId(month)}_${year}.doc`;
 a.click();
 URL.revokeObjectURL(a.href);

 } catch (err) {
 alert(' Export Word gagal: ' + err.message);
 } finally {
 if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-file-word"></i> Export Word'; }
 }
}

// Muat script eksternal secara dinamis 
function loadScript(src) {
 return new Promise((resolve, reject) => {
 if (document.querySelector(`script[src="${src}"]`)) { resolve(); return; }
 const s = document.createElement('script');
 s.src = src;
 s.onload = resolve;
 s.onerror = () => reject(new Error('Gagal memuat: ' + src));
 document.head.appendChild(s);
 });
}

// Tetap ada untuk backward compatibility (tombol lama)
async function exportStockReport() {
 await exportExcel();
}


// UTILS
function esc(s) { const d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
function q(s) { return (s||'').replace(/"/g,'""'); }
function fmtDate(s) {
 if (!s) return '-';
 return new Date(s).toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' });
}
function fmtDateShort(s) {
 if (!s) return '-';
 return new Date(s).toLocaleDateString('id-ID', { day:'2-digit', month:'short' });
}

console.log('Stock.js v3.2 ready (+ foto produk)');