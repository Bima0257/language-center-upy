import { jsPDF } from 'jspdf';
import {
    UKURAN,
    WARNA,
    formatAngka,
    gambarFooter,
    gambarKopPertama,
    gambarPengesahan,
    gambarTeksDalamKotak,
    muatDataUrl,
    pecahTeks,
    warna,
} from './pdfRekapHasil.js';

const KOLOM_SESI = [
    { key: 'no', label: 'No', pct: 4, align: 'center' },
    { key: 'nim', label: 'NIM', pct: 10, align: 'left' },
    { key: 'nama', label: 'Nama Peserta', pct: 20, align: 'left' },
    { key: 'ujian', label: 'Ujian', pct: 18, align: 'left' },
    { key: 'tanggal', label: 'Tanggal', pct: 11, align: 'center' },
    { key: 'status', label: 'Status', pct: 8, align: 'center' },
    { key: 'tinjauan', label: 'Tinjauan', pct: 7, align: 'center' },
    { key: 'skor', label: 'Skor', pct: 7, align: 'center', tebal: true },
    { key: 'pelanggaran', label: 'Pelanggaran', pct: 6, align: 'center' },
    { key: 'kelulusan', label: 'Kelulusan', pct: 9, align: 'center', tebal: true },
];

const STATUS_LABEL = {
    submitted: 'Selesai',
    terminated: 'Dihentikan',
    in_progress: 'Berlangsung',
    pending: 'Menunggu',
};

function namaFileLaporanSesi() {
    const now = new Date();
    const tanggal = `${now.getFullYear()}${String(now.getMonth() + 1).padStart(2, '0')}${String(now.getDate()).padStart(2, '0')}`;
    const jam = `${String(now.getHours()).padStart(2, '0')}${String(now.getMinutes()).padStart(2, '0')}`;

    return `laporan-sesi-${tanggal}-${jam}.pdf`;
}

function buatKolom() {
    const lebarKonten = UKURAN.lebarHalaman - UKURAN.marginX * 2;
    let x = UKURAN.marginX;

    return KOLOM_SESI.map((item) => {
        const lebar = (item.pct / 100) * lebarKonten;
        const kolom = { ...item, x, lebar };
        x += lebar;

        return kolom;
    });
}

function tinjauanLabel(row) {
    if (row.status_tinjauan === 'sah') return 'Valid';
    if (row.status_tinjauan === 'tidak_sah') return 'Tidak Valid';

    return '—';
}

function kelulusanLabel(row) {
    if (row.hasil_tidak_sah) return '—';
    if (row.lulus === true) return 'Lulus';
    if (row.lulus === false) return 'Tidak Lulus';

    return '—';
}

function nilaiKolom(row, kolom) {
    if (kolom.key === 'no') return String(row.no ?? '—');
    if (kolom.key === 'nim') return row.nim || '—';
    if (kolom.key === 'nama') return row.nama || '—';
    if (kolom.key === 'ujian') return row.ujian || '—';
    if (kolom.key === 'tanggal') return row.tanggal || '—';
    if (kolom.key === 'status') return row.status_label || STATUS_LABEL[row.status] || row.status || '—';
    if (kolom.key === 'tinjauan') return tinjauanLabel(row);
    if (kolom.key === 'skor') {
        if (row.skor_total === null || row.skor_total === undefined) return '—';

        return row.skor_total_maksimum !== null && row.skor_total_maksimum !== undefined
            ? `${formatAngka(row.skor_total)}/${formatAngka(row.skor_total_maksimum)}`
            : formatAngka(row.skor_total);
    }
    if (kolom.key === 'pelanggaran') return String(row.jumlah_pelanggaran ?? 0);
    if (kolom.key === 'kelulusan') return kelulusanLabel(row);

    return '—';
}

function tinggiHeaderTabel(doc, kolom) {
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(7.8);
    const maxBaris = Math.max(
        1,
        ...kolom.map((item) => pecahTeks(doc, item.label, item.lebar - 2.4).length),
    );

    return Math.max(8.5, maxBaris * 2.9 + 4);
}

