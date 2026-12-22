<?php

namespace App\Services\OrgChart;

class OrgChartTemplateService
{
    /** @var list<string> */
    public const array ORIENTATIONS = ['hybrid-a4', 'vertical', 'horizontal'];

    /** @var list<string> */
    public const array THEMES = [
        'ttdk-teal',
        'instansi-blue',
        'kemenkes-hijau',
        'pameran-klasik',
        'poster-modern',
        'monochrome',
    ];

    /** @var list<string> */
    public const array ACCENTS = ['brand', 'blue', 'green', 'orange', 'neutral'];

    /**
     * Return built-in standalone templates for Puskesmas Merdeka.
     *
     * @return list<array{
     *     key: string,
     *     name: string,
     *     description: string,
     *     title: string,
     *     subtitle: string,
     *     orientation: string,
     *     theme: string,
     *     nodes: list<array<string, mixed>>
     * }>
     */
    public function templates(): array
    {
        return [
            [
                'key' => 'ilp-merdeka-2026',
                'name' => 'Struktur ILP Puskesmas Merdeka 2026 (A4)',
                'description' => 'Struktur lengkap ILP Oktober 2026: Kepala Puskesmas, Klaster 1-4, Lintas Klaster & pelaksana siap cetak A4.',
                'title' => 'STRUKTUR ORGANISASI ILP PUSKESMAS MERDEKA TAHUN 2026',
                'subtitle' => 'Integrasi Layanan Primer UPTD Puskesmas Merdeka',
                'orientation' => 'hybrid-a4',
                'theme' => 'ttdk-teal',
                'nodes' => $this->ilpMerdeka2026Nodes(),
            ],
            [
                'key' => 'puskesmas-utama',
                'name' => 'Struktur Organisasi Puskesmas',
                'description' => 'Struktur baku Kepala Puskesmas, Kasubbag TU, PJ UKM, PJ UKP, Jaringan & Mutu.',
                'title' => 'Struktur Organisasi UPTD Puskesmas Merdeka',
                'subtitle' => 'Susunan Jabatan & Penanggung Jawab Layanan',
                'orientation' => 'hybrid-a4',
                'theme' => 'ttdk-teal',
                'nodes' => [
                    $this->node('kapus', null, 'Kepala Puskesmas', '[Nama Kepala Puskesmas]', 'Pimpinan UPTD', 'Pimpinan', 'brand', 0),
                    $this->node('tu', 'kapus', 'Kepala Subbagian Tata Usaha', '[Nama Kasubbag TU]', 'Kepegawaian, Keuangan & Umum', 'Tata Usaha', 'blue', 1),
                    $this->node('ukm', 'kapus', 'PJ UKM & Keperawatan Kesmas', '[Nama PJ UKM]', 'UKM Esensial & Pengembangan', 'UKM', 'green', 2),
                    $this->node('ukp', 'kapus', 'PJ UKP, Kefarmasian & Lab', '[Nama PJ UKP]', 'Pelayanan Klinis & Penunjang', 'UKP', 'green', 3),
                    $this->node('jaringan', 'kapus', 'PJ Jaringan & Jejaring', '[Nama PJ Jaringan]', 'Pustu, Pusling & Jejaring Fasyankes', 'Jaringan', 'orange', 4),
                    $this->node('mutu', 'kapus', 'Penanggung Jawab Mutu', '[Nama PJ Mutu]', 'Manajemen Mutu & Keselamatan', 'Mutu', 'orange', 5),
                    $this->node('tu-kepeg', 'tu', 'Koordinator Kepegawaian & Umum', '[Nama Koordinator]', 'SIP, Kepegawaian & Sarpras', 'TU', 'neutral', 6),
                    $this->node('tu-keu', 'tu', 'Koordinator Keuangan', '[Nama Bendahara]', 'BLUD, BOK & Pelaporan', 'TU', 'neutral', 7),
                    $this->node('ukm-promkes', 'ukm', 'Koordinator Promkes & Kesling', '[Nama Koordinator]', 'Promosi Kesehatan & Sanitasi', 'UKM', 'neutral', 8),
                    $this->node('ukm-gizi', 'ukm', 'Koordinator KIA, KB & Gizi', '[Nama Koordinator]', 'Kesehatan Ibu, Anak & Gizi', 'UKM', 'neutral', 9),
                    $this->node('ukp-poli', 'ukp', 'Koordinator Poli Umum & Gigi', '[Nama Koordinator]', 'Pemeriksaan Rawat Jalan', 'UKP', 'neutral', 10),
                    $this->node('ukp-farmasi', 'ukp', 'Koordinator Farmasi & Lab', '[Nama Koordinator]', 'Obat & Pemeriksaan Laboratorium', 'UKP', 'neutral', 11),
                ],
            ],
            [
                'key' => 'klaster-ilp',
                'name' => 'Struktur Klaster ILP (Ringkas)',
                'description' => 'Template ringkas Integrasi Layanan Primer: Klaster 1 Manajemen hingga Klaster 4 & Lintas Klaster.',
                'title' => 'Struktur Organisasi Klaster ILP',
                'subtitle' => 'Integrasi Layanan Primer UPTD Puskesmas Merdeka',
                'orientation' => 'hybrid-a4',
                'theme' => 'ttdk-teal',
                'nodes' => [
                    $this->node('ilp-kapus', null, 'Kepala Puskesmas', '[Nama Kepala Puskesmas]', 'Penanggung Jawab ILP', 'Pimpinan', 'brand', 0),
                    $this->node('klaster-1', 'ilp-kapus', 'Klaster 1: Manajemen', '[Nama PJ Klaster 1]', 'Ketatausahaan, Mutu & Sumber Daya', 'Klaster 1', 'blue', 1),
                    $this->node('klaster-2', 'ilp-kapus', 'Klaster 2: Ibu & Anak', '[Nama PJ Klaster 2]', 'Ibu Hamil, Bersalin, Balita & Remaja', 'Klaster 2', 'green', 2),
                    $this->node('klaster-3', 'ilp-kapus', 'Klaster 3: Dewasa & Lansia', '[Nama PJ Klaster 3]', 'Usia Produktif & Lanjut Usia', 'Klaster 3', 'green', 3),
                    $this->node('klaster-4', 'ilp-kapus', 'Klaster 4: Penanggulangan Penyakit', '[Nama PJ Klaster 4]', 'Surveilans, P2P & Kesling', 'Klaster 4', 'orange', 4),
                    $this->node('lintas-klaster', 'ilp-kapus', 'Lintas Klaster', '[Nama PJ Lintas Klaster]', 'Kegawatdaruratan, Rawat Inap, Farmasi & Lab', 'Lintas', 'neutral', 5),
                ],
            ],
            [
                'key' => 'tim-mutu',
                'name' => 'Tim Mutu & Akreditasi',
                'description' => 'Struktur tim mutu internal mencakup KMP, UKM, UKPP, PPI, KP, MFK, dan Audit Internal.',
                'title' => 'Struktur Tim Mutu & Akreditasi',
                'subtitle' => 'UPTD Puskesmas Merdeka',
                'orientation' => 'horizontal',
                'theme' => 'instansi-blue',
                'nodes' => [
                    $this->node('tm-kapus', null, 'Kepala Puskesmas', '[Nama Kepala Puskesmas]', 'Pembina Mutu', 'Pembina', 'brand', 0),
                    $this->node('tm-ketua', 'tm-kapus', 'Ketua Tim Mutu', '[Nama Ketua Tim Mutu]', 'Koordinasi Mutu & Akreditasi', 'Ketua', 'blue', 1),
                    $this->node('tm-sekretaris', 'tm-ketua', 'Sekretaris Mutu', '[Nama Sekretaris]', 'Dokumentasi & Kendali Dokumen', 'Sekretariat', 'neutral', 2),
                    $this->node('tm-kmp', 'tm-ketua', 'Koordinator Mutu KMP', '[Nama Koordinator]', 'Kepemimpinan & Manajemen', 'KMP', 'green', 3),
                    $this->node('tm-ukm', 'tm-ketua', 'Koordinator Mutu UKM', '[Nama Koordinator]', 'Upaya Kesehatan Masyarakat', 'UKM', 'green', 4),
                    $this->node('tm-ukpp', 'tm-ketua', 'Koordinator Mutu UKPP', '[Nama Koordinator]', 'Upaya Kesehatan Perseorangan', 'UKPP', 'green', 5),
                    $this->node('tm-ppi', 'tm-ketua', 'Tim PPI & Keselamatan Pasien', '[Nama Koordinator]', 'Pencegahan Infeksi & KP', 'PPI / KP', 'orange', 6),
                    $this->node('tm-audit', 'tm-ketua', 'Tim Audit Internal', '[Nama Ketua Audit]', 'Audit Mutu & Tinjauan Manajemen', 'Audit', 'orange', 7),
                ],
            ],
            [
                'key' => 'kosong',
                'name' => 'Bagan Kosong (1 Pimpinan)',
                'description' => 'Mulai dari nol dengan satu node pimpinan utama untuk disusun secara bebas.',
                'title' => 'Bagan Organisasi Baru',
                'subtitle' => 'UPTD Puskesmas Merdeka',
                'orientation' => 'hybrid-a4',
                'theme' => 'ttdk-teal',
                'nodes' => [
                    $this->node('root-1', null, 'Pimpinan Utama', '[Nama Pejabat]', 'Unit / Keterangan', 'Pimpinan', 'brand', 0),
                ],
            ],
        ];
    }

