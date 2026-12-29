<?php

namespace App\Http\Controllers;

use App\Notifications\RecruitmentNotification;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationInboxController extends Controller
{
    public function index(Request $request): View
    {
        if ($request->isMethod('GET')) {
            $request->user()->unseenInboxNotifications()->update(['inbox_seen_at' => now()]);
        }

        $unreadOnly = $request->query('filter') === 'unread';
        $query = $this->inbox($request);
        $unreadCount = (clone $query)->unread()->count();
        if ($unreadOnly) {
            $query->unread();
        }

        $isEmployer = $request->user()->isEmployer();

        return view('notifications.index', [
            'title' => 'Notifikasi',
            'notifications' => $query->orderByDesc('id')->paginate(12)->appends($unreadOnly ? ['filter' => 'unread'] : []),
            'unreadOnly' => $unreadOnly,
            'unreadCount' => $unreadCount,
            'inboxRoute' => $this->inboxRoute($request),
            'backRoute' => $isEmployer ? 'dashboard.employer' : 'dashboard.job_seeker',
            'backLabel' => $isEmployer ? 'Kembali ke dashboard' : 'Kembali ke profil',
        ]);
    }

    public function count(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json(
            [
                'unread' => $this->inbox($request)->unread()->count(),
                'unseen_inbox' => $user->unseenInboxNotifications()->count(),
                'unread_stage_updates' => $user->isJobSeeker() ? $user->unseenApplicationStageUpdates()->count() : 0,
            ],
            headers: ['Cache-Control' => 'private, no-store'],
        );
    }

    public function open(Request $request, string $notification): RedirectResponse
    {
        $entry = $this->inbox($request)->findOrFail($notification);
        $this->inbox($request)->unread()->whereKey($entry->id)->update(['read_at' => now()]);

        $id = $entry->data['record_id'];

        return match ($entry->data['target']) {
            'application' => redirect()->route('jobseeker.applications.status.show', $id),
            'vacancy' => redirect()->route('kelola-lowongan.show', $id),
            'candidates' => redirect()->route('employer.vacancies.applications', $id),
            default => redirect()->route($this->inboxRoute($request)),
        };
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->inbox($request)->unread()->update(['read_at' => now()]);

        return redirect()->route($this->inboxRoute($request))->with('status', 'Semua notifikasi sudah dibaca.');
    }

    private function inbox(Request $request): MorphMany
    {
        return $request->user()->notifications()->where('type', RecruitmentNotification::class);
    }

    private function inboxRoute(Request $request): string
    {
        return $request->user()->isEmployer() ? 'employer.notifications' : 'jobseeker.notifikasi';
    }
}
