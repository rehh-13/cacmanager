<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class LogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('logs.view'), 403);

        $query = Activity::query()
            ->where('log_name', 'cac')
            ->with('causer')
            ->latest();

        if ($subject = $request->query('subject')) {
            $query->where('subject_type', 'like', "%{$subject}");
        }

        $paginated = $query->paginate(30);

        $usersMap = $this->preloadUsers($paginated->items());

        return Inertia::render('Admin/Logs/Index', [
            'logs' => $paginated->through(fn($log) => [
                'id'           => $log->id,
                'description'  => $log->description,
                'event'        => $log->event,
                'subject_type' => class_basename($log->subject_type),
                'subject_id'   => $log->subject_id,
                'causer'       => $log->causer ? ($log->causer->prenom . ' ' . $log->causer->nom) : 'Système',
                'created_at'   => $log->created_at->format('d/m/Y H:i:s'),
                'properties'   => $this->resolveUserIds($log->properties->toArray(), $usersMap),
            ]),
            'filters' => ['subject' => $request->query('subject')],
        ]);
    }

    private const USER_ID_FIELDS = [
        'validated_by', 'generated_by', 'created_by',
        'uploaded_by', 'responsable_it_id',
    ];

    private function preloadUsers(array $logs): Collection
    {
        $ids = collect();

        foreach ($logs as $log) {
            $props = $log->properties->toArray();
            foreach (self::USER_ID_FIELDS as $field) {
                foreach (['attributes', 'old'] as $section) {
                    $val = $props[$section][$field] ?? null;
                    if (is_int($val)) {
                        $ids->push($val);
                    }
                }
            }
        }

        return User::whereIn('id', $ids->unique())
            ->get()
            ->mapWithKeys(fn($u) => [$u->id => $u->prenom . ' ' . $u->nom]);
    }

    private function resolveUserIds(array $props, Collection $usersMap): array
    {
        foreach (self::USER_ID_FIELDS as $field) {
            foreach (['attributes', 'old'] as $section) {
                if (isset($props[$section][$field]) && is_int($props[$section][$field])) {
                    $id = $props[$section][$field];
                    $props[$section][$field] = $usersMap->get($id, $id);
                }
            }
        }

        return $props;
    }
}