<?php
// ============================================================================
// Pilihan "data ditarik berdasarkan tanggal apa" di List Invoice Received.
// Dipakai bersama oleh layar (ajx_kontrabon_new.php) dan ekspor
// (ekspor_kontrabon.php) supaya isi layar dan isi Excel tidak pernah beda.
// ============================================================================

/* Isi dropdown: nilai yang dikirim => tulisan yang dibaca pemakai. */
function irTipeTanggalOpsi()
{
    return array(
        'actual'  => 'Actual Receive Date',
        'invoice' => 'Invoice Received Date',
        'created' => 'Created Date',
    );
}

/* Bersihkan nilai dari form; yang tidak dikenal dianggap 'actual'. */
function irTipeTanggal($nilai)
{
    $nilai = strtolower(trim((string) $nilai));
    return array_key_exists($nilai, irTipeTanggalOpsi()) ? $nilai : 'actual';
}

/* Ekspresi tanggal yang dipakai di WHERE. $al = alias tabel ir_kontrabon_h.
   'actual' tetap memakai COALESCE seperti sebelumnya: kalau document_date
   kosong, dokumennya masih ikut tertarik lewat kontrabon_date. */
function irKolomTanggal($tipe, $al = 'kh')
{
    $tipe = irTipeTanggal($tipe);
    if ($tipe === 'invoice') return "$al.kontrabon_date";
    if ($tipe === 'created') return "DATE($al.create_date)";
    return "COALESCE($al.document_date, $al.kontrabon_date)";
}
