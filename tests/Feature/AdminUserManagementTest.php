<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_redirects_to_dashboard(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'role' => 1,
            'status' => 1,
        ]);

        $this->post('/login', [
            'Username' => 'admin@example.com',
            'Password' => 'secret123',
        ])->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_create_a_staff_account(): void
    {
        $response = $this->withSession(['user_role' => 1])
            ->post(route('admin.users.store'), [
                'name' => 'Staff Member',
                'email' => 'staff@example.com',
                'phone' => '0900000000',
                'password' => 'secret123',
            ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'staff@example.com',
            'role' => 2,
            'status' => 1,
        ]);
        $this->assertTrue(Hash::check(
            'secret123',
            User::query()->where('email', 'staff@example.com')->firstOrFail()->password
        ));
    }

    public function test_admin_can_update_staff_details_without_changing_an_empty_password(): void
    {
        $staff = User::create([
            'name' => 'Staff Member',
            'email' => 'staff@example.com',
            'password' => 'secret123',
            'phone' => '0900000000',
            'role' => 2,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->patch(route('admin.users.update', $staff->id_user), [
                'name' => 'Updated Staff',
                'email' => 'updated@example.com',
                'phone' => '0911111111',
                'password' => '',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id_user' => $staff->id_user,
            'name' => 'Updated Staff',
            'email' => 'updated@example.com',
            'phone' => '0911111111',
            'role' => 2,
        ]);
        $this->assertTrue(Hash::check('secret123', $staff->fresh()->password));
    }

    public function test_admin_cannot_update_a_staff_account_to_an_existing_email(): void
    {
        $staff = User::create([
            'name' => 'Staff Member',
            'email' => 'staff@example.com',
            'password' => 'secret123',
            'role' => 2,
            'status' => 1,
        ]);
        User::create([
            'name' => 'Another Staff Member',
            'email' => 'another@example.com',
            'password' => 'secret123',
            'role' => 2,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->patch(route('admin.users.update', $staff->id_user), [
                'name' => 'Updated Staff',
                'email' => 'another@example.com',
            ])
            ->assertSessionHasErrors(['email']);

        $this->assertDatabaseHas('users', [
            'id_user' => $staff->id_user,
            'email' => 'staff@example.com',
            'name' => 'Staff Member',
        ]);
    }

    public function test_admin_cannot_update_a_customer_as_staff(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->patch(route('admin.users.update', $customer->id_user), [
                'name' => 'Changed Customer',
                'email' => 'customer@example.com',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'name' => 'Customer',
            'role' => 0,
        ]);
    }

    public function test_staff_forms_limit_phone_to_ten_digits(): void
    {
        $staff = User::create([
            'name' => 'Staff Member',
            'email' => 'staff@example.com',
            'password' => 'secret123',
            'phone' => '0900000000',
            'role' => 2,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.users.create'))
            ->assertOk()
            ->assertSee('maxlength="10"', false)
            ->assertSee('pattern="[0-9]{10}"', false);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.users.edit', $staff->id_user))
            ->assertOk()
            ->assertSee('maxlength="10"', false)
            ->assertSee('pattern="[0-9]{10}"', false);
    }

    public function test_admin_cannot_create_staff_with_phone_longer_than_thirty_characters(): void
    {
        $this->withSession(['user_role' => 1])
            ->from(route('admin.users.create'))
            ->post(route('admin.users.store'), [
                'name' => 'Staff Member',
                'email' => 'staff@example.com',
                'phone' => str_repeat('1', 31),
                'password' => 'secret123',
            ])
            ->assertRedirect(route('admin.users.create'))
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseMissing('users', ['email' => 'staff@example.com']);
    }

    public function test_staff_list_does_not_include_customer_accounts(): void
    {
        User::create([
            'name' => 'Staff Member',
            'email' => 'staff@example.com',
            'password' => 'secret123',
            'role' => 2,
            'status' => 1,
        ]);
        User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('staff@example.com')
            ->assertDontSee('customer@example.com');
    }

    public function test_customer_and_staff_lists_are_paginated(): void
    {
        for ($userNumber = 1; $userNumber <= 11; $userNumber++) {
            User::create([
                'name' => 'Customer '.$userNumber,
                'email' => 'customer'.$userNumber.'@example.com',
                'password' => 'secret123',
                'role' => 0,
                'status' => 1,
            ]);
            User::create([
                'name' => 'Staff '.$userNumber,
                'email' => 'staff'.$userNumber.'@example.com',
                'password' => 'secret123',
                'role' => 2,
                'status' => 1,
            ]);
        }

        $this->withSession(['user_role' => 1])
            ->get(route('admin.customers.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Tổng 11 khách hàng')
            ->assertSee('<td>11</td>', false)
            ->assertSee('KH021')
            ->assertSee('aria-label="Phân trang danh sách"', false)
            ->assertSee('aria-current="page">2', false);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.users.index', ['page' => 2]))
            ->assertOk()
            ->assertSee('Tổng 11 nhân viên')
            ->assertSee('aria-label="Phân trang danh sách"', false)
            ->assertSee('aria-current="page">2', false);
    }

    public function test_customer_and_staff_lists_filter_active_and_inactive_accounts(): void
    {
        User::create([
            'name' => 'Active Customer',
            'email' => 'customer-enabled@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);
        User::create([
            'name' => 'Inactive Customer',
            'email' => 'customer-disabled@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 0,
        ]);
        User::create([
            'name' => 'Active Staff',
            'email' => 'staff-enabled@example.com',
            'password' => 'secret123',
            'role' => 2,
            'status' => 1,
        ]);
        User::create([
            'name' => 'Inactive Staff',
            'email' => 'staff-disabled@example.com',
            'password' => 'secret123',
            'role' => 2,
            'status' => 0,
        ]);

        $this->withSession(['user_role' => 1])
            ->get(route('admin.customers.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('customer-enabled@example.com')
            ->assertDontSee('customer-disabled@example.com');

        $this->withSession(['user_role' => 1])
            ->get(route('admin.customers.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('customer-disabled@example.com')
            ->assertDontSee('customer-enabled@example.com');

        $this->withSession(['user_role' => 1])
            ->get(route('admin.users.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('staff-enabled@example.com')
            ->assertDontSee('staff-disabled@example.com');

        $this->withSession(['user_role' => 1])
            ->get(route('admin.users.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('staff-disabled@example.com')
            ->assertDontSee('staff-enabled@example.com');
    }

    public function test_admin_can_toggle_staff_status_but_not_customer_status(): void
    {
        $staff = User::create([
            'name' => 'Staff Member',
            'email' => 'staff@example.com',
            'password' => 'secret123',
            'role' => 2,
            'status' => 1,
        ]);
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'role' => 0,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->post(route('admin.users.toggle-status', $staff->id_user))
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id_user' => $staff->id_user,
            'status' => 0,
        ]);

        $this->withSession(['user_role' => 1])
            ->post(route('admin.users.toggle-status', $customer->id_user))
            ->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'status' => 1,
        ]);
    }

    public function test_admin_can_update_staff_information(): void
    {
        $staff = User::create([
            'name' => 'Old Staff Name',
            'email' => 'staff@example.com',
            'password' => 'secret123',
            'phone' => '0900000000',
            'role' => 2,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->put(route('admin.users.update', $staff->id_user), [
                'name' => 'Updated Staff Name',
                'email' => 'updated@example.com',
                'phone' => '0912345678',
                'status' => 0,
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id_user' => $staff->id_user,
            'name' => 'Updated Staff Name',
            'email' => 'updated@example.com',
            'phone' => '0912345678',
            'role' => 2,
            'status' => 0,
        ]);
    }

    public function test_admin_cannot_update_staff_with_phone_longer_than_thirty_characters(): void
    {
        $staff = User::create([
            'name' => 'Staff Member',
            'email' => 'staff@example.com',
            'password' => 'secret123',
            'phone' => '0900000000',
            'role' => 2,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->from(route('admin.users.edit', $staff->id_user))
            ->put(route('admin.users.update', $staff->id_user), [
                'name' => 'Staff Member',
                'email' => 'staff@example.com',
                'phone' => str_repeat('1', 31),
                'status' => 1,
            ])
            ->assertRedirect(route('admin.users.edit', $staff->id_user))
            ->assertSessionHasErrors('phone');

        $this->assertDatabaseHas('users', [
            'id_user' => $staff->id_user,
            'phone' => '0900000000',
        ]);
    }

    public function test_update_rejects_duplicate_staff_email(): void
    {
        $staff = User::create([
            'name' => 'Staff One',
            'email' => 'staff1@example.com',
            'password' => 'secret123',
            'role' => 2,
            'status' => 1,
        ]);
        User::create([
            'name' => 'Staff Two',
            'email' => 'staff2@example.com',
            'password' => 'secret123',
            'role' => 2,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->from(route('admin.users.edit', $staff->id_user))
            ->put(route('admin.users.update', $staff->id_user), [
                'name' => 'Staff One',
                'email' => 'staff2@example.com',
                'phone' => '0900000000',
                'status' => 1,
            ])
            ->assertRedirect(route('admin.users.edit', $staff->id_user))
            ->assertSessionHasErrors('email');
    }

    public function test_admin_can_lock_and_unlock_customer_account(): void
    {
        $customer = User::create([
            'name' => 'Customer',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'phone' => '0900000000',
            'role' => 0,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->post(route('admin.customers.toggle-status', $customer->id_user))
            ->assertRedirect(route('admin.customers.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'status' => 0,
        ]);

        $this->withSession(['user_role' => 1])
            ->post(route('admin.customers.toggle-status', $customer->id_user))
            ->assertRedirect(route('admin.customers.index'));

        $this->assertDatabaseHas('users', [
            'id_user' => $customer->id_user,
            'status' => 1,
        ]);
    }

    public function test_customer_toggle_does_not_allow_locking_staff_account(): void
    {
        $staff = User::create([
            'name' => 'Staff',
            'email' => 'staff@example.com',
            'password' => 'secret123',
            'role' => 2,
            'status' => 1,
        ]);

        $this->withSession(['user_role' => 1])
            ->post(route('admin.customers.toggle-status', $staff->id_user))
            ->assertNotFound();

        $this->assertDatabaseHas('users', [
            'id_user' => $staff->id_user,
            'status' => 1,
        ]);
    }
}
