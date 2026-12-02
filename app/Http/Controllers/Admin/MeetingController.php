<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ApplicationStatus;
use App\Enums\MeetingResult;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\Notifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Committee meeting (SSMS-UC-400, after the documents are verified).
 * - The meeting is scheduled on the verification page ("Sahkan & Jadualkan Mesyuarat", see validateSchedule()).
 * - "Tukar Tarikh Mesyuarat": the officer changes the date/time; the applicant is notified again.
 * - "Rekod Keputusan": after the meeting the officer records the result, the reason / amendments,
 *   who approved it and the minutes (summary + PDF). The result sets the final status and the
 *   applicant is notified automatically.
 */
class MeetingController extends Controller
{
    /**
     * Rules for the Pegawai Bertanggungjawab + meeting schedule.
     * Returns the fields for the `meetings` table. $dateOnly = reschedule (date and time only).
     */
    public static function validateSchedule(Request $request, bool $dateOnly = false): array
    {
        $rules = [
            'meeting_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'meeting_time' => ['required', 'date_format:H:i'],
        ];

        if (! $dateOnly) {
            $rules += [
                // chosen from the list in config/speed.php (position and department come from the list)
                'officer_name' => ['required', Rule::in(collect(config('speed.pegawai'))->pluck('name')->all())],
                'meeting_title' => ['required', 'string', 'max:255'],
                'department' => ['required', 'string', 'max:255'],
            ];
        }

        $data = $request->validate($rules, [
            'required' => 'Sila isi :attribute.',
            'max' => ':attribute terlalu panjang.',
            'officer_name.required' => 'Sila pilih Pegawai Bertanggungjawab.',
            'officer_name.in' => 'Sila pilih Pegawai Bertanggungjawab daripada senarai.',
            'meeting_date.date_format' => 'Tarikh mesyuarat tidak sah.',
            'meeting_date.after_or_equal' => 'Tarikh mesyuarat tidak boleh sebelum hari ini.',
            'meeting_time.date_format' => 'Masa mesyuarat tidak sah.',
        ], [
            'officer_name' => 'Nama Pegawai',
            'meeting_title' => 'Nama / Bil. Mesyuarat',
            'department' => 'Jabatan Mengendalikan',
            'meeting_date' => 'Tarikh Mesyuarat',
            'meeting_time' => 'Masa Mesyuarat',
        ]);

        if (! $dateOnly) {
            $pegawai = collect(config('speed.pegawai'))->firstWhere('name', $data['officer_name']);
            $data['officer_position'] = $pegawai['position'];
            $data['officer_department'] = $pegawai['department'];
        }

        $data['meeting_at'] = Carbon::createFromFormat('Y-m-d H:i', $data['meeting_date'] . ' ' . $data['meeting_time']);
        unset($data['meeting_date'], $data['meeting_time']);

        return $data;
    }

    /** Form "Tukar Tarikh Mesyuarat" */
    public function reschedule(Application $application): View|RedirectResponse
    {
        if ($redirect = $this->mustBeScheduled($application)) {
            return $redirect;
        }

        $application->load(['vendor', 'meeting']);

        return view('admin.meetings.reschedule', compact('application'));
    }

    /** Save the new date/time and notify the applicant */
    public function updateSchedule(Request $request, Application $application): RedirectResponse
    {
        if ($redirect = $this->mustBeScheduled($application)) {
            return $redirect;
        }

        $data = self::validateSchedule($request, true);
        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $meeting = $application->meeting;
        $oldWhen = $meeting->when();

        if ($data['meeting_at']->equalTo($meeting->meeting_at)) {
            return back()->withInput()->withErrors(['meeting_date' => 'Sila pilih tarikh atau masa yang berbeza daripada jadual sekarang.']);
        }

        DB::transaction(function () use ($application, $meeting, $data, $oldWhen, $request) {
            $meeting->update([
                'meeting_at' => $data['meeting_at'],
                'reschedule_count' => $meeting->reschedule_count + 1,
                // reminders are sent again for the new date
                'reminder_sent_at' => null,
                'overdue_alert_sent_at' => null,
            ]);

            // Timeline entry (status stays "Dalam Semakan")
            $application->statusHistories()->create([
                'status' => ApplicationStatus::Scheduled->value,
                'remarks' => 'Tarikh mesyuarat ditukar daripada ' . $oldWhen . ' kepada ' . $meeting->when() . '.'
                    . ($request->filled('reason') ? ' Sebab: ' . $request->input('reason') : ''),
                'updated_by_admin_id' => Auth::guard('admin')->id(),
            ]);

            Notifier::meetingRescheduled($application, $meeting, $oldWhen);
        });

        return redirect()->route('admin.applications.show', $application)
            ->with('success', 'Tarikh mesyuarat bagi ' . $application->reference_no . ' telah ditukar kepada ' . $meeting->when() . '. Pemohon telah dimaklumkan.');
    }

