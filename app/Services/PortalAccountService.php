<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Str;

/** Create / refresh the login account a customer uses for the self-service portal. */
class PortalAccountService
{
    /**
     * Ensure the customer has a User row (role=customer).
     *
     * @return array{user:User,password:?string,created:bool} password only when newly created
     */
    public function ensureFor(Customer $customer, ?string $password = null): array
    {
        $existing = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->where(function ($q) use ($customer) {
                $q->where('customer_id', $customer->id);
                if ($customer->email) {
                    $q->orWhere('email', $customer->email);
                }
                if ($customer->username) {
                    $q->orWhere('username', $customer->username);
                }
            })
            ->first();

        if ($existing) {
            $existing->forceFill([
                'customer_id' => $customer->id,
                'name' => $customer->name,
                'username' => $customer->username,
                'phone' => $customer->contact_no,
                'is_active' => $customer->status !== 'closed',
            ])->save();

            return ['user' => $existing, 'password' => null, 'created' => false];
        }

        $plain = $password ?: Str::password(10);
        $email = $this->uniqueEmail($customer->email ?: $customer->username.'@customer.local');

        $user = User::query()->create([
            'name' => $customer->name,
            'email' => $email,
            'username' => $customer->username,
            'password' => $plain,
            'role' => User::ROLE_CUSTOMER,
            'customer_id' => $customer->id,
            'phone' => $customer->contact_no,
            'is_active' => true,
        ]);

        return ['user' => $user, 'password' => $plain, 'created' => true];
    }

    /** Reset portal password and return the new plaintext. */
    public function resetPassword(Customer $customer, ?string $password = null): string
    {
        $result = $this->ensureFor($customer);
        $plain = $password ?: Str::password(10);
        $result['user']->password = $plain;
        $result['user']->save();

        return $plain;
    }

    private function uniqueEmail(string $email): string
    {
        if (! User::query()->where('email', $email)->exists()) {
            return $email;
        }
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, 'customer.local');
        $i = 1;
        do {
            $candidate = $local.'+'.$i.'@'.$domain;
            $i++;
        } while (User::query()->where('email', $candidate)->exists());

        return $candidate;
    }
}
