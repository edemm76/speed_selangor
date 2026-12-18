<?php

namespace Database\Seeders;

use App\Enums\ApplicantType;
use App\Enums\ApplicationStatus as S;
use App\Enums\MeetingResult;
use App\Enums\PermitType;
use App\Enums\VendorStatus;
use App\Models\Administrator;
use App\Models\Application;
use App\Models\Meeting;
use App\Models\Notification;
use App\Models\UserNotification;
use App\Models\Vendor;
use App\Services\Notifier;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Example data: 20 applicants (10 individuals + 10 companies) and 20 complete
 * submitted applications (+ 1 draft), covering every status. Each application has
 * real sample PDF documents, a full status history, verification records, meeting
 * decisions (for decided applications) and the notifications each step would send.
 *
 * Run with: php artisan migrate:fresh --seed
 */
class SpeedSelangorSeeder extends Seeder
{
    private Administrator $officer;

    public function run(): void
    {
        // Start with clean example files (database is wiped by migrate:fresh)
        $disk = Storage::disk(config('speed.upload.disk'));
        foreach (['applications', 'meetings', 'reports'] as $folder) {
            $disk->deleteDirectory($folder);
        }

        /* ---------------- Administrators (PBT) ---------------- */

        Administrator::create([
            'name' => 'Pentadbir Sistem',
            'email' => 'admin@speedselangor.test',
            'no_phone' => '03-32891234',
            'password_hash' => 'Admin@123',
            'role' => 'super_admin',
        ]);

        $this->officer = Administrator::create([
            'name' => 'Nur Aisyah binti Kamal',
            'email' => 'pegawai@speedselangor.test',
            'no_phone' => '03-32895678',
            'password_hash' => 'Pegawai@123',
            'role' => 'pegawai',
        ]);

        /* ---------------- Applicants: 10 companies + 10 individuals ----------------
           All passwords: Vendor@123                                                  */

        $v = [];
        // Companies
        $v['binaan'] = $this->company('Binaan Maju Sdn Bhd', '201901012345', 'Ahmad Faizal bin Rahman', 'vendor@speedselangor.test', '012-3456789', 'No. 12, Jalan Klinik, 45000 Kuala Selangor, Selangor');
        $v['teguh'] = $this->company('Teguh Jaya Enterprise', 'SA0123456-X', 'Lim Wei Ming', 'vendor2@speedselangor.test', '013-9876543', 'Lot 88, Jalan Bukit Belimbing, 45000 Kuala Selangor, Selangor');
        $v['cahaya'] = $this->company('Cahaya Bina Resources', '202301045678', 'Siti Hajar binti Osman', 'pending@speedselangor.test', '017-2223344', 'No. 5, Jalan Tanjung Karang, 45500 Tanjong Karang, Selangor', VendorStatus::Pending);
        $v['lama'] = $this->company('Kontraktor Lama Sdn Bhd', '200801099999', 'Rajesh a/l Kumar', 'suspended@speedselangor.test', '019-5556677', 'No. 3, Jalan Ijok, 45600 Bestari Jaya, Selangor', VendorStatus::Suspended);
        $v['alam'] = $this->company('Perunding Alam Bina', '201501023456', 'Ir. Mohd Fadzli bin Hamid', 'alambina@speedselangor.test', '03-32894455', 'No. 21, Jalan Sultan Ibrahim, 45000 Kuala Selangor, Selangor');
        $v['mega'] = $this->company('Mega Kontraktor Sdn Bhd', '201201034567', 'Tan Chee Keong', 'megakontraktor@speedselangor.test', '012-6677889', 'Lot 15, Kawasan Perindustrian Bukit Rotan, 45700 Kuala Selangor, Selangor');
        $v['hijau'] = $this->company('Hijau Lestari Development Sdn Bhd', '201801045678', 'Nor Azlina binti Yusof', 'hijaulestari@speedselangor.test', '019-3344556', 'No. 8, Jalan Kapar, 45000 Kuala Selangor, Selangor');
        $v['teknik'] = $this->company('Teknik Jaya Engineering', 'SA0987654-T', 'Muthu a/l Ramasamy', 'teknikjaya@speedselangor.test', '016-2233445', 'No. 4, Jalan Raja Abdullah, 45000 Kuala Selangor, Selangor');
        $v['sinar'] = $this->company('Sinar Harapan Properties Sdn Bhd', '202001056789', 'Wong Mei Ling', 'sinarharapan@speedselangor.test', '012-9988776', 'Lot 230, Jalan Bukit Melawati, 45000 Kuala Selangor, Selangor');
        $v['bumi'] = $this->company('Bumi Selatan Builders', 'SA0456789-B', 'Kamarul Ariffin bin Daud', 'bumiselatan@speedselangor.test', '013-4455667', 'No. 17, Jalan Tengku Ampuan Jemaah, 45500 Tanjong Karang, Selangor');

        // Individuals
        $v['hafiz'] = $this->individual('Mohd Hafiz bin Ismail', '900101-10-5678', 'individu@speedselangor.test', '011-23456789', 'No. 15, Jalan Melati 3, Taman Melati, 45000 Kuala Selangor, Selangor');
        $v['siti'] = $this->individual('Siti Aminah binti Ahmad', '880512-10-6234', 'sitiaminah@speedselangor.test', '012-3344112', 'No. 7, Jalan Bestari 2, Taman Bestari, 45000 Kuala Selangor, Selangor');
        $v['rahim'] = $this->individual('Rahim bin Abdullah', '750823-10-5121', 'rahim@speedselangor.test', '019-8877665', 'No. 33, Jalan Seri Tanjung 4, Taman Seri Tanjung, 45500 Tanjong Karang, Selangor');
        $v['nurul'] = $this->individual('Nurul Huda binti Hassan', '920304-10-5568', 'nurulhuda@speedselangor.test', '017-6655443', 'No. 2, Jalan Melawati 6, Taman Melawati, 45000 Kuala Selangor, Selangor');
        $v['lim'] = $this->individual('Lim Ah Kow', '680915-10-5013', 'limahkow@speedselangor.test', '012-2211334', 'No. 45, Jalan Pasar Baru, 45000 Kuala Selangor, Selangor');
        $v['kavitha'] = $this->individual('Kavitha a/p Raman', '850706-10-5432', 'kavitha@speedselangor.test', '016-7788990', 'No. 19, Jalan Ijok Permai 1, Taman Ijok Permai, 45600 Bestari Jaya, Selangor');
        $v['zaki'] = $this->individual('Ahmad Zaki bin Mansor', '790228-10-5677', 'ahmadzaki@speedselangor.test', '013-5566778', 'No. 10, Jalan Kampung Kuantan, 45000 Kuala Selangor, Selangor');
        $v['zainab'] = $this->individual('Zainab binti Omar', '820419-10-5890', 'zainab@speedselangor.test', '011-33445566', 'No. 28, Jalan Sungai Sembilang, 45800 Jeram, Selangor');
        $v['farid'] = $this->individual('Farid bin Kassim', '950110-10-5245', 'farid@speedselangor.test', '014-2233446', 'No. 6, Jalan Assam Jawa, 45700 Kuala Selangor, Selangor');
        $v['mei'] = $this->individual('Chong Mei Yee', '970621-10-5786', 'meiyee@speedselangor.test', '012-8899001', 'No. 11, Jalan Bukit Rotan 2, 45700 Kuala Selangor, Selangor');

        /* ---------------- Applications ----------------
           Steps: [status, gap in days since the previous step, remark, by vendor?]
           The "Dalam Semakan" step (S::Scheduled) appoints the Pegawai and schedules the meeting;
           a following Approved / Rejected step records the meeting decision.  */

        // A draft (only the applicant sees it)
        $this->application($v['binaan'], PermitType::KebenaranMerancang,
            'Cadangan Pembinaan 2 Unit Rumah Kedai 2 Tingkat', 'Lot 1201, Jalan Raja Abdullah, 45000 Kuala Selangor',
            null, []);

        // MPKS/0001 Dihantar (new)
        $this->application($v['binaan'], PermitType::KebenaranMerancang,
            'Cadangan Pembinaan Sebuah Bangunan Pejabat 2 Tingkat', 'Lot 455, Jalan Kapar, 45000 Kuala Selangor',
            2, [[S::Submitted]]);

        // MPKS/0002 Semakan Dokumen
        $this->application($v['binaan'], PermitType::KebenaranMerancang,
            'Cadangan Pembinaan 6 Unit Rumah Kedai 3 Tingkat', 'Lot 612, Jalan Klinik, 45000 Kuala Selangor',
            6, [[S::Submitted], [S::UnderReview, 1]]);

        // MPKS/0003 Tindakan Diperlukan
        $this->application($v['binaan'], PermitType::KebenaranMerancang,
            'Cadangan Pecah Sempadan Tanah Pertanian', 'Lot 7788, Mukim Ijok, 45600 Kuala Selangor',
            10, [[S::Submitted], [S::UnderReview, 1], [S::ActionRequired, 1, 'Dokumen perlu dikemas kini: Salinan Geran Tanah. Sila kemukakan salinan geran tanah yang terkini dan jelas.']]);

        // MPKS/0004 Dalam Semakan: meeting in 6 days (the date was changed once)
        $this->application($v['binaan'], PermitType::KebenaranMerancang,
            'Cadangan Pembinaan Gudang Simpanan Satu Tingkat', 'Lot 3030, Kawasan Perindustrian Bukit Rotan, 45700 Kuala Selangor',
            28, [[S::Submitted], [S::UnderReview, 1], [S::Scheduled, 1]],
            ['no' => '25/2026', 'at' => now()->addDays(6)->setTime(10, 0), 'first_at' => now()->subDays(4)->setTime(10, 0),
             'reschedule_reason' => 'Mesyuarat ditangguhkan kerana pengerusi bertugas di luar daerah.']);

        // MPKS/0005 Diluluskan (Lulus) in 3 days
        $this->application($v['binaan'], PermitType::KebenaranMerancang,
            'Cadangan Pembinaan 4 Unit Rumah Berkembar 2 Tingkat', 'Lot 1380, Jalan Seri Tanjung, 45500 Tanjong Karang',
            12, [[S::Submitted], [S::UnderReview, 1], [S::Scheduled, 1], [S::Approved, 1]],
            ['result' => MeetingResult::Lulus, 'no' => '21/2026']);

        // MPKS/0006 Semakan Dokumen (documents being checked), past the target
        $this->application($v['teguh'], PermitType::KebenaranMerancang,
            'Cadangan Pembinaan Surau Kampung 1 Tingkat', 'Lot 99, Kampung Kuantan, 45000 Kuala Selangor',
            26, [[S::Submitted], [S::UnderReview, 1]]);

        // MPKS/0007 Ditolak at the meeting
        $this->application($v['teguh'], PermitType::KebenaranMerancang,
            'Cadangan Stesen Minyak di Tanah Pertanian', 'Lot 1500, Jalan Kuala Selangor - Sabak Bernam',
            9, [[S::Submitted], [S::UnderReview, 1], [S::Scheduled, 1], [S::Rejected, 1]],
            ['result' => MeetingResult::Ditolak, 'no' => '22/2026',
             'reason' => 'Cadangan bercanggah dengan zon guna tanah pertanian dalam Rancangan Tempatan Daerah Kuala Selangor.']);

        // MPKS/0008 Semakan Dokumen
        $this->application($v['hafiz'], PermitType::KebenaranMerancang,
            'Cadangan Membina Sebuah Rumah Kediaman Setingkat', 'Lot 1123, Kampung Bukit Belimbing, 45000 Kuala Selangor',
            3, [[S::Submitted], [S::UnderReview, 1]]);

        // MPKS/0009 Dihantar
        $this->application($v['siti'], PermitType::KebenaranMerancang,
            'Cadangan Membina Sebuah Rumah Kediaman 2 Tingkat', 'Lot 2210, Kampung Sungai Sembilang, 45800 Jeram',
            1, [[S::Submitted]]);

        // MPKS/0010 Dihantar
        $this->application($v['alam'], PermitType::KebenaranMerancang,
            'Cadangan Pembangunan 24 Unit Rumah Teres Satu Tingkat', 'Lot 2045 & 2046, Mukim Jeram, 45800 Kuala Selangor',
            1, [[S::Submitted]]);

        // MPKS/0011 Dihantar semula after Tindakan Diperlukan (back in review), near the target (reminder)
        $this->application($v['rahim'], PermitType::KebenaranMerancang,
            'Cadangan Tukar Guna Rumah Kediaman kepada Taska', 'No. 33, Jalan Seri Tanjung 4, Taman Seri Tanjung, 45500 Tanjong Karang',
            18, [[S::Submitted], [S::UnderReview, 1],
                [S::ActionRequired, 1, 'Dokumen perlu dikemas kini: Pelan Lokasi / Tapak. Pelan tidak menunjukkan ruang letak kereta dan kawasan menurunkan kanak-kanak.'],
                [S::UnderReview, 3, 'Permohonan dihantar semula oleh pemohon selepas pembetulan. Catatan pemohon: Pelan tapak telah dikemas kini dengan ruang letak kereta.', true, ['pelan_lokasi']]]);

        // MPKS/0012 Tindakan Diperlukan
        $this->application($v['mega'], PermitType::KebenaranMerancang,
            'Cadangan Pembinaan Kilang Satu Tingkat dan Pejabat Dua Tingkat', 'Lot 77, Kawasan Perindustrian Bukit Rotan, 45700 Kuala Selangor',
            5, [[S::Submitted], [S::UnderReview, 1],
                [S::ActionRequired, 1, 'Dokumen perlu dikemas kini: Laporan Cadangan Pemajuan. Laporan tidak menyatakan kajian impak lalu lintas bagi laluan keluar masuk kenderaan berat.']]);

        // MPKS/0013 Dalam Semakan: meeting tomorrow (officers get a reminder)
        $this->application($v['nurul'], PermitType::KebenaranMerancang,
            'Cadangan Membina Sebuah Rumah Kediaman Setingkat Berserta Porch', 'Lot 3341, Jalan Bukit Melawati, 45000 Kuala Selangor',
            7, [[S::Submitted], [S::UnderReview, 1], [S::Scheduled, 2]],
            ['no' => '24/2026', 'at' => now()->addDay()->setTime(14, 30)]);

        // MPKS/0014 Dalam Semakan: meeting held yesterday, decision not recorded yet
        $this->application($v['hijau'], PermitType::KebenaranMerancang,
            'Cadangan Pembangunan Taman Perumahan Mampu Milik', 'Lot 5120, Mukim Ijok, 45600 Kuala Selangor',
            25, [[S::Submitted], [S::UnderReview, 2], [S::Scheduled, 3]],
            ['no' => '23/2026', 'at' => now()->subDay()->setTime(10, 0)]);

        // MPKS/0015 Diluluskan (Lulus) in 9 days
        $this->application($v['lim'], PermitType::KebenaranMerancang,
            'Cadangan Tukar Guna Rumah Kediaman kepada Kedai Runcit', 'No. 45, Jalan Pasar Baru, 45000 Kuala Selangor',
            25, [[S::Submitted], [S::UnderReview, 2], [S::Scheduled, 3], [S::Approved, 4]],
            ['result' => MeetingResult::Lulus, 'no' => '18/2026']);

        // MPKS/0016 Diluluskan after a resubmission, in 24 days (past the target: "not met" in the compliance table)
        $this->application($v['teknik'], PermitType::KebenaranMerancang,
            'Cadangan Pembinaan Bengkel Kenderaan Berat', 'Lot 310, Jalan Kuala Selangor - Klang, 45000 Kuala Selangor',
            30, [[S::Submitted], [S::UnderReview, 1],
                [S::ActionRequired, 2, 'Dokumen perlu dikemas kini: Pelan Lokasi / Tapak. Pelan tidak menunjukkan laluan masuk kecemasan dan zon penampan.'],
                [S::UnderReview, 4, 'Permohonan dihantar semula oleh pemohon selepas pembetulan. Catatan pemohon: Pelan tapak telah dipinda.', true, ['pelan_lokasi']],
                [S::Scheduled, 2], [S::Approved, 15]],
            ['result' => MeetingResult::Lulus, 'no' => '17/2026']);

        // MPKS/0017 Lulus dengan Pindaan
        $this->application($v['kavitha'], PermitType::KebenaranMerancang,
            'Cadangan Membina Sebuah Rumah Kediaman 2 Tingkat', 'Lot 1907, Jalan Ijok Permai, 45600 Bestari Jaya',
            14, [[S::Submitted], [S::UnderReview, 1], [S::Scheduled, 3], [S::Approved, 5]],
            ['result' => MeetingResult::LulusDenganPindaan, 'no' => '20/2026',
             'amendments' => 'Anjakkan bangunan sekurang-kurangnya 3 meter dari sempadan lot belakang dan sediakan longkang di sepanjang sempadan.']);

        // MPKS/0018 Lulus dengan Pindaan, in 22 days (past the target)
        $this->application($v['sinar'], PermitType::KebenaranMerancang,
            'Cadangan Pembangunan Bercampur Rumah Kedai dan Pangsapuri', 'Lot 880, Jalan Bukit Melawati, 45000 Kuala Selangor',
            30, [[S::Submitted], [S::UnderReview, 2], [S::Scheduled, 3], [S::Approved, 17]],
            ['result' => MeetingResult::LulusDenganPindaan, 'no' => '18/2026',
             'amendments' => 'Lebarkan jalan masuk utama kepada 20 meter dan tambah rezab kawasan lapang kepada 10% daripada keluasan tapak.']);

        // MPKS/0019 Ditolak at the meeting
        $this->application($v['zaki'], PermitType::KebenaranMerancang,
            'Cadangan Membina 2 Unit Rumah Kedai di Tanah Kampung', 'Lot 410, Kampung Kuantan, 45000 Kuala Selangor',
            21, [[S::Submitted], [S::UnderReview, 2], [S::Scheduled, 3], [S::Rejected, 5]],
            ['result' => MeetingResult::Ditolak, 'no' => '19/2026',
             'reason' => 'Cadangan rumah kedai bercanggah dengan zon kediaman kampung dalam Rancangan Tempatan dan tidak mematuhi keperluan anjakan bangunan.']);

        // MPKS/0020 Diluluskan (Lulus) in 6 days
        $this->application($v['zainab'], PermitType::KebenaranMerancang,
            'Cadangan Membina Sebuah Rumah Kediaman Setingkat', 'Lot 2588, Jalan Sungai Sembilang, 45800 Jeram',
            18, [[S::Submitted], [S::UnderReview, 1], [S::Scheduled, 2], [S::Approved, 3]],
            ['result' => MeetingResult::Lulus, 'no' => '19/2026']);

        // Meeting reminders to officers (tomorrow's meeting, meeting held without a decision)
        Artisan::call('speed:meeting-reminders');

        // Reminder to officers: 2 working days left before the target (e.g. 0011)
        Artisan::call('speed:deadline-reminders');

        // Alerts to officers for applications past the 14-working-day target (0004, 0006, 0014)
        Artisan::call('speed:notify-overdue');
    }