function gambarHeaderTabel(doc, kolom, y, tinggi) {
    warna(doc, 'fill', WARNA.navy);
    doc.rect(UKURAN.marginX, y, UKURAN.lebarHalaman - UKURAN.marginX * 2, tinggi, 'F');

    kolom.forEach((item) => {
        gambarTeksDalamKotak(doc, item.label, item.x, y, item.lebar, tinggi, {
            align: 'center',
            fontStyle: 'bold',
            fontSize: 7.8,
            color: WARNA.putih,
            lineHeight: 2.9,
        });
    });
}

function hitungTinggiBaris(doc, kolom, nilai) {
    doc.setFont('helvetica', kolom.tebal ? 'bold' : 'normal');
    doc.setFontSize(8);
    const lines = pecahTeks(doc, nilai, kolom.lebar - 2.4);

    return Math.max(6.3, lines.length * 3.0 + 3.5);
}

function gambarBarisTabel(doc, row, index, kolom, y, tinggi) {
    if (index % 2 === 1) {
        warna(doc, 'fill', WARNA.barisAlternatif);
        doc.rect(UKURAN.marginX, y, UKURAN.lebarHalaman - UKURAN.marginX * 2, tinggi, 'F');
    }

    kolom.forEach((item) => {
        gambarTeksDalamKotak(doc, nilaiKolom(row, item), item.x, y, item.lebar, tinggi, {
            align: item.align,
            fontStyle: item.tebal ? 'bold' : 'normal',
            fontSize: 8,
            color: WARNA.teks,
            lineHeight: 3.0,
            paddingX: 1.2,
        });

        warna(doc, 'draw', WARNA.border);
        doc.setLineWidth(0.12);
        doc.rect(item.x, y, item.lebar, tinggi, 'S');
    });
}

function gambarRingkasanSesi(doc, data, y) {
    const ringkasan = data.ringkasan || {};
    const sel = [
        { label: 'Jumlah Sesi', nilai: String(ringkasan.jumlah_sesi ?? 0) },
        { label: 'Peserta Unik', nilai: String(ringkasan.jumlah_peserta ?? 0) },
        { label: 'Total Pelanggaran', nilai: String(ringkasan.total_pelanggaran ?? 0) },
        {
            label: 'Rata-Rata Pelanggaran',
            nilai: formatAngka(ringkasan.rata_rata_pelanggaran),
            highlight: true,
        },
    ];

    const lebarKonten = UKURAN.lebarHalaman - UKURAN.marginX * 2;
    const tinggi = 24;
    const lebarSel = lebarKonten / sel.length;

    warna(doc, 'fill', WARNA.ringkasan);
    warna(doc, 'draw', WARNA.border);
    doc.setLineWidth(0.25);
    doc.roundedRect(UKURAN.marginX, y, lebarKonten, tinggi, 2, 2, 'FD');

    sel.forEach((item, index) => {
        const x = UKURAN.marginX + index * lebarSel;

        if (item.highlight) {
            warna(doc, 'fill', WARNA.kuningMuda);
            doc.rect(x + 0.15, y + 0.15, lebarSel - 0.3, tinggi - 0.3, 'F');
        }

        if (index > 0) {
            warna(doc, 'draw', WARNA.border);
            doc.setLineWidth(0.15);
            doc.line(x, y + 3, x, y + tinggi - 3);
        }

        doc.setFont('helvetica', 'normal');
        doc.setFontSize(8.5);
        warna(doc, 'text', WARNA.teksMuted);
        const labelLines = pecahTeks(doc, item.label, lebarSel - 4);
        const labelStartY = y + 7 - ((labelLines.length - 1) * 3.4) / 2;
        labelLines.forEach((line, lineIndex) => {
            doc.text(line, x + lebarSel / 2, labelStartY + lineIndex * 3.4, {
                align: 'center',
                baseline: 'middle',
            });
        });

        doc.setFont('helvetica', 'bold');
        doc.setFontSize(18);
        warna(doc, 'text', WARNA.navy);
        doc.text(String(item.nilai), x + lebarSel / 2, y + 16.5, {
            align: 'center',
            baseline: 'middle',
        });
    });

    return y + tinggi;
}

