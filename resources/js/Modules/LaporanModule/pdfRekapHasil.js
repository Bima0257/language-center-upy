import { jsPDF } from 'jspdf';

export const WARNA = {
    navy: [13, 37, 71],
    navyMuda: [16, 47, 89],
    kuning: [245, 197, 66],
    kuningMuda: [255, 245, 214],
    barisAlternatif: [242, 245, 249],
    ringkasan: [246, 248, 251],
    border: [213, 220, 229],
    teks: [17, 24, 39],
    teksMuted: [100, 116, 139],
    putih: [255, 255, 255],
};

export const UKURAN = {
    lebarHalaman: 210,
    tinggiHalaman: 297,
    marginX: 14,
    marginAtas: 13,
    batasKontenBawah: 280,
    footerY: 285,
    footerTinggi: 9,
};

export function formatAngka(nilai) {
    if (nilai === null || nilai === undefined || nilai === '' || Number.isNaN(Number(nilai))) {
        return '—';
    }

    return Number(nilai).toLocaleString('id-ID', {
        maximumFractionDigits: 1,
    });
}

export function warna(doc, jenis, nilai) {
    if (jenis === 'fill') {
        doc.setFillColor(...nilai);
    } else if (jenis === 'draw') {
        doc.setDrawColor(...nilai);
    } else {
        doc.setTextColor(...nilai);
    }
}

export function pecahTeks(doc, teks, lebar) {
    return doc.splitTextToSize(String(teks ?? '—'), Math.max(4, lebar));
}

export function gambarTeksDalamKotak(doc, teks, x, y, w, h, opsi = {}) {
    const {
        align = 'left',
        fontStyle = 'normal',
        fontSize = 8.5,
        color = WARNA.teks,
        lineHeight = 3.3,
        paddingX = 1.5,
    } = opsi;

    doc.setFont('helvetica', fontStyle);
    doc.setFontSize(fontSize);
    warna(doc, 'text', color);

    const lines = pecahTeks(doc, teks, w - paddingX * 2);
    const totalTinggi = lines.length * lineHeight;
    const awalY = y + (h - totalTinggi) / 2 + lineHeight * 0.72;

    lines.forEach((line, index) => {
        let tx = x + paddingX;
        const textOptions = { baseline: 'alphabetic' };

        if (align === 'center') {
            tx = x + w / 2;
            textOptions.align = 'center';
        } else if (align === 'right') {
            tx = x + w - paddingX;
            textOptions.align = 'right';
        }

        doc.text(line, tx, awalY + index * lineHeight, textOptions);
    });

    return lines.length;
}

export function tinggiBaris(doc, kolom, nilai) {
    doc.setFont('helvetica', kolom.tebal ? 'bold' : 'normal');
    doc.setFontSize(8.5);

    const lines = pecahTeks(doc, nilai, kolom.lebar - 3);
    const lineHeight = 3.3;

    return {
        lines: lines.length,
        tinggi: Math.max(6.5, lines.length * lineHeight + 3.6),
    };
}