    /* ======================================================================
       Helpers
       ====================================================================== */

    /**
     * Lot number, mukim and zone for the sample data, taken from the site address.
     * (Zones are sample names from config('speed.zones'); the real split is set by the department.)
     */
    private function landDetails(string $address): array
    {
        static $pt = 4100;
        $lot = preg_match('/\bLot\s+([\d]+(?:\s*&\s*\d+)?)/i', $address, $m) ? 'Lot ' . $m[1] : 'PT ' . $pt++;

        $mukim = match (true) {
            str_contains($address, 'Jeram') || str_contains($address, 'Sungai Sembilang') => 'Jeram',
            str_contains($address, 'Ijok') || str_contains($address, 'Bestari Jaya') => 'Ijok',
            str_contains($address, 'Tanjong Karang') || str_contains($address, 'Sabak Bernam') => 'Tanjong Karang',
            default => 'Kuala Selangor',
        };
        $zones = config('speed.zones');
        $zone = match ($mukim) {
            'Kuala Selangor' => $zones[0],
            'Jeram', 'Ijok' => $zones[1],
            default => $zones[2],
        };

        return ['lot_no' => $lot, 'mukim' => $mukim, 'zone' => $zone];
    }

    private function company(string $name, string $ssm, string $pic, string $email, string $phone, string $address, VendorStatus $status = VendorStatus::Active): Vendor
    {
        return Vendor::create([
            'applicant_type' => ApplicantType::Company,
            'company_name' => $name,
            'registration_no' => $ssm,
            'pic_name' => $pic,
            'email' => $email,
            'no_phone' => $phone,
            'address' => $address,
            'password_hash' => 'Vendor@123',
            'status' => $status,
        ]);
    }

