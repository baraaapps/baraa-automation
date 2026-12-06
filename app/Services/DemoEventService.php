<?php

namespace App\Services;

use App\Models\DemoCustomer;
use App\Models\DemoOrder;
use App\Models\Run;
use App\Models\Workflow;

/**
 * Fires internal demo events (order.created, customer.created, ...):
 * loads the demo payload and runs every active workflow whose event
 * trigger matches the event name.
 */
class DemoEventService
{
    public function __construct(protected WorkflowEngine $engine = new WorkflowEngine)
    {
    }

    /** @return Run[] the runs created (empty when nothing matched). */
    public function fire(string $event, ?int $orderId = null, ?int $customerId = null): array
    {
        $payload = $this->buildPayload($event, $orderId, $customerId);

        $workflows = Workflow::where('status', 'active')
            ->whereHas('triggers', function ($query) use ($event) {
                $query->where('type', 'event')
                    ->where('config->event', $event);
            })
            ->get();

        $runs = [];

        foreach ($workflows as $workflow) {
            $runs[] = $this->engine->run($workflow, $payload, 'event');
        }

        return $runs;
    }

    protected function buildPayload(string $event, ?int $orderId, ?int $customerId): array
    {
        $payload = ['event' => $event];

        if ($orderId !== null) {
            $order = DemoOrder::find($orderId);

            if ($order) {
                $payload['order'] = array_merge($order->payload ?? [], [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'total' => (float) $order->total,
                    'status' => $order->status,
                ]);
            }
        }

        if ($customerId !== null) {
            $customer = DemoCustomer::find($customerId);

            if ($customer) {
                $payload['customer'] = array_merge($customer->payload ?? [], [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'email' => $customer->email,
                    'phone' => $customer->phone,
                ]);
            }
        }

        return $payload;
    }
}