export function gambarKopPertama(doc, data, logoDataUrl) {
    const { institusi, meta, metadata } = data;
    const ukuranLogo = 23;
    let y = UKURAN.marginAtas;

    if (logoDataUrl) {
        try {
            doc.addImage(logoDataUrl, 'PNG', UKURAN.marginX, y, ukuranLogo, ukuranLogo, undefined, 'FAST');
        } catch {
            // Logo gagal dimuat; lanjutkan tanpa logo.
        }
    }

    const garisX = UKURAN.marginX + ukuranLogo + 2.3;
    warna(doc, 'fill', WARNA.kuning);
    doc.rect(garisX, y + 1, 0.45, ukuranLogo - 2, 'F');

    const teksX = garisX + 0.45 + 2.3;
    const tengahKop = y + ukuranLogo / 2;
    const tinggiNama = 16 * 0.3528;
    const tinggiUniversitas = 10.5 * 0.3528;
    const jarakBaris = 2;
    const totalTinggiTeks = tinggiNama + jarakBaris + tinggiUniversitas;
    const atasTeks = tengahKop - totalTinggiTeks / 2;

    doc.setFont('helvetica', 'bold');
    doc.setFontSize(16);
    warna(doc, 'text', WARNA.navy);
    doc.text(
        institusi.nama || 'UPY Language Center',
        teksX,
        atasTeks + tinggiNama / 2,
        { baseline: 'middle' },
    );

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(10.5);
    warna(doc, 'text', WARNA.teksMuted);
    doc.text(
        institusi.universitas || 'Universitas PGRI Yogyakarta',
        teksX,
        atasTeks + tinggiNama + jarakBaris + tinggiUniversitas / 2,
        { baseline: 'middle' },
    );

    const kontakX = 126;
    const kontakLebar = UKURAN.lebarHalaman - UKURAN.marginX - kontakX;
    const barisKontak = [];

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(7.5);
    warna(doc, 'text', WARNA.teksMuted);

    if (institusi.alamat) {
        barisKontak.push(...pecahTeks(doc, institusi.alamat, kontakLebar));
    }
    if (institusi.telepon) {
        barisKontak.push(`Telp: ${institusi.telepon}`);
    }
    if (institusi.website) {
        barisKontak.push(institusi.website);
    }

    barisKontak.forEach((baris, index) => {
        doc.text(baris, kontakX, y + 4 + index * 3.5);
    });

    const tinggiKontak = barisKontak.length > 0 ? barisKontak.length * 3.5 : 0;
    const bawahKop = y + Math.max(ukuranLogo, tinggiKontak + 1);
    const accentY = bawahKop + 4;

    warna(doc, 'fill', WARNA.navy);
    doc.rect(UKURAN.marginX, accentY, (UKURAN.lebarHalaman - 28) * 0.83, 1.4, 'F');
    warna(doc, 'fill', WARNA.kuning);
    doc.rect(
        UKURAN.marginX + (UKURAN.lebarHalaman - 28) * 0.83,
        accentY,
        (UKURAN.lebarHalaman - 28) * 0.17,
        1.4,
        'F',
    );

    // Judul laporan
    let cursorY = accentY + 1.4 + 9;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(18);
    warna(doc, 'text', WARNA.navy);
    doc.text(meta.judul || 'LAPORAN REKAP HASIL UJIAN', UKURAN.lebarHalaman / 2, cursorY, {
        align: 'center',
    });

    cursorY += 6.3;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(12);
    warna(doc, 'text', WARNA.navyMuda);
    doc.text(meta.subjudul || '', UKURAN.lebarHalaman / 2, cursorY, { align: 'center' });

    cursorY += 8;

    // Informasi laporan dua kolom
    const kolomKiri = UKURAN.marginX;
    const kolomKanan = 110;
    const labelLebar = 26;
    const nilaiXOffset = labelLebar + 3;
    const lebarKolom = 84;
    const barisKiri = [
        ['Program Tes', metadata.program_tes || 'Semua Program Tes'],
        ['Periode', metadata.periode || 'Semua Periode'],
        ['Jumlah Peserta', `${metadata.jumlah_peserta ?? meta.jumlah_peserta ?? 0} Peserta`],
    ];
    const barisKanan = [
        ['Fakultas', metadata.fakultas || 'Semua Fakultas'],
        ['Program Studi', metadata.program_studi || 'Semua Program Studi'],
        ...(metadata.mode_ujian ? [['Mode Ujian', metadata.mode_ujian]] : []),
    ];

    const gambarBlokInfo = (x, items) => {
        let posY = cursorY;

        items.forEach(([label, value]) => {
            doc.setFont('helvetica', 'normal');
            doc.setFontSize(9);
            warna(doc, 'text', WARNA.teksMuted);
            doc.text(label, x, posY);

            doc.setFont('helvetica', 'normal');
            warna(doc, 'text', WARNA.teksMuted);
            doc.text(':', x + labelLebar, posY);

            doc.setFont('helvetica', 'bold');
            warna(doc, 'text', WARNA.teks);
            const lines = pecahTeks(doc, value, lebarKolom - nilaiXOffset);
            lines.forEach((line, index) => {
                doc.text(line, x + nilaiXOffset, posY + index * 3.8);
            });

            posY += Math.max(5.2, lines.length * 3.8 + 1.4);
        });

        return posY;
    };

    const akhirKiri = gambarBlokInfo(kolomKiri, barisKiri);
    const akhirKanan = gambarBlokInfo(kolomKanan, barisKanan);
    const akhirInfo = Math.max(akhirKiri, akhirKanan);

    warna(doc, 'draw', WARNA.border);
    doc.setLineWidth(0.2);
    doc.line(105, cursorY - 3, 105, akhirInfo - 1);

    return akhirInfo + 5;
}