    private function individual(string $name, string $ic, string $email, string $phone, string $address): Vendor
    {
        return Vendor::create([
            'applicant_type' => ApplicantType::Individual,
            'pic_name' => $name,
            'ic_no' => $ic,
            'email' => $email,
            'no_phone' => $phone,
            'address' => $address,
            'password_hash' => 'Vendor@123',
            'status' => VendorStatus::Active,
        ]);
    }

    /**
     * Create one application with documents, then replay its steps:
     * status history, verification records, meeting decision and notifications.
     *
     * @param  int|null  $daysAgo  days since submission (null = draft)
     * @param  array  $steps  [status, gap days, remark, byVendor, replaced document types]
     * @param  array|null  $meeting  ['result', 'no', 'reason', 'amendments'] for the final decision
     */
    private function application(Vendor $vendor, PermitType $permit, string $title, string $address,
        ?int $daysAgo, array $steps, ?array $meeting = null): Application
    {
        $submittedAt = $daysAgo !== null ? now()->subDays($daysAgo)->setTime(9, 30) : null;

        $application = Application::create([
            'vendor_id' => $vendor->vendor_id,
            'reference_no' => $submittedAt ? Application::generateReferenceNo() : null,
            'permit_type' => $permit,
            'project_title' => $title,
            'project_description' => $this->description($permit, $title),
            'site_address' => $address,
            ...$this->landDetails($address),
            // site pin near the town in the address (inside Kuala Selangor district)
            'latitude' => $this->pin($address)[0],
            'longitude' => $this->pin($address)[1],
            'current_status' => S::Draft,
            'submitted_at' => $submittedAt,
        ]);

        if (! $submittedAt) {
            return $application; // a draft: no files or history yet
        }

        // Every required document, uploaded on the day of submission
        foreach ($permit->requiredDocuments($vendor->isCompany()) as $type => $label) {
            $this->storeDocument($application, $vendor, $type, $label, $submittedAt);
        }

        // Date of every step first (the meeting date = the day of the final decision)
        $dates = [];
        $at = $submittedAt->copy();
        foreach ($steps as $i => $step) {
            $at = $i === 0 ? $at : $at->copy()->addDays($step[1] ?? 0)->addHours(1);
            $dates[$i] = $at;
        }
        $last = count($steps) - 1;

        foreach ($steps as $i => $step) {
            [$status, $gap, $remark, $byVendor, $replaced] = $step + [1 => 0, 2 => null, 3 => null, 4 => []];
            $byVendor ??= $status === S::Submitted;
            $at = $dates[$i];
            $adminId = $byVendor ? null : $this->officer->admin_id;

            // Corrected documents uploaded again at resubmission
            foreach ($replaced as $type) {
                $old = $application->documents()->where('document_type', $type)->first();
                $disk = Storage::disk(config('speed.upload.disk'));
                $disk->delete($old->file_path);
                $old->delete();
                $this->storeDocument($application, $vendor, $type, $permit->requiredDocuments()[$type] . ' (Pindaan)', $at);
            }

            // Documents verified -> appoint the Pegawai and schedule the meeting
            if ($status === S::Scheduled) {
                $meetingAt = $i < $last ? $dates[$last]->copy()->setTime(10, 0) : ($meeting['first_at'] ?? $meeting['at']);
                $remark = $this->scheduleMeeting($application, $meeting ?? [], $meetingAt, $at)->scheduleLine();
            }

            // Final decision after the meeting
            if ($i === $last && $meeting && in_array($status, [S::Approved, S::Rejected])) {
                $remark = $this->recordDecision($application, $meeting, $at)->summaryLine();
            }

            $remark ??= $this->defaultRemark($status);

            $application->forceFill(['current_status' => $status])->save();
            $application->statusHistories()->forceCreate([
                'application_id' => $application->application_id,
                'status' => $status->value,
                'updated_by_admin_id' => $adminId,
                'remarks' => $remark,
                'created_at' => $at,
            ]);

            if (in_array($status, [S::ActionRequired, S::Scheduled])) {
                $application->verifications()->forceCreate([
                    'application_id' => $application->application_id,
                    'verified_by_admin_id' => $this->officer->admin_id,
                    'decision' => $status->value,
                    'notes' => $remark,
                    'created_at' => $at,
                ]);
            }

            // The notifications this step would have sent (same texts as the real system)
            $this->notify($application, $status, $remark, $adminId, $at);
        }

        // Meeting date changed once (still "Dalam Semakan")
        if (isset($meeting['first_at']) && $application->current_status === S::Scheduled) {
            $at = $at->copy()->addDays(2);
            $old = $application->meeting->when();
            $application->meeting->forceFill(['meeting_at' => $meeting['at'], 'reschedule_count' => 1])->save();
            $application->statusHistories()->forceCreate([
                'application_id' => $application->application_id,
                'status' => S::Scheduled->value,
                'updated_by_admin_id' => $this->officer->admin_id,
                'remarks' => 'Tarikh mesyuarat ditukar daripada ' . $old . ' kepada ' . $application->meeting->when() . '. Sebab: ' . $meeting['reschedule_reason'],
                'created_at' => $at,
            ]);
            $this->notify($application, null, '', null, $at, fn () => Notifier::meetingRescheduled($application, $application->meeting, $old));
        }

        // Keep the updated_at in step with the last change
        $application->forceFill(['updated_at' => $at])->saveQuietly();

        return $application;
    }

