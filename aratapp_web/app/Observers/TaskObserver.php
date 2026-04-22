<?php

namespace App\Observers;

use App\Models\Task;
use App\Models\AssetStatus;

class TaskObserver
{
    /**
     * Handle the Task "created" event.
     */
    public function created(Task $task): void
    {
        //
    }

    /**
     * Handle the Task "updated" event.
     */
    public function updated(Task $task): void
    {
        if (!$task->wasChanged('status_id')) return;

        $status = $task->status;

        if (in_array($status->slug, ['befejezett', 'megszakitott', 'torolve'])) {
            $aktiv = AssetStatus::where('slug', 'aktiv')->first();
            if (!$aktiv) return;

            if ($task->vehicle_id) {
                $task->vehicle->update(['status_id' => $aktiv->id]);
            }

            if ($task->implement_id) {
                $task->implement->update(['status_id' => $aktiv->id]);
            }
        }
    }

    public function deleting(Task $task): void
    {
        $aktiv = AssetStatus::where('slug', 'aktiv')->first();
        if (!$aktiv) return;

        if ($task->vehicle_id) {
            $task->vehicle->update(['status_id' => $aktiv->id]);
        }

        if ($task->implement_id) {
            $task->implement->update(['status_id' => $aktiv->id]);
        }
    }
    /**
     * Handle the Task "deleted" event.
     */
    public function deleted(Task $task): void
    {
        //
    }

    /**
     * Handle the Task "restored" event.
     */
    public function restored(Task $task): void
    {
        //
    }

    /**
     * Handle the Task "force deleted" event.
     */
    public function forceDeleted(Task $task): void
    {
        //
    }
}