function buatKolom(data) {
    const sections = Array.isArray(data.sections) ? data.sections : [];
    const jumlahSection = Math.max(1, sections.length);
    const proporsiSection = 22 / jumlahSection;

    const kolom = [
        { key: 'no', label: 'No', pct: 4, align: 'center' },
        { key: 'nim', label: 'NIM', pct: 14, align: 'left' },
        { key: 'nama', label: 'Nama Mahasiswa', pct: 26, align: 'left' },
        ...sections.map((section) => ({
            key: `section:${section.key}`,
            label: section.label,
            pct: proporsiSection,
            align: 'center',
        })),
        { key: 'total', label: 'Total Skor', pct: 12, align: 'center', tebal: true },
        { key: 'cefr', label: 'CEFR', pct: 8, align: 'center', tebal: true },
        { key: 'predikat', label: 'Predikat', pct: 14, align: 'center' },
    ];

    const lebarKonten = UKURAN.lebarHalaman - UKURAN.marginX * 2;
    let x = UKURAN.marginX;

    return kolom.map((item) => {
        const lebar = (item.pct / 100) * lebarKonten;
        const hasil = { ...item, x, lebar };
        x += lebar;

        return hasil;
    });
}

function nilaiKolom(row, kolom) {
    if (kolom.key === 'no') return String(row.no ?? '—');
    if (kolom.key === 'nim') return row.nim || '—';
    if (kolom.key === 'nama') return row.nama || '—';
    if (kolom.key === 'total') return formatAngka(row.total);
    if (kolom.key === 'cefr') return row.cefr || '—';
    if (kolom.key === 'predikat') return row.predikat || '—';
    if (kolom.key.startsWith('section:')) {
        const key = kolom.key.slice('section:'.length);

        return formatAngka(row.skor_section?.[key] ?? null);
    }

    return '—';
}

function tinggiHeaderTabel(doc, kolom) {
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(8.5);
    const maxBaris = Math.max(
        1,
        ...kolom.map((item) => pecahTeks(doc, item.label, item.lebar - 3).length),
    );

    return Math.max(8, maxBaris * 3.3 + 4);
}

function gambarHeaderTabel(doc, kolom, y, tinggi) {
    warna(doc, 'fill', WARNA.navy);
    doc.rect(UKURAN.marginX, y, UKURAN.lebarHalaman - UKURAN.marginX * 2, tinggi, 'F');

    kolom.forEach((item) => {
        gambarTeksDalamKotak(doc, item.label, item.x, y, item.lebar, tinggi, {
            align: 'center',
            fontStyle: 'bold',
            fontSize: 8.5,
            color: WARNA.putih,
        });
    });
}

function gambarBarisTabel(doc, row, index, kolom, y, tinggi) {
    if (index % 2 === 1) {
        warna(doc, 'fill', WARNA.barisAlternatif);
        doc.rect(UKURAN.marginX, y, UKURAN.lebarHalaman - UKURAN.marginX * 2, tinggi, 'F');
    }

    kolom.forEach((item) => {
        const nilai = nilaiKolom(row, item);

        gambarTeksDalamKotak(doc, nilai, item.x, y, item.lebar, tinggi, {
            align: item.align,
            fontStyle: item.tebal ? 'bold' : 'normal',
            fontSize: 8.5,
            color: WARNA.teks,
        });

        warna(doc, 'draw', WARNA.border);
        doc.setLineWidth(0.12);
        doc.rect(item.x, y, item.lebar, tinggi, 'S');
    });
}

function gambarPanelRingkasan(doc, data, y) {
    const { ringkasan } = data;
    const sel = [
        ...(ringkasan?.section ?? []).map((item) => ({
            label: `Rata-Rata ${item.label}`,
            nilai: formatAngka(item.rata_rata),
        })),
        {
            label: ringkasan?.total?.label || 'Rata-Rata Total Skor',
            nilai: formatAngka(ringkasan?.total?.rata_rata),
        },
        {
            label: ringkasan?.cefr?.label || 'CEFR',
            nilai: ringkasan?.cefr?.nilai || '—',
            highlight: true,
        },
    ];

    const lebarKonten = UKURAN.lebarHalaman - UKURAN.marginX * 2;
    const tinggi = 24;
    const lebarSel = lebarKonten / sel.length;
    const ukuranNilai = sel.length > 4 ? 14 : 18;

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
        doc.setFontSize(ukuranNilai);
        warna(doc, 'text', WARNA.navy);
        doc.text(String(item.nilai), x + lebarSel / 2, y + 16.5, {
            align: 'center',
            baseline: 'middle',
        });
    });

    return y + tinggi;
}

