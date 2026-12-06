<?php

namespace App\Http\Controllers;

use App\Models\DemoCustomer;
use App\Models\DemoOrder;
use App\Services\DemoEventService;
use Illuminate\Http\Request;

class DemoEventController extends Controller
{
    public function index()
    {
        return view('demo.events', [
            'orders' => DemoOrder::latest()->take(10)->get(),
            'customers' => DemoCustomer::latest()->take(10)->get(),
            'events' => ['order.created', 'order.paid', 'customer.created'],
        ]);
    }

    public function fire(Request $request, DemoEventService $service)
    {
        $data = $request->validate([
            'event' => 'required|string|max:100',
            'order_id' => 'nullable|integer|exists:demo_orders,id',
            'customer_id' => 'nullable|integer|exists:demo_customers,id',
        ]);

        $runs = $service->fire($data['event'], $data['order_id'] ?? null, $data['customer_id'] ?? null);

        if ($request->expectsJson()) {
            return response()->json([
                'event' => $data['event'],
                'runs' => collect($runs)->map(fn ($run) => ['run_id' => $run->id, 'workflow_id' => $run->workflow_id, 'status' => $run->status]),
            ]);
        }

        $message = count($runs) > 0
            ? 'تم إطلاق الحدث «'.$data['event'].'» — '.count($runs).' تشغيل(ات).'
            : 'تم إطلاق الحدث «'.$data['event'].'» — لا توجد سير عمل مطابقة.';

        return redirect()->route('demo.events')->with('success', $message);
    }
}
