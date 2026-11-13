<?php

namespace Tests\Unit;

use App\Http\Requests\UpdatePaymentPolicyRequest;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class UpdatePaymentPolicyRequestTest extends TestCase
{
    public function test_admin_is_authorized_to_update_payment_policy(): void
    {
        $request = $this->requestFor(User::ROLE_ADMIN);

        $this->assertTrue($request->authorize());
    }

    public function test_cashier_is_not_authorized_to_update_payment_policy(): void
    {
        $request = $this->requestFor(User::ROLE_KASIR);

        $this->assertFalse($request->authorize());
    }

    public function test_request_defines_policy_validation_boundaries(): void
    {
        $rules = (new UpdatePaymentPolicyRequest())->rules();

        $this->assertSame(
            ['required', 'integer', 'min:1', 'max:100'],
            $rules['dp_percentage']
        );

        $this->assertSame(
            ['required', 'integer', 'min:0', 'max:9999999999'],
            $rules['minimum_dp_amount']
        );

        $this->assertSame(
            ['required', 'integer', 'min:1', 'max:1440'],
            $rules['payment_timeout_minutes']
        );

        $this->assertSame(
            ['required', 'integer', 'min:0', 'max:720'],
            $rules['cancellation_cutoff_hours']
        );
    }

    private function requestFor(string $role): UpdatePaymentPolicyRequest
    {
        $request = new UpdatePaymentPolicyRequest();

        $request->setUserResolver(
            fn (): User => new User([
                'role' => $role,
                'is_active' => true,
            ])
        );

        return $request;
    }
}