    /** Sample PDF for one required document */
    private function storeDocument(Application $application, Vendor $vendor, string $type, string $label, Carbon $at): void
    {
        $path = 'applications/' . $application->application_id . '/' . $type . '-' . Str::random(10) . '.pdf';

        Storage::disk(config('speed.upload.disk'))->put($path, $this->pdf([
            strtoupper($label),
            'DOKUMEN CONTOH UNTUK UJIAN SISTEM SAHAJA',
            '',
            'No. Fail    : ' . $application->reference_no,
            'Pemohon     : ' . $vendor->displayName(),
            'Projek      : ' . $application->project_title,
            'Alamat Tapak: ' . $application->site_address,
            'Tarikh      : ' . $at->format('d/m/Y'),
            '',
            'Semua nama dan nombor adalah rekaan.',
        ]));

        $application->documents()->forceCreate([
            'application_id' => $application->application_id,
            'document_type' => $type,
            'file_name' => str_replace('_', '-', $type) . '.pdf',
            'file_path' => $path,
            'uploaded_at' => $at,
        ]);
    }

    /** Appoint the Pegawai and schedule the meeting (verification step) */
    private function scheduleMeeting(Application $application, array $meeting, Carbon $meetingAt, Carbon $at): Meeting
    {
        // Pegawai from the dropdown list (config/speed.php)
        $list = config('speed.pegawai');
        $pegawai = $list[$application->application_id % count($list)];

        $record = $application->meeting()->forceCreate([
            'application_id' => $application->application_id,
            'officer_name' => $pegawai['name'],
            'officer_position' => $pegawai['position'],
            'officer_department' => $pegawai['department'],
            'meeting_title' => 'Mesyuarat Jawatankuasa OSC Bil. ' . ($meeting['no'] ?? '20/2026'),
            'meeting_at' => $meetingAt,
            'department' => config('speed.meeting.department'),
            'scheduled_by_admin_id' => $this->officer->admin_id,
            'created_at' => $at,
            'updated_at' => $at,
        ]);

        $application->setRelation('meeting', $record);

        return $record;
    }