    /**
     * Find a built-in template by key.
     *
     * @return array{
     *     key: string,
     *     name: string,
     *     description: string,
     *     title: string,
     *     subtitle: string,
     *     orientation: string,
     *     theme: string,
     *     nodes: list<array<string, mixed>>
     * }|null
     */
    public function templateByKey(string $key): ?array
    {
        foreach ($this->templates() as $template) {
            if ($template['key'] === $key) {
                return $template;
            }
        }

        return null;
    }

    /**
     * Normalize incoming node payloads into a clean, consistent structure.
     *
     * @param  list<array<string, mixed>>  $nodes
     * @return list<array{
     *     id: string,
     *     parent_id: ?string,
     *     title: string,
     *     name: string,
     *     subtitle: string,
     *     badge: string,
     *     accent: string,
     *     collapsed: bool,
     *     order: int
     * }>
     */
    public function normalizeNodes(array $nodes): array
    {
        $normalized = [];
        $validIds = [];

        foreach ($nodes as $index => $raw) {
            $id = trim((string) ($raw['id'] ?? ''));
            if ($id === '' || isset($validIds[$id])) {
                continue;
            }

            $validIds[$id] = true;
            $accent = (string) ($raw['accent'] ?? 'brand');
            if (! in_array($accent, self::ACCENTS, true)) {
                $accent = 'brand';
            }

            $parentId = isset($raw['parent_id']) && trim((string) $raw['parent_id']) !== ''
                ? trim((string) $raw['parent_id'])
                : null;

            $normalized[] = [
                'id' => $id,
                'parent_id' => $parentId,
                'title' => trim((string) ($raw['title'] ?? '')),
                'name' => trim((string) ($raw['name'] ?? '')),
                'subtitle' => trim((string) ($raw['subtitle'] ?? '')),
                'badge' => trim((string) ($raw['badge'] ?? '')),
                'accent' => $accent,
                'collapsed' => (bool) ($raw['collapsed'] ?? false),
                'order' => isset($raw['order']) ? (int) $raw['order'] : $index,
            ];
        }

        foreach ($normalized as &$item) {
            if ($item['parent_id'] !== null && ($item['parent_id'] === $item['id'] || ! isset($validIds[$item['parent_id']]))) {
                $item['parent_id'] = null;
            }
        }
        unset($item);

        return $normalized;
    }

