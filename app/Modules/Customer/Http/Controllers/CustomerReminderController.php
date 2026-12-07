<?php

namespace App\Modules\Customer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Customer\Services\CustomerReminderService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerReminderController extends Controller
{
    public function index(Request $request, CustomerReminderService $reminderService): View
    {
        return view('bengkel.pengingat-saya', [
            'reminders' => $reminderService->forUser($request->user()),
        ]);
    }
}
