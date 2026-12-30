<?php

namespace App\Http\Controllers\SwapCrm;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class ContactMessageController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->get('filter', 'all');
        if (! in_array($filter, ['all', 'unread', 'read'], true)) {
            $filter = 'all';
        }

        $query = ContactMessage::query()->newestFirst();

        if ($filter === 'unread') {
            $query->where('is_read', false);
        } elseif ($filter === 'read') {
            $query->where('is_read', true);
        }

        $messages = $query->paginate(24)->withQueryString();

        $counts = [
            'all' => ContactMessage::count(),
            'unread' => ContactMessage::unread()->count(),
            'read' => ContactMessage::where('is_read', true)->count(),
        ];

        $outreachToday = \App\Models\SwapLead::todaysOutreachCount();
        $outreachCap = (int) config('swap_crm.daily_outreach_cap', 30);

        return view('swap-crm.contact-messages', compact(
            'messages',
            'filter',
            'counts',
            'outreachToday',
            'outreachCap'
        ));
    }

    public function markRead(ContactMessage $contactMessage)
    {
        $contactMessage->markAsRead();

        return back()->with('success', 'تم تعليم الرسالة كمقروءة.');
    }

    public function markUnread(ContactMessage $contactMessage)
    {
        $contactMessage->update(['is_read' => false]);

        return back()->with('success', 'تم تعليم الرسالة كغير مقروءة.');
    }
}
