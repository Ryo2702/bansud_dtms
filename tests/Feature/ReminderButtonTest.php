<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\TestCase;

/**
 * Tests for the reminder/follow-up button label logic in row-actions.blade.php.
 *
 * Blade logic:
 *   @if (Auth::user()->isAdmin())  → shows "Reminder"
 *   @elseif (Auth::user()->isHead()) → shows "Follow-up"
 *   (Staff and others see nothing)
 */
class ReminderButtonTest extends TestCase
{
    /**
     * Simulate the blade label resolution based on user type.
     */
    private function resolveLabel(string $type): ?string
    {
        $user = new User(['type' => $type]);

        if ($user->isAdmin()) {
            return 'Reminder';
        } elseif ($user->isHead()) {
            return 'Follow-up';
        }

        return null;
    }

    /** @test */
    public function admin_user_resolves_to_reminder_label(): void
    {
        $this->assertSame('Reminder', $this->resolveLabel('Admin'));
    }

    /** @test */
    public function head_user_resolves_to_follow_up_label(): void
    {
        $this->assertSame('Follow-up', $this->resolveLabel('Head'));
    }

    /** @test */
    public function staff_user_resolves_to_no_label(): void
    {
        $this->assertNull($this->resolveLabel('Staff'));
    }

    /** @test */
    public function other_user_type_resolves_to_no_label(): void
    {
        $this->assertNull($this->resolveLabel('Viewer'));
    }

    /** @test */
    public function admin_is_not_a_head(): void
    {
        $user = new User(['type' => 'Admin']);
        $this->assertTrue($user->isAdmin());
        $this->assertFalse($user->isHead());
    }

    /** @test */
    public function head_is_not_an_admin(): void
    {
        $user = new User(['type' => 'Head']);
        $this->assertTrue($user->isHead());
        $this->assertFalse($user->isAdmin());
    }
}
