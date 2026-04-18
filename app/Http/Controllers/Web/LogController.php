<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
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

        return Inertia::render('Admin/Logs/Index', [
            'logs' => $query->paginate(30)->through(fn($log) => [
                'id'            => $log->id,
                'description'   => $log->description,
                'event'         => $log->event,
                'subject_type'  => class_basename($log->subject_type),
                'subject_id'    => $log->subject_id,
                'causer'        => $log->causer ? ($log->causer->prenom . ' ' . $log->causer->nom) : 'Système',
                'created_at'    => $log->created_at->format('d/m/Y H:i:s'),
                'properties'    => $log->properties->toArray(),
            ]),
            'filters' => ['subject' => $request->query('subject')],
        ]);
    }
}