<?php

namespace App\Queries\Customer;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tìm khách hàng theo tên, mã hoặc mã số thuế để tự điền thông tin vào form Lead / Cơ hội.
 */
class CustomerOptionsQuery
{
    /**
     * @return list<array{value: int, label: string, details: array{contact_name: string, company: string, email: string, phone: string}}>
     */
    public function handle(User $user, string $search): array
    {
        $search = trim($search);

        return Customer::query()
            ->visibleTo($user)
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('code', "%{$search}%")
                ->orWhereLike('tax_code', "%{$search}%")))
            ->with(['contacts' => fn (HasMany $contacts) => $contacts
                ->select(['id', 'customer_id', 'full_name', 'email', 'phone'])
                ->whereNull('left_at')
                ->orderByDesc('is_primary')
                ->orderBy('id')
                ->limit(1)])
            ->orderByDesc('id')
            ->limit(20)
            ->get(['id', 'code', 'name', 'email', 'phone'])
            ->map(function (Customer $customer): array {
                $contact = $customer->contacts->first();

                return [
                    'value' => $customer->id,
                    'label' => "{$customer->code} · {$customer->name}",
                    'details' => [
                        'contact_name' => $contact?->full_name ?? '',
                        'company' => $customer->name,
                        'email' => $contact?->email ?: ($customer->email ?? ''),
                        'phone' => $contact?->phone ?: ($customer->phone ?? ''),
                    ],
                ];
            })
            ->all();
    }
}
