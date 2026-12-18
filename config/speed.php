<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Speed Selangor Management System (SSMS) settings
    |--------------------------------------------------------------------------
    */

    // System name shown in the navbar, page titles and PDF reports
    'name' => 'Speed Selangor',
    'full_name' => 'Sistem Pengurusan Speed Selangor',
    'council' => env('SPEED_COUNCIL', 'Majlis Perbandaran Kuala Selangor'),

    // Speed Selangor processing target (days). Applications older than this
    // (since submission) and not yet decided are "Melebihi 14 Hari" (overdue).
    'target_days' => (int) env('SPEED_TARGET_DAYS', 14),

    // Prefix for the file number (No. Fail) given on submit, e.g. MPKS/0001
    'reference_prefix' => 'MPKS',

    // Committee meeting that decides applications after verification
    'meeting' => [
        'department' => env('SPEED_MEETING_DEPARTMENT', 'Jabatan Perancang Bandar'),
        'title_example' => 'Mesyuarat Jawatankuasa OSC Bil. 1/' . date('Y'),
    ],

    // Pegawai Bertanggungjawab that the officer can appoint (dropdown, max 3).
    // They are not system users: choosing a name fills in the position and department.
    'pegawai' => [
        ['name' => 'Encik Hafiz bin Omar', 'position' => 'Penolong Pegawai Perancang Bandar', 'department' => 'Jabatan Perancang Bandar'],
        ['name' => 'Puan Norazlina binti Ahmad', 'position' => 'Pegawai Perancang Bandar', 'department' => 'Jabatan Perancang Bandar'],
        ['name' => 'Encik Kumaran a/l Rajan', 'position' => 'Penolong Pegawai Perancang Bandar', 'department' => 'Jabatan Perancang Bandar'],
    ],

    // Zones of the Jabatan Perancang Bandar. The officer sets the zone of each application
    // (search and filter by zone). Change the names here when the department confirms them.
    'zones' => ['Zon 1', 'Zon 2', 'Zon 3'],

    // Processing days are counted in WORKING DAYS (Monday to Friday, minus the public
    // holidays below). Officers get a reminder this many working days before the target.
    'reminder_days_before' => 2,

    // Public holidays in Selangor (federal + state), used to count working days.
    // Sources: officeholidays.com (2026) and the 2027 list from the Prime Minister's
    // Department (via FMM, 27 Aug 2026). Add new years / extra holidays here.
    'holidays' => [
        // 2026
        '2026-01-01', '2026-02-02', '2026-02-17', '2026-02-18', '2026-03-20', '2026-03-23',
        '2026-05-01', '2026-05-27', '2026-06-01', '2026-06-17', '2026-08-25', '2026-08-31',
        '2026-09-01', '2026-09-16', '2026-10-26', '2026-11-09', '2026-12-11', '2026-12-25',
        // 2027
        '2027-01-01', '2027-01-22', '2027-02-08', '2027-02-24', '2027-03-10', '2027-03-11',
        '2027-05-17', '2027-05-20', '2027-06-07', '2027-06-08', '2027-08-16', '2027-08-31',
        '2027-09-16', '2027-10-28',
    ],

    // Mukim in the Kuala Selangor district (dropdown on the application form)
    'mukims' => [
        'Api-Api', 'Ujong Permatang', 'Ulu Tinggi', 'Ijok', 'Jeram',
        'Kuala Selangor', 'Pasangan', 'Tanjong Karang', 'Bestari Jaya',
    ],

    // Map: where the site map starts. The pin itself is not restricted to an area.
    'location' => [
        'center' => [3.3405, 101.2504], // Kuala Selangor
    ],

    // Uploaded documents
    // 'local' = storage/app/private: files are NOT public, they are only
    // shown through the system after checking who is logged in.
    'upload' => [
        'disk' => 'local',
        'max_kb' => 10240, // 10 MB per file
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],

];