    /** Record the meeting decision (given by the Pegawai Bertanggungjawab) */
    private function recordDecision(Application $application, array $meeting, Carbon $at): Meeting
    {
        $record = $application->meeting;

        $record->forceFill([
            'result' => $meeting['result']->value,
            'reason' => $meeting['reason'] ?? null,
            'amendments' => $meeting['amendments'] ?? null,
            'decided_at' => $at,
            'recorded_by_admin_id' => $this->officer->admin_id,
            'reminder_sent_at' => $at,
            'overdue_alert_sent_at' => $at,
            'updated_at' => $at,
        ])->save();

        return $record;
    }

    /** Site pin near the town named in the address (all inside Kuala Selangor district) */
    private function pin(string $address): array
    {
        $towns = [
            'Tanjong Karang' => [3.4232, 101.1905],
            'Jeram' => [3.2196, 101.3047],
            'Bestari Jaya' => [3.3925, 101.4172],
            'Ijok' => [3.3255, 101.4125],
            'Bukit Rotan' => [3.3335, 101.2925],
            'Sabak Bernam' => [3.4720, 101.1550],
            'Kampung Kuantan' => [3.3605, 101.2985],
        ];
        $base = [3.3392, 101.2575]; // Kuala Selangor town
        foreach ($towns as $name => $point) {
            if (str_contains($address, $name)) {
                $base = $point;
                break;
            }
        }

        // small offset so sites in the same town do not overlap (about 300 m)
        $seed = crc32($address);

        return [round($base[0] + (($seed % 61) - 30) / 10000, 7), round($base[1] + ((intdiv($seed, 61) % 61) - 30) / 10000, 7)];
    }