export function gambarPengesahan(doc, data, y) {
    const { institusi, meta } = data;
    const lebarBlok = 64;
    const x = UKURAN.lebarHalaman - UKURAN.marginX - lebarBlok;

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9.5);
    warna(doc, 'text', WARNA.teks);
    doc.text(`${institusi.kota || 'Yogyakarta'}, ${meta.tanggal_cetak || ''}`, x, y);

    y += 6;
    doc.text('Kepala UPY Language Center,', x, y);

    y += 26;
    doc.setFont('helvetica', 'bold');
    doc.setFontSize(10);
    doc.text(institusi.kepala_nama || 'Rudha Widagsa, Ph.D.', x, y);

    y += 4.8;
    doc.setFont('helvetica', 'normal');
    doc.setFontSize(9.5);
    doc.text(`NIDN. ${institusi.kepala_nidn || '—'}`, x, y);

    return y;
}

export function gambarFooter(doc, halaman, totalHalaman) {
    const lebarHalaman = UKURAN.lebarHalaman;
    const y = UKURAN.footerY;
    const tengahFooter = y + UKURAN.footerTinggi / 2;

    warna(doc, 'fill', WARNA.navy);
    doc.rect(0, y, lebarHalaman - 38, UKURAN.footerTinggi, 'F');
    warna(doc, 'fill', WARNA.kuning);
    doc.rect(lebarHalaman - 38, y, 38, UKURAN.footerTinggi, 'F');

    doc.setFont('helvetica', 'normal');
    doc.setFontSize(7.5);
    warna(doc, 'text', WARNA.putih);
    doc.text(
        'UPY Language Center | Universitas PGRI Yogyakarta',
        UKURAN.marginX,
        tengahFooter,
        { baseline: 'middle' },
    );

    warna(doc, 'text', WARNA.navy);
    doc.text(
        `Halaman ${halaman} dari ${totalHalaman}`,
        lebarHalaman - UKURAN.marginX,
        tengahFooter,
        { align: 'right', baseline: 'middle' },
    );
}

export function renderRekapHasilPdf(data, opsi = {}) {
    const { logoDataUrl = null } = opsi;
    const payload = {
        ...data,
        logoDataUrl,
    };

    const doc = new jsPDF({
        orientation: 'portrait',
        unit: 'mm',
        format: 'a4',
        compress: true,
    });

    const kolom = buatKolom(data);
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
        const pesan = 'Tidak terdapat data hasil ujian sesuai filter yang dipilih.';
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
            const hitungTinggi = Math.max(
                ...kolom.map((item) => tinggiBaris(doc, item, nilaiKolom(row, item)).tinggi),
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

        y = gambarPanelRingkasan(doc, data, y + 6) + 9;
        gambarPengesahan(doc, data, y);
    }

    const totalHalaman = doc.getNumberOfPages();

    for (let i = 1; i <= totalHalaman; i++) {
        doc.setPage(i);
        gambarFooter(doc, i, totalHalaman);
    }

    return doc;
}

export async function muatDataUrl(url) {
    if (!url || typeof fetch === 'undefined') return null;

    try {
        const response = await fetch(url, { credentials: 'same-origin' });

        if (!response.ok) return null;

        const blob = await response.blob();

        return await new Promise((resolve, reject) => {
            const reader = new FileReader();
            reader.onload = () => resolve(String(reader.result));
            reader.onerror = () => reject(new Error('Gagal membaca logo.'));

            reader.readAsDataURL(blob);
        });
    } catch {
        return null;
    }
}

export function namaFileRekapHasil() {
    const now = new Date();
    const bagian = [
        now.getFullYear(),
        String(now.getMonth() + 1).padStart(2, '0'),
        String(now.getDate()).padStart(2, '0'),
    ];
    const jam = `${String(now.getHours()).padStart(2, '0')}${String(now.getMinutes()).padStart(2, '0')}`;

    return `rekap-hasil-${bagian.join('')}-${jam}.pdf`;
}

export async function buatPratinjauRekapHasilPdf(data) {
    const logoDataUrl = await muatDataUrl(data?.institusi?.logo_url || '/assets/image/brand/logo-upy.png');
    const doc = renderRekapHasilPdf(data, { logoDataUrl });
    const blob = doc.output('blob');
    const url = URL.createObjectURL(blob);

    return {
        doc,
        url,
        namaFile: namaFileRekapHasil(),
    };
}

export function unduhDokumenRekapHasilPdf(doc, namaFile = namaFileRekapHasil()) {
    if (!doc) return;

    doc.save(namaFile || namaFileRekapHasil());
}

export async function unduhRekapHasilPdf(data) {
    const { doc, url, namaFile } = await buatPratinjauRekapHasilPdf(data);

    unduhDokumenRekapHasilPdf(doc, namaFile);
    URL.revokeObjectURL(url);
}
