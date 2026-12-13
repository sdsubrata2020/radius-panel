<?php

namespace Tests\Concerns;

use App\Models\Customer;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Router;
use App\Models\User;
use App\Services\Mikrotik\FakeGateway;

trait MakesData
{
    protected function manager(array $o = []): User
    {
        return $this->admin($o);
    }

    protected function admin(array $o = []): User
    {
        return User::query()->create($o + ['name' => 'Boss', 'email' => 'boss'.uniqid().'@t.test', 'password' => 'secret-pass', 'role' => User::ROLE_ADMIN, 'is_active' => true]);
    }

    protected function subManager(array $o = []): User
    {
        return $this->reseller($o);
    }

    protected function reseller(array $o = []): User
    {
        return User::query()->create($o + ['name' => 'Sub', 'email' => 'sub'.uniqid().'@t.test', 'password' => 'secret-pass', 'role' => User::ROLE_RESELLER, 'is_active' => true]);
    }

    protected function portalCustomer(Customer $customer, string $password = 'secret-pass'): User
    {
        return User::query()->create([
            'name' => $customer->name,
            'email' => $customer->email ?: $customer->username.'@customer.local',
            'username' => $customer->username,
            'password' => $password,
            'role' => User::ROLE_CUSTOMER,
            'customer_id' => $customer->id,
            'is_active' => true,
        ]);
    }

    protected function pop(array $o = []): Pop
    {
        return Pop::query()->create($o + ['name' => 'Zone '.uniqid(), 'balance' => 0]);
    }

    protected function package(array $o = []): Package
    {
        return Package::query()->create($o + ['name' => 'Pkg '.uniqid(), 'price' => 500, 'speed_mbps' => 10]);
    }

    protected function router(array $o = []): Router
    {
        return Router::query()->create($o + ['name' => 'R1', 'host' => '10.0.0.1', 'port' => 8728, 'username' => 'api', 'password' => 'pw', 'is_active' => true]);
    }

    protected function customer(?Pop $pop = null, ?Package $package = null, array $o = []): Customer
    {
        $pop ??= $this->pop();
        $package ??= $this->package();
        $n = uniqid();

        return Customer::query()->create($o + [
            'cid' => (string) random_int(100000, 999999).substr($n, -3), 'username' => 'user'.$n, 'pppoe_password' => 'pw'.$n,
            'pop_id' => $pop->id, 'package_id' => $package->id, 'status' => 'active',
            'expire_date' => now()->addDays(10)->toDateString(), 'bill_amount' => $package->price,
            'name' => 'Cust '.$n, 'contact_no' => '01711111111',
        ]);
    }

    protected function customerPayload(Pop $pop, Package $package, array $o = []): array
    {
        return $o + [
            'username' => 'newuser', 'pppoe_password' => 'secret1', 'pop_id' => $pop->id, 'package_id' => $package->id,
            'name' => 'New Person', 'father_name' => 'F', 'mother_name' => 'M', 'national_id' => '1234567890',
            'contact_no' => '01700000000', 'division' => 'Dhaka', 'district' => 'Dhaka', 'upazila' => 'U', 'thana' => 'T',
        ];
    }

    protected function resetFake(): void
    {
        FakeGateway::reset();
    }
}