    /**
     * Send the step's notifications through the real Notifier, then date them to the step.
     * Older notifications are marked as read so only recent ones show as new.
     */
    private function notify(Application $application, ?S $status, string $remark, ?int $adminId, Carbon $at, ?\Closure $send = null): void
    {
        $lastNotification = Notification::max('notification_id') ?? 0;
        $lastRecipient = UserNotification::max('user_notification_id') ?? 0;

        $send ? $send() : Notifier::statusChanged($application, $status, $remark, $adminId);

        Notification::where('notification_id', '>', $lastNotification)->update(['created_at' => $at]);
        UserNotification::where('user_notification_id', '>', $lastRecipient)->update([
            'created_at' => $at,
            'read_at' => $at->lt(now()->subDays(3)) ? $at->copy()->addHours(2) : null,
        ]);
    }

    private function description(PermitType $permit, string $title): string
    {
        return "Permohonan kebenaran merancang bagi " . lcfirst($title) . ". Cadangan susun atur pembangunan disertakan bersama Laporan Cadangan Pemajuan.";
    }

    private function defaultRemark(S $status): string
    {
        return match ($status) {
            S::Submitted => 'Permohonan dihantar oleh pemohon.',
            S::UnderReview => 'Dokumen permohonan sedang disemak oleh pegawai.',
            S::ActionRequired => 'Maklumat tambahan diperlukan.',
            S::Approved => 'Permohonan diluluskan.',
            S::Rejected => 'Permohonan ditolak.',
            default => '',
        };
    }

    /** A small one-page PDF with lines of text (no extra library needed) */
    private function pdf(array $lines): string
    {
        $text = "BT /F1 16 Tf 50 790 Td 20 TL\n";
        foreach ($lines as $i => $line) {
            $safe = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $text .= ($i === 1 ? "/F1 10 Tf\n" : '') . "({$safe}) Tj T*\n";
        }
        $text .= 'ET';

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length ' . strlen($text) . " >>\nstream\n{$text}\nendstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $n => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($n + 1) . " 0 obj\n{$object}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objects) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf . "trailer\n<< /Size " . (count($objects) + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
