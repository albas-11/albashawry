<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EyeExamAppointment;
use App\Models\Store;
use Illuminate\Http\Request;

class EyeExamAppointmentController extends Controller
{
    public function index(Request $request)
    {
        $query = EyeExamAppointment::with('store')->latest();

        if ($search = trim((string) $request->get('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%")
                    ->orWhere('customer_email', 'like', "%{$search}%");
            });
        }

        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }

        if ($examType = $request->get('exam_type')) {
            $query->where('exam_type', $examType);
        }

        if ($storeId = $request->get('store_id')) {
            $query->where('store_id', $storeId);
        }

        if ($date = $request->get('date')) {
            $query->whereDate('booking_date', $date);
        }

        $appointments = $query->paginate(20)->withQueryString();

        $stores = Store::orderBy('id')->get();

        $counts = [
            'all'       => EyeExamAppointment::count(),
            'pending'   => EyeExamAppointment::where('status', 'pending')->count(),
            'confirmed' => EyeExamAppointment::where('status', 'confirmed')->count(),
            'done'      => EyeExamAppointment::where('status', 'done')->count(),
            'cancelled' => EyeExamAppointment::where('status', 'cancelled')->count(),
        ];

        return view('admin.eye_exam_appointments.index', compact('appointments', 'stores', 'counts'));
    }

    public function updateStatus(Request $request, EyeExamAppointment $appointment)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,done,cancelled'],
        ]);

        $appointment->update(['status' => $data['status']]);

        return back()->with('success', __('admin.Booking status updated.'));
    }

    public function destroy(EyeExamAppointment $appointment)
    {
        $appointment->delete();

        return back()->with('success', __('admin.Booking deleted.'));
    }
}