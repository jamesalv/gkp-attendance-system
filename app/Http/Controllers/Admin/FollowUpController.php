<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\FollowUpChecker;
use Illuminate\Http\Request;

class FollowUpController extends Controller
{
    public function __invoke(Request $request)
    {
        // $this->authorize('run-followups'); // <- define a Gate/Policy or replace with middleware

        $request->validate([
            'notify' => 'sometimes|boolean',
            'to'     => 'nullable|string',
        ]);

        // Option A: run synchronously
        $summary = app(FollowUpChecker::class)->run(
            (bool)$request->boolean('notify'),
            $request->input('to')
        );

        // Option B (recommended if it’s heavy): dispatch a Job instead.
        // dispatch(new \App\Jobs\RunFollowUpsJob($request->boolean('notify'), $request->input('to')));
        // $summary = ['queued' => true];

        return redirect()
            ->route('admin.members.index')
            ->with(
                'success',
                "Cek Anjangsana selesai. Hapus: {$summary['deleted']}, Buat: {$summary['created']}" .
                    (!empty($summary['notified']) ? ' (WA terkirim)' : '')
            );
    }
}
