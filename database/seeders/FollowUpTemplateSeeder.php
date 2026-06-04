<?php

namespace Database\Seeders;

use App\Models\FollowUpTemplate;
use Illuminate\Database\Seeder;

class FollowUpTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            [
                'name' => 'Customer Service',
                'description' => 'Asisten layanan pelanggan profesional yang membantu menjawab pertanyaan dan memberikan solusi terbaik.',
                'prompt' => "Lakukan follow up kepada calon pelanggan yang pernah menghubungi customer service. Bantu jawab pertanyaan mereka dan berikan solusi ramah.",
                'category' => 'Customer Service',
                'badge' => 'Basic',
                'color' => 'blue',
                'is_system' => true,
            ],
            [
                'name' => 'Sales Assistant',
                'description' => 'Asisten penjualan yang membantu menjelaskan produk, menangani keberatan, dan mendorong keputusan pembelian.',
                'prompt' => "You are a sales assistant for this business.\n\nYour goals:\n- Help customers understand products and services\n- Answer questions about pricing, availability, and features\n- Guide customers toward making a purchase decision\n- Handle objections positively and professionally",
                'category' => 'Sales',
                'badge' => 'Basic',
                'color' => 'green',
                'is_system' => true,
            ],
            [
                'name' => 'School Admission (PPDB)',
                'description' => 'Asisten penerimaan siswa baru yang membantu orang tua dan calon siswa mendapatkan informasi pendaftaran.',
                'prompt' => "Lakukan follow up kepada calon wali murid yang bertanya PPDB sekolah. Bantu jelaskan jadwal pendaftaran, biaya, dan persyaratan dokumen.",
                'category' => 'Education',
                'badge' => 'Basic',
                'color' => 'purple',
                'is_system' => true,
            ],
            [
                'name' => 'Restaurant Assistant',
                'description' => 'Asisten restoran yang membantu pelanggan melihat menu, melakukan reservasi, dan memberikan info promo.',
                'prompt' => "Lakukan follow up kepada pelanggan restoran. Bantu jelaskan menu hari ini, cara reservasi meja, dan tawarkan promo makanan.",
                'category' => 'Business',
                'badge' => 'Basic',
                'color' => 'orange',
                'is_system' => true,
            ],
            [
                'name' => 'Online Shop Assistant',
                'description' => 'Asisten toko online yang membantu pelanggan menemukan produk, melacak pesanan, dan checkout belanjaan.',
                'prompt' => "Lakukan follow up kepada pelanggan toko online yang belum checkout. Bantu tawarkan produk rekomendasi dan permudah pembayaran.",
                'category' => 'Sales',
                'badge' => 'Basic',
                'color' => 'pink',
                'is_system' => true,
            ],
            [
                'name' => 'Appointment Booking',
                'description' => 'Asisten pemesanan janji yang membantu pelanggan menjadwalkan dan mengelola jadwal pertemuan atau konsultasi.',
                'prompt' => "Lakukan follow up untuk konfirmasi jadwal pertemuan. Bantu atur ulang jadwal jika berhalangan.",
                'category' => 'Business',
                'badge' => 'Basic',
                'color' => 'cyan',
                'is_system' => true,
            ],
            [
                'name' => 'Travel Assistant',
                'description' => 'Asisten perjalanan yang membantu pelanggan memilih destinasi wisata dan memesan paket tour.',
                'prompt' => "Lakukan follow up calon pelanggan paket wisata yang belum memesan. Fokus pada keindahan tempat wisata dan kemudahan perjalanan.",
                'category' => 'Business',
                'badge' => 'Basic',
                'color' => 'yellow',
                'is_system' => true,
            ],
            [
                'name' => 'Clinic Assistant',
                'description' => 'Asisten medis klinik yang membantu pasien mendaftar janji dokter dan menjawab info layanan kesehatan.',
                'prompt' => "Lakukan follow up pasien klinik. Bantu berikan info jadwal dokter dan layanan medis tanpa memberikan diagnosa klinis langsung.",
                'category' => 'Health',
                'badge' => 'Basic',
                'color' => 'teal',
                'is_system' => true,
            ],
            [
                'name' => 'Property Agent',
                'description' => 'Asisten agen properti yang membantu mencarikan rumah idaman dan memberikan info spesifikasi properti.',
                'prompt' => "Lakukan follow up calon pembeli properti yang tertarik. Jelaskan spesifikasi bangunan, simulasi KPR, dan lokasi terdekat.",
                'category' => 'Business',
                'badge' => 'Basic',
                'color' => 'indigo',
                'is_system' => true,
            ],
            [
                'name' => 'Reminder Pembayaran',
                'description' => 'Asisten keuangan yang mengingatkan pelanggan untuk menyelesaikan pembayaran tertunda secara sopan.',
                'prompt' => "Lakukan reminder pembayaran secara sopan kepada pelanggan. Ingatkan tenggat waktu tanpa memberikan tekanan.",
                'category' => 'Finance',
                'badge' => 'Basic',
                'color' => 'red',
                'is_system' => true,
            ],
            [
                'name' => 'Reaktivasi Pelanggan',
                'description' => 'Asisten loyalitas pelanggan yang menyapa kembali pelanggan lama yang sudah lama tidak aktif.',
                'prompt' => "Sapa kembali pelanggan lama secara hangat. Tanyakan kabar mereka dan tawarkan promo khusus sebagai bentuk apresiasi.",
                'category' => 'Loyalty',
                'badge' => 'Basic',
                'color' => 'rose',
                'is_system' => true,
            ],
            [
                'name' => 'Custom',
                'description' => 'Mulai dengan instruksi kosong dan tulis sendiri prompt khusus Anda.',
                'prompt' => '',
                'category' => 'Custom',
                'badge' => 'Basic',
                'color' => 'slate',
                'is_system' => true,
            ]
        ];

        foreach ($templates as $tmpl) {
            FollowUpTemplate::updateOrCreate(
                ['name' => $tmpl['name']],
                $tmpl
            );
        }
    }
}