    /** Form "Rekod Keputusan Mesyuarat" (only while the meeting is scheduled) */
    public function create(Application $application): View|RedirectResponse
    {
        if ($redirect = $this->mustBeScheduled($application)) {
            return $redirect;
        }

        $application->load(['vendor', 'meeting']);

        return view('admin.meetings.create', compact('application'));
    }

    /** Save the decision, set the final status and notify the applicant */
    public function store(Request $request, Application $application): RedirectResponse
    {
        if ($redirect = $this->mustBeScheduled($application)) {
            return $redirect;
        }

        $result = MeetingResult::tryFrom((string) $request->input('result'));

        $data = $request->validate([
            'result' => ['required', Rule::enum(MeetingResult::class)],
            'reason' => [Rule::requiredIf($result === MeetingResult::Ditolak), 'nullable', 'string', 'max:2000'],
            'amendments' => [Rule::requiredIf($result === MeetingResult::LulusDenganPindaan), 'nullable', 'string', 'max:2000'],
            'approver_name' => ['required', 'string', 'max:255'],
            'approver_position' => ['required', 'string', 'max:255'],
            'minutes_summary' => ['required', 'string', 'max:3000'],
            'minutes_file' => ['required', 'file', 'mimes:pdf', 'max:' . config('speed.upload.max_kb')],
            'confirm' => ['accepted'],
        ], [
            'required' => 'Sila isi :attribute.',
            'max' => ':attribute terlalu panjang.',
            'result.required' => 'Sila pilih keputusan mesyuarat.',
            'reason.required' => 'Sebab penolakan wajib diisi supaya pemohon tahu mengapa permohonan ditolak.',
            'amendments.required' => 'Sila nyatakan pindaan yang perlu dibuat oleh pemohon.',
            'minutes_file.required' => 'Sila muat naik minit mesyuarat (PDF).',
            'minutes_file.mimes' => 'Minit mesyuarat mesti dalam format PDF.',
            'minutes_file.max' => 'Saiz minit mesyuarat tidak boleh melebihi ' . (config('speed.upload.max_kb') / 1024) . ' MB.',
            'confirm.accepted' => 'Sila sahkan bahawa maklumat keputusan mesyuarat adalah tepat.',
        ], [
            'approver_name' => 'Nama Pelulus',
            'approver_position' => 'Jawatan Pelulus',
            'minutes_summary' => 'Ringkasan Minit',
        ]);

        $file = $request->file('minutes_file');
        $path = $file->storeAs(
            'meetings/' . $application->application_id,
            'minit-' . Str::random(10) . '.pdf',
            config('speed.upload.disk')
        );

        $meeting = DB::transaction(function () use ($application, $data, $result, $file, $path) {
            $meeting = $application->meeting;
            $meeting->update([
                'result' => $result,
                'reason' => $result === MeetingResult::Ditolak ? $data['reason'] : null,
                'amendments' => $result === MeetingResult::LulusDenganPindaan ? $data['amendments'] : null,
                'approver_name' => $data['approver_name'],
                'approver_position' => $data['approver_position'],
                'minutes_summary' => $data['minutes_summary'],
                'minutes_file_name' => $file->getClientOriginalName(),
                'minutes_file_path' => $path,
                'decided_at' => now(),
                'recorded_by_admin_id' => Auth::guard('admin')->id(),
            ]);

            // Final status + timeline entry + notification to the applicant
            $application->changeStatus($result->applicationStatus(), $meeting->summaryLine(), Auth::guard('admin')->id());

            return $meeting;
        });

        return redirect()->route('admin.applications.show', $application)
            ->with('success', 'Keputusan mesyuarat bagi ' . $application->reference_no . ' (' . $meeting->result->label() . ') telah direkod dan pemohon telah dimaklumkan.');
    }

    /** Minutes PDF */
    public function minutes(Application $application): Response
    {
        return self::minutesResponse($application);
    }

    /** Shared by the officer and the applicant download */
    public static function minutesResponse(Application $application): Response
    {
        $meeting = $application->meeting;
        abort_unless($meeting && $meeting->minutes_file_path, 404);

        $disk = Storage::disk(config('speed.upload.disk'));
        abort_unless($disk->exists($meeting->minutes_file_path), 404);

        return $disk->response($meeting->minutes_file_path, $meeting->minutes_file_name);
    }

    /** Scheduling changes and the decision are only allowed while the application is "Dalam Semakan" */
    private function mustBeScheduled(Application $application): ?RedirectResponse
    {
        if ($application->current_status !== ApplicationStatus::Scheduled || ! $application->meeting) {
            return redirect()->route('admin.applications.show', $application)
                ->with('error', 'Tindakan ini hanya boleh dibuat bagi permohonan yang mesyuaratnya telah dijadualkan.');
        }

        return null;
    }
}
