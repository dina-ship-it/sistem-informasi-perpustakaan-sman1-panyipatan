<?php

namespace App\View\Composers;

use App\Models\User;
use App\Services\SiswaNotificationService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class SiswaLayoutComposer
{
    public function __construct(private SiswaNotificationService $notifications)
    {
    }

    public function compose(View $view): void
    {
        /** @var User|null $me */
        $me = Auth::user();

        if (! $me) {
            return;
        }

        $displayName = $me->display_name ?? $me->name;

        $view->with([
            'me'           => $me,
            'displayName'  => $displayName,
            'avatarUrl'    => $this->avatarUrl($me),
            'notif'        => $this->notifications->build($me),
            'notifReadUrl' => Route::has('siswa.notifications.readAll') ? route('siswa.notifications.readAll') : null,
        ]);
    }

    /** Foto profil dari kolom "photo" (storage publik); cadangan: kolom lain bila ada. */
    private function avatarUrl(User $me): ?string
    {
        $attrs = $me->getAttributes();

        foreach (['photo', 'foto', 'avatar', 'profile_photo_path'] as $col) {
            if (! empty($attrs[$col])) {
                $v = (string) $attrs[$col];

                return preg_match('#^https?://#', $v) ? $v : asset('storage/' . ltrim($v, '/'));
            }
        }

        return null;
    }
}