export function renderLaporanSesiPdf(data, opsi = {}) {
    const { logoDataUrl = null } = opsi;
    const payload = { ...data, logoDataUrl };
    const doc = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4',
        compress: true,
    });

    const kolom = buatKolom();
    const tinggiHeader = tinggiHeaderTabel(doc, kolom);
    let y = gambarKopPertama(doc, payload, logoDataUrl);

    const tambahHalaman = () => {
        doc.addPage();
        y = UKURAN.marginAtas + 3;
    };

    const pastikanRuang = (tinggiDibutuhkan) => {
        if (y + tinggiDibutuhkan > UKURAN.batasKontenBawah) {
            tambahHalaman();
        }
    };

    const gambarHeaderTabelHalaman = () => {
        pastikanRuang(tinggiHeader);
        gambarHeaderTabel(doc, kolom, y, tinggiHeader);
        y += tinggiHeader;
    };

    const rows = Array.isArray(data.rows) ? data.rows : [];
    gambarHeaderTabelHalaman();

    if (rows.length === 0) {
        const pesan = 'Tidak terdapat data sesi ujian sesuai filter yang dipilih.';
        const tinggiPesan = 16;

        warna(doc, 'fill', WARNA.putih);
        warna(doc, 'draw', WARNA.border);
        doc.rect(UKURAN.marginX, y, UKURAN.lebarHalaman - UKURAN.marginX * 2, tinggiPesan, 'FD');

        gambarTeksDalamKotak(
            doc,
            pesan,
            UKURAN.marginX,
            y,
            UKURAN.lebarHalaman - UKURAN.marginX * 2,
            tinggiPesan,
            { align: 'center', color: WARNA.teksMuted, fontSize: 9 },
        );

        y += tinggiPesan + 8;

        if (y + 42 > UKURAN.batasKontenBawah) {
            tambahHalaman();
        }

        gambarPengesahan(doc, data, y);
    } else {
        rows.forEach((row, index) => {
            const nilai = Object.fromEntries(kolom.map((item) => [item.key, nilaiKolom(row, item)]));
            const hitungTinggi = Math.max(
                ...kolom.map((item) => hitungTinggiBaris(doc, item, nilai[item.key])),
            );

            if (y + hitungTinggi > UKURAN.batasKontenBawah) {
                tambahHalaman();
                gambarHeaderTabelHalaman();
            }

            gambarBarisTabel(doc, row, index, kolom, y, hitungTinggi);
            y += hitungTinggi;
        });

        const tinggiRingkasan = 24;
        const tinggiPengesahan = 42;
        const totalBlokAkhir = tinggiRingkasan + 9 + tinggiPengesahan;

        if (y + totalBlokAkhir > UKURAN.batasKontenBawah) {
            tambahHalaman();
        }

        y = gambarRingkasanSesi(doc, data, y + 6) + 9;
        gambarPengesahan(doc, data, y);
    }

    const totalHalaman = doc.getNumberOfPages();

    for (let i = 1; i <= totalHalaman; i++) {
        doc.setPage(i);
        gambarFooter(doc, i, totalHalaman);
    }

    return doc;
}

export async function buatPratinjauLaporanSesiPdf(data) {
    const logoDataUrl = await muatDataUrl(data?.institusi?.logo_url || '/assets/image/brand/logo-upy.png');
    const doc = renderLaporanSesiPdf(data, { logoDataUrl });
    const blob = doc.output('blob');

    return {
        doc,
        url: URL.createObjectURL(blob),
        namaFile: namaFileLaporanSesi(),
    };
}

export function unduhDokumenLaporanSesiPdf(doc, namaFile = namaFileLaporanSesi()) {
    if (!doc) return;

    doc.save(namaFile || namaFileLaporanSesi());
}
