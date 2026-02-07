<?php

namespace App\Traits\Transaction;

use App\Models\Transaction;
use App\Models\User;

trait AuthorizesTransactionActions
{
    /**
     * Check if user can access/modify a transaction
     * Admin can access any transaction, otherwise must be creator
     *
     * @param User $user
     * @param Transaction $transaction
     * @return bool
     */
    protected function canAccessTransaction(User $user, Transaction $transaction): bool
    {
        return $user->isAdmin() || $user->id === $transaction->created_by;
    }

    /**
     * Check if user can access a specific department
     * Admin can access any department, otherwise must be from same department
     *
     * @param User $user
     * @param int $departmentId
     * @return bool
     */
    protected function canAccessDepartment(User $user, int $departmentId): bool
    {
        return $user->isAdmin() || $user->department_id === $departmentId;
    }

    /**
     * Check if user is authorized for transaction action
     * Throws 403 if not authorized
     *
     * @param User $user
     * @param Transaction $transaction
     * @param string $action Optional action name for error message
     * @return void
     */
    protected function authorizeTransactionAccess(User $user, Transaction $transaction, string $action = 'access'): void
    {
        if (!$this->canAccessTransaction($user, $transaction)) {
            abort(403, "You are not authorized to {$action} this transaction.");
        }
    }

    /**
     * Check if user is authorized for department action
     * Throws 403 if not authorized
     *
     * @param User $user
     * @param int $departmentId
     * @param string $action Optional action name for error message
     * @return void
     */
    protected function authorizeDepartmentAccess(User $user, int $departmentId, string $action = 'access'): void
    {
        if (!$this->canAccessDepartment($user, $departmentId)) {
            abort(403, "You are not authorized to {$action} this department's transactions.");
        }
    }

    /**
     * Check if user can receive transactions
     * Must be admin, head or staff
     *
     * @param User $user
     * @return bool
     */
    protected function canReceiveTransactions(User $user): bool
    {
        return $user->isAdmin() || $user->isHead() || $user->type === 'Staff';
    }

    /**
     * Check if user can perform head-level actions
     * Must be admin or head
     *
     * @param User $user
     * @return bool
     */
    protected function canPerformHeadActions(User $user): bool
    {
        return $user->isAdmin() || $user->isHead();
    }
}