    /**
     * Detect whether any parent_id chain forms a cycle.
     *
     * @param  list<array<string, mixed>>  $nodes
     */
    public function hasCycle(array $nodes): bool
    {
        $parentMap = [];
        foreach ($nodes as $node) {
            $id = trim((string) ($node['id'] ?? ''));
            if ($id === '') {
                continue;
            }

            $parentId = isset($node['parent_id']) && trim((string) $node['parent_id']) !== ''
                ? trim((string) $node['parent_id'])
                : null;

            $parentMap[$id] = $parentId;
        }

        foreach (array_keys($parentMap) as $startId) {
            $visited = [];
            $cursor = $startId;

            while ($cursor !== null) {
                if (isset($visited[$cursor])) {
                    return true;
                }

                $visited[$cursor] = true;
                $cursor = $parentMap[$cursor] ?? null;
            }
        }

        return false;
    }

    /**
     * Build the full ILP Puskesmas Merdeka 2026 structure matching the official Excel chart.
     *
     * @return list<array<string, mixed>>
     */
    private function ilpMerdeka2026Nodes(): array
    {
        $i = 0;

        return [
            // Level 0: Kepala Puskesmas
            $this->node('kapus', null, 'KEPALA PUSKESMAS', 'dr. Okidyah Zulfikar', '', 'Pimpinan', 'brand', $i++),

            // Level 1: 5 Klaster
            $this->node('k1', 'kapus', 'KLASTER 1: MANAJEMEN', 'Maya Syafira, S.Kep, Ns', '', 'Klaster 1', 'blue', $i++),
            $this->node('k2', 'kapus', 'KLASTER 2: IBU DAN ANAK', 'dr. Dian Puspita Sari', '', 'Klaster 2', 'blue', $i++),
            $this->node('k3', 'kapus', 'KLASTER 3: USIA DEWASA & LANSIA', 'dr. Imelda Fajar', '', 'Klaster 3', 'blue', $i++),
            $this->node('k4', 'kapus', 'KLASTER 4: P2M', 'dr. Sefariani', '', 'Klaster 4', 'blue', $i++),
            $this->node('k5', 'kapus', 'LINTAS KLASTER', 'dr. Imelda Amora', '', 'Lintas', 'blue', $i++),

            // Klaster 1 Sub-units & Pelaksana
            $this->node('k1-inti', 'k1', 'Manajemen Inti Puskesmas', 'drg. Tantri W', '', '', 'neutral', $i++),
            $this->node('k1-arsip', 'k1', 'Manajemen Arsip', 'Fenny M', '', '', 'neutral', $i++),
            $this->node('k1-arsip-data', 'k1-arsip', 'Pengelola Data', 'Fani', '', '', 'orange', $i++),
            $this->node('k1-sdm', 'k1', 'Manajemen SDM', 'Maya S, S.Kep, Ns', '', '', 'neutral', $i++),
            $this->node('k1-sarpras', 'k1', 'Manajemen Sarpras & Perbekes', 'G. Fredy', '', '', 'neutral', $i++),
            $this->node('k1-sarpras-alkes', 'k1-sarpras', 'Sarpras + Alkes', 'G. Fredy', '', '', 'orange', $i++),
            $this->node('k1-sarpras-obat', 'k1-sarpras', 'Obat + Vaksin', 'Isma', '', '', 'orange', $i++),
            $this->node('k1-mutu', 'k1', 'Manajemen Mutu Pelayanan', 'dr. Imelda A', '', '', 'neutral', $i++),
            $this->node('k1-mutu-survey', 'k1-mutu', 'Survey', 'Eva, Ana', '', '', 'orange', $i++),
            $this->node('k1-mutu-audit', 'k1-mutu', 'Audit Internal', 'dr. Imelda Fajar', '', '', 'orange', $i++),
            $this->node('k1-mutu-pm', 'k1-mutu', 'Peningkatan Mutu', 'dr. Imelda A, Rizka', '', '', 'orange', $i++),
            $this->node('k1-mutu-resiko', 'k1-mutu', 'Manajemen Resiko', 'Septa', '', '', 'orange', $i++),
            $this->node('k1-mutu-ppi', 'k1-mutu', 'PPI', 'drg. Riyatiningsih', '', '', 'orange', $i++),
            $this->node('k1-mutu-skp', 'k1-mutu', 'Sasaran Keselamatan Pasien', 'dr. Imelda F', '', '', 'orange', $i++),
            $this->node('k1-keu', 'k1', 'Manajemen Keuangan & Aset', 'Maya S', '', '', 'neutral', $i++),
            $this->node('k1-keu-pptk', 'k1-keu', 'Keuangan', 'PPTK: drg. Tantri', 'Anggota: Ika, Agustin, Ema, Muti', '', 'orange', $i++),
            $this->node('k1-keu-aset', 'k1-keu', 'Aset', 'G. Fredy', '', '', 'orange', $i++),
            $this->node('k1-sid', 'k1', 'Manajemen Sistem Informasi Digital', 'Fenny M', '', '', 'neutral', $i++),
            $this->node('k1-sid-simpus', 'k1-sid', 'SIMPUS / RME', 'Fenny', '', '', 'orange', $i++),
            $this->node('k1-sid-daftar', 'k1-sid', 'Pendaftaran', 'Fani, Kokom, Fenny', '', '', 'orange', $i++),
            $this->node('k1-sid-bpjs', 'k1-sid', 'BPJS / P-care', 'Kokom', '', '', 'orange', $i++),
            $this->node('k1-jejaring', 'k1', 'Manajemen Jejaring', 'Riva Yunita', '', '', 'neutral', $i++),
            $this->node('k1-pemberdayaan', 'k1', 'Manajemen Pemberdayaan Masyarakat', 'Fredy', '', '', 'neutral', $i++),

            // Klaster 2 Sub-units & Pelaksana
            $this->node('k2-bumil', 'k2', 'Ibu Hamil, Bersalin, Nifas', 'Ade Tuntesy, A.Md.Keb', '', '', 'neutral', $i++),
            $this->node('k2-bumil-kia', 'k2-bumil', 'PJ KIA', 'Sri Wartini, S.Tr.Keb', '', '', 'orange', $i++),
            $this->node('k2-bumil-imun', 'k2-bumil', 'Imunisasi', 'Delia, A.Md.Keb', '', '', 'orange', $i++),
            $this->node('k2-bumil-alkes', 'k2-bumil', 'Alkes', 'Marlina', '', '', 'orange', $i++),
            $this->node('k2-bumil-qw', 'k2-bumil', 'Quickwin', 'Marice S, A.Md.Keb', '', '', 'orange', $i++),
            $this->node('k2-bumil-ktpa', 'k2-bumil', 'Skrining KTPA', 'Niken D, A.Md.Keb', '', '', 'orange', $i++),
            $this->node('k2-bumil-gizi', 'k2-bumil', 'Gizi', 'Restu M, S.Gz', '', '', 'orange', $i++),
            $this->node('k2-bumil-datakia', 'k2-bumil', 'Data KIA', 'Marice, A.Md.Keb', '', '', 'orange', $i++),
            $this->node('k2-bumil-sigizi', 'k2-bumil', 'SIGIZI - e Kohort', 'Trieska', '', '', 'orange', $i++),
            $this->node('k2-bumil-mpdn', 'k2-bumil', 'MPDN', 'Desiana, A.Md.Keb', '', '', 'orange', $i++),
            $this->node('k2-bumil-hepb', 'k2-bumil', 'Skrining Hep-B + TE', 'Ade T', '', '', 'orange', $i++),
            $this->node('k2-bumil-kestrad', 'k2-bumil', 'Kestrad', 'Ana', '', '', 'orange', $i++),
            $this->node('k2-balita', 'k2', 'Bayi dan Balita', 'Marice Sinorita, A.Md.Keb', '', '', 'neutral', $i++),
            $this->node('k2-balita-gizi', 'k2-balita', 'Gizi', 'Restu M, S.Gz', '', '', 'orange', $i++),
            $this->node('k2-balita-mtbs', 'k2-balita', 'MTBS', 'Marice S, A.Md.Keb', '', '', 'orange', $i++),
            $this->node('k2-balita-ukgm', 'k2-balita', 'UKGM', 'Susi S', '', '', 'orange', $i++),
            $this->node('k2-prasekolah', 'k2', 'Anak Pra Sekolah', 'Ririn R, A.Md.Kep', '', '', 'neutral', $i++),
            $this->node('k2-sekolah', 'k2', 'Anak Usia Sekolah', 'Ririn R, A.Md.Kep', '', '', 'neutral', $i++),
            $this->node('k2-sekolah-gizi', 'k2-sekolah', 'Gizi', 'Restu M, S.Gz', '', '', 'orange', $i++),
            $this->node('k2-sekolah-ukgs', 'k2-sekolah', 'UKGS', 'Susi S', '', '', 'orange', $i++),
            $this->node('k2-sekolah-indera', 'k2-sekolah', 'Indera', 'Ririn', '', '', 'orange', $i++),
            $this->node('k2-sekolah-jiwa', 'k2-sekolah', 'Jiwa', 'Tyas', '', '', 'orange', $i++),
            $this->node('k2-sekolah-uks', 'k2-sekolah', 'UKS', 'Ririn', '', '', 'orange', $i++),
            $this->node('k2-remaja', 'k2', 'Remaja', 'Ririn R, A.Md.Kep', '', '', 'neutral', $i++),

            // Klaster 3 Sub-units & Pelaksana
            $this->node('k3-dewasa', 'k3', 'Usia Dewasa', 'dr. Imelda Fajar', '', '', 'neutral', $i++),
            $this->node('k3-dewasa-tapis', 'k3-dewasa', 'Penapisan', 'Ika Evy', '', '', 'orange', $i++),
            $this->node('k3-dewasa-pm', 'k3-dewasa', 'Skrining Peny. Menular (TB/HIV/IMS)', 'Inti', '', '', 'orange', $i++),
            $this->node('k3-dewasa-hamil', 'k3-dewasa', 'Skrining Layak Hamil', 'Ade', '', '', 'orange', $i++),
            $this->node('k3-dewasa-gizi', 'k3-dewasa', 'Pelayanan Gizi', 'Rizka', '', '', 'orange', $i++),
            $this->node('k3-dewasa-kb', 'k3-dewasa', 'KB & IVA', 'Desi', '', '', 'orange', $i++),
            $this->node('k3-dewasa-kap', 'k3-dewasa', 'Konseling / KAP', 'Riva', '', '', 'orange', $i++),
            $this->node('k3-lansia', 'k3', 'Lanjut Usia', 'Ema M, A.Md.Kep', '', '', 'neutral', $i++),
            $this->node('k3-lansia-jiwa', 'k3-lansia', 'Jiwa', 'Tyas', '', '', 'orange', $i++),
            $this->node('k3-lansia-ptm', 'k3-lansia', 'PTM', 'Nourisha', '', '', 'orange', $i++),
            $this->node('k3-lansia-kesorga', 'k3-lansia', 'Kesorga', 'Riva', '', '', 'orange', $i++),
            $this->node('k3-lansia-kestrad', 'k3-lansia', 'Kestrad', 'Siti Isma', '', '', 'orange', $i++),
            $this->node('k3-lansia-kesja', 'k3-lansia', 'Kes. Kerja', 'Sri Agustin', '', '', 'orange', $i++),
            $this->node('k3-lansia-perkesmas', 'k3-lansia', 'Perkesmas / BAS', 'Ririn', '', '', 'orange', $i++),

            // Klaster 4 Sub-units & Pelaksana
            $this->node('k4-kesling', 'k4', 'Kesehatan Lingkungan', 'Sri Agustin, SKM', 'Septa, A.Md.KL', '', 'neutral', $i++),
            $this->node('k4-surv', 'k4', 'Surveilans', 'Tyas F, A.Md.Kep', '', '', 'neutral', $i++),
            $this->node('k4-surv-tb', 'k4-surv', 'TB / HIV / IMS', 'Inti, A.Md.Kep', '', '', 'orange', $i++),
            $this->node('k4-surv-pe', 'k4-surv', 'PE Non DBD', 'Tyas F, A.Md.Kep', '', '', 'orange', $i++),
            $this->node('k4-surv-vektor', 'k4-surv', 'Pengendalian Vektor (DBD, Malaria)', 'Septa', '', '', 'orange', $i++),

            // Lintas Klaster Sub-units & Pelaksana
            $this->node('k5-igd', 'k5', 'Kegawatdaruratan & Tindakan', 'dr. Imelda A', '', '', 'neutral', $i++),
            $this->node('k5-igd-mat', 'k5-igd', 'Maternal-Neonatal', 'Niken', '', '', 'orange', $i++),
            $this->node('k5-igd-umum', 'k5-igd', 'Umum', 'Tyas', '', '', 'orange', $i++),
            $this->node('k5-igd-rujuk', 'k5-igd', 'Rujukan / Sisrute', 'Damara', '', '', 'orange', $i++),
            $this->node('k5-lab', 'k5', 'Laboratorium', 'Nanda W, A.Md.AK', 'Eva H', '', 'neutral', $i++),
            $this->node('k5-farmasi', 'k5', 'Kefarmasian', 'PJ: Fitriana P, S.Far, Apt', 'Isma, Diana, Rizki, Sarku', '', 'neutral', $i++),
            $this->node('k5-gigi', 'k5', 'Pelayanan Gigi dan Mulut', 'drg. Riyatiningsih', '', '', 'neutral', $i++),
            $this->node('k5-krisis', 'k5', 'Penanggulangan Krisis Kesehatan', 'dr. Imelda A', '', '', 'neutral', $i++),
            $this->node('k5-rehab', 'k5', 'Pelayanan Rehabilitasi Medik Dasar', '[Nama PJ]', '', '', 'neutral', $i++),
        ];
    }

    /**
     * @return array{
     *     id: string,
     *     parent_id: ?string,
     *     title: string,
     *     name: string,
     *     subtitle: string,
     *     badge: string,
     *     accent: string,
     *     collapsed: bool,
     *     order: int
     * }
     */
    private function node(
        string $id,
        ?string $parentId,
        string $title,
        string $name,
        string $subtitle,
        string $badge,
        string $accent,
        int $order,
    ): array {
        return [
            'id' => $id,
            'parent_id' => $parentId,
            'title' => $title,
            'name' => $name,
            'subtitle' => $subtitle,
            'badge' => $badge,
            'accent' => $accent,
            'collapsed' => false,
            'order' => $order,
        ];
    }
}
