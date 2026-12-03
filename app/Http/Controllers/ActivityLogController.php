<?php

namespace App\Http\Controllers;

use App\Models\ExpenseGroup;
use Illuminate\Contracts\View\View;

class ActivityLogController extends Controller
{
    public function index(ExpenseGroup $group): View
    {
        return view('activity.index', [
            'group' => $group,
            'logs' => $group->activityLogs()->with('user')->latest()->latest('id')->paginate(30),
        ]);
    }
